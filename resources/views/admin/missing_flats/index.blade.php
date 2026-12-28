@extends('admin.layouts.app')

@push('styles')
<style>
  .road-custom-popup { scrollbar-width: thin; scrollbar-color: var(--line-strong) transparent; }
  .road-custom-popup::-webkit-scrollbar { width: 5px; }
  .road-custom-popup::-webkit-scrollbar-thumb { background: var(--line-strong); border-radius: 4px; }
  .road-opt { padding: 6px 11px; font-size: 12.5px; color: var(--ink-700); cursor: pointer; line-height: 1.4; white-space: nowrap; transition: background .12s ease, color .12s ease; }
  .road-opt:hover { background-color: var(--forest-50); color: var(--forest-800); }
  .road-opt.active-road { background-color: var(--forest-100) !important; color: var(--forest-900) !important; font-weight: 600; }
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
<section class="panel active" id="panel-missing-flats">

  {{-- 1. Filter Bar & Export Actions Header --}}
  <div class="row align-items-center g-2 mb-4">
    <div class="col-12 col-md-5">
      <form method="GET" action="{{ route('admin.missing-flats.index') }}" autocomplete="off">
        <div class="d-flex align-items-center gap-2">
          @php
            $activeFiltersCount = collect(['search', 'road_id'])
                ->filter(fn($key) => request()->filled($key))
                ->count();
          @endphp

          <div class="position-relative flex-shrink-0" id="missingFilterWrapper">
            <button
              type="button"
              class="btn {{ $activeFiltersCount > 0 ? 'btn-primary' : 'btn-ghost' }} d-inline-flex align-items-center gap-2 px-3"
              id="toggleMissingFilterBtn"
              style="border: 1px solid {{ $activeFiltersCount > 0 ? 'transparent' : 'var(--line)' }}; height: 38px;"
            >
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="4" y1="21" x2="4" y2="14"></line>
                <line x1="4" y1="10" x2="4" y2="3"></line>
                <line x1="12" y1="21" x2="12" y2="12"></line>
                <line x1="12" y1="8" x2="12" y2="3"></line>
                <line x1="20" y1="21" x2="20" y2="16"></line>
                <line x1="20" y1="12" x2="20" y2="3"></line>
                <line x1="1" y1="14" x2="7" y2="14"></line>
                <line x1="9" y1="8" x2="15" y2="8"></line>
                <line x1="17" y1="16" x2="23" y2="16"></line>
              </svg>
              <span>Filters</span>
              @if($activeFiltersCount > 0)
                <span class="badge rounded-pill bg-white text-dark ms-1" style="font-size: 10px; padding: 2px 5px;">
                  {{ $activeFiltersCount }}
                </span>
              @endif
            </button>

            <div
              id="missingFilterPanel"
              class="shadow-lg p-3 rounded-2"
              style="display: none; position: absolute; top: calc(100% + 8px); left: 0; width: 280px; max-width: 90vw; background: var(--card); border: 1px solid var(--line-strong); box-shadow: 0 10px 25px -5px rgba(23, 56, 34, 0.18); z-index: 1060;"
            >
              <div class="d-flex align-items-center justify-content-between pb-2 mb-3 border-bottom">
                <span class="fw-bold small" style="color: var(--ink-900); font-size: 13px;">Filter Missing Flats</span>
                <button type="button" class="btn btn-ghost p-0 border-0 text-muted" id="closeMissingFilterBtn" style="font-size: 18px; line-height: 1;">&times;</button>
              </div>

              <div class="d-flex flex-column gap-3">
                <div>
                  <label for="search" class="form-label fw-semibold small mb-1" style="font-size: 11.5px; color: var(--ink-800);">Holding / Building</label>
                  <input id="search" name="search" value="{{ request('search') }}" class="input w-100" placeholder="Search holding or building..." style="font-size: 12.5px;">
                </div>

                <div>
                  <label for="missingRoadSearchInput" class="form-label fw-semibold small mb-1" style="font-size: 11.5px; color: var(--ink-800);">Road</label>
                  @php
                    $selectedMissingRoad = $roads->firstWhere('id', request('road_id'));
                  @endphp
                  <div class="position-relative road-picker-container w-100">
                    <input
                      type="text"
                      id="missingRoadSearchInput"
                      class="input w-100"
                      placeholder="All Roads"
                      value="{{ $selectedMissingRoad ? 'Road ' . $selectedMissingRoad->number : '' }}"
                      autocomplete="off"
                      readonly
                      style="cursor: pointer; padding-right: 28px; background-color: var(--card); font-size: 12.5px; color: var(--ink-700); user-select: none;"
                    >
                    <span class="position-absolute top-50 end-0 translate-middle-y pe-2 text-muted" style="pointer-events: none; opacity: .65;">
                      <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m6 9 6 6 6-6"/></svg>
                    </span>
                    <div id="missingRoadDropdownMenu" class="road-custom-popup" style="display: none; position: absolute; top: calc(100% - 1px); left: 0; width: 100%; max-height: 155px; overflow-y: auto; background: var(--card); border: 1px solid var(--line); border-bottom-left-radius: var(--radius-s); border-bottom-right-radius: var(--radius-s); box-shadow: 0 4px 14px rgba(23, 56, 34, 0.08); z-index: 1070; padding: 3px 0;">
                      <div class="road-opt {{ !request('road_id') ? 'active-road' : '' }}" data-val="" data-label="">All Roads</div>
                      @foreach($roads as $road)
                        <div class="road-opt {{ (string) request('road_id') === (string) $road->id ? 'active-road' : '' }}" data-val="{{ $road->id }}" data-label="Road {{ $road->number }}">Road {{ $road->number }}</div>
                      @endforeach
                    </div>
                    <input type="hidden" name="road_id" id="missingRoadHiddenValue" value="{{ request('road_id') }}">
                  </div>
                </div>

                <div class="pt-2 border-top d-flex gap-2">
                  <button class="btn btn-primary w-100 justify-content-center py-2 small" type="submit" style="font-size: 13px;">Apply Filters</button>
                  @if($activeFiltersCount > 0)
                    <a href="{{ route('admin.missing-flats.index') }}" class="btn btn-secondary justify-content-center py-2 px-3 small" style="font-size: 13px;">Reset</a>
                  @endif
                </div>
              </div>
            </div>
          </div>

          @if($activeFiltersCount > 0)
            <a href="{{ route('admin.missing-flats.index') }}" class="btn btn-ghost px-2 text-muted" style="height: 38px; line-height: 24px; font-size: 13px;">Reset</a>
          @endif
        </div>
      </form>
    </div>

    <div class="col-12 col-md-7 text-md-end mt-2 mt-md-0">
      <div class="d-flex align-items-center justify-content-start justify-content-md-end flex-wrap gap-2">
        @include('admin.report.exports')
      </div>
    </div>
  </div>

  {{-- 2. Compact Overview Metric Row --}}
  @php
    $totalMissing = $plots->getCollection()->sum(fn ($plot) => max(0, (int)$plot->total_flat - (int)$plot->occupied_flat));
  @endphp
  <div class="row row-cols-1 row-cols-md-2 g-2 mb-3">
    <div class="col">
      <div class="card p-2 h-100 d-flex flex-column justify-content-between" style="background: var(--card); border: 1px solid var(--line); border-radius: var(--radius-s);">
        <div class="d-flex align-items-center justify-content-between mb-1">
          <span class="fw-bold text-uppercase" style="font-size: 11px; letter-spacing: 0.04em; color: var(--ink-700);">Plots with Missing Flats</span>
          <span class="badge amber px-1 py-0" style="font-size: 10px;">Buildings</span>
        </div>
        <div class="fw-bold" style="font-family: var(--font-ledger); font-size: 18px; color: var(--forest-800);">{{ number_format($plots->total()) }}</div>
      </div>
    </div>
    <div class="col">
      <div class="card p-2 h-100 d-flex flex-column justify-content-between" style="background: var(--card); border: 1px solid var(--line); border-radius: var(--radius-s);">
        <div class="d-flex align-items-center justify-content-between mb-1">
          <span class="fw-bold text-uppercase" style="font-size: 11px; letter-spacing: 0.04em; color: var(--ink-700);">Missing Flats on This Page</span>
          <span class="badge px-1 py-0" style="font-size: 10px; background: #fee2e2; color: #991b1b;">Unassigned</span>
        </div>
        <div class="fw-bold" style="font-family: var(--font-ledger); font-size: 18px; color: #b8392c;">{{ number_format($totalMissing) }}</div>
      </div>
    </div>
  </div>

  {{-- 3. Register Ledger Table --}}
  <div class="card p-0 overflow-hidden">
    <div class="table-wrap">
      <table class="ledger text-nowrap w-100">
        <thead>
          <tr>
            <th>SL</th>
            <th>Holding &amp; Road</th>
            <th>Building Name</th>
            <th class="text-center">Occupancy</th>
            <th class="text-center">Missing</th>
            <th>Missing Unit Numbers</th>
            <th>Important Note</th>
            <th class="text-end pe-3" data-export-ignore>Action</th>
          </tr>
        </thead>
        <tbody>
          @forelse($plots as $plot)
            @php
              $missingCount = max(0, (int)$plot->total_flat - (int)$plot->occupied_flat);
              $plotNote = $plot->missingFlats->first(fn ($flat) => filled($flat->note))?->note;
              $hasDetails = $plot->missingFlats->isNotEmpty();
            @endphp
            <tr>
              <td class="text-muted">{{ $plots->firstItem() + $loop->index }}</td>
              <td>
                <div class="fw-semibold" style="color: var(--ink-900);">Holding - {{ $plot->holding_no }}</div>
                <div class="hint" style="font-size: 11.5px;">Road - {{ $plot->road?->number ?? '—' }}</div>
              </td>
              <td>{{ $plot->building_name ?: '—' }}</td>
              <td class="text-center" style="font-family: var(--font-ledger);">
                <span class="fw-semibold">{{ $plot->occupied_flat ?? 0 }}</span>
                <span class="text-muted">/ {{ $plot->total_flat ?? 0 }}</span>
              </td>
              <td class="text-center">
                <span class="badge" style="background: #fee2e2; color: #991b1b; font-family: var(--font-ledger);">{{ $missingCount }}</span>
              </td>
              <td style="white-space: normal; min-width: 170px;">
                @forelse($plot->missingFlats as $flat)
                  <span class="badge green me-1 mb-1" style="font-family: var(--font-ledger); font-size: 11px;">{{ $flat->flat_number }}</span>
                @empty
                  <span class="hint small fst-italic">Not listed yet</span>
                @endforelse
              </td>
              <td class="small" style="white-space: pre-wrap; min-width: 180px;">{{ $plotNote ?: '—' }}</td>
              <td class="text-end pe-3" data-export-ignore>
                @if(auth()->user()?->role === 'admin' && $plot->plot_id)
                  <a class="btn btn-sm btn-ghost p-1" href="{{ route('admin.plots.show', $plot->plot_id) }}" title="View Building Units">
                    <i class="bi bi-eye"></i>
                  </a>
                @endif
                <a class="btn btn-sm btn-ghost p-1" href="{{ $hasDetails ? route('admin.missing-flats.edit', $plot) : route('admin.missing-flats.create', ['plot' => $plot->id]) }}" title="{{ $hasDetails ? 'Edit missing unit numbers and note' : 'Add missing unit numbers and note' }}">
                  <i class="bi {{ $hasDetails ? 'bi-pencil-square' : 'bi-plus-lg' }}"></i>
                </a>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="8" class="text-center py-5 text-muted">No missing flats found. Plot counts are calculated from total flats minus occupied flats.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @if($plots->hasPages())
      <div class="pagination-footer px-3 py-2 border-top">
        {{ $plots->onEachSide(1)->links('pagination::bootstrap-5') }}
      </div>
    @endif
  </div>
