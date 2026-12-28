@extends('admin.layouts.app')

@section('content')
<section class="panel active">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
      <h4 class="mb-0" style="color: var(--ink-900);">Holding - {{ $plot->holding_no }} (Road - {{ $plot->road?->number }})</h4>
      <div class="hint">{{ $plot->building_name ?: 'No Building Name' }} · {{ $plot->plotType?->name }}</div>
    </div>
    <div class="d-flex gap-2">
      <a href="{{ route('admin.plots.index') }}" class="btn btn-ghost btn-sm" style="border: 1px solid var(--line);">Back to Plots</a>
      <a href="{{ route('admin.plot-and-units.create') }}" class="btn btn-primary btn-sm">+ Add Unit</a>
    </div>
  </div>

  @php
    $occupiedTotal = (int) $plot->units->sum('occupied_flat');
    $effectiveTotal = max((int) $plot->total_flat, $occupiedTotal);
    $missing = max(0, (int) $plot->total_flat - $occupiedTotal);
  @endphp

  <div class="row row-cols-2 row-cols-md-4 g-2 mb-3">
    <div class="col">
      <div class="card p-2 h-100" style="background: var(--card); border: 1px solid var(--line); border-radius: var(--radius-s);">
        <div class="fw-bold text-uppercase mb-1" style="font-size: 11px; color: var(--ink-700);">Total Flats</div>
        <div class="fw-bold" style="font-family: var(--font-ledger); font-size: 18px; color: var(--ink-900);">{{ $effectiveTotal }}</div>
      </div>
    </div>
    <div class="col">
      <div class="card p-2 h-100" style="background: var(--card); border: 1px solid var(--line); border-radius: var(--radius-s);">
        <div class="fw-bold text-uppercase mb-1" style="font-size: 11px; color: var(--ink-700);">Occupied Flats</div>
        <div class="fw-bold" style="font-family: var(--font-ledger); font-size: 18px; color: var(--forest-800);">{{ $occupiedTotal }}</div>
      </div>
    </div>
    <div class="col">
      <div class="card p-2 h-100" style="background: var(--card); border: 1px solid var(--line); border-radius: var(--radius-s);">
        <div class="fw-bold text-uppercase mb-1" style="font-size: 11px; color: var(--ink-700);">Missing / Unassigned</div>
        <div class="fw-bold" style="font-family: var(--font-ledger); font-size: 18px; color: var(--ink-800);">{{ $missing }}</div>
      </div>
    </div>
    <div class="col">
      <div class="card p-2 h-100" style="background: var(--card); border: 1px solid var(--line); border-radius: var(--radius-s);">
        <div class="fw-bold text-uppercase mb-1" style="font-size: 11px; color: var(--ink-700);">Monthly Total</div>
        <div class="fw-bold" style="font-family: var(--font-ledger); font-size: 18px; color: var(--forest-800);">{{ number_format((float) $plot->units->sum('total_amount')) }}৳</div>
      </div>
    </div>
  </div>

  <div class="card p-0 overflow-hidden">
    <div class="table-wrap">
      <table class="ledger text-nowrap w-100">
        <thead>
          <tr>
            <th>UID</th>
            <th>Flat No</th>
            <th>Contact / Member</th>
            <th>Mode</th>
            <th>Occupancy</th>
            <th class="num">Fee / Rate</th>
            <th>Status</th>
            <th class="text-end pe-3">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse($plot->units as $unit)
            <tr>
              <td><code>{{ $unit->unique_id }}</code></td>
              <td>
                {{ $unit->flat_no ?: ($unit->flat_numbers ?: 'Whole Plot') }}
                @if($unit->hasMissingFlatNumbers())
                  <div class="mt-1">
                    <span class="badge" style="background: #fef3c7; color: #92400e; font-size: 10px;">Flat Nos Missing</span>
                  </div>
                @endif
              </td>
              <td>
                <div class="fw-semibold" style="color: var(--ink-900);">{{ $unit->name }}</div>
                <div class="hint" style="font-size: 11.5px;">{{ $unit->phone ?: '—' }}</div>
              </td>
              <td>{{ $unit->collection_type }}</td>
              <td>{{ (int) $unit->occupied_flat }} flats</td>
              <td class="num" style="font-family: var(--font-ledger);">
                <div class="fw-semibold">{{ number_format((float) $unit->total_amount) }}৳</div>
                <div class="hint" style="font-size: 11px;">
                  {{ number_format((float) $unit->collection_rate) }}৳
                  @if($unit->is_custom_rate)
                    · <span class="badge" style="background: #fef3c7; color: #92400e; font-size: 10px;">Custom</span>
                  @endif
                </div>
              </td>
              <td>
                <span class="badge {{ $unit->status === 'Active' ? 'green' : 'amber' }}">● {{ $unit->status }}</span>
              </td>
              <td class="text-end pe-3">
                <a href="{{ route('admin.plot-and-units.show', $unit->id) }}" class="btn btn-ghost btn-sm p-1" title="View"><i class="bi bi-eye"></i></a>
                <a href="{{ route('admin.plot-and-units.edit', $unit->id) }}" class="btn btn-ghost btn-sm p-1" title="Edit"><i class="bi bi-pencil-square"></i></a>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="8" class="text-center py-5 text-muted">No units under this plot yet.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</section>
@endsection
