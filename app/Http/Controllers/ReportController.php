<?php

namespace App\Http\Controllers;

use App\Exports\ReportExport;
use App\Models\Bill;
use App\Models\Bulksms;
use App\Models\Payment;
use App\Models\Plot;
use App\Models\PlotAndUnit;
use App\Models\PlotType;
use App\Models\Road;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function plotManagement(Request $request)
    {
        $query = PlotAndUnit::with(['road', 'plotType']);

        foreach (['status', 'collection_type'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->input($filter));
            }
        }
        if ($request->filled('road_id')) {
            $query->where('road_id', $request->road_id);
        }
        if ($request->filled('plot_type_id')) {
            $query->where('plot_type_id', $request->plot_type_id);
        }
        if ($request->input('data_issue') === 'missing_flats') {
            $query->where('status', 'Active')
                ->where(fn ($q) => $q->whereNull('flat_numbers')->orWhere('flat_numbers', ''))
                ->whereHas('plotType', fn ($q) => $q->whereNotIn('slug', ['empty-plot', 'under-construction']));
        } elseif ($request->input('data_issue') === 'invalid_phone') {
            $query->where(fn ($q) => $q->whereNull('phone')->orWhere('phone', '')->orWhereRaw('LENGTH(phone) < 11'));
        } elseif ($request->input('data_issue') === 'custom_rate') {
            $query->where('is_custom_rate', true);
        }
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(fn ($q) => $q->where('holding_no', 'like', "%$s%")
                ->orWhere('name', 'like', "%$s%")
                ->orWhere('phone', 'like', "%$s%")
                ->orWhere('building_name', 'like', "%$s%")
                ->orWhere('flat_numbers', 'like', "%$s%"));
        }

        $allRows = (clone $query)->orderBy('road_id')->orderBy('holding_no')->get();

        $summary = [
            'total_units'   => $allRows->count(),
            'active_units'  => $allRows->where('status', 'Active')->count(),
            'occupied_flats'=> (int) $allRows->sum('occupied_flat'),
            'monthly_total' => (float) $allRows->where('status', 'Active')->sum('total_amount'),
            'missing_flats' => $allRows->filter(fn ($u) => $u->hasMissingFlatNumbers())->count(),
        ];

        $headings = ['SL', 'Road', 'Holding', 'Building', 'Plot Type', 'Contact', 'Phone', 'Total Flats', 'Occupied', 'Flat Numbers', 'Collection', 'Monthly Fee', 'Custom', 'Status'];
        $exportRows = $allRows->values()->map(function ($p, $idx) {
            return [
                $idx + 1,
                $p->road?->number,
                $this->formatHolding($p->holding_no),
                $p->building_name ?: '—',
                $p->plotType?->name,
                $p->name,
                $p->phone ?: '—',
                $p->total_flat,
                $p->occupied_flat,
                $p->flat_numbers ?: ($p->flat_no ?: '—'),
                $p->collection_type ?: '—',
                number_format((float) $p->total_amount, 2, '.', ''),
                $p->is_custom_rate ? 'Yes' : 'No',
                $p->status,
            ];
        })->all();

        if ($response = $this->export($request, 'plot-units-report', 'Plot & Units Report', $headings, $exportRows, $summary)) {
            return $response;
        }

        return view('admin.report.plotmanagement', [
            'pageTitle' => 'Plot & Units Report',
            'rows'      => $query->latest('updated_at')->paginate(30)->withQueryString(),
            'roads'     => Road::orderBy('number')->get(),
            'plotTypes' => PlotType::orderBy('name')->get(),
            'summary'   => $summary,
        ]);
    }

    public function billCollections(Request $request)
    {
        $filters = $this->dateFilters($request, 'payment_date');
        $query = Payment::with(['bill.plotAndUnit.road', 'collector'])
            ->whereBetween('payment_date', [$filters['from'], $filters['to']]);

        if ($request->filled('method')) {
            $query->where('method', $request->method);
        }
        if ($request->filled('collector_id')) {
            $query->where('collector_id', $request->collector_id);
        }
        if ($request->filled('road_id')) {
            $query->whereHas('bill.plotAndUnit', fn ($q) => $q->where('road_id', $request->road_id));
        }
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(fn ($q) => $q->where('payment_number', 'like', "%$s%")
                ->orWhere('transaction_ref', 'like', "%$s%")
                ->orWhereHas('bill.plotAndUnit', fn ($p) => $p->where('holding_no', 'like', "%$s%")
                    ->orWhere('name', 'like', "%$s%")
                    ->orWhere('phone', 'like', "%$s%")));
        }

        $allRows = (clone $query)->latest('payment_date')->latest('id')->get();

        $summary = [
            'count'      => $allRows->count(),
            'total'      => (float) $allRows->sum('amount'),
            'cash'       => (float) $allRows->where('method', 'Cash')->sum('amount'),
            'bkash'      => (float) $allRows->where('method', 'bKash')->sum('amount'),
            'other'      => (float) $allRows->whereNotIn('method', ['Cash', 'bKash'])->sum('amount'),
        ];

        $collectorBreakdown = $allRows->groupBy(fn ($p) => $p->collector?->name ?: 'Admin / Online')
            ->map(function ($group, $name) {
                return [
                    'name'   => $name,
                    'count'  => $group->count(),
                    'cash'   => (float) $group->where('method', 'Cash')->sum('amount'),
                    'bkash'  => (float) $group->where('method', 'bKash')->sum('amount'),
                    'other'  => (float) $group->whereNotIn('method', ['Cash', 'bKash'])->sum('amount'),
                    'total'  => (float) $group->sum('amount'),
                ];
            })->sortByDesc('total')->values();

        $headings = ['SL', 'Date', 'Receipt', 'Road', 'Holding', 'Resident', 'Method', 'Transaction Ref', 'Collector', 'Amount'];
        $exportRows = $allRows->values()->map(fn ($p, $idx) => [
            $idx + 1,
            $p->payment_date?->format('Y-m-d'),
            $p->payment_number,
            $p->bill?->plotAndUnit?->road?->number,
            $p->bill?->plotAndUnit?->holding_no,
            $p->bill?->plotAndUnit?->name,
            $p->method,
            $p->transaction_ref ?: '—',
            $p->collector?->name ?: 'Admin / Online',
            number_format((float) $p->amount, 2, '.', ''),
        ])->all();

        if ($response = $this->export($request, 'bill-collections-report', 'Bill Collections & Reconciliation Report', $headings, $exportRows, $summary, ['From' => $filters['from'], 'To' => $filters['to']])) {
            return $response;
        }

        return view('admin.report.billcollections', [
            'pageTitle'          => 'Bill Collections & Reconciliation Report',
            'rows'               => $query->latest('payment_date')->latest('id')->paginate(30)->withQueryString(),
            'filters'            => $filters,
            'roads'              => Road::orderBy('number')->get(),
            'collectors'         => User::where('role', 'collector')->orderBy('name')->get(['id', 'name']),
            'total'              => $summary['total'],
            'summary'            => $summary,
            'collectorBreakdown' => $collectorBreakdown,
        ]);
    }

    public function dueDefaulters(Request $request)
    {
        $availableMonths = Bill::select('billing_month')->distinct()->orderByDesc('billing_month')->pluck('billing_month');
        $selectedMonth = $request->input('billing_month', $availableMonths->first() ?: now()->format('Y-m'));

        $query = Bill::with(['plotAndUnit.road.collectors', 'plotAndUnit.plotType'])
            ->whereIn('status', ['Unpaid', 'Partial', 'Overdue'])
            ->whereRaw('(net_amount - paid_amount) > 0');

        if ($selectedMonth !== '' && $selectedMonth !== 'all') {
            $query->where('billing_month', $selectedMonth);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('road_id')) {
            $query->whereHas('plotAndUnit', fn ($q) => $q->where('road_id', $request->road_id));
        }
        if ($request->filled('collector_id')) {
            $collectorId = (int) $request->collector_id;
            $query->whereHas('plotAndUnit.road.collectors', fn ($q) => $q->where('users.id', $collectorId));
        }
        if ($request->filled('min_due') && is_numeric($request->min_due)) {
            $query->whereRaw('(net_amount - paid_amount) >= ?', [(float) $request->min_due]);
        }
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(fn ($q) => $q->where('bill_number', 'like', "%$s%")
                ->orWhereHas('plotAndUnit', fn ($p) => $p->where('holding_no', 'like', "%$s%")
                    ->orWhere('name', 'like', "%$s%")
                    ->orWhere('phone', 'like', "%$s%")
                    ->orWhere('building_name', 'like', "%$s%")));
        }

        $allRows = (clone $query)->orderByDesc(DB::raw('net_amount - paid_amount'))->get();

        $summary = [
            'defaulter_units' => $allRows->count(),
            'total_due'       => (float) $allRows->sum(fn ($b) => max(0, (float) $b->net_amount - (float) $b->paid_amount)),
            'overdue_count'   => $allRows->where('status', 'Overdue')->count(),
            'overdue_amount'  => (float) $allRows->where('status', 'Overdue')->sum(fn ($b) => max(0, (float) $b->net_amount - (float) $b->paid_amount)),
        ];

        $headings = ['SL', 'Month', 'Due Date', 'Road', 'Holding', 'Flat(s)', 'Resident', 'Phone', 'Collector(s)', 'Billed', 'Paid', 'Due', 'Status'];
        $exportRows = $allRows->values()->map(function ($b, $idx) {
            $u = $b->plotAndUnit;
            $due = max(0, (float) $b->net_amount - (float) $b->paid_amount);
            $collectors = $u?->road?->collectors?->pluck('name')->implode(', ') ?: '—';
            return [
                $idx + 1,
                $b->billing_month,
                $b->due_date?->format('Y-m-d') ?: '—',
                $u?->road?->number,
                $this->formatHolding($u?->holding_no),
                $u?->flat_numbers ?: ($u?->flat_no ?: '—'),
                $u?->name,
                $u?->phone ?: '—',
                $collectors,
                number_format((float) $b->net_amount, 2, '.', ''),
                number_format((float) $b->paid_amount, 2, '.', ''),
                number_format($due, 2, '.', ''),
                $b->status,
            ];
        })->all();

        if ($response = $this->export($request, 'due-defaulters-report', 'Due & Defaulter Report', $headings, $exportRows, $summary, ['Month' => $selectedMonth === 'all' ? 'All Months' : $selectedMonth])) {
            return $response;
        }

        return view('admin.report.dues', [
            'pageTitle'       => 'Due & Defaulter Report',
            'rows'            => $query->orderByDesc(DB::raw('net_amount - paid_amount'))->paginate(30)->withQueryString(),
            'roads'           => Road::orderBy('number')->get(),
            'collectors'      => User::where('role', 'collector')->orderBy('name')->get(['id', 'name']),
            'availableMonths' => $availableMonths,
            'selectedMonth'   => $selectedMonth,
            'summary'         => $summary,
        ]);
    }

    public function roadSummary(Request $request)
    {
        $availableMonths = Bill::select('billing_month')->distinct()->orderByDesc('billing_month')->pluck('billing_month');
        $selectedMonth = $request->input('billing_month', $availableMonths->first() ?: now()->format('Y-m'));

        $roadsQuery = Road::with('collectors')->orderBy('number');
        if ($request->filled('road_id')) {
            $roadsQuery->where('id', $request->road_id);
        }
        $roads = $roadsQuery->get();

        $plotCounts = Plot::select('road_id', DB::raw('COUNT(*) as cnt'))
            ->groupBy('road_id')
            ->pluck('cnt', 'road_id');

        $unitStats = PlotAndUnit::select(
            'road_id',
            DB::raw("SUM(CASE WHEN status = 'Active' THEN 1 ELSE 0 END) as active_units"),
            DB::raw("SUM(CASE WHEN status = 'Active' THEN occupied_flat ELSE 0 END) as occupied_flats")
        )->groupBy('road_id')->get()->keyBy('road_id');

        $billStatsQuery = Bill::join('plot_and_units', 'bills.plot_and_unit_id', '=', 'plot_and_units.id')
            ->select(
                'plot_and_units.road_id',
                DB::raw('COUNT(bills.id) as bill_count'),
                DB::raw('SUM(bills.net_amount) as billed_total'),
                DB::raw('SUM(bills.paid_amount) as collected_total'),
                DB::raw('SUM(CASE WHEN (bills.net_amount - bills.paid_amount) > 0 THEN (bills.net_amount - bills.paid_amount) ELSE 0 END) as due_total')
            );

        if ($selectedMonth !== '' && $selectedMonth !== 'all') {
            $billStatsQuery->where('bills.billing_month', $selectedMonth);
        }
        $billStats = $billStatsQuery->groupBy('plot_and_units.road_id')->get()->keyBy('road_id');

        $rows = $roads->map(function ($road) use ($plotCounts, $unitStats, $billStats) {
            $u = $unitStats->get($road->id);
            $b = $billStats->get($road->id);
            $billed = (float) ($b->billed_total ?? 0);
            $collected = (float) ($b->collected_total ?? 0);
            $due = (float) ($b->due_total ?? 0);
            $rate = $billed > 0 ? round(($collected / $billed) * 100, 1) : 0.0;

            return [
                'road_id'        => $road->id,
                'road_number'    => $road->number,
                'collectors'     => $road->collectors->pluck('name')->implode(', ') ?: 'Unassigned',
                'plots'          => (int) ($plotCounts->get($road->id) ?? 0),
                'active_units'   => (int) ($u->active_units ?? 0),
                'occupied_flats' => (int) ($u->occupied_flats ?? 0),
                'bill_count'     => (int) ($b->bill_count ?? 0),
                'billed'         => $billed,
                'collected'      => $collected,
                'due'            => $due,
                'rate'           => $rate,
            ];
        });

        $summary = [
            'roads'          => $rows->count(),
            'plots'          => $rows->sum('plots'),
            'active_units'   => $rows->sum('active_units'),
            'occupied_flats' => $rows->sum('occupied_flats'),
            'billed'         => (float) $rows->sum('billed'),
            'collected'      => (float) $rows->sum('collected'),
            'due'            => (float) $rows->sum('due'),
            'rate'           => $rows->sum('billed') > 0 ? round(($rows->sum('collected') / $rows->sum('billed')) * 100, 1) : 0.0,
        ];

        $headings = ['SL', 'Road', 'Collector(s)', 'Plots', 'Active Units', 'Occupied Flats', 'Billed (৳)', 'Collected (৳)', 'Due (৳)', 'Collection %'];
        $exportRows = $rows->values()->map(fn ($r, $idx) => [
            $idx + 1,
            'Road ' . $r['road_number'],
            $r['collectors'],
            $r['plots'],
            $r['active_units'],
            $r['occupied_flats'],
            number_format($r['billed'], 2, '.', ''),
            number_format($r['collected'], 2, '.', ''),
            number_format($r['due'], 2, '.', ''),
            $r['rate'] . '%',
        ])->all();

        if ($response = $this->export($request, 'road-monthly-summary', 'Road-wise Financial Summary Report', $headings, $exportRows, $summary, ['Month' => $selectedMonth === 'all' ? 'All Months' : $selectedMonth])) {
            return $response;
        }

        return view('admin.report.roadsummary', [
            'pageTitle'       => 'Road-wise Financial Summary',
            'rows'            => $rows,
            'allRoads'        => Road::orderBy('number')->get(),
            'availableMonths' => $availableMonths,
            'selectedMonth'   => $selectedMonth,
            'summary'         => $summary,
        ]);
    }

    public function bulkSms(Request $request)
    {
        $filters = $this->dateFilters($request, 'created_at');
        $query = Bulksms::with('draftsms')
            ->whereBetween('created_at', [$filters['from'] . ' 00:00:00', $filters['to'] . ' 23:59:59']);

        foreach (['status', 'sms_type', 'sending_method'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->input($filter));
            }
        }
        if ($request->filled('mobile_no')) {
            $query->where('phone_no', 'like', '%' . trim($request->mobile_no) . '%');
        }
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(fn ($q) => $q->where('phone_no', 'like', "%$s%")->orWhere('custom_sms', 'like', "%$s%"));
        }

        $allRows = (clone $query)->latest('created_at')->get();
        $summary = [
            'total'    => $allRows->count(),
            'sent'     => $allRows->where('status', 'sent')->count(),
            'pending'  => $allRows->where('status', 'pending')->count(),
            'canceled' => $allRows->where('status', 'canceled')->count(),
        ];

        $headings = ['SL', 'Sent At', 'Phone', 'Type', 'Language', 'Message', 'Method', 'Scheduled At', 'Status'];
        $exportRows = $allRows->values()->map(fn ($s, $idx) => [
            $idx + 1,
            $s->created_at?->format('Y-m-d H:i'),
            $s->phone_no,
            ucfirst($s->sms_type),
            ucfirst($s->language),
            $s->sms_type === 'draft' ? ($s->draftsms?->message ?? '') : $s->custom_sms,
            str_replace('_', ' ', ucfirst($s->sending_method)),
            $s->schedule_time ?: '—',
            ucfirst($s->status),
        ])->all();

        if ($response = $this->export($request, 'bulk-sms-report', 'Bulk SMS Report', $headings, $exportRows, $summary, ['From' => $filters['from'], 'To' => $filters['to']])) {
            return $response;
        }

        return view('admin.report.bulksms', [
            'pageTitle' => 'Bulk SMS Report',
            'rows'      => $query->latest('created_at')->paginate(30)->withQueryString(),
            'filters'   => $filters,
            'summary'   => $summary,
        ]);
    }

    private function formatHolding(?string $holdingNo): string
    {
        return collect(explode(',', (string) $holdingNo))
            ->map(function ($holding) {
                $holding = trim($holding);
                return preg_match('/^(\d+)(\/.*)?$/', $holding, $parts)
                    ? str_pad($parts[1], 2, '0', STR_PAD_LEFT) . ($parts[2] ?? '')
                    : $holding;
            })
            ->implode(', ');
    }

    private function dateFilters(Request $request, string $field): array
    {
        $request->merge([
            'date_from' => $request->input('date_from', now()->startOfMonth()->toDateString()),
            'date_to'   => $request->input('date_to', now()->toDateString()),
        ]);
        $data = $request->validate([
            'date_from' => ['required', 'date'],
            'date_to'   => ['required', 'date', 'after_or_equal:date_from'],
        ]);
        return ['from' => $data['date_from'], 'to' => $data['date_to']];
    }

    private function export(Request $request, string $name, string $title, array $headings, array $rows, array $summary = [], array $meta = [])
    {
        $type = strtolower((string) $request->query('export'));
        if (!in_array($type, ['csv', 'xlsx', 'print', 'pdf'], true)) {
            return null;
        }

        if ($type === 'print' || $type === 'pdf') {
            return view('admin.report.print', [
                'title'       => $title,
                'headings'    => $headings,
                'rows'        => $rows,
                'summary'     => $summary,
                'meta'        => $meta,
                'generatedAt' => now()->format('d M Y, h:i A'),
            ]);
        }

        return Excel::download(
            new ReportExport($headings, $rows),
            $name . '.' . ($type === 'csv' ? 'csv' : 'xlsx'),
            $type === 'csv' ? \Maatwebsite\Excel\Excel::CSV : \Maatwebsite\Excel\Excel::XLSX
        );
    }
}