</section>
@endsection

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const toggleBtn = document.getElementById('toggleMissingFilterBtn');
    const closeBtn = document.getElementById('closeMissingFilterBtn');
    const panel = document.getElementById('missingFilterPanel');
    const wrapper = document.getElementById('missingFilterWrapper');

    if (toggleBtn && panel) {
      toggleBtn.addEventListener('click', () => {
        panel.style.display = panel.style.display === 'none' ? 'block' : 'none';
      });
    }
    if (closeBtn && panel) {
      closeBtn.addEventListener('click', () => { panel.style.display = 'none'; });
    }
    document.addEventListener('click', (e) => {
      if (wrapper && panel && !wrapper.contains(e.target)) {
        panel.style.display = 'none';
      }
    });

    const roadInput = document.getElementById('missingRoadSearchInput');
    const roadMenu = document.getElementById('missingRoadDropdownMenu');
    const roadHidden = document.getElementById('missingRoadHiddenValue');
    if (roadInput && roadMenu && roadHidden) {
      roadInput.addEventListener('click', (e) => {
        e.stopPropagation();
        roadMenu.style.display = roadMenu.style.display === 'none' ? 'block' : 'none';
      });
      roadMenu.querySelectorAll('.road-opt').forEach((opt) => {
        opt.addEventListener('click', (e) => {
          e.stopPropagation();
          roadMenu.querySelectorAll('.road-opt').forEach((o) => o.classList.remove('active-road'));
          opt.classList.add('active-road');
          roadHidden.value = opt.dataset.val || '';
          roadInput.value = opt.dataset.label || '';
          roadMenu.style.display = 'none';
        });
      });
      document.addEventListener('click', (e) => {
        if (!roadInput.contains(e.target) && !roadMenu.contains(e.target)) {
          roadMenu.style.display = 'none';
        }
      });
    }
  });
</script>
@endpush
