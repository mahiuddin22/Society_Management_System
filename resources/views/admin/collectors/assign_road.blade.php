@extends('admin.layouts.app')

@section('content')
<style>
    .road-option {
        display: flex;
        align-items: center;
        gap: 12px;
        width: 100%;
        min-height: 70px;
        padding: 14px 16px;
        border: 1px solid #dee2e6;
        border-radius: 10px;
        background: #fff;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .road-option:hover {
        border-color: #86b7fe;
        background-color: #f8fbff;
    }

    .road-checkbox {
        width: 24px;
        height: 24px;
        margin: 0;
        cursor: pointer;
        flex-shrink: 0;
    }

    .road-icon {
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        background: #f1f3f5;
        color: #495057;
        font-size: 20px;
        flex-shrink: 0;
    }

    .road-name {
        font-size: 18px;
        font-weight: 500;
        color: #212529;
    }

    .road-option:has(.road-checkbox:checked) {
        border-color: #0dcaf0;
        background-color: #f0f6ff;
    }

    .road-option:has(.road-checkbox:checked) .road-icon {
        background-color: #0dcaf0;
        color: #fff;
    }

    .road-option:has(.road-checkbox:checked) .road-name {
        color: #0dcaf0;
        font-weight: 600;
    }

    .road-option-assigned {
        border-color: #dc3545;
        background-color: #fff1f2;
        cursor: pointer;
    }

    .road-option-assigned:hover {
        border-color: #dc3545;
        background-color: #fff1f2;
    }

    .road-option-assigned .road-icon {
        background-color: #f8d7da;
        color: #b02a37;
    }

    .road-option-assigned .road-name {
        color: #b02a37;
    }
</style>
<div class="card shadow-sm border-0">
    <div class="card-header bg-white p-3 p-md-4">
        <h5 class="mb-1 fw-semibold">Assign Roads and Holdings to Collector</h5>
        <small class="text-muted">
            Select roads to view their holdings for {{ $collector->name }}
        </small>
    </div>


    <div class="card-body p-3 p-md-4">

        <form action="{{ route('admin.collectors.update.road', $collector->id) }}" method="POST">
            @csrf
            @method('PUT')

            <h6 class="mb-3">Roads</h6>
            <div class="row g-3">

                @foreach($roads as $road)
                @php($alreadyAssigned = in_array($road->id, $assignedRoadIds))
                @php($otherCollectorCount = $road->collectors->where('id', '!=', $collector->id)->count())
                <div class="col-md-6 col-lg-4">
                    <label for="road{{ $road->id }}" class="road-option {{ $otherCollectorCount ? 'road-option-assigned' : '' }}">

                        <input class="form-check-input road-checkbox" type="checkbox" name="roads[]" value="{{ $road->id }}"
                            id="road{{ $road->id }}" {{ $alreadyAssigned ? 'checked' : '' }}>

                        <span class="road-icon">
                            <i class="bi bi-signpost-2"></i>
                        </span>

                        <span class="road-name">
                            Road-{{ $road->number }}
                        </span>

                        @if($otherCollectorCount)
                        <span class="badge text-bg-info ms-auto">Also assigned to {{ $otherCollectorCount }}</span>
                        @endif

                    </label>
                </div>
                @endforeach

            </div>

            <div class="border-top mt-4 pt-4">
                <h6>Individual holdings</h6>
                <p class="text-muted">Select a road to show its holdings. A road includes all its holdings. Each holding can be assigned to one collector. Roads can be shared.</p>
                @error('plots')
                <div class="alert alert-danger">{{ $message }}</div>
                @enderror
                <input type="hidden" name="plot_assignments_present" value="1">
                <input type="search" id="holding-search" class="form-control mb-3" placeholder="Search road, holding, flat or name">
                <p id="holding-empty" class="text-muted" role="status">Select a road to view its holdings.</p>
                <div class="row g-2" id="holding-options" style="max-height: 420px; overflow-y: auto;">
                    @foreach($holdings as $units)
                    @php($plot = $units->first())
                    @php($otherAssigned = $units->flatMap(fn ($unit) => $unit->collectors)->where('id', '!=', $collector->id)->isNotEmpty())
                    @php($searchText = implode(' ', [$plot->road?->number, $plot->holding_no, $units->pluck('flat_no')->implode(' '), $units->pluck('name')->implode(' ')]))
                    <div class="col-md-6 col-lg-4 holding-item" data-road-id="{{ $plot->road_id }}" data-search="{{ $searchText }}">
                        <label class="road-option">
                            <input type="checkbox" class="form-check-input road-checkbox" name="plots[]" value="{{ $plot->id }}"
                                {{ $otherAssigned ? 'disabled' : '' }}
                                {{ $units->pluck('id')->intersect($assignedPlotIds)->isNotEmpty() ? 'checked' : '' }}>
                            <span>
                                <strong>Road {{ $plot->road?->number ?? '—' }} · Holding {{ $plot->holding_no ?: '—' }}</strong>
                                <small class="d-block text-muted">{{ $units->count() }} record(s) · Flats {{ $units->pluck('flat_no')->filter()->unique()->implode(', ') ?: '—' }}</small>
                                @if($otherAssigned)
                                <small class="text-info">Assigned to other collectors</small>
                                @endif
                            </span>
                        </label>
                    </div>
                    @endforeach
                </div>
            </div>
            <script>
                (function () {
                    const roads = Array.from(document.querySelectorAll('input[name="roads[]"]'));
                    const holdings = Array.from(document.querySelectorAll('.holding-item'));
                    const search = document.getElementById('holding-search');
                    const empty = document.getElementById('holding-empty');

                    function updateHoldings() {
                        const selected = new Set(roads.filter(road => road.checked).map(road => road.value));
                        const term = search.value.trim().toLowerCase();
                        let visible = 0;

                        holdings.forEach(function (item) {
                            const show = selected.has(item.dataset.roadId)
                                && item.dataset.search.toLowerCase().includes(term);
                            item.hidden = !show;
                            item.style.display = show ? '' : 'none';
                            if (show) visible++;
                        });

                        empty.hidden = visible > 0;
                        empty.textContent = selected.size === 0
                            ? 'Select a road to view its holdings.'
                            : 'No holdings found for the selected roads and search.';
                    }

                    roads.forEach(road => road.addEventListener('change', updateHoldings));
                    search.addEventListener('input', updateHoldings);
                    updateHoldings();
                })();
            </script>

            <div class="border-top mt-4 pt-4 d-flex justify-content-end gap-1">
                <a href="{{ route('admin.collectors.index') }}" class="btn btn-secondary ms-2 px-4">Cancel</a>
                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i>Save Assignments</button>
            </div>

        </form>

    </div>


</div>

@endsection
