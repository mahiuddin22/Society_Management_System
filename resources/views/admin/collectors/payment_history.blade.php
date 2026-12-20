@extends('admin.layouts.app')

@section('content')
<section class="panel active" id="panel-collector-payment-history">
    <div class="card mb-3">
        <div class="card-head">
            <div>
                <h3 class="mb-1">Collector Details</h3>
                <span class="hint">Personal information and assignments</span>
            </div>
            <a href="{{ route('admin.collectors.index') }}" class="btn btn-ghost btn-sm">Back to Collectors</a>
        </div>
        <div class="row g-3 px-3 pb-3">
            <div class="col-12 col-md-4">
                <div class="hint small mb-1">Name</div>
                <div class="fw-semibold">{{ $collector->name }}</div>
            </div>
            <div class="col-12 col-md-4">
                <div class="hint small mb-1">Role</div>
                <div class="fw-semibold">{{ ucfirst($collector->role) }}</div>
            </div>
            <div class="col-12 col-md-4">
                <div class="hint small mb-1">Email</div>
                <div class="fw-semibold">{{ $collector->email ?: 'â€”' }}</div>
            </div>
            <div class="col-12 col-md-4">
                <div class="hint small mb-1">Phone</div>
                <div class="fw-semibold">{{ $collector->phone ?: 'â€”' }}</div>
            </div>
            <div class="col-12 col-md-8">
                <div class="hint small mb-1">Assigned Roads</div>
                <div class="d-flex flex-wrap gap-2">
                    @forelse($collector->assignedRoads as $road)
                    <span class="badge neutral">Road {{ ctype_digit((string) $road->number) ? str_pad((string) $road->number, 2, '0', STR_PAD_LEFT) : $road->number }}</span>
                    @empty
                    <span class="hint">No roads are currently assigned.</span>
                    @endforelse
                </div>
            </div>
            <div class="col-12">
                <div class="hint small mb-2">Individual Holdings</div>
                @forelse($collector->assignedPlots->groupBy('road_id') as $roadPlots)
                    @php($road = $roadPlots->first()->road)
                    <div class="border rounded p-3 mb-3">
                        <div class="fw-semibold mb-2"><i class="bi bi-signpost-2" aria-hidden="true"></i> Road {{ $road?->number ?? 'Not specified' }}</div>
                        <div class="row g-2 ms-2">
                            @foreach($roadPlots->groupBy(fn ($plot) => $plot->holdingAssignmentKey()) as $units)
                                <div class="col-12 col-md-6 col-lg-4">
                                    <div class="border rounded p-2 h-100">
                                        <div class="fw-semibold">Holding {{ $units->first()->holding_no ?: 'Not specified' }}</div>
                                        <div class="mt-2">
                                            <span class="hint small"><i class="bi bi-layers" aria-hidden="true"></i> Flats</span>
                                            <div class="d-flex flex-wrap gap-1 mt-1">
                                                @forelse($units->map(fn ($unit) => $unit->flat_no ?: $unit->flat_numbers)->filter()->unique() as $flat)
                                                    <span class="badge neutral">Flat {{ $flat }}</span>
                                                @empty
                                                    <span class="hint small">No flat number specified.</span>
                                                @endforelse
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <div class="hint">No individual holdings assigned.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-head">
            <div>
                <h3 class="mb-1">12-Month Collection Performance</h3>
                <span class="hint">{{ $performanceMonths->first()['label'] }} â€“ {{ $performanceMonths->last()['label'] }} Â· Payments are credited to the month of the bill, including later payments.</span>
            </div>
        </div>

        <div class="row g-3 px-3 pb-3">
            <div class="col-12 col-md-3">
                <div class="stat-card h-100">
                    <div class="label">Total Target</div>
                    <div class="value"><span class="sym">à§³</span>{{ number_format($performanceSummary['target'], 2) }}</div>
                    <div class="delta">Across the last 12 billing months</div>
                </div>
            </div>
            <div class="col-12 col-md-3">
                <div class="stat-card gold h-100">
                    <div class="label">Collected</div>
                    <div class="value"><span class="sym">à§³</span>{{ number_format($performanceSummary['collected'], 2) }}</div>
                    <div class="delta">Payments against those monthly bills</div>
                </div>
            </div>
            <div class="col-12 col-md-3">
                <div class="stat-card due h-100">
                    <div class="label">Remaining Due</div>
                    <div class="value"><span class="sym">à§³</span>{{ number_format($performanceSummary['due'], 2) }}</div>
                    <div class="delta">Uncollected from the 12-month target</div>
                </div>
            </div>
            <div class="col-12 col-md-3">
                <div class="stat-card h-100">
                    <div class="label">Overall Performance</div>
                    <div class="value">{{ number_format($performanceSummary['rate'], 1) }}%</div>
                    <div class="progress mt-2" role="progressbar" aria-label="Overall collection performance" aria-valuenow="{{ round($performanceSummary['rate']) }}" aria-valuemin="0" aria-valuemax="100" style="height:7px;">
                        <div class="progress-bar bg-success" style="width:{{ $performanceSummary['rate'] }}%"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="table-wrap">
            <table class="ledger text-nowrap">
                <thead>
                    <tr>
                        <th>Billing Month</th>
                        <th>Target</th>
                        <th>Collected</th>
                        <th>Remaining Due</th>
                        <th>Performance</th>
                        <th>Time to Collect Full Target</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($performanceMonths as $month)
                    <tr>
                        <td>{{ $month['label'] }}</td>
                        <td>à§³{{ number_format($month['target'], 2) }}</td>
                        <td>à§³{{ number_format($month['collected'], 2) }}</td>
                        <td>à§³{{ number_format($month['due'], 2) }}</td>
                        <td>
                            @if($month['target'] > 0)
                            <div class="d-flex align-items-center gap-2">
                                <span>{{ number_format($month['performance'], 1) }}%</span>
                                <div class="progress flex-grow-1" style="height:6px; min-width:55px; max-width:90px;">
                                    <div class="progress-bar bg-success" style="width:{{ $month['performance'] }}%"></div>
                                </div>
                            </div>
                            @else
                            <span class="hint">â€”</span>
                            @endif
                        </td>
                        <td>{{ $month['completion_status'] }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-head flex-wrap gap-2">
            <div>
                <h3 class="mb-1">Payment History</h3>
                <span class="hint">{{ $payments->total() }} records Â· Total collected à§³{{ number_format((float) $totalAmount, 2) }}</span>
            </div>
            <form method="GET" action="{{ route('admin.collectors.payment-history', $collector->id) }}" class="d-flex align-items-end flex-wrap gap-2">
                <div>
                    <label for="paymentMonth" class="hint small d-block mb-1">Filter by month</label>
                    <input type="month" id="paymentMonth" name="month" value="{{ request('month') }}" class="form-control form-control-sm">
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                @if(request()->filled('month'))
                <a href="{{ route('admin.collectors.payment-history', $collector->id) }}" class="btn btn-ghost btn-sm">Clear</a>
                @endif
            </form>
        </div>
        <div class="table-wrap">
            <table class="ledger text-nowrap">
                <thead>
                    <tr>
                        <th>SL</th>
                        <th>Date</th>
                        <th>Receipt</th>
                        <th>Bill</th>
                        <th>Holding</th>
                        <th>Resident</th>
                        <th>Road</th>
                        <th>Method</th>
                        <th>Transaction</th>
                        <th>Received By</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $payment)
                    <tr>
                        <td>{{ $payments->firstItem() + $loop->index }}</td>
                        <td>{{ $payment->payment_date?->format('Y-m-d') ?? 'â€”' }}</td>
                        <td>{{ $payment->payment_number ?? 'â€”' }}</td>
                        <td>{{ $payment->bill?->bill_number ?? 'â€”' }}</td>
                        <td>{{ $payment->bill?->plotAndUnit?->holding_no ?? 'â€”' }}</td>
                        <td>{{ $payment->bill?->plotAndUnit?->name ?? 'â€”' }}</td>
                        <td>{{ $payment->bill?->plotAndUnit?->road?->number ? (ctype_digit((string) $payment->bill->plotAndUnit->road->number) ? str_pad((string) $payment->bill->plotAndUnit->road->number, 2, '0', STR_PAD_LEFT) : $payment->bill->plotAndUnit->road->number) : 'â€”' }}</td>
                        <td>{{ $payment->method ?? 'â€”' }}</td>
                        <td>{{ $payment->transaction_ref ?: 'â€”' }}</td>
                        <td>{{ $payment->collector?->name ?? 'â€”' }}</td>
                        <td>à§³{{ number_format((float) $payment->amount, 2) }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="11" class="text-center py-4">No payment records found for the collectorâ€™s assigned roads.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $payments->links('pagination::bootstrap-5') }}</div>
    </div>
</section>
@endsection
