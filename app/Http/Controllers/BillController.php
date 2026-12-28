<?php

namespace App\Http\Controllers;

use App\Jobs\SendBillSmsJob;
use App\Models\Bill;
use App\Models\PlotType;
use App\Models\PlotAndUnit;
use App\Models\Road;
use App\Services\BillingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BillController extends Controller
{
    protected BillingService $billingService;

    public function __construct(BillingService $billingService)
    {
        $this->billingService = $billingService;
    }

    public function index(Request $request)
    {
        $this->billingService->markOverdueBills();

        $query = Bill::with(['plotAndUnit.road', 'plotAndUnit.plotType', 'plotAndUnit.user', 'payments'])->latest('billing_month');

        if (Auth::user()->role !== 'admin') {
            $plotIds = PlotAndUnit::forCollector(Auth::id())->select('id');
            $query->whereHas('plotAndUnit', fn ($q) => $q->whereIn('id', $plotIds));
        }

        // 1. Billing Month Filter (Year + Month: e.g. '2026-09')
        if ($request->filled('month')) {
            $query->where('billing_month', $request->month);
        }

        // 2. Payment Status Filter (Unpaid, Partial, Paid)
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // 3. Road Number Filter
        if ($request->filled('road_number')) {
            $roadNum = trim($request->road_number);
            $query->whereHas('plotAndUnit.road', function ($q) use ($roadNum) {
                $q->where('number', $roadNum);
            });
        }

        // 4. Plot Type Filter
        if ($request->filled('plot_type_id')) {
            $query->whereHas('plotAndUnit', function ($q) use ($request) {
                $q->where('plot_type_id', $request->plot_type_id);
            });
        }

        // 5. Keyword Search: Bill #, Holding No, Contact Name, Phone
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('bill_number', 'like', "%{$search}%")
                    ->orWhereHas('plotAndUnit', function ($pq) use ($search) {
                        $pq->where('holding_no', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        $bills = $query->paginate(15)->withQueryString();

        // High-level ledger metrics (Filtered Month or Default Current Month 'YYYY-MM')
        $currentMonth = $request->get('month', now()->format('Y-m'));

        $statsQuery = Bill::where('billing_month', $currentMonth);

        if (Auth::user()->role !== 'admin') {
            $statsQuery->whereHas('plotAndUnit', fn ($q) => $q->whereIn('id', $plotIds));
        }

        // Road filter metrics-e o apply korte chaile:
        if ($request->filled('road_number')) {
            $roadNum = trim($request->road_number);
            $statsQuery->whereHas('plotAndUnit.road', function ($q) use ($roadNum) {
                $q->where('number', $roadNum);
            });
        }

        $stats = [
            'total_billed' => (float)$statsQuery->sum('net_amount'),
            'total_paid'   => (float)$statsQuery->sum('paid_amount'),
            'unpaid_count' => (clone $statsQuery)->whereIn('status', ['Unpaid', 'Partial', 'Overdue'])->count(),
        ];

        $roads = Road::when(Auth::user()->role !== 'admin', fn ($q) => $q->whereIn('id', PlotAndUnit::forCollector(Auth::id())->select('road_id')))
            ->orderBy('number')->get();
        $plotTypes = PlotType::where('status', 'Active')->get();

        $missingFlatUnitsCount = PlotAndUnit::with('plotType')
            ->where('status', 'Active')
            ->when(Auth::user()->role !== 'admin', fn ($q) => $q->forCollector(Auth::id()))
            ->whereHas('plotType', fn ($q) => $q->whereNotIn('slug', ['empty-plot', 'under-construction']))
            ->get()
            ->filter(fn ($u) => $u->hasMissingFlatNumbers())
            ->count();

        $overdueQuery = Bill::where('status', 'Overdue')
            ->when(Auth::user()->role !== 'admin', fn ($q) => $q->whereHas('plotAndUnit', fn ($pq) => $pq->whereIn('id', $plotIds)));
        $overdueBillsCount = (clone $overdueQuery)->count();
        $overdueAmount = (float) (clone $overdueQuery)->selectRaw('COALESCE(SUM(net_amount - paid_amount), 0) as total')->value('total');

        return view('admin.bills.index', compact(
            'bills', 'stats', 'currentMonth', 'roads', 'plotTypes',
            'missingFlatUnitsCount', 'overdueBillsCount', 'overdueAmount'
        ));
    }

    public function generate(Request $request)
    {
        $validated = $request->validate([
            'billing_month' => ['required', 'date_format:Y-m'],
            'due_date'      => ['nullable', 'date'],
        ]);

        $dueDate = $validated['due_date'] ?? Carbon::createFromFormat('Y-m', $validated['billing_month'])->day(20)->toDateString();

        $result = $this->billingService->generateMonthlyBills(
            $validated['billing_month'],
            $dueDate
        );
        $this->billingService->markOverdueBills();

        $missingFlatUnitsCount = PlotAndUnit::with('plotType')
            ->where('status', 'Active')
            ->whereHas('plotType', fn ($q) => $q->whereNotIn('slug', ['empty-plot', 'under-construction']))
            ->get()
            ->filter(fn ($u) => $u->hasMissingFlatNumbers())
            ->count();

        $msg = $result['generated'] > 0
            ? "Billing Generation: {$result['generated']} newly generated."
            : 'All bills for this month are already generated.';
        if ($missingFlatUnitsCount > 0) {
            $msg .= " Note: {$missingFlatUnitsCount} active unit(s) still have missing flat numbers.";
        }

        return redirect()->route('admin.bills.index', ['month' => $validated['billing_month']])
            ->with('success', $msg);
    }

    public function sendMessage()
    {
        abort_unless(Auth::user()->role === 'admin', 403);

        $query = Bill::with(['plotAndUnit'])->where('status', '!=', 'Paid')->latest('billing_month')->get();
        foreach ($query as $bill) {
            $unit = $bill->plotAndUnit;
            if (!$unit || !trim((string) $unit->phone)) {
                continue;
            }
            $phone   = $unit->phone;
            $name    = $unit->name;
            $total   = $bill->due_balance;
            $month   = Carbon::parse($bill->billing_month)->format('M Y');
            $holding = $unit->holding_no;
            $flat    = $unit->flat_no ?? '';
            $message = "Dear {$name}, your {$month} bill for Holding {$holding}, Flat {$flat} is Tk {$total}. Kindly settle the payment at your earliest convenience. Thank you.";

            SendBillSmsJob::dispatch($phone, $name, $total, $month, $holding, $flat, $message);
        }
        return redirect()->back()->with('success', 'Messages are being processed and will be delivered shortly.');
    }

    public function pay(Request $request, Bill $bill)
    {
        if (Auth::user()->role !== 'admin' && ! PlotAndUnit::forCollector(Auth::id())->whereKey($bill->plot_and_unit_id)->exists()) {
            abort(403);
        }

        $due = $bill->due_balance;

        $validated = $request->validate([
            'amount'          => ['required', 'numeric', 'min:1', 'max:' . $due],
            'payment_date'    => ['required', 'date'],
            'method'          => ['required', 'in:Cash,bKash,Nagad,Bank Transfer,Cheque'],
            'transaction_ref' => ['nullable', 'string', 'max:100'],
            'notes'           => ['nullable', 'string'],
        ]);

        $this->billingService->recordPayment($bill, $validated, Auth::id());

        return back()->with('success', 'Payment recorded successfully.');
    }
}
