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
<section class="panel active" id="panel-plots">

  {{-- 1. Filter Bar & Actions Header --}}
  <div class="row align-items-center g-2 mb-4">
    <div class="col-12 col-md-7">
      <form action="{{ route('admin.plots.index') }}" method="GET" autocomplete="off">
        <div class="d-flex align-items-center gap-2">
          @php
            $activeFiltersCount = collect(['search', 'road_id', 'plot_type_id', 'status', 'missing_only'])
                ->filter(fn($key) => request()->filled($key))
                ->count();
          @endphp

          <div class="position-relative flex-shrink-0" id="plotsFilterWrapper">
            <button
              type="button"
              class="btn {{ $activeFiltersCount > 0 ? 'btn-primary' : 'btn-ghost' }} d-inline-flex align-items-center gap-2 px-3"
              id="togglePlotsFilterBtn"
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
              id="plotsFilterPanel"
              class="shadow-lg p-3 rounded-2"
              style="display: none; position: absolute; top: calc(100% + 8px); left: 0; width: 290px; max-width: 90vw; background: var(--card); border: 1px solid var(--line-strong); box-shadow: 0 10px 25px -5px rgba(23, 56, 34, 0.18); z-index: 1060;"
            >
              <div class="d-flex align-items-center justify-content-between pb-2 mb-3 border-bottom">
                <span class="fw-bold small" style="color: var(--ink-900); font-size: 13px;">Filter &amp; Search</span>
                <button type="button" class="btn btn-ghost p-0 border-0 text-muted" id="closePlotsFilterBtn" style="font-size: 18px; line-height: 1;">&times;</button>
              </div>

              <div class="d-flex flex-column gap-3">
                <div>
                  <label class="form-label fw-semibold small mb-1" style="font-size: 11.5px; color: var(--ink-800);">Search</label>
                  <input type="text" class="input w-100" name="search" value="{{ request('search') }}" placeholder="Holding or building name..." style="font-size: 12.5px;">
                </div>

                <div>
                  <label class="form-label fw-semibold small mb-1" style="font-size: 11.5px; color: var(--ink-800);">Road</label>
                  @php
                    $selectedRoad = $roads->firstWhere('id', request('road_id'));
                  @endphp
                  <div class="position-relative road-picker-container w-100">
                    <input
                      type="text"
                      id="plotsRoadSearchInput"
                      class="input w-100"
                      placeholder="All Roads"
                      value="{{ $selectedRoad ? 'Road ' . $selectedRoad->number : '' }}"
                      autocomplete="off"
                      readonly
                      style="cursor: pointer; padding-right: 28px; background-color: var(--card); font-size: 12.5px; color: var(--ink-700); user-select: none;"
                    >
                    <span class="position-absolute top-50 end-0 translate-middle-y pe-2 text-muted" style="pointer-events: none; opacity: .65;">
                      <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m6 9 6 6 6-6"/></svg>
                    </span>
                    <div id="plotsRoadDropdownMenu" class="road-custom-popup" style="display: none; position: absolute; top: calc(100% - 1px); left: 0; width: 100%; max-height: 155px; overflow-y: auto; background: var(--card); border: 1px solid var(--line); border-bottom-left-radius: var(--radius-s); border-bottom-right-radius: var(--radius-s); box-shadow: 0 4px 14px rgba(23, 56, 34, 0.08); z-index: 1070; padding: 3px 0;">
                      <div class="road-opt {{ !request('road_id') ? 'active-road' : '' }}" data-val="" data-label="">All Roads</div>
                      @foreach($roads as $road)
                        <div class="road-opt {{ (string) request('road_id') === (string) $road->id ? 'active-road' : '' }}" data-val="{{ $road->id }}" data-label="Road {{ $road->number }}">Road {{ $road->number }}</div>
                      @endforeach
                    </div>
                    <input type="hidden" name="road_id" id="plotsRoadHiddenValue" value="{{ request('road_id') }}">
                  </div>
                </div>

                <div>
                  <label class="form-label fw-semibold small mb-1" style="font-size: 11.5px; color: var(--ink-800);">Plot Type</label>
                  @php $selectedType = $plotTypes->firstWhere('id', request('plot_type_id')); @endphp
                  <div class="position-relative road-picker-container w-100" data-custom-picker>
                    <input type="text" class="input w-100 picker-display" placeholder="All Plot Types" value="{{ $selectedType?->name ?? '' }}" autocomplete="off" readonly style="cursor: pointer; padding-right: 28px; background-color: var(--card); font-size: 12.5px; color: var(--ink-700); user-select: none;">
                    <span class="position-absolute top-50 end-0 translate-middle-y pe-2 text-muted" style="pointer-events: none; opacity: .65;">
                      <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m6 9 6 6 6-6"/></svg>
                    </span>
                    <div class="road-custom-popup picker-menu" style="display: none; position: absolute; top: calc(100% - 1px); left: 0; width: 100%; max-height: 155px; overflow-y: auto; background: var(--card); border: 1px solid var(--line); border-bottom-left-radius: var(--radius-s); border-bottom-right-radius: var(--radius-s); box-shadow: 0 4px 14px rgba(23, 56, 34, 0.08); z-index: 1070; padding: 3px 0;">
                      <div class="road-opt {{ !request('plot_type_id') ? 'active-road' : '' }}" data-val="" data-label="">All Plot Types</div>
                      @foreach($plotTypes as $type)
                        <div class="road-opt {{ (string) request('plot_type_id') === (string) $type->id ? 'active-road' : '' }}" data-val="{{ $type->id }}" data-label="{{ $type->name }}">{{ $type->name }}</div>
                      @endforeach
                    </div>
                    <input type="hidden" name="plot_type_id" class="picker-value" value="{{ request('plot_type_id') }}">
                  </div>
                </div>

                <div>
                  <label class="form-label fw-semibold small mb-1" style="font-size: 11.5px; color: var(--ink-800);">Status</label>
                  <div class="position-relative road-picker-container w-100" data-custom-picker>
                    <input type="text" class="input w-100 picker-display" placeholder="All Statuses" value="{{ request('status') ?? '' }}" autocomplete="off" readonly style="cursor: pointer; padding-right: 28px; background-color: var(--card); font-size: 12.5px; color: var(--ink-700); user-select: none;">
                    <span class="position-absolute top-50 end-0 translate-middle-y pe-2 text-muted" style="pointer-events: none; opacity: .65;">
                      <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m6 9 6 6 6-6"/></svg>
                    </span>
                    <div class="road-custom-popup picker-menu" style="display: none; position: absolute; top: calc(100% - 1px); left: 0; width: 100%; max-height: 155px; overflow-y: auto; background: var(--card); border: 1px solid var(--line); border-bottom-left-radius: var(--radius-s); border-bottom-right-radius: var(--radius-s); box-shadow: 0 4px 14px rgba(23, 56, 34, 0.08); z-index: 1070; padding: 3px 0;">
                      <div class="road-opt {{ !request('status') ? 'active-road' : '' }}" data-val="" data-label="">All Statuses</div>
                      @foreach(['Active', 'Hold', 'Inactive'] as $st)
                        <div class="road-opt {{ request('status') === $st ? 'active-road' : '' }}" data-val="{{ $st }}" data-label="{{ $st }}">{{ $st }}</div>
                      @endforeach
                    </div>
                    <input type="hidden" name="status" class="picker-value" value="{{ request('status') }}">
                  </div>
                </div>

                <div class="form-check">
                  <input class="form-check-input" type="checkbox" name="missing_only" value="1" id="missingOnlyCheck" @checked(request()->boolean('missing_only'))>
                  <label class="form-check-label small fw-semibold" for="missingOnlyCheck" style="font-size: 12px; color: var(--ink-800);">
                    Only Plots with Missing Flats ({{ $summary['missing_plots'] }})
                  </label>
                </div>

                <div class="pt-2 border-top d-flex gap-2">
                  <button type="submit" class="btn btn-primary w-100 justify-content-center py-2 small" style="font-size: 13px;">Apply Filters</button>
                  @if($activeFiltersCount > 0)
                    <a href="{{ route('admin.plots.index') }}" class="btn btn-secondary justify-content-center py-2 px-3 small" style="font-size: 13px;">Reset</a>
                  @endif
                </div>
              </div>
            </div>
          </div>

          @if($activeFiltersCount > 0)
            <a href="{{ route('admin.plots.index') }}" class="btn btn-ghost px-2 text-muted" style="height: 38px; line-height: 24px; font-size: 13px;">Reset</a>
          @endif
        </div>
      </form>
    </div>

    <div class="col-12 col-md-5 text-md-end mt-2 mt-md-0">
      <div class="d-flex align-items-center justify-content-start justify-content-md-end gap-2 flex-wrap">
        <a href="{{ route('admin.plot-and-units.create') }}" class="btn btn-primary d-inline-flex justify-content-center align-items-center gap-2 text-nowrap" style="height: 38px;">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
            <line x1="12" y1="5" x2="12" y2="19"></line>
            <line x1="5" y1="12" x2="19" y2="12"></line>
          </svg>
          <span>Add Unit &amp; Member</span>
        </a>
      </div>
    </div>
  </div>

  {{-- 2. Compact Overview Metric Row --}}
  <div class="row row-cols-2 row-cols-md-4 g-2 mb-3">
    <div class="col">
      <div class="card p-2 h-100 d-flex flex-column justify-content-between" style="background: var(--card); border: 1px solid var(--line); border-radius: var(--radius-s);">
        <div class="d-flex align-items-center justify-content-between mb-1">
          <span class="fw-bold text-uppercase" style="font-size: 11px; letter-spacing: 0.04em; color: var(--ink-700);">Total Plots</span>
          <span class="badge green px-1 py-0" style="font-size: 10px;">Unique</span>
        </div>
        <div class="fw-bold" style="font-family: var(--font-ledger); font-size: 18px; color: var(--forest-800);">{{ number_format($summary['total_plots']) }}</div>
      </div>
    </div>
    <div class="col">
      <div class="card p-2 h-100 d-flex flex-column justify-content-between" style="background: var(--card); border: 1px solid var(--line); border-radius: var(--radius-s);">
        <div class="d-flex align-items-center justify-content-between mb-1">
          <span class="fw-bold text-uppercase" style="font-size: 11px; letter-spacing: 0.04em; color: var(--ink-700);">Active Plots</span>
          <span class="badge green px-1 py-0" style="font-size: 10px;">Billable</span>
        </div>
        <div class="fw-bold" style="font-family: var(--font-ledger); font-size: 18px; color: var(--forest-800);">{{ number_format($summary['active_plots']) }}</div>
      </div>
    </div>
    <div class="col">
      <div class="card p-2 h-100 d-flex flex-column justify-content-between" style="background: var(--card); border: 1px solid var(--line); border-radius: var(--radius-s);">
        <div class="d-flex align-items-center justify-content-between mb-1">
          <span class="fw-bold text-uppercase" style="font-size: 11px; letter-spacing: 0.04em; color: var(--ink-700);">Hold / Empty</span>
          <span class="badge px-1 py-0" style="font-size: 10px; background: var(--paper-50); color: var(--ink-600);">Non-billable</span>
        </div>
        <div class="fw-bold" style="font-family: var(--font-ledger); font-size: 18px; color: var(--ink-800);">{{ number_format($summary['hold_plots']) }}</div>
      </div>
    </div>
    <div class="col">
      <div class="card p-2 h-100 d-flex flex-column justify-content-between" style="background: var(--card); border: 1px solid var(--line); border-radius: var(--radius-s);">
        <div class="d-flex align-items-center justify-content-between mb-1">
          <span class="fw-bold text-uppercase" style="font-size: 11px; letter-spacing: 0.04em; color: var(--ink-700);">Total Flats</span>
        </div>
        <div class="fw-bold" style="font-family: var(--font-ledger); font-size: 18px; color: var(--forest-800);">{{ number_format($summary['total_flats']) }}</div>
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
            <th>Type</th>
            <th>Members</th>
            <th>Occupancy</th>
            <th>Missing</th>
            <th class="num">Monthly Total</th>
            <th>Status</th>
            <th class="text-end pe-3">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse($plots as $plot)
            @php
              $occupied = (int) ($plot->occupied_sum ?? 0);
              $effectiveTotal = max((int) $plot->total_flat, $occupied);
              $missing = max(0, (int) $plot->total_flat - $occupied);
              $needsFlatNos = $plot->units->contains(fn ($u) => $u->hasMissingFlatNumbers());
            @endphp
            <tr>
              <td class="text-muted">{{ $plots->firstItem() + $loop->index }}</td>
              <td>
                <div class="fw-semibold" style="color: var(--ink-900);">Holding - {{ $plot->holding_no }}</div>
                <div class="hint" style="font-size: 11.5px;">Road - {{ $plot->road?->number }}</div>
              </td>
              <td>
                <div>{{ $plot->building_name ?: '—' }}</div>
                @if($needsFlatNos)
                  <span class="badge" style="background: #fef3c7; color: #92400e; font-size: 10px;">Flat Nos Missing</span>
                @endif
              </td>
              <td>{{ $plot->plotType?->name }}</td>
              <td>
                <span class="badge green">{{ $plot->units_count }} {{ $plot->units_count === 1 ? 'member' : 'members' }}</span>
              </td>
              <td>{{ $occupied }} / {{ $effectiveTotal }} flats</td>
              <td>
                @if($missing > 0)
                  <span class="badge" style="background: #fee2e2; color: #991b1b; font-family: var(--font-ledger);">{{ $missing }}</span>
                @else
                  <span class="text-muted">0</span>
                @endif
              </td>
              <td class="num fw-semibold" style="font-family: var(--font-ledger);">
                {{ number_format((float) ($plot->monthly_total_sum ?? 0)) }}৳
              </td>
              <td>
                <span class="badge {{ $plot->status === 'Active' ? 'green' : 'amber' }}">
                  ● {{ $plot->status }}
                </span>
              </td>
              <td class="text-end pe-3">
                <a href="{{ route('admin.plots.show', $plot) }}" class="btn btn-ghost btn-sm p-1" title="View Building Units">
                  <i class="bi bi-eye"></i>
                </a>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="10" class="text-center py-5 text-muted">No plots found.</td>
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
    const toggleBtn = document.getElementById('togglePlotsFilterBtn');
    const closeBtn = document.getElementById('closePlotsFilterBtn');
    const panel = document.getElementById('plotsFilterPanel');
    const wrapper = document.getElementById('plotsFilterWrapper');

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

    const roadInput = document.getElementById('plotsRoadSearchInput');
    const roadMenu = document.getElementById('plotsRoadDropdownMenu');
    const roadHidden = document.getElementById('plotsRoadHiddenValue');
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

    document.querySelectorAll('[data-custom-picker]').forEach((picker) => {
      const display = picker.querySelector('.picker-display');
      const menu = picker.querySelector('.picker-menu');
      const hidden = picker.querySelector('.picker-value');
      if (!display || !menu || !hidden) return;

      display.addEventListener('click', (e) => {
        e.stopPropagation();
        const isOpen = menu.style.display === 'block';
        document.querySelectorAll('.picker-menu').forEach((m) => (m.style.display = 'none'));
        menu.style.display = isOpen ? 'none' : 'block';
      });
      menu.querySelectorAll('.road-opt').forEach((opt) => {
        opt.addEventListener('click', (e) => {
          e.stopPropagation();
          menu.querySelectorAll('.road-opt').forEach((o) => o.classList.remove('active-road'));
          opt.classList.add('active-road');
          hidden.value = opt.dataset.val || '';
          display.value = opt.dataset.label || '';
          menu.style.display = 'none';
        });
      });
      document.addEventListener('click', (e) => {
        if (!picker.contains(e.target)) menu.style.display = 'none';
      });
    });
  });
</script>
@endpush
