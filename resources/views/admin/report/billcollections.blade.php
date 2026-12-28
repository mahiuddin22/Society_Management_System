@extends('admin.layouts.app')
@section('content')
<section class="panel active" id="panel-report">
  <div class="d-flex justify-content-end mb-3">
    @include('admin.report.exports')
  </div>

  <div class="section-row row g-3 mb-3">
    <div class="col-6 col-md-3">
      <div class="stat-card h-100">
        <div class="label">Total Collected</div>
        <div class="value"><span class="sym">৳</span>{{ number_format($summary['total'], 0) }}</div>
        <div class="delta">{{ number_format($summary['count']) }} payment receipts</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-card h-100">
        <div class="label">Cash</div>
        <div class="value"><span class="sym">৳</span>{{ number_format($summary['cash'], 0) }}</div>
        <div class="delta">In-person cash</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-card h-100">
        <div class="label">bKash</div>
        <div class="value"><span class="sym">৳</span>{{ number_format($summary['bkash'], 0) }}</div>
        <div class="delta">Mobile payments</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-card h-100">
        <div class="label">Nagad / Bank / Cheque</div>
        <div class="value"><span class="sym">৳</span>{{ number_format($summary['other'], 0) }}</div>
        <div class="delta">Other payment channels</div>
      </div>
    </div>
  </div>

  @include('admin.report.filters')

  @if($collectorBreakdown->isNotEmpty())
  <div class="card mb-3">
    <div class="card-head">
      <h3>Collector Reconciliation Summary</h3>
      <span class="hint">{{ $filters['from'] }} to {{ $filters['to'] }}</span>
    </div>
    <div class="table-wrap">
      <table class="ledger text-nowrap">
        <thead>
          <tr><th>Collector</th><th>Receipts</th><th>Cash</th><th>bKash</th><th>Nagad / Bank / Other</th><th>Total Collected</th></tr>
        </thead>
        <tbody>
          @foreach($collectorBreakdown as $cb)
          <tr>
            <td class="fw-medium">{{ $cb['name'] }}</td>
            <td>{{ number_format($cb['count']) }}</td>
            <td>৳{{ number_format($cb['cash'], 2) }}</td>
            <td>৳{{ number_format($cb['bkash'], 2) }}</td>
            <td>৳{{ number_format($cb['other'], 2) }}</td>
            <td class="fw-bold">৳{{ number_format($cb['total'], 2) }}</td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
  @endif

  <div class="card">
    <div class="card-head">
      <h3>Bill Collections</h3>
      <span class="hint">{{ $rows->count() }} of {{ $rows->total() }} payments shown · Total collected: ৳{{ number_format($total, 2) }}</span>
    </div>
    <div class="table-wrap">
      <table class="ledger text-nowrap">
        <thead><tr><th>SL</th><th>Date</th><th>Receipt</th><th>Road</th><th>Holding</th><th>Resident</th><th>Method</th><th>Transaction</th><th>Collector</th><th>Amount</th></tr></thead>
        <tbody>
          @forelse($rows as $row)
          <tr>
            <td>{{ $rows->firstItem() + $loop->index }}</td>
            <td>{{ $row->payment_date?->format('Y-m-d') }}</td>
            <td>{{ $row->payment_number }}</td>
            <td>Road {{ $row->bill?->plotAndUnit?->road?->number }}</td>
            <td>{{ $row->bill?->plotAndUnit?->holding_no }}</td>
            <td>{{ $row->bill?->plotAndUnit?->name }}</td>
            <td>{{ $row->method }}</td>
            <td>{{ $row->transaction_ref ?: '—' }}</td>
            <td>{{ $row->collector?->name ?: 'Admin / Online' }}</td>
            <td>৳{{ number_format($row->amount, 2) }}</td>
          </tr>
          @empty
          <tr><td colspan="10" class="text-center">No payments found for this date range.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if($rows->hasPages())
    <div class="pagination-footer px-3 py-2 border-top">
      {{ $rows->onEachSide(1)->links('pagination::bootstrap-5') }}
    </div>
    @endif
  </div>
</section>
@endsection
