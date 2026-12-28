@extends('admin.layouts.app')
@section('content')
<section class="panel active" id="panel-report">
  <div class="d-flex justify-content-end mb-3">
    @include('admin.report.exports')
  </div>

  <div class="section-row row g-3 mb-3">
    <div class="col-6 col-md-3">
      <div class="stat-card due h-100">
        <div class="label">Defaulter Units</div>
        <div class="value">{{ number_format($summary['defaulter_units']) }}</div>
        <div class="delta">Units with unpaid balance</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-card due h-100">
        <div class="label">Total Due Amount</div>
        <div class="value"><span class="sym">৳</span>{{ number_format($summary['total_due'], 0) }}</div>
        <div class="delta">Net receivable balance</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-card gold h-100">
        <div class="label">Overdue Bills</div>
        <div class="value">{{ number_format($summary['overdue_count']) }}</div>
        <div class="delta">Past due date</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-card gold h-100">
        <div class="label">Overdue Amount</div>
        <div class="value"><span class="sym">৳</span>{{ number_format($summary['overdue_amount'], 0) }}</div>
        <div class="delta">Requires immediate follow-up</div>
      </div>
    </div>
  </div>

  <form method="GET" class="row g-2 align-items-end mb-3 bg-white p-3 rounded shadow-sm">
    <div class="col-6 col-md-2">
      <label class="form-label">Billing Month</label>
      <select class="form-select" name="billing_month">
        <option value="all" @selected($selectedMonth === 'all')>All Months</option>
        @foreach($availableMonths as $m)
          <option value="{{ $m }}" @selected($selectedMonth === $m)>{{ $m }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-6 col-md-2">
      <label class="form-label">Road</label>
      <select class="form-select" name="road_id">
        <option value="">All roads</option>
        @foreach($roads as $road)
          <option value="{{ $road->id }}" @selected(request('road_id') == $road->id)>Road {{ $road->number }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-6 col-md-2">
      <label class="form-label">Collector</label>
      <select class="form-select" name="collector_id">
        <option value="">All collectors</option>
        @foreach($collectors as $col)
          <option value="{{ $col->id }}" @selected(request('collector_id') == $col->id)>{{ $col->name }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-6 col-md-2">
      <label class="form-label">Status</label>
      <select class="form-select" name="status">
        <option value="">All due statuses</option>
        @foreach(['Overdue', 'Unpaid', 'Partial'] as $st)
          <option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-6 col-md-1">
      <label class="form-label">Min Due</label>
      <input class="form-control" type="number" name="min_due" value="{{ request('min_due') }}" placeholder="৳">
    </div>
    <div class="col-6 col-md-2">
      <label class="form-label">Search</label>
      <input class="form-control" name="search" value="{{ request('search') }}" placeholder="Holding / Name / Phone">
    </div>
    <div class="col-12 col-md-auto d-flex gap-2">
      <button class="btn btn-primary">Apply</button>
      <a class="btn btn-outline-secondary" href="{{ route('admin.report.dues') }}">Reset</a>
    </div>
  </form>

  <div class="card">
    <div class="card-head">
      <h3>Due &amp; Defaulter List</h3>
      <span class="hint">{{ $rows->count() }} of {{ $rows->total() }} bills shown · Total Due: ৳{{ number_format($summary['total_due'], 2) }}</span>
    </div>
    <div class="table-wrap">
      <table class="ledger text-nowrap">
        <thead>
          <tr>
            <th>SL</th>
            <th>Month</th>
            <th>Due Date</th>
            <th>Road</th>
            <th>Holding</th>
            <th>Flat(s)</th>
            <th>Resident</th>
            <th>Phone</th>
            <th>Collector(s)</th>
            <th>Billed</th>
            <th>Paid</th>
            <th>Due</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          @forelse($rows as $row)
            @php
              $u = $row->plotAndUnit;
              $due = max(0, (float) $row->net_amount - (float) $row->paid_amount);
            @endphp
            <tr>
              <td>{{ $rows->firstItem() + $loop->index }}</td>
              <td>{{ $row->billing_month }}</td>
              <td>{{ $row->due_date?->format('Y-m-d') ?: '—' }}</td>
              <td>Road {{ $u?->road?->number }}</td>
              <td>{{ $u?->holding_no }}</td>
              <td>{{ $u?->flat_numbers ?: ($u?->flat_no ?: '—') }}</td>
              <td>{{ $u?->name }}</td>
              <td>{{ $u?->phone ?: '—' }}</td>
              <td>{{ $u?->road?->collectors?->pluck('name')->implode(', ') ?: '—' }}</td>
              <td>৳{{ number_format($row->net_amount, 2) }}</td>
              <td>৳{{ number_format($row->paid_amount, 2) }}</td>
              <td class="fw-bold text-danger">৳{{ number_format($due, 2) }}</td>
              <td>
                <span class="badge {{ $row->status === 'Overdue' ? 'bg-danger-subtle text-danger' : ($row->status === 'Partial' ? 'bg-warning-subtle text-warning-emphasis' : 'bg-secondary-subtle text-secondary') }}">
                  {{ $row->status }}
                </span>
              </td>
            </tr>
          @empty
            <tr><td colspan="13" class="text-center">No due bills found for these filters.</td></tr>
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
