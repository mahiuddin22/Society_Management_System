@extends('admin.layouts.app')
@section('content')
<section class="panel active" id="panel-report">
  <div class="d-flex justify-content-end mb-3">
    @include('admin.report.exports')
  </div>

  <div class="section-row row g-3 mb-3">
    <div class="col-6 col-md-3">
      <div class="stat-card h-100">
        <div class="label">Total Units</div>
        <div class="value">{{ number_format($summary['total_units']) }}</div>
        <div class="delta">{{ number_format($summary['active_units']) }} active units</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-card h-100">
        <div class="label">Occupied Flats</div>
        <div class="value">{{ number_format($summary['occupied_flats']) }}</div>
        <div class="delta">Across filtered units</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-card h-100">
        <div class="label">Monthly Billing Potential</div>
        <div class="value"><span class="sym">৳</span>{{ number_format($summary['monthly_total'], 0) }}</div>
        <div class="delta">Active units total</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-card gold h-100">
        <div class="label">Flat Nos Missing</div>
        <div class="value">{{ number_format($summary['missing_flats']) }}</div>
        <div class="delta">Units needing flat tags</div>
      </div>
    </div>
  </div>

  @include('admin.report.filters')

  <div class="card">
    <div class="card-head">
      <h3>Plot &amp; Units</h3>
      <span class="hint">{{ $rows->count() }} of {{ $rows->total() }} units shown</span>
    </div>
    <div class="table-wrap">
      <table class="ledger text-nowrap">
        <thead>
          <tr>
            <th>SL</th>
            <th>Road</th>
            <th>Holding</th>
            <th>Building</th>
            <th>Plot Type</th>
            <th>Contact</th>
            <th>Phone</th>
            <th>Total Flats</th>
            <th>Occupied</th>
            <th>Flat Numbers</th>
            <th>Collection</th>
            <th>Monthly Fee</th>
            <th>Custom</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          @forelse($rows as $row)
          @php
            $holdingNumbers = collect(explode(',', (string) $row->holding_no))
                ->map(function ($holding) {
                    $holding = trim($holding);
                    return preg_match('/^(\d+)(\/.*)?$/', $holding, $parts)
                        ? str_pad($parts[1], 2, '0', STR_PAD_LEFT) . ($parts[2] ?? '')
                        : $holding;
                })
                ->implode(', ');
          @endphp
          <tr>
            <td>{{ $rows->firstItem() + $loop->index }}</td>
            <td>Road {{ $row->road?->number }}</td>
            <td>{{ $holdingNumbers }}</td>
            <td>{{ $row->building_name ?: '—' }}</td>
            <td>{{ $row->plotType?->name }}</td>
            <td>{{ $row->name }}</td>
            <td>{{ $row->phone ?: '—' }}</td>
            <td>{{ $row->total_flat }}</td>
            <td>{{ $row->occupied_flat }}</td>
            <td>{{ $row->flat_numbers ?: ($row->flat_no ?: '—') }}</td>
            <td>{{ $row->collection_type ?: '—' }}</td>
            <td>৳{{ number_format((float) $row->total_amount, 2) }}</td>
            <td>{{ $row->is_custom_rate ? 'Yes' : 'No' }}</td>
            <td>{{ $row->status }}</td>
          </tr>
          @empty
          <tr><td colspan="14" class="text-center">No units found.</td></tr>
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
