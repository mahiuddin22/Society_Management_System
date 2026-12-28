<?php

namespace App\Http\Controllers;

use App\Models\Road;
use App\Models\PlotAndUnit;
use App\Models\User;
use App\Models\Payment;
use App\Exports\ReportExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Carbon\Carbon;

class CollectorController extends Controller
{
    public function index()
    {
        $collectors = User::with(['assignedPlots', 'assignedRoads' => function ($query) {
            $query->orderBy('number');
        }])->where('role', 'collector');

        if (request()->filled('search')) {
            $s = trim((string) request('search'));
            $collectors->where(function ($query) use ($s) {
                $query->where('name', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%")
                    ->orWhere('phone', 'like', "%{$s}%");
            });
        }

        $collectors = $collectors->orderBy('name')->paginate(12)->withQueryString();

        $billingMonth = DB::table('bills')->max('billing_month') ?: now()->format('Y-m');
        $collectorStats = [];
        foreach ($collectors as $col) {
            $unitIds = PlotAndUnit::forCollector($col->id)->pluck('id');
            $billAgg = $unitIds->isEmpty()
                ? null
                : DB::table('bills')
                    ->whereIn('plot_and_unit_id', $unitIds)
                    ->where('billing_month', $billingMonth)
                    ->selectRaw('COALESCE(SUM(net_amount), 0) as target, COALESCE(SUM(paid_amount), 0) as collected')
                    ->first();

            $target = (float) ($billAgg->target ?? 0);
            $collected = (float) ($billAgg->collected ?? 0);
            $collectorStats[$col->id] = [
                'units'     => $unitIds->count(),
                'target'    => $target,
                'collected' => $collected,
                'due'       => max(0, $target - $collected),
            ];
        }

        return view('admin.collectors.index', compact('collectors', 'collectorStats', 'billingMonth'));
    }

    public function paymentHistory($id)
    {
        $collector = User::with(['assignedPlots.road', 'assignedRoads' => function ($query) {
            $query->orderBy('number');
        }])->where('role', 'collector')->findOrFail($id);

        if (auth()->user()->role === 'collector' && auth()->id() !== $collector->id) {
            abort(403);
        }

        if (! in_array(auth()->user()->role, ['admin', 'collector'], true)) {
            abort(403);
        }

        $currentMonth = now()->startOfMonth();
        $firstMonth = $currentMonth->copy()->subMonths(11);
        $firstMonthKey = $firstMonth->format('Y-m');
        $currentMonthKey = $currentMonth->format('Y-m');
        $plotIds = PlotAndUnit::forCollector($collector->id)->pluck('id');

        $monthlyTargets = DB::table('bills')
            ->join('plot_and_units', 'plot_and_units.id', '=', 'bills.plot_and_unit_id')
            ->whereIn('plot_and_units.id', $plotIds)
            ->whereBetween('bills.billing_month', [$firstMonthKey, $currentMonthKey])
            ->select('bills.billing_month')
            ->selectRaw('SUM(bills.net_amount) as target_amount')
            ->groupBy('bills.billing_month')
            ->pluck('target_amount', 'billing_month');

        $paymentsByMonth = DB::table('payments')
            ->join('bills', 'bills.id', '=', 'payments.bill_id')
            ->join('plot_and_units', 'plot_and_units.id', '=', 'bills.plot_and_unit_id')
            ->whereIn('plot_and_units.id', $plotIds)
            ->whereBetween('bills.billing_month', [$firstMonthKey, $currentMonthKey])
            ->whereDate('payments.payment_date', '<=', now()->toDateString())
            ->select('bills.billing_month')
            ->selectRaw('DATE(payments.payment_date) as paid_on, SUM(payments.amount) as collected_amount')
            ->groupBy('bills.billing_month', DB::raw('DATE(payments.payment_date)'))
            ->orderBy('paid_on')
            ->get()
            ->groupBy('billing_month');

        $performanceMonths = collect(range(0, 11))->map(function ($offset) use ($firstMonth, $monthlyTargets, $paymentsByMonth, $currentMonthKey) {
            $month = $firstMonth->copy()->addMonths($offset);
            $monthKey = $month->format('Y-m');
            $target = (float) ($monthlyTargets[$monthKey] ?? 0);
            $dailyPayments = $paymentsByMonth->get($monthKey, collect());
            $collected = (float) $dailyPayments->sum('collected_amount');
            $due = max(0, $target - $collected);
            $completionDate = null;

            if ($target > 0) {
                $runningTotal = 0;
                foreach ($dailyPayments as $dailyPayment) {
                    $runningTotal += (float) $dailyPayment->collected_amount;
                    if ($runningTotal >= $target) {
                        $completionDate = Carbon::parse($dailyPayment->paid_on);
                        break;
                    }
                }
            }

            $daysToComplete = $completionDate
                ? $month->copy()->startOfMonth()->diffInDays($completionDate) + 1
                : null;

            return [
                'key' => $monthKey,
                'label' => $month->format('M Y'),
                'target' => $target,
                'collected' => $collected,
                'due' => $due,
                'performance' => $target > 0 ? min(100, ($collected / $target) * 100) : 0,
                'days_to_complete' => $daysToComplete,
                'completion_status' => $target <= 0
                    ? 'No bills'
                    : ($daysToComplete !== null ? $daysToComplete . ' days' : ($monthKey === $currentMonthKey ? 'In progress' : 'Not completed')),
            ];
        });

        $performanceSummary = [
            'target' => (float) $performanceMonths->sum('target'),
            'collected' => (float) $performanceMonths->sum('collected'),
            'due' => (float) $performanceMonths->sum('due'),
        ];
        $performanceSummary['rate'] = $performanceSummary['target'] > 0
            ? min(100, ($performanceSummary['collected'] / $performanceSummary['target']) * 100)
            : 0;

        $request = request();
        $request->validate(['month' => ['nullable', 'date_format:Y-m']]);

        $query = Payment::with(['bill.plotAndUnit.road', 'collector'])
            ->whereHas('bill.plotAndUnit', fn ($query) => $query->whereIn('id', $plotIds));

        if ($request->filled('month')) {
            [$year, $month] = explode('-', $request->input('month'));
            $query->whereYear('payment_date', $year)->whereMonth('payment_date', $month);
        }

        $export = strtolower((string) $request->query('export'));
        if (in_array($export, ['csv', 'xlsx', 'print', 'pdf'], true)) {
            $rows = $query->latest('payment_date')->latest('id')->get();
            $headings = ['Date', 'Receipt', 'Bill', 'Holding', 'Resident', 'Road', 'Method', 'Transaction', 'Received By', 'Amount'];
            $exportRows = $rows->map(fn ($payment) => [
                $payment->payment_date?->format('Y-m-d'),
                $payment->payment_number,
                $payment->bill?->bill_number,
                $payment->bill?->plotAndUnit?->holding_no,
                $payment->bill?->plotAndUnit?->name,
                $payment->bill?->plotAndUnit?->road?->number,
                $payment->method,
                $payment->transaction_ref ?: '—',
                $payment->collector?->name ?: '—',
                number_format((float) $payment->amount, 2, '.', ''),
            ])->all();

            if ($export === 'print' || $export === 'pdf') {
                return view('admin.report.print', [
                    'title'       => 'Collector Payment History — ' . $collector->name,
                    'headings'    => $headings,
                    'rows'        => $exportRows,
                    'summary'     => ['total_collected' => (float) $rows->sum('amount'), 'receipts' => $rows->count()],
                    'meta'        => ['Collector' => $collector->name, 'Month' => $request->input('month') ?: 'All Months'],
                    'generatedAt' => now()->format('d M Y, h:i A'),
                ]);
            }

            $format = $export === 'csv' ? \Maatwebsite\Excel\Excel::CSV : \Maatwebsite\Excel\Excel::XLSX;
            return Excel::download(
                new ReportExport($headings, $exportRows),
                'collector-' . $collector->id . '-payments.' . ($export === 'csv' ? 'csv' : 'xlsx'),
                $format
            );
        }

        $totalAmount = (clone $query)->sum('amount');
        $payments = $query->latest('payment_date')->latest('id')->paginate(20)->withQueryString();

        $pageTitle = 'Collector Details — ' . $collector->name;

        return view('admin.collectors.payment_history', compact(
            'pageTitle', 'collector', 'payments', 'totalAmount', 'performanceMonths', 'performanceSummary'
        ));
    }

    // public function edit($id)
    // {
    //     $collector = User::findOrFail($id);
    //     return view('admin.collectors.edit', compact('collector'));
    // }

    public function update(Request $request, $id)
    {
        $collector = User::where('role', 'collector')->findOrFail($id);

        $request->validate([
            'name'  => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $collector->id,
            'phone' => 'nullable|string|max:25',
            'role'  => 'nullable|in:collector,admin',
        ]);

        $collector->name  = $request->name;
        $collector->email = $request->email;
        $collector->phone = $request->phone;
        if ($request->filled('role')) {
            $collector->role = $request->role;
        }
        $collector->save();

        return redirect()
            ->route('admin.collectors.index')
            ->with('success', 'Collector updated successfully.');
    }

    public function destroy($id)
    {
        User::where('role', 'collector')->findOrFail($id)->deleteWithAssignments();

        return redirect()->route('admin.collectors.index')
            ->with('success', 'Collector deleted and assignments released.');
    }

    public function assignRoad($id)
    {
        $collector = User::where('role', 'collector')->findOrFail($id);
        $roads = Road::with('collectors')->orderBy('number')->get();
        $assignedRoadIds = $collector->assignedRoads()->pluck('roads.id')->all();

        $plots = PlotAndUnit::with(['road', 'collectors'])->orderBy('road_id')->orderBy('holding_no')->orderBy('flat_no')->get();
        $assignedPlotIds = $collector->assignedPlots()->pluck('plot_and_units.id')->all();
        $holdings = $plots->groupBy(fn ($plot) => $plot->holdingAssignmentKey())->values();

        return view('admin.collectors.assign_road', compact('collector', 'roads', 'assignedRoadIds', 'holdings', 'assignedPlotIds'));
    }

    public function updateRoad($id, Request $request)
    {
        $collector = User::where('role', 'collector')->findOrFail($id);

        $validated = $request->validate([
            'roads' => ['nullable', 'array'],
            'roads.*' => ['integer', 'distinct', 'exists:roads,id'],
            'plots' => ['nullable', 'array'],
            'plots.*' => ['integer', 'distinct', 'exists:plot_and_units,id'],
            'plot_assignments_present' => ['nullable', 'in:1'],
        ]);

        $roadIds = array_map('intval', $validated['roads'] ?? []);
        $previousRoadIds = $collector->assignedRoads()->pluck('roads.id')->map(fn ($roadId) => (int) $roadId)->all();
        $affectedRoadIds = array_values(array_unique(array_merge($previousRoadIds, $roadIds)));

        DB::transaction(function () use ($collector, $roadIds, $affectedRoadIds, $validated) {
            if (isset($validated['plot_assignments_present'])) {
                $plotIds = PlotAndUnit::expandHoldingAssignments($validated['plots'] ?? []);
                // Serialize assignments for the same holding, including all its flats.
                PlotAndUnit::whereKey($plotIds)->orderBy('id')->lockForUpdate()->get(['id']);
                $conflict = DB::table('collector_plot')->whereIn('plot_and_unit_id', $plotIds)
                    ->where('collector_id', '<>', $collector->id)->exists();
                if ($conflict) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'plots' => 'One or more holdings are already assigned to another collector.',
                    ]);
                }
                $collector->assignedPlots()->sync($plotIds);
            }
            $collector->assignedRoads()->sync($roadIds);

            // Keep the old single-collector column as the first-assignment compatibility value.
            foreach ($affectedRoadIds as $roadId) {
                $primaryCollectorId = DB::table('collector_road')
                    ->where('road_id', $roadId)
                    ->orderBy('collector_id')
                    ->value('collector_id');

                Road::whereKey($roadId)->update(['collector_id' => $primaryCollectorId]);
            }
        });

        return redirect()
            ->route('admin.collectors.index')
            ->with('success', 'Roads and holdings assigned successfully.');
    }

}
