@extends('admin.layouts.app')
@section('content')
<section class="panel active" id="panel-report">
  <div class="d-flex justify-content-end mb-3">
    @include('admin.report.exports')
  </div>

  <div class="section-row row g-3 mb-3">
    <div class="col-6 col-md-3">
      <div class="stat-card h-100">
        <div class="label">Roads / Plots</div>
        <div class="value">{{ number_format($summary['roads']) }} <small class="fs-6 text-muted">/ {{ number_format($summary['plots']) }}</small></div>
        <div class="delta">{{ number_format($summary['active_units']) }} active units · {{ number_format($summary['occupied_flats']) }} flats</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-card h-100">
        <div class="label">Total Billed</div>
        <div class="value"><span class="sym">৳</span>{{ number_format($summary['billed'], 0) }}</div>
        <div class="delta">Selected period billing</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-card h-100">
        <div class="label">Total Collected</div>
        <div class="value"><span class="sym">৳</span>{{ number_format($summary['collected'], 0) }}</div>
        <div class="delta">{{ $summary['rate'] }}% collection rate</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-card due h-100">
        <div class="label">Total Outstanding Due</div>
        <div class="value"><span class="sym">৳</span>{{ number_format($summary['due'], 0) }}</div>
        <div class="delta">Receivable balance</div>
      </div>
    </div>
  </div>

  <form method="GET" class="row g-2 align-items-end mb-3 bg-white p-3 rounded shadow-sm">
    <div class="col-6 col-md-3">
      <label class="form-label">Billing Month</label>
      <select class="form-select" name="billing_month">
        <option value="all" @selected($selectedMonth === 'all')>All Months</option>
        @foreach($availableMonths as $m)
          <option value="{{ $m }}" @selected($selectedMonth === $m)>{{ $m }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-6 col-md-3">
      <label class="form-label">Road</label>
      <select class="form-select" name="road_id">
        <option value="">All roads</option>
        @foreach($allRoads as $road)
          <option value="{{ $road->id }}" @selected(request('road_id') == $road->id)>Road {{ $road->number }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-12 col-md-auto d-flex gap-2">
      <button class="btn btn-primary">Apply</button>
      <a class="btn btn-outline-secondary" href="{{ route('admin.report.roadsummary') }}">Reset</a>
    </div>
  </form>

  <div class="card">
    <div class="card-head">
      <h3>Road-by-Road Financial Statement</h3>
      <span class="hint">{{ $rows->count() }} roads · Month: {{ $selectedMonth === 'all' ? 'All Months' : $selectedMonth }}</span>
    </div>
    <div class="table-wrap">
      <table class="ledger text-nowrap">
        <thead>
          <tr>
            <th>SL</th>
            <th>Road</th>
            <th>Assigned Collector(s)</th>
            <th>Plots</th>
            <th>Active Units</th>
            <th>Occupied Flats</th>
            <th>Billed</th>
            <th>Collected</th>
            <th>Due</th>
            <th>Collection %</th>
          </tr>
        </thead>
        <tbody>
          @forelse($rows as $r)
            <tr>
              <td>{{ $loop->iteration }}</td>
              <td class="fw-semibold">Road {{ $r['road_number'] }}</td>
              <td>{{ $r['collectors'] }}</td>
              <td>{{ number_format($r['plots']) }}</td>
              <td>{{ number_format($r['active_units']) }}</td>
              <td>{{ number_format($r['occupied_flats']) }}</td>
              <td>৳{{ number_format($r['billed'], 2) }}</td>
              <td class="text-success fw-medium">৳{{ number_format($r['collected'], 2) }}</td>
              <td class="text-danger fw-medium">৳{{ number_format($r['due'], 2) }}</td>
              <td>{{ $r['rate'] }}%</td>
            </tr>
          @empty
            <tr><td colspan="10" class="text-center">No road records found.</td></tr>
          @endforelse
        </tbody>
        @if($rows->isNotEmpty())
        <tfoot>
          <tr class="fw-bold table-light">
            <td colspan="3">Grand Total</td>
            <td>{{ number_format($summary['plots']) }}</td>
            <td>{{ number_format($summary['active_units']) }}</td>
            <td>{{ number_format($summary['occupied_flats']) }}</td>
            <td>৳{{ number_format($summary['billed'], 2) }}</td>
            <td class="text-success">৳{{ number_format($summary['collected'], 2) }}</td>
            <td class="text-danger">৳{{ number_format($summary['due'], 2) }}</td>
            <td>{{ $summary['rate'] }}%</td>
          </tr>
        </tfoot>
        @endif
      </table>
    </div>
  </div>
</section>
@endsection
