@extends('admin.layouts.app')

@push('styles')
<style>
  .pagination { margin-bottom: 0; gap: 3px; }
  .pagination .page-item .page-link {
    font-size: 12px; font-weight: 500; color: var(--ink-700);
    background-color: var(--card); border: 1px solid var(--line);
    border-radius: var(--radius-s, 6px) !important;
    padding: 4px 9px; min-width: 28px; height: 28px;
    display: inline-flex; align-items: center; justify-content: center;
    line-height: 1; transition: all 0.15s ease; box-shadow: none !important;
  }
  .pagination .page-item .page-link:hover {
    background-color: var(--forest-50); border-color: var(--forest-100); color: var(--forest-900);
  }
  .pagination .page-item.active .page-link {
    background-color: var(--forest-800) !important; border-color: var(--forest-900) !important;
    color: #ffffff !important; font-weight: 600;
  }
  .pagination .page-item.disabled .page-link {
    color: var(--ink-500); background-color: var(--paper-50); border-color: var(--line); opacity: 0.6;
  }
</style>
@endpush

@section('content')
<section class="panel active" id="panel-road-plots">

  {{-- Header --}}
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="hint">Plots &amp; Buildings on this road</div>
    <div class="d-flex gap-2">
      <a href="{{ route('admin.roads.index') }}" class="btn btn-ghost btn-sm" style="border: 1px solid var(--line);">Back to Roads</a>
      <a href="{{ route('admin.plot-and-units.create') }}" class="btn btn-primary btn-sm">+ Add Unit &amp; Member</a>
    </div>
  </div>

  {{-- Summary Cards --}}
  <div class="row row-cols-2 row-cols-md-4 g-2 mb-4">
    <div class="col">
      <div class="card p-2 h-100" style="background: var(--card); border: 1px solid var(--line); border-radius: var(--radius-s);">
        <div class="fw-bold text-uppercase mb-1" style="font-size: 11px; color: var(--ink-700);">Total Plots</div>
        <div class="fw-bold" style="font-family: var(--font-ledger); font-size: 18px; color: var(--forest-800);">{{ number_format($summary['total_plots']) }}</div>
      </div>
    </div>
    <div class="col">
      <div class="card p-2 h-100" style="background: var(--card); border: 1px solid var(--line); border-radius: var(--radius-s);">
        <div class="fw-bold text-uppercase mb-1" style="font-size: 11px; color: var(--ink-700);">Total Members</div>
        <div class="fw-bold" style="font-family: var(--font-ledger); font-size: 18px; color: var(--forest-800);">{{ number_format($summary['total_members']) }}</div>
      </div>
    </div>
    <div class="col">
      <div class="card p-2 h-100" style="background: var(--card); border: 1px solid var(--line); border-radius: var(--radius-s);">
        <div class="fw-bold text-uppercase mb-1" style="font-size: 11px; color: var(--ink-700);">Total Flats</div>
        <div class="fw-bold" style="font-family: var(--font-ledger); font-size: 18px; color: var(--ink-900);">{{ number_format($summary['total_flats']) }}</div>
      </div>
    </div>
    <div class="col">
      <div class="card p-2 h-100" style="background: var(--card); border: 1px solid var(--line); border-radius: var(--radius-s);">
        <div class="fw-bold text-uppercase mb-1" style="font-size: 11px; color: var(--ink-700);">Monthly Total</div>
        <div class="fw-bold" style="font-family: var(--font-ledger); font-size: 18px; color: var(--forest-800);">{{ number_format($summary['monthly_total']) }}৳</div>
      </div>
    </div>
  </div>

  {{-- Plot / Building Cards Grid --}}
  <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">
    @forelse($plots as $plot)
      @php
        $occupied = (int) ($plot->occupied_sum ?? 0);
        $effectiveTotal = max((int) $plot->total_flat, $occupied);
        $missing = max(0, (int) $plot->total_flat - $occupied);
        $needsFlatNos = $plot->units->contains(fn ($u) => $u->hasMissingFlatNumbers());
      @endphp
      <div class="col">
        <div class="card p-3 h-100 d-flex flex-column justify-content-between shadow-sm" style="background: var(--card); border: 1px solid var(--line); border-radius: var(--radius-m);">
          <div>
            {{-- Top Row: Holding + Status --}}
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
              <div>
                <div class="fw-bold" style="font-size: 15px; color: var(--ink-900);">Holding - {{ $plot->holding_no }}</div>
                <div class="hint small">Road - {{ $road->number }}</div>
              </div>
              <span class="badge {{ $plot->status === 'Active' ? 'green' : 'amber' }}">
                ● {{ $plot->status }}
              </span>
            </div>

            {{-- Building Name & Type --}}
            <div class="mb-2">
              <div class="fw-medium" style="color: var(--ink-800);">{{ $plot->building_name ?: 'No Building Name' }}</div>
              <div class="d-flex flex-wrap gap-1 mt-1">
                <span class="badge" style="background: var(--paper-100); color: var(--ink-700); font-size: 10.5px;">{{ $plot->plotType?->name }}</span>
                <span class="badge green" style="font-size: 10.5px;">{{ $plot->units_count }} {{ $plot->units_count === 1 ? 'member' : 'members' }}</span>
                @if($needsFlatNos)
                  <span class="badge" style="background: #fef3c7; color: #92400e; font-size: 10.5px;">Flat Nos Missing</span>
                @endif
              </div>
            </div>

            {{-- Metrics Grid inside Card --}}
            <div class="row g-2 py-2 mt-2 border-top border-bottom" style="font-size: 12px;">
              <div class="col-4">
                <div class="hint" style="font-size: 10.5px;">Occupancy</div>
                <div class="fw-semibold" style="font-family: var(--font-ledger);">{{ $occupied }} / {{ $effectiveTotal }} flats</div>
              </div>
              <div class="col-4">
                <div class="hint" style="font-size: 10.5px;">Missing</div>
                <div>
                  @if($missing > 0)
                    <span class="badge" style="background: #fee2e2; color: #991b1b; font-family: var(--font-ledger);">{{ $missing }}</span>
                  @else
                    <span class="fw-semibold text-muted" style="font-family: var(--font-ledger);">0</span>
                  @endif
                </div>
              </div>
              <div class="col-4 text-end">
                <div class="hint" style="font-size: 10.5px;">Monthly Total</div>
                <div class="fw-bold" style="font-family: var(--font-ledger); color: var(--forest-800);">{{ number_format((float) ($plot->monthly_total_sum ?? 0)) }}৳</div>
              </div>
            </div>
          </div>

          {{-- Card Footer Action --}}
          <div class="d-flex justify-content-end align-items-center pt-2 mt-1">
            <a href="{{ route('admin.plots.show', $plot) }}" class="btn btn-ghost btn-sm d-inline-flex align-items-center gap-1" style="border: 1px solid var(--line);" title="View Members & Units">
              <i class="bi bi-eye"></i>
              <span>View Members &amp; Units</span>
            </a>
          </div>
        </div>
      </div>
    @empty
      <div class="col-12">
        <div class="card p-4 text-center text-muted">No plots found on this road.</div>
      </div>
    @endforelse
  </div>

  @if($plots->hasPages())
    <div class="mt-4">
      {{ $plots->onEachSide(1)->links('pagination::bootstrap-5') }}
    </div>
  @endif

</section>
@endsection
