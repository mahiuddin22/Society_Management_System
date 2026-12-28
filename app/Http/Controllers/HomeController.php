<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\Bulksms;
use App\Models\Payment;
use App\Models\Plot;
use App\Models\PlotAndUnit;
use App\Models\Road;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\File;

class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index(Request $request)
    {
        $today = now()->toDateString();
        $monthStart = now()->startOfMonth();
        $monthKey = $monthStart->format('Y-m');
        $isCollector = auth()->user()?->role === 'collector';
        $assignedPlotIds = $isCollector ? PlotAndUnit::forCollector(auth()->id())->pluck('id') : collect();

        $billQuery = Bill::query();
        $paymentQuery = Payment::query();
        $plotQuery = PlotAndUnit::query();
        if ($isCollector) {
            $billQuery->whereHas('plotAndUnit', fn ($query) => $query->whereIn('id', $assignedPlotIds));
            $paymentQuery->whereHas('bill.plotAndUnit', fn ($query) => $query->whereIn('id', $assignedPlotIds));
            $plotQuery->whereIn('id', $assignedPlotIds);
        }

        $stats = [
            'today_collected' => (float) (clone $paymentQuery)->whereDate('payment_date', $today)->sum('amount'),
            'month_collected' => (float) (clone $paymentQuery)->whereBetween('payment_date', [$monthStart->toDateString(), now()->toDateString()])->sum('amount'),
            'outstanding' => (float) (clone $billQuery)->whereColumn('net_amount', '>', 'paid_amount')
                ->selectRaw('COALESCE(SUM(net_amount - paid_amount), 0) as total')->value('total'),
            'active_plots' => (clone $plotQuery)->where('status', 'Active')->count(),
            'unpaid_bills' => (clone $billQuery)->whereIn('status', ['Unpaid', 'Partial', 'Overdue'])->count(),
        ];

        $totalFlats = 0;
        if (auth()->user()?->role === 'admin') {
            $totalFlats = PlotAndUnit::query()->pluck('flat_numbers')->sum(function ($flatNumbers) {
                if (! filled($flatNumbers)) {
                    return 0;
                }

                return collect(explode(',', $flatNumbers))->filter(fn ($flat) => trim($flat) !== '')->count();
            });
        }

        $months = collect(range(5, 0))->map(function ($offset) {
            $date = now()->startOfMonth()->subMonths($offset);
            return ['key' => $date->format('Y-m'), 'label' => $date->format('M')];
        });
        $monthKeys = $months->pluck('key');
        $billedByMonth = (clone $billQuery)->whereIn('billing_month', $monthKeys)
            ->select('billing_month', DB::raw('SUM(net_amount) as total'))
            ->groupBy('billing_month')->pluck('total', 'billing_month');
        $firstMonth = now()->startOfMonth()->subMonths(5);
        $paymentsByMonth = (clone $paymentQuery)->whereBetween('payment_date', [$firstMonth->toDateString(), now()->toDateString()])
            ->get(['payment_date', 'amount'])
            ->groupBy(fn ($payment) => $payment->payment_date->format('Y-m'))
            ->map(fn ($payments) => (float) $payments->sum('amount'));
        $chartMonths = $months->map(fn ($month) => [
            'label' => $month['label'],
            'billed' => (float) ($billedByMonth[$month['key']] ?? 0),
            'collected' => (float) ($paymentsByMonth[$month['key']] ?? 0),
        ]);

        $monthBillStats = (clone $billQuery)->where('billing_month', $monthKey)
            ->selectRaw('COUNT(*) as count, COALESCE(SUM(net_amount), 0) as billed, COALESCE(SUM(paid_amount), 0) as collected')
            ->first();
        $monthBillCount = (int) $monthBillStats->count;
        $monthBilled = (float) $monthBillStats->billed;
        $monthPaid = (float) $monthBillStats->collected;
        $monthDue = max(0, $monthBilled - $monthPaid);

        $collectorSummary = null;
        if ($isCollector) {
            $collectorSummary = [
                'monthly_target' => $monthBilled,
                'monthly_collected' => $stats['month_collected'],
                'monthly_due' => $monthDue,
                'lifetime_collected' => (float) (clone $paymentQuery)->sum('amount'),
                'lifetime_due' => $stats['outstanding'],
            ];
        }

        $dashboardSummary = null;
        $dashboardPeriod = null;
        if (auth()->user()?->role === 'admin') {
            $period = $request->query('summary_period', 'month');
            $dashboardPeriod = in_array($period, ['week', 'month', 'year', 'total'], true) ? $period : 'month';
            $dashboardBillQuery = Bill::query();

            if ($dashboardPeriod !== 'total') {
                $start = match ($dashboardPeriod) {
                    'week' => now()->startOfWeek(),
                    'year' => now()->startOfYear(),
                    default => now()->startOfMonth(),
                };
                $dashboardBillQuery->whereBetween('created_at', [$start, now()]);
            }

            $summary = $dashboardBillQuery->selectRaw(
                'COALESCE(SUM(net_amount), 0) as total_amount, '
                .'COALESCE(SUM(CASE WHEN net_amount > paid_amount THEN net_amount - paid_amount ELSE 0 END), 0) as due_amount, '
                .'COALESCE(SUM(paid_amount), 0) as paid_amount'
            )->first();

            $dashboardSummary = [
                'total' => (float) $summary->total_amount,
                'due' => (float) $summary->due_amount,
                'paid' => (float) $summary->paid_amount,
            ];
        }

        $adminOverview = null;
        if (auth()->user()?->role === 'admin') {
            $overdueStats = Bill::where('status', 'Overdue')
                ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(net_amount - paid_amount), 0) as total')
                ->first();

            $methodBreakdown = Payment::whereBetween('payment_date', [$monthStart->toDateString(), now()->toDateString()])
                ->select('method', DB::raw('COALESCE(SUM(amount), 0) as total'))
                ->groupBy('method')
                ->pluck('total', 'method');

            $missingFlatNosCount = PlotAndUnit::with('plotType')
                ->where('status', 'Active')
                ->whereHas('plotType', fn ($q) => $q->whereNotIn('slug', ['empty-plot', 'under-construction']))
                ->get()
                ->filter(fn ($u) => $u->hasMissingFlatNumbers())
                ->count();

            $topDueRoads = DB::table('bills')
                ->join('plot_and_units', 'plot_and_units.id', '=', 'bills.plot_and_unit_id')
                ->join('roads', 'roads.id', '=', 'plot_and_units.road_id')
                ->whereColumn('bills.net_amount', '>', 'bills.paid_amount')
                ->select('roads.id', 'roads.number', DB::raw('COUNT(bills.id) as bill_count'), DB::raw('COALESCE(SUM(bills.net_amount - bills.paid_amount), 0) as due_total'))
                ->groupBy('roads.id', 'roads.number')
                ->orderByDesc('due_total')
                ->limit(5)
                ->get();

            $collectorRows = User::where('role', 'collector')->orderBy('name')->get()->map(function ($collector) use ($monthKey, $monthStart) {
                $cPlotIds = PlotAndUnit::forCollector($collector->id)->pluck('id');
                $target = $cPlotIds->isEmpty() ? 0.0 : (float) Bill::whereIn('plot_and_unit_id', $cPlotIds)
                    ->where('billing_month', $monthKey)
                    ->sum('net_amount');
                $collected = $cPlotIds->isEmpty() ? 0.0 : (float) Payment::whereHas('bill', fn ($q) => $q->whereIn('plot_and_unit_id', $cPlotIds))
                    ->whereBetween('payment_date', [$monthStart->toDateString(), now()->toDateString()])
                    ->sum('amount');

                return [
                    'id' => $collector->id,
                    'name' => $collector->name,
                    'target' => $target,
                    'collected' => $collected,
                    'due' => max(0.0, $target - $collected),
                    'rate' => $target > 0 ? min(100, round(($collected / $target) * 100)) : 0,
                ];
            });

            $totalMonthlyPotential = max(1.0, (float) PlotAndUnit::where('status', 'Active')->sum('total_amount'));

            $revenueByType = DB::table('plot_and_units')
                ->join('plot_types', 'plot_types.id', '=', 'plot_and_units.plot_type_id')
                ->where('plot_and_units.status', 'Active')
                ->select('plot_types.name', DB::raw('COUNT(*) as units'), DB::raw('COALESCE(SUM(plot_and_units.total_amount), 0) as rev'))
                ->groupBy('plot_types.name')
                ->orderByDesc('rev')
                ->get()
                ->map(fn ($r) => [
                    'name' => $r->name,
                    'units' => (int) $r->units,
                    'rev' => (float) $r->rev,
                    'pct' => round(((float) $r->rev / $totalMonthlyPotential) * 100, 1),
                ]);

            $collectionModeShare = DB::table('plot_and_units')
                ->where('status', 'Active')
                ->select('collection_type', DB::raw('COUNT(*) as units'), DB::raw('COALESCE(SUM(total_amount), 0) as rev'))
                ->groupBy('collection_type')
                ->get()
                ->mapWithKeys(fn ($r) => [
                    ($r->collection_type ?: 'Individual') => [
                        'units' => (int) $r->units,
                        'rev' => (float) $r->rev,
                        'pct' => round(((float) $r->rev / $totalMonthlyPotential) * 100, 1),
                    ],
                ]);

            $roadStats = DB::table('bills')
                ->join('plot_and_units', 'plot_and_units.id', '=', 'bills.plot_and_unit_id')
                ->where('bills.billing_month', $monthKey)
                ->select(
                    'plot_and_units.road_id',
                    DB::raw('COALESCE(SUM(bills.net_amount), 0) as billed'),
                    DB::raw('COALESCE(SUM(bills.paid_amount), 0) as paid'),
                    DB::raw('COALESCE(SUM(CASE WHEN bills.net_amount > bills.paid_amount THEN bills.net_amount - bills.paid_amount ELSE 0 END), 0) as due')
                )
                ->groupBy('plot_and_units.road_id')
                ->get()
                ->keyBy('road_id');

            $directCollectorRoadIds = DB::table('collector_road')->pluck('road_id')->flip();
            $roadPulse = Road::orderBy('number')->get(['id', 'number'])->map(function ($road) use ($roadStats, $directCollectorRoadIds) {
                $st = $roadStats->get($road->id);
                $billed = (float) ($st->billed ?? 0);
                $paid = (float) ($st->paid ?? 0);
                $due = (float) ($st->due ?? 0);
                $pct = $billed > 0 ? min(100, round(($paid / $billed) * 100)) : ($due <= 0 ? 100 : 0);

                return [
                    'id' => $road->id,
                    'number' => $road->number,
                    'billed' => $billed,
                    'paid' => $paid,
                    'due' => $due,
                    'pct' => $pct,
                    'has_road_collector' => $directCollectorRoadIds->has($road->id),
                ];
            });

            $invalidPhoneQuery = PlotAndUnit::where('status', 'Active')->where(function ($q) {
                $q->whereNull('phone')->orWhere('phone', '')->orWhere('phone', 'N/A');
                if (DB::getDriverName() === 'mysql') {
                    $q->orWhereRaw("phone NOT REGEXP '^01[3-9][0-9]{8}$'");
                }
            });
            $invalidPhoneCount = $invalidPhoneQuery->count();
            $customRateCount = PlotAndUnit::where('status', 'Active')->where('is_custom_rate', true)->count();

            $topDueBuildings = DB::table('bills')
                ->join('plot_and_units', 'plot_and_units.id', '=', 'bills.plot_and_unit_id')
                ->join('plots', 'plots.id', '=', 'plot_and_units.plot_id')
                ->join('roads', 'roads.id', '=', 'plots.road_id')
                ->whereColumn('bills.net_amount', '>', 'bills.paid_amount')
                ->select(
                    'plots.id as plot_id',
                    'roads.number as road',
                    'plots.holding_no',
                    'plots.building_name',
                    DB::raw('MAX(plot_and_units.phone) as phone'),
                    DB::raw('COALESCE(SUM(bills.net_amount - bills.paid_amount), 0) as due_total')
                )
                ->groupBy('plots.id', 'roads.number', 'plots.holding_no', 'plots.building_name')
                ->orderByDesc('due_total')
                ->limit(5)
                ->get();

            $chronicUnits = DB::table('bills')
                ->whereColumn('net_amount', '>', 'paid_amount')
                ->select('plot_and_unit_id', DB::raw('COUNT(*) as unpaid_months'), DB::raw('COALESCE(SUM(net_amount - paid_amount), 0) as total_due'))
                ->groupBy('plot_and_unit_id')
                ->get();
            $chronicCount = $chronicUnits->where('unpaid_months', '>=', 2)->count();
            $chronicAmount = (float) $chronicUnits->where('unpaid_months', '>=', 2)->sum('total_due');

            $last7DaysTotal = (float) Payment::whereBetween('payment_date', [now()->subDays(6)->toDateString(), now()->toDateString()])->sum('amount');
            $remainingDays = max(1, now()->daysInMonth - now()->day + 1);

            $adminOverview = [
                'total_roads' => Road::count(),
                'total_plots' => Plot::count(),
                'active_units' => PlotAndUnit::where('status', 'Active')->count(),
                'hold_plots' => Plot::where('status', 'Hold')->count(),
                'overdue_count' => (int) ($overdueStats->cnt ?? 0),
                'overdue_amount' => (float) ($overdueStats->total ?? 0),
                'missing_flat_plots' => Plot::whereRaw('total_flat > COALESCE((SELECT SUM(occupied_flat) FROM plot_and_units WHERE plot_and_units.plot_id = plots.id), 0)')->count(),
                'missing_flat_nos_units' => $missingFlatNosCount,
                'invalid_phone_count' => $invalidPhoneCount,
                'custom_rate_count' => $customRateCount,
                'chronic_count' => $chronicCount,
                'chronic_amount' => $chronicAmount,
                'daily_avg_7d' => round($last7DaysTotal / 7, 0),
                'required_daily' => round($monthDue / $remainingDays, 0),
                'remaining_days' => $remainingDays,
                'sms_sent_month' => Bulksms::where('status', 'sent')->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count(),
                'sms_pending' => Bulksms::where('status', 'pending')->count(),
                'methods' => [
                    'Cash' => (float) ($methodBreakdown['Cash'] ?? 0),
                    'bKash' => (float) ($methodBreakdown['bKash'] ?? 0),
                    'Nagad' => (float) ($methodBreakdown['Nagad'] ?? 0),
                    'Other' => (float) (($methodBreakdown['Bank Transfer'] ?? 0) + ($methodBreakdown['Cheque'] ?? 0)),
                ],
                'revenue_by_type' => $revenueByType,
                'mode_share' => $collectionModeShare,
                'road_pulse' => $roadPulse,
                'top_due_roads' => $topDueRoads,
                'top_due_buildings' => $topDueBuildings,
                'collectors' => $collectorRows,
            ];
        }

        $recentBills = (clone $billQuery)->with('plotAndUnit.road')->latest()->take(5)->get();
        $recentCollections = (clone $paymentQuery)->with(['bill.plotAndUnit', 'collector'])
            ->orderByDesc('payment_date')->orderByDesc('id')->take(5)->get();
        $recentPlots = (clone $plotQuery)->with(['road', 'plotType'])->where('status', 'Active')->latest()->take(5)->get();

        return view('admin.dashboard', compact(
            'stats', 'chartMonths', 'monthBilled', 'monthPaid', 'monthDue', 'monthBillCount',
            'recentBills', 'recentCollections', 'recentPlots', 'dashboardSummary', 'dashboardPeriod',
            'collectorSummary', 'isCollector', 'totalFlats', 'adminOverview'
        ));
    }

    public function notifications()
    {
        $latestItems = $this->buildNotificationItems(10);
        $latestKeys = $latestItems->pluck('id');
        $readKeys = DB::table('dashboard_notification_reads')
            ->where('user_id', auth()->id())
            ->whereIn('notification_key', $latestKeys)
            ->pluck('notification_key')
            ->all();

        $notifications = $latestItems->map(function ($item) use ($readKeys) {
            $item['unseen'] = ! in_array($item['id'], $readKeys, true);
            return $item;
        });

        return response()->json([
            'notifications' => $notifications,
            'unseen_count' => $notifications->where('unseen', true)->count(),
        ]);
    }

    public function allNotifications(Request $request)
    {
        $items = $this->buildNotificationItems();
        $viewedAt = now();

        foreach ($items->chunk(500) as $chunk) {
            DB::table('dashboard_notification_reads')->insertOrIgnore(
                $chunk->map(fn ($item) => [
                    'user_id' => auth()->id(),
                    'notification_key' => $item['id'],
                    'viewed_at' => $viewedAt,
                ])->all()
            );
        }

        $notifications = $items->map(function ($item) {
            $item['unseen'] = false;
            return $item;
        });
        $perPage = 20;
        $page = LengthAwarePaginator::resolveCurrentPage();
        $paginatedNotifications = new LengthAwarePaginator(
            $notifications->forPage($page, $perPage)->values(),
            $notifications->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('admin.notifications.index', ['notifications' => $paginatedNotifications]);
    }

    private function buildNotificationItems(?int $limit = null)
    {
        $items = collect();
        $role = auth()->user()?->role;
        $isCollector = $role === 'collector';
        $isMember = $role === 'member';
        $assignedPlotIds = $isCollector ? PlotAndUnit::forCollector(auth()->id())->pluck('id') : collect();
        $memberPlotIds = $isMember
            ? PlotAndUnit::where('unique_id', auth()->user()->uid)->pluck('id')
            : collect();

        $billMonths = Bill::query()
            ->when($isCollector, fn ($query) => $query->whereHas('plotAndUnit', fn ($plotQuery) => $plotQuery->whereIn('id', $assignedPlotIds)))
            ->when($isMember, fn ($query) => $query->whereHas('plotAndUnit', fn ($plotQuery) => $plotQuery->whereIn('id', $memberPlotIds)))
            ->whereNotNull('billing_month')
            ->select('billing_month')
            ->selectRaw('MAX(created_at) as latest_created_at')
            ->selectRaw('COUNT(*) as bill_count, COALESCE(SUM(net_amount - paid_amount), 0) as remaining_due')
            ->groupBy('billing_month')
            ->orderByDesc('latest_created_at')
            ->when($limit !== null, fn ($query) => $query->take($limit))
            ->get();

        foreach ($billMonths as $billMonth) {
            $monthLabel = Carbon::hasFormat($billMonth->billing_month, 'Y-m')
                ? Carbon::createFromFormat('Y-m', $billMonth->billing_month)->format('F Y')
                : $billMonth->billing_month;
            $items->push([
                'id' => 'bill_month-' . $billMonth->billing_month,
                'record_id' => $billMonth->billing_month,
                'type' => 'bill_month',
                'title' => $isMember ? 'A bill for ' . $monthLabel . ' is available.' : 'New bill generated for the month of ' . $monthLabel . '.',
                'details' => $isMember
                    ? number_format((int) $billMonth->bill_count) . ' bill(s) · Remaining due ৳' . number_format((float) $billMonth->remaining_due, 2)
                    : '',
                'time' => Carbon::parse($billMonth->latest_created_at)->diffForHumans(),
                'timestamp' => Carbon::parse($billMonth->latest_created_at)->timestamp,
                'url' => $isMember ? route('member.mypayment') : route('admin.bills.index'),
            ]);
        }

        $payments = Payment::with('bill.plotAndUnit')
            ->when($isCollector, fn ($query) => $query->whereHas('bill.plotAndUnit', fn ($plotQuery) => $plotQuery->whereIn('id', $assignedPlotIds)))
            ->when($isMember, fn ($query) => $query->whereHas('bill.plotAndUnit', fn ($plotQuery) => $plotQuery->whereIn('id', $memberPlotIds)))
            ->latest()->when($limit !== null, fn ($query) => $query->take($limit))->get();
        foreach ($payments as $payment) {
            $items->push([
                'id' => 'collection-' . $payment->id,
                'record_id' => $payment->id,
                'type' => 'collection',
                'title' => $isMember ? 'Your payment was recorded.' : 'New collection received',
                'details' => '৳' . number_format((float) $payment->amount, 2) . ($isMember
                    ? ' · Bill ' . ($payment->bill->bill_number ?? '')
                    : ' · ' . ($payment->bill->plotAndUnit->name ?? 'Resident') . ' · ' . ($payment->bill->plotAndUnit->phone ?? 'No phone')),
                'time' => $payment->created_at?->diffForHumans() ?? '',
                'timestamp' => $payment->created_at?->timestamp ?? 0,
                'url' => $isMember ? route('member.paymentreport') : route('admin.payments.index'),
            ]);
        }

        if (! $isMember) {
            $bulkPlotBatches = PlotAndUnit::whereNotNull('import_batch_id')
                ->when($isCollector, fn ($query) => $query->whereIn('id', $assignedPlotIds))
                ->select('import_batch_id')
                ->selectRaw('MAX(created_at) as latest_created_at, COUNT(*) as plot_count')
                ->groupBy('import_batch_id')
                ->orderByDesc('latest_created_at')
                ->when($limit !== null, fn ($query) => $query->take($limit))
                ->get();

            foreach ($bulkPlotBatches as $batch) {
                $batchTime = Carbon::parse($batch->latest_created_at);
                $items->push([
                    'id' => 'bulk_plot-' . $batch->import_batch_id,
                    'record_id' => $batch->import_batch_id,
                    'type' => 'bulk_plot',
                    'title' => 'New Plots Uploaded',
                    'details' => number_format($batch->plot_count) . ' plot / unit records',
                    'time' => $batchTime->diffForHumans(),
                    'timestamp' => $batchTime->timestamp,
                    'url' => route('admin.plot-and-units.index'),
                ]);
            }

            $newPlots = PlotAndUnit::whereNull('import_batch_id')
                ->when($isCollector, fn ($query) => $query->whereIn('id', $assignedPlotIds))
                ->latest()->when($limit !== null, fn ($query) => $query->take($limit))->get();
            foreach ($newPlots as $plot) {
                $items->push([
                    'id' => 'plot-' . $plot->id,
                    'record_id' => $plot->id,
                    'type' => 'plot',
                    'title' => 'New plot / unit added',
                    'details' => $plot->name . ' · ' . ($plot->phone ?? 'No phone') . ' · Holding ' . $plot->holding_no,
                    'time' => $plot->created_at?->diffForHumans() ?? '',
                    'timestamp' => $plot->created_at?->timestamp ?? 0,
                    'url' => route('admin.plot-and-units.show', $plot->id),
                ]);
            }
        }

        $sortedItems = $items->sortByDesc('timestamp')->values();
        return $limit === null ? $sortedItems : $sortedItems->take($limit)->values();
    }

    public function markNotificationRead(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', 'in:bill_month,collection,plot,bulk_plot'],
        ]);
        $data += $request->validate([
            'id' => $data['type'] === 'bill_month'
                ? ['required', 'date_format:Y-m']
                : ($data['type'] === 'bulk_plot'
                    ? ['required', 'uuid']
                    : ['required', 'integer', 'min:1']),
        ]);

        $isCollector = auth()->user()?->role === 'collector';
        $isMember = auth()->user()?->role === 'member';
        $assignedPlotIds = $isCollector ? PlotAndUnit::forCollector(auth()->id())->pluck('id') : collect();
        $memberPlotIds = $isMember
            ? PlotAndUnit::where('unique_id', auth()->user()->uid)->pluck('id')
            : collect();
        $exists = match ($data['type']) {
            'bill_month' => Bill::where('billing_month', $data['id'])
                ->when($isCollector, fn ($query) => $query->whereHas('plotAndUnit', fn ($plotQuery) => $plotQuery->whereIn('id', $assignedPlotIds)))
                ->when($isMember, fn ($query) => $query->whereHas('plotAndUnit', fn ($plotQuery) => $plotQuery->whereIn('id', $memberPlotIds)))
                ->exists(),
            'collection' => Payment::whereKey($data['id'])
                ->when($isCollector, fn ($query) => $query->whereHas('bill.plotAndUnit', fn ($plotQuery) => $plotQuery->whereIn('id', $assignedPlotIds)))
                ->when($isMember, fn ($query) => $query->whereHas('bill.plotAndUnit', fn ($plotQuery) => $plotQuery->whereIn('id', $memberPlotIds)))
                ->exists(),
            'plot' => PlotAndUnit::whereKey($data['id'])
                ->when($isCollector, fn ($query) => $query->whereIn('id', $assignedPlotIds))
                ->when($isMember, fn ($query) => $query->whereRaw('1 = 0'))
                ->exists(),
            'bulk_plot' => PlotAndUnit::where('import_batch_id', $data['id'])
                ->when($isCollector, fn ($query) => $query->whereIn('id', $assignedPlotIds))
                ->when($isMember, fn ($query) => $query->whereRaw('1 = 0'))
                ->exists(),
        };

        if (! $exists) {
            return response()->json(['message' => 'Notification not found.'], 404);
        }

        DB::table('dashboard_notification_reads')->insertOrIgnore([
            'user_id' => auth()->id(),
            'notification_key' => $data['type'] . '-' . $data['id'],
            'viewed_at' => now(),
        ]);

        return response()->json(['success' => true]);
    }

    public function profile()
    {
        $user = auth()->user();
        $pageTitle = 'My Profile';
        $plots = $user->role === 'member'
            ? PlotAndUnit::with(['road', 'plotType'])
                ->where(function ($q) use ($user) {
                    $q->where('user_id', $user->id);
                    if (filled($user->uid)) {
                        $q->orWhere('unique_id', $user->uid);
                    }
                })
                ->orderBy('holding_no')
                ->get()
            : collect();

        return view('admin.profile.profile', compact('user', 'plots', 'pageTitle'));
    }

    public function updateProfile(Request $request)
    {
        $user = auth()->user();
        $data = $request->validate([
            'name'          => ['required', 'string', 'max:255'],
            'email'         => [$user->role === 'member' ? 'nullable' : 'required', 'email', 'unique:users,email,' . $user->id],
            'phone'         => ['required', 'string', 'max:255'],
            'profile_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($request->hasFile('profile_image')) {
            $directory = public_path('uploads/users');
            File::ensureDirectoryExists($directory);

            if ($user->profile_image && str_starts_with($user->profile_image, 'uploads/users/') && is_file(public_path($user->profile_image))) {
                @unlink(public_path($user->profile_image));
            }

            $extension = $request->file('profile_image')->extension();
            $filename = $user->id . '.' . $extension;
            $request->file('profile_image')->move($directory, $filename);
            $data['profile_image'] = 'uploads/users/' . $filename;
        }

        $user->update($data);
        return redirect()->route('admin.profile', ['tab' => 'edit'])->with('success', 'Profile updated successfully.');
    }

    public function updatePassword(Request $request)
    {
        $user = auth()->user();
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'new_password' => [
                'required',
                'string',
                'min:6',
                'regex:/^(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9\s]).*$/',
            ],
            'confirm_password' => ['required', 'same:new_password'],
        ], [
            'new_password.regex' => 'The new password must include an uppercase letter, a number, and a special character.',
        ]);

        $user->update(['password' => bcrypt($data['new_password'])]);
        return redirect()->route('admin.profile', ['tab' => 'password'])->with('success', 'Password updated successfully.');
    }
    
}
