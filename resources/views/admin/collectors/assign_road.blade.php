@extends('admin.layouts.app')

@section('content')
<style>
  .road-option {
    display: flex;
    align-items: center;
    gap: 12px;
    width: 100%;
    min-height: 64px;
    padding: 12px 14px;
    border: 1px solid var(--line);
    border-radius: var(--radius-m, 8px);
    background: #fff;
    cursor: pointer;
    transition: all 0.15s ease;
  }
  .road-option:hover {
    border-color: var(--forest-300, #8cb399);
    background-color: var(--paper-50, #fafaf7);
  }
  .road-checkbox {
    width: 20px;
    height: 20px;
    margin: 0;
    cursor: pointer;
    flex-shrink: 0;
    accent-color: var(--forest-800);
  }
  .road-checkbox:checked {
    background-color: var(--forest-800);
    border-color: var(--forest-800);
  }
  .road-icon {
    width: 36px;
    height: 36px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    background: var(--paper-100);
    color: var(--ink-700);
    font-size: 16px;
    flex-shrink: 0;
  }
  .road-name {
    font-size: 15px;
    font-weight: 600;
    color: var(--ink-900);
  }
  .road-option:has(.road-checkbox:checked) {
    border-color: var(--forest-700);
    background-color: var(--forest-50);
  }
  .road-option:has(.road-checkbox:checked) .road-icon {
    background-color: var(--forest-800);
    color: #fff;
  }
  .road-option:has(.road-checkbox:checked) .road-name {
    color: var(--forest-900);
  }
  .road-option-disabled {
    opacity: 0.65;
    cursor: not-allowed;
    background: var(--paper-100);
  }
</style>

<section class="panel active" id="panel-assign-road">
  <div class="card">
    <div class="card-head">
      <div>
        <h3 class="mb-1">Assign Roads &amp; Holdings — {{ $collector->name }}</h3>
        <span class="hint">Roads can be shared between collectors; individual holdings belong to one collector.</span>
      </div>
      <a href="{{ route('admin.collectors.index') }}" class="btn btn-outline-secondary btn-sm">Back to Collectors</a>
    </div>

    <div class="p-3 p-md-4">
      <form action="{{ route('admin.collectors.update.road', $collector->id) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="d-flex justify-content-between align-items-center mb-3">
          <h6 class="mb-0 fw-semibold">Roads (<span id="selected-roads-count">{{ count($assignedRoadIds) }}</span> selected)</h6>
          <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-secondary btn-sm" id="select-all-roads">Select All</button>
            <button type="button" class="btn btn-outline-secondary btn-sm" id="clear-all-roads">Clear</button>
          </div>
        </div>

        <div class="row g-2">
          @foreach($roads as $road)
            @php($alreadyAssigned = in_array($road->id, $assignedRoadIds))
            @php($otherCollectorCount = $road->collectors->where('id', '!=', $collector->id)->count())
            <div class="col-md-6 col-lg-4">
              <label for="road{{ $road->id }}" class="road-option">
                <input class="form-check-input road-checkbox" type="checkbox" name="roads[]" value="{{ $road->id }}"
                       id="road{{ $road->id }}" {{ $alreadyAssigned ? 'checked' : '' }}>
                <span class="road-icon"><i class="bi bi-signpost-2"></i></span>
                <span class="road-name">Road {{ $road->number }}</span>
                @if($otherCollectorCount)
                  <span class="badge neutral ms-auto" style="font-size:11px;">Shared ({{ $otherCollectorCount }})</span>
                @endif
              </label>
            </div>
          @endforeach
        </div>

        <div class="border-top mt-4 pt-4">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <div>
              <h6 class="mb-0 fw-semibold">Individual Holdings</h6>
              <small class="hint">Select a road above to filter and assign specific holdings.</small>
            </div>
            <div class="d-flex gap-2">
              <button type="button" class="btn btn-outline-secondary btn-sm" id="select-visible-holdings">Select Visible</button>
              <button type="button" class="btn btn-outline-secondary btn-sm" id="clear-visible-holdings">Clear Visible</button>
            </div>
          </div>

          @error('plots')
            <div class="alert alert-danger">{{ $message }}</div>
          @enderror

          <input type="hidden" name="plot_assignments_present" value="1">
          <input type="search" id="holding-search" class="form-control mb-3" placeholder="Search road, holding, flat or resident name">
          <p id="holding-empty" class="hint" role="status">Select a road to view its holdings.</p>

          <div class="row g-2" id="holding-options" style="max-height: 420px; overflow-y: auto;">
            @foreach($holdings as $units)
              @php($plot = $units->first())
              @php($otherAssigned = $units->flatMap(fn ($unit) => $unit->collectors)->where('id', '!=', $collector->id)->isNotEmpty())
              @php($searchText = implode(' ', [$plot->road?->number, $plot->holding_no, $units->pluck('flat_no')->implode(' '), $units->pluck('name')->implode(' ')]))
              <div class="col-md-6 col-lg-4 holding-item" data-road-id="{{ $plot->road_id }}" data-search="{{ $searchText }}">
                <label class="road-option {{ $otherAssigned ? 'road-option-disabled' : '' }}">
                  <input type="checkbox" class="form-check-input road-checkbox holding-checkbox" name="plots[]" value="{{ $plot->id }}"
                         {{ $otherAssigned ? 'disabled' : '' }}
                         {{ $units->pluck('id')->intersect($assignedPlotIds)->isNotEmpty() ? 'checked' : '' }}>
                  <span>
                    <strong style="font-size:13.5px;">Road {{ $plot->road?->number ?? '—' }} · Holding {{ $plot->holding_no ?: '—' }}</strong>
                    <small class="d-block hint">{{ $units->count() }} unit(s) · Flats: {{ $units->pluck('flat_no')->filter()->unique()->implode(', ') ?: '—' }}</small>
                    @if($otherAssigned)
                      <small class="text-danger">Assigned to another collector</small>
                    @endif
                  </span>
                </label>
              </div>
            @endforeach
          </div>
        </div>

        <div class="border-top mt-4 pt-3 d-flex justify-content-end gap-2">
          <a href="{{ route('admin.collectors.index') }}" class="btn btn-outline-secondary px-4">Cancel</a>
          <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i>Save Assignments</button>
        </div>
      </form>
    </div>
  </div>
</section>

<script>
(function () {
  const roads = Array.from(document.querySelectorAll('input[name="roads[]"]'));
  const holdings = Array.from(document.querySelectorAll('.holding-item'));
  const search = document.getElementById('holding-search');
  const empty = document.getElementById('holding-empty');
  const countEl = document.getElementById('selected-roads-count');

  function updateHoldings() {
    const selected = new Set(roads.filter(r => r.checked).map(r => r.value));
    if (countEl) countEl.textContent = selected.size;
    const term = search.value.trim().toLowerCase();
    let visible = 0;

    holdings.forEach(function (item) {
      const show = selected.has(item.dataset.roadId) && item.dataset.search.toLowerCase().includes(term);
      item.hidden = !show;
      item.style.display = show ? '' : 'none';
      if (show) visible++;
    });

    empty.hidden = visible > 0;
    empty.textContent = selected.size === 0
      ? 'Select a road to view its holdings.'
      : 'No holdings found for the selected roads and search.';
  }

  document.getElementById('select-all-roads')?.addEventListener('click', () => {
    roads.forEach(r => r.checked = true);
    updateHoldings();
  });
  document.getElementById('clear-all-roads')?.addEventListener('click', () => {
    roads.forEach(r => r.checked = false);
    updateHoldings();
  });
  document.getElementById('select-visible-holdings')?.addEventListener('click', () => {
    holdings.forEach(item => {
      if (!item.hidden) {
        const cb = item.querySelector('.holding-checkbox');
        if (cb && !cb.disabled) cb.checked = true;
      }
    });
  });
  document.getElementById('clear-visible-holdings')?.addEventListener('click', () => {
    holdings.forEach(item => {
      if (!item.hidden) {
        const cb = item.querySelector('.holding-checkbox');
        if (cb && !cb.disabled) cb.checked = false;
      }
    });
  });

  roads.forEach(road => road.addEventListener('change', updateHoldings));
  search.addEventListener('input', updateHoldings);
  updateHoldings();
})();
</script>
@endsection
