@extends('admin.layouts.app')

@section('content')
<style>
  .col-road-pill {
    display: inline-flex;
    align-items: center;
    padding: 3px 9px;
    border-radius: 999px;
    font-size: 11.5px;
    font-weight: 600;
    background: var(--paper-100);
    border: 1px solid var(--line);
    color: var(--ink-800);
  }
</style>

<section class="panel active" id="panel-collector-payment-history">
  @php
    $indivHoldings = $collector->assignedPlots->groupBy(fn ($plot) => $plot->holdingAssignmentKey());
    $activeMonths = $performanceMonths->filter(fn ($m) => $m['target'] > 0 || $m['collected'] > 0)->values();
  @endphp

  {{-- Collector Profile & Assignments Summary --}}
  <div class="card mb-3">
    <div class="card-head flex-wrap gap-2">
      <div>
        <h3 class="mb-1">{{ $collector->name }}</h3>
        <span class="hint">
          {{ $collector->email ?: 'No email' }}
          @if($collector->phone) · {{ $collector->phone }} @endif
        </span>
      </div>
      <div class="d-flex flex-wrap gap-2">
        @if(hasPermission('collectors', 'assign'))
          <a href="{{ route('admin.collectors.assign.road', $collector->id) }}" class="btn btn-primary btn-sm">
            <i class="bi bi-signpost-2 me-1"></i>Edit Assignments
          </a>
        @endif
        <a href="{{ route('admin.collectors.index') }}" class="btn btn-outline-secondary btn-sm">Back to Collectors</a>
      </div>
    </div>

    <div class="px-3 pb-3">
      <div class="mb-3">
        <div class="hint small fw-semibold text-uppercase mb-2" style="letter-spacing:.04em;">
          Assigned Roads ({{ $collector->assignedRoads->count() }})
        </div>
        <div class="d-flex flex-wrap gap-1">
          @forelse($collector->assignedRoads as $road)
            <span class="col-road-pill">Road {{ ctype_digit((string) $road->number) ? str_pad((string) $road->number, 2, '0', STR_PAD_LEFT) : $road->number }}</span>
          @empty
            <span class="hint">No roads currently assigned.</span>
          @endforelse
        </div>
      </div>

      @if($indivHoldings->isNotEmpty())
      <div class="border-top pt-3">
        <button class="btn btn-outline-secondary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#individualHoldingsCollapse" aria-expanded="false">
          <i class="bi bi-houses me-1"></i>View Individual Holdings ({{ $indivHoldings->count() }})
        </button>
        <div class="collapse mt-3" id="individualHoldingsCollapse">
          <div class="row g-2" style="max-height: 320px; overflow-y: auto;">
            @foreach($indivHoldings as $units)
              @php($first = $units->first())
              <div class="col-12 col-md-6 col-lg-4">
                <div class="border rounded p-2 bg-light-subtle h-100">
                  <div class="fw-semibold small">Road {{ $first->road?->number ?? '—' }} · Holding {{ $first->holding_no ?: '—' }}</div>
                  <div class="hint" style="font-size:11.5px;">
                    Flats: {{ $units->map(fn ($u) => $u->flat_no ?: $u->flat_numbers)->filter()->unique()->implode(', ') ?: '—' }}
                  </div>
                </div>
              </div>
            @endforeach
          </div>
        </div>
      </div>
      @endif
    </div>
  </div>

  {{-- KPI Summary Row (matches Dashboard & Reports) --}}
  <div class="section-row row g-3 mb-3">
    <div class="col-6 col-md-3">
      <div class="stat-card h-100">
        <div class="label">Total Target</div>
        <div class="value"><span class="sym">৳</span>{{ number_format($performanceSummary['target'], 0) }}</div>
        <div class="delta">Last 12 months</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-card h-100">
        <div class="label">Collected</div>
        <div class="value"><span class="sym">৳</span>{{ number_format($performanceSummary['collected'], 0) }}</div>
        <div class="delta">Received against bills</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-card due h-100">
        <div class="label">Remaining Due</div>
        <div class="value"><span class="sym">৳</span>{{ number_format($performanceSummary['due'], 0) }}</div>
        <div class="delta">Outstanding balance</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-card gold h-100">
        <div class="label">Collection Rate</div>
        <div class="value">{{ number_format($performanceSummary['rate'], 1) }}%</div>
        <div class="progress mt-2" role="progressbar" aria-valuenow="{{ round($performanceSummary['rate']) }}" aria-valuemin="0" aria-valuemax="100" style="height:6px;">
          <div class="progress-bar bg-success" style="width:{{ $performanceSummary['rate'] }}%"></div>
        </div>
      </div>
    </div>
  </div>

  {{-- Monthly Performance Table --}}
  <div class="card mb-3">
    <div class="card-head">
      <div>
        <h3 class="mb-1">Monthly Collection Breakdown</h3>
        <span class="hint">{{ $performanceMonths->first()['label'] }} – {{ $performanceMonths->last()['label'] }} · Active billing months</span>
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
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          @forelse($activeMonths as $month)
          <tr>
            <td class="fw-medium">{{ $month['label'] }}</td>
            <td>৳{{ number_format($month['target'], 2) }}</td>
            <td class="text-success">৳{{ number_format($month['collected'], 2) }}</td>
            <td class="text-danger">৳{{ number_format($month['due'], 2) }}</td>
            <td>
              <div class="d-flex align-items-center gap-2">
                <span>{{ number_format($month['performance'], 1) }}%</span>
                <div class="progress flex-grow-1" style="height:6px; min-width:55px; max-width:90px;">
                  <div class="progress-bar bg-success" style="width:{{ $month['performance'] }}%"></div>
                </div>
              </div>
            </td>
            <td>{{ $month['completion_status'] }}</td>
          </tr>
          @empty
          <tr><td colspan="6" class="text-center py-3 hint">No billing activity in the last 12 months.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  {{-- Payment History --}}
  <div class="card">
    <div class="card-head flex-wrap gap-2">
      <div>
        <h3 class="mb-1">Payment History</h3>
        <span class="hint">{{ $payments->total() }} records · Total collected ৳{{ number_format((float) $totalAmount, 2) }}</span>
      </div>
      <div class="d-flex align-items-center flex-wrap gap-2">
        <form method="GET" action="{{ route('admin.collectors.payment-history', $collector->id) }}" class="d-flex align-items-center flex-wrap gap-2">
          <div style="min-width: 155px;">
            <select name="month" class="form-select form-select-sm">
              <option value="">All Months</option>
              @foreach($performanceMonths->reverse() as $pm)
                <option value="{{ $pm['key'] }}" @selected(request('month') === $pm['key'])>{{ $pm['label'] }}</option>
              @endforeach
            </select>
          </div>
          <button type="submit" class="btn btn-primary btn-sm">Filter</button>
          @if(request()->filled('month'))
            <a href="{{ route('admin.collectors.payment-history', $collector->id) }}" class="btn btn-ghost btn-sm">Clear</a>
          @endif
        </form>
        @include('admin.report.exports')
      </div>
    </div>

    <div class="table-wrap">
      <table class="ledger text-nowrap">
        <thead>
          <tr>
            <th>SL</th>
            <th>Date</th>
            <th>Receipt</th>
            <th>Bill</th>
            <th>Road</th>
            <th>Holding</th>
            <th>Resident</th>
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
            <td>{{ $payment->payment_date?->format('Y-m-d') ?? '—' }}</td>
            <td>{{ $payment->payment_number ?? '—' }}</td>
            <td>{{ $payment->bill?->bill_number ?? '—' }}</td>
            <td>Road {{ $payment->bill?->plotAndUnit?->road?->number ?? '—' }}</td>
            <td>{{ $payment->bill?->plotAndUnit?->holding_no ?? '—' }}</td>
            <td>{{ $payment->bill?->plotAndUnit?->name ?? '—' }}</td>
            <td>{{ $payment->method ?? '—' }}</td>
            <td>{{ $payment->transaction_ref ?: '—' }}</td>
            <td>{{ $payment->collector?->name ?? '—' }}</td>
            <td class="fw-medium">৳{{ number_format((float) $payment->amount, 2) }}</td>
          </tr>
          @empty
          <tr><td colspan="11" class="text-center py-4">No payment records found for this collector.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @if($payments->hasPages())
      <div class="pagination-footer px-3 py-2 border-top">{{ $payments->onEachSide(1)->links('pagination::bootstrap-5') }}</div>
    @endif
  </div>
</section>
@endsection
