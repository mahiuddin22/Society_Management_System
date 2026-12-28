@extends('admin.layouts.app')

@push('styles')
<style>
  /* Custom Dropdown & Picker Popup Menu Styling */
  .road-custom-popup {
    scrollbar-width: thin;
    scrollbar-color: var(--line-strong) transparent;
  }

  .road-custom-popup::-webkit-scrollbar {
    width: 5px;
  }

  .road-custom-popup::-webkit-scrollbar-thumb {
    background: var(--line-strong);
    border-radius: 4px;
  }

  .custom-opt {
    padding: 6px 11px;
    font-size: 12.5px;
    color: var(--ink-700);
    cursor: pointer;
    line-height: 1.4;
    white-space: nowrap;
    transition: background .12s ease, color .12s ease;
  }

  .custom-opt:hover {
    background-color: var(--forest-50);
    color: var(--forest-800);
  }

  .custom-opt.active-opt {
    background-color: var(--forest-100) !important;
    color: var(--forest-900) !important;
    font-weight: 600;
  }

  /* Custom Month/Year Picker (Billing Month filter & Modal) */
  .month-year-popup {
    font-size: 12.5px;
  }

  .my-year-nav-btn {
    border: 0;
    background: transparent;
    color: var(--ink-700);
    font-size: 13px;
    padding: 2px 6px;
    border-radius: var(--radius-s, 6px);
    cursor: pointer;
    line-height: 1;
  }

  .my-year-nav-btn:hover {
    background-color: var(--forest-50);
    color: var(--forest-800);
  }

  .my-month-cell {
    text-align: center;
    padding: 6px 0;
    border-radius: var(--radius-s, 6px);
    cursor: pointer;
    color: var(--ink-700);
    font-size: 12px;
    transition: background .12s ease, color .12s ease;
  }

  .my-month-cell:hover {
    background-color: var(--forest-50);
    color: var(--forest-800);
  }

  .my-month-cell.active-month {
    background-color: var(--forest-800) !important;
    color: #ffffff !important;
    font-weight: 600;
  }

  .my-month-cell.current-month:not(.active-month) {
    border: 1px solid var(--forest-200, var(--line-strong));
  }

  /* Clear Month Badge Button */
  .clear-picker-badge-btn {
    background: var(--paper-100);
    border: 1px solid var(--line);
    color: var(--ink-500);
    font-size: 11px;
    line-height: 1;
    padding: 3px 8px;
    border-radius: 4px;
    cursor: pointer;
    font-weight: 500;
    transition: all 0.15s ease;
    display: inline-flex;
    align-items: center;
    gap: 3px;
  }

  .clear-picker-badge-btn:hover {
    background: var(--forest-50);
    border-color: var(--forest-200);
    color: var(--forest-800);
  }

  /* Custom Calendar Date Picker (Payment Date & Due Date) */
  .date-picker-popup {
    font-size: 12.5px;
  }

  .dp-nav-btn {
    border: 0;
    background: transparent;
    color: var(--ink-700);
    font-size: 13px;
    padding: 2px 6px;
    border-radius: var(--radius-s, 6px);
    cursor: pointer;
    line-height: 1;
  }

  .dp-nav-btn:hover {
    background-color: var(--forest-50);
    color: var(--forest-800);
  }

  .dp-weekday-row {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 2px;
    margin-bottom: 4px;
  }

  .dp-weekday {
    text-align: center;
    font-size: 10.5px;
    font-weight: 600;
    color: var(--ink-500);
    text-transform: uppercase;
    letter-spacing: .03em;
  }

  .dp-day-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 2px;
  }

  .dp-day-cell {
    text-align: center;
    padding: 5px 0;
    border-radius: var(--radius-s, 6px);
    cursor: pointer;
    color: var(--ink-700);
    font-size: 12px;
    transition: background .12s ease, color .12s ease;
  }

  .dp-day-cell:hover {
    background-color: var(--forest-50);
    color: var(--forest-800);
  }

  .dp-day-cell.dp-empty {
    cursor: default;
    pointer-events: none;
  }

  .dp-day-cell.active-day {
    background-color: var(--forest-800) !important;
    color: #ffffff !important;
    font-weight: 600;
  }

  .dp-day-cell.today-day:not(.active-day) {
    border: 1px solid var(--forest-200, var(--line-strong));
  }

  /* Forest Green Custom Pagination */
  .pagination {
    margin-bottom: 0;
    gap: 3px;
  }

  .pagination .page-item .page-link {
    font-size: 12px;
    font-weight: 500;
    color: var(--ink-700);
    background-color: var(--card);
    border: 1px solid var(--line);
    border-radius: var(--radius-s, 6px) !important;
    padding: 4px 9px;
    min-width: 28px;
    height: 28px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    line-height: 1;
    transition: all 0.15s ease;
    box-shadow: none !important;
  }

  .pagination .page-item .page-link:hover {
    background-color: var(--forest-50);
    border-color: var(--forest-100);
    color: var(--forest-900);
  }

  .pagination .page-item.active .page-link {
    background-color: var(--forest-800) !important;
    border-color: var(--forest-900) !important;
    color: #ffffff !important;
    font-weight: 600;
  }

  .pagination .page-item.disabled .page-link {
    color: var(--ink-500);
    background-color: var(--paper-50);
    border-color: var(--line);
    opacity: 0.6;
  }

  #regenerateTrxBtn:hover {
    color: var(--forest-800) !important;
    background-color: var(--forest-50) !important;
  }

  /* Mobile Responsive Modal Dialog Fix */
  @media (max-width: 576px) {

    #payModal .modal-dialog,
    #generateModal .modal-dialog {
      margin: 0.75rem auto !important;
      max-width: calc(100% - 1.25rem) !important;
    }

    #payModal .modal-footer,
    #generateModal .modal-footer {
      padding-right: 1rem !important;
    }

    #payModal .modal-footer .btn-primary,
    #generateModal .modal-footer .btn-primary {
      margin-right: 0 !important;
    }
  }
</style>
@endpush

@section('content')
<section class="panel active" id="panel-bills">

  @if(!empty($overdueBillsCount) && $overdueBillsCount > 0)
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 px-3 py-2 mb-3 rounded-2" style="background: #fee2e2; border: 1px solid #ef444440; color: #991b1b;">
      <div class="small fw-medium">
        <i class="bi bi-clock-history me-1"></i>
        <strong>Overdue Alert:</strong> {{ $overdueBillsCount }} bill(s) totaling <strong>৳{{ number_format((float) ($overdueAmount ?? 0), 2) }}</strong> have passed their due date and are marked as <strong>Overdue</strong>.
      </div>
      <a href="{{ route('admin.bills.index', ['status' => 'Overdue']) }}" class="btn btn-sm" style="background: #991b1b; color: #ffffff; font-size: 12px;">
        View Overdue
      </a>
    </div>
  @endif

  @if(!empty($missingFlatUnitsCount) && $missingFlatUnitsCount > 0)
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 px-3 py-2 mb-3 rounded-2" style="background: #fef3c7; border: 1px solid #f59e0b40; color: #92400e;">
      <div class="small fw-medium">
        <i class="bi bi-exclamation-triangle-fill me-1"></i>
        <strong>{{ $missingFlatUnitsCount }}</strong> active unit(s) still have <strong>Flat Nos Missing</strong>. Bills are generated as normal, please update their flat numbers in Units &amp; Members.
      </div>
      <a href="{{ route('admin.plot-and-units.index') }}" class="btn btn-sm" style="background: #92400e; color: #ffffff; font-size: 12px;">
        Review Units
      </a>
    </div>
  @endif

  <!-- {{-- 1. Filter Bar & Action Header --}} -->
  <div class="row align-items-center g-2 mb-4">

    {{-- Left: Filter Trigger Button with Popover Panel --}}
    <div class="col-12 col-md-7">
      <form action="{{ route('admin.bills.index') }}" method="GET" autocomplete="off" id="filterForm">
        <div class="d-flex align-items-center gap-2">

          <!-- {{-- Active Filter Counter --}} -->
          @php
          $activeAdvancedFiltersCount = collect(['search', 'month', 'status', 'road_number', 'plot_type_id'])
          ->filter(fn($key) => request()->filled($key))
          ->count();
          @endphp

          <!-- {{-- Filter Trigger Button --}} -->
          <div class="position-relative flex-shrink-0" id="filterPopoverWrapper">
            <button
              type="button"
              class="btn {{ $activeAdvancedFiltersCount > 0 ? 'btn-primary' : 'btn-ghost' }} d-inline-flex align-items-center gap-2 px-3"
              id="toggleFilterPopupBtn"
              title="Toggle filters"
              style="border: 1px solid {{ $activeAdvancedFiltersCount > 0 ? 'transparent' : 'var(--line)' }}; height: 38px;">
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

              @if($activeAdvancedFiltersCount > 0)
              <span class="badge rounded-pill bg-white text-dark ms-1" style="font-size: 10px; padding: 2px 5px;">
                {{ $activeAdvancedFiltersCount }}
              </span>
              @endif
            </button>

            <!-- {{-- Floating Filter Popover Panel --}} -->
            <div
              id="filterPopupPanel"
              class="shadow-lg p-3 rounded-2"
              style="
                display: none;
                position: absolute;
                top: calc(100% + 8px);
                left: 0;
                right: auto;
                width: 290px;
                max-width: 90vw;
                background: var(--card);
                border: 1px solid var(--line-strong);
                box-shadow: 0 10px 25px -5px rgba(23, 56, 34, 0.18);
                z-index: 1060;
              ">
              <div class="d-flex align-items-center justify-content-between pb-2 mb-3 border-bottom">
                <span class="fw-bold small" style="color: var(--ink-900); font-size: 13px;">Filter Ledger</span>
                <button type="button" class="btn btn-ghost p-0 border-0 text-muted" id="closeFilterPopupBtn" style="font-size: 18px; line-height: 1;">
                  &times;
                </button>
              </div>

              <div class="d-flex flex-column gap-3">

                <!-- {{-- 1. Search Query Input --}} -->
                <div>
                  <label class="form-label fw-semibold small mb-1" style="font-size: 11.5px; color: var(--ink-800);">Search Query</label>
                  <div class="position-relative w-100">
                    <input
                      type="text"
                      class="input w-100"
                      name="search"
                      value="{{ request('search') }}"
                      placeholder="Bill #, holding, phone..."
                      style="font-size: 12.5px; padding-left: 28px;">
                    <span class="position-absolute top-50 start-0 translate-middle-y ps-2 text-muted" style="pointer-events: none;">
                      <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="7" />
                        <path d="m21 21-4.3-4.3" />
                      </svg>
                    </span>
                  </div>
                </div>

                <!-- {{-- 2. Billing Month: Custom Year/Month Picker --}} -->
                <div>
                  <div class="d-flex align-items-center justify-content-between mb-1">
                    <label class="form-label fw-semibold small mb-0" style="font-size: 11.5px; color: var(--ink-800);">Billing Month</label>
                    <button type="button" class="clear-picker-badge-btn" id="clearFilterMonthBtn" title="Clear selected month">
                      <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                      </svg>
                      <span>Clear</span>
                    </button>
                  </div>
                  <div class="position-relative month-picker-container w-100" id="filterMonthPickerWrapper">
                    <input
                      type="text"
                      id="filterMonthDisplay"
                      class="input w-100"
                      placeholder="Select Month"
                      autocomplete="off"
                      readonly
                      style="cursor: pointer; padding-right: 28px; background-color: var(--card); font-size: 12.5px; color: var(--ink-700); user-select: none;">
                    <span class="position-absolute top-50 end-0 translate-middle-y pe-2 text-muted" style="pointer-events: none; opacity: .65;">
                      <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <path d="m6 9 6 6 6-6" />
                      </svg>
                    </span>

                    <div
                      id="filterMonthDropdown"
                      class="month-year-popup road-custom-popup"
                      style="
                        display: none;
                        position: absolute;
                        top: calc(100% + 4px);
                        left: 0;
                        width: 230px;
                        max-width: 90vw;
                        background: var(--card);
                        border: 1px solid var(--line);
                        border-radius: var(--radius-s);
                        box-shadow: 0 4px 14px rgba(23, 56, 34, 0.08);
                        z-index: 1075;
                        padding: 10px;
                      ">
                      <div class="d-flex align-items-center justify-content-between mb-2">
                        <button type="button" class="my-year-nav-btn" id="filterMonthYearPrev">&laquo;</button>
                        <span class="fw-semibold" id="filterMonthYearLabel" style="font-size: 13px; color: var(--ink-900);"></span>
                        <button type="button" class="my-year-nav-btn" id="filterMonthYearNext">&raquo;</button>
                      </div>
                      <div class="d-grid" id="filterMonthGrid" style="grid-template-columns: repeat(3, 1fr); gap: 4px;"></div>
                    </div>

                    <input type="hidden" name="month" id="filterMonthHidden" value="{{ request('month', '') }}">
                  </div>
                </div>

                <!-- {{-- 3. Payment Status: Custom Select Dropdown --}} -->
                <div>
                  <label class="form-label fw-semibold small mb-1" style="font-size: 11.5px; color: var(--ink-800);">Payment Status</label>
                  <div class="position-relative status-picker-container w-100">
                    @php
                    $currentStatus = request('status', '');
                    @endphp
                    <input
                      type="text"
                      id="statusSearchInput"
                      class="input w-100"
                      placeholder="All Statuses"
                      value="{{ $currentStatus ? $currentStatus : 'All Statuses' }}"
                      autocomplete="off"
                      readonly
                      style="cursor: pointer; padding-right: 28px; background-color: var(--card); font-size: 12.5px; color: var(--ink-700); user-select: none;">
                    <span class="position-absolute top-50 end-0 translate-middle-y pe-2 text-muted" style="pointer-events: none; opacity: .65;">
                      <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <path d="m6 9 6 6 6-6" />
                      </svg>
                    </span>

                    <div
                      id="statusDropdownMenu"
                      class="road-custom-popup"
                      style="
                        display: none;
                        position: absolute;
                        top: calc(100% - 1px);
                        left: 0;
                        width: 100%;
                        max-height: 155px;
                        overflow-y: auto;
                        background: var(--card);
                        border: 1px solid var(--line);
                        border-top-left-radius: 0;
                        border-top-right-radius: 0;
                        border-bottom-left-radius: var(--radius-s);
                        border-bottom-right-radius: var(--radius-s);
                        box-shadow: 0 4px 14px rgba(23, 56, 34, 0.08);
                        z-index: 1070;
                        padding: 3px 0;
                      ">
                      <div class="custom-opt {{ !$currentStatus ? 'active-opt' : '' }}" data-val="" data-label="All Statuses">
                        All Statuses
                      </div>
                      @foreach(['Unpaid', 'Partial', 'Paid'] as $st)
                      <div
                        class="custom-opt {{ $currentStatus === $st ? 'active-opt' : '' }}"
                        data-val="{{ $st }}"
                        data-label="{{ $st }}">
                        {{ $st }}
                      </div>
                      @endforeach
                    </div>

                    <input type="hidden" name="status" id="statusHiddenValue" value="{{ $currentStatus }}">
                  </div>
                </div>

                <!-- {{-- 4. Road Picker (Custom Select) --}} -->
                <div>
                  <label class="form-label fw-semibold small mb-1" style="font-size: 11.5px; color: var(--ink-800);">Road</label>
                  <div class="position-relative road-picker-container w-100">
                    <input
                      type="text"
                      id="roadSearchInput"
                      class="input w-100"
                      placeholder="All Roads"
                      value="{{ request('road_number') ? 'Road ' . request('road_number') : '' }}"
                      autocomplete="off"
                      readonly
                      style="cursor: pointer; padding-right: 28px; background-color: var(--card); font-size: 12.5px; color: var(--ink-700); user-select: none;">
                    <span class="position-absolute top-50 end-0 translate-middle-y pe-2 text-muted" style="pointer-events: none; opacity: .65;">
                      <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <path d="m6 9 6 6 6-6" />
                      </svg>
                    </span>

                    <div
                      id="roadDropdownMenu"
                      class="road-custom-popup"
                      style="
                        display: none;
                        position: absolute;
                        top: calc(100% - 1px);
                        left: 0;
                        width: 100%;
                        max-height: 155px;
                        overflow-y: auto;
                        background: var(--card);
                        border: 1px solid var(--line);
                        border-top-left-radius: 0;
                        border-top-right-radius: 0;
                        border-bottom-left-radius: var(--radius-s);
                        border-bottom-right-radius: var(--radius-s);
                        box-shadow: 0 4px 14px rgba(23, 56, 34, 0.08);
                        z-index: 1070;
                        padding: 3px 0;
                      ">
                      <div class="custom-opt {{ !request('road_number') ? 'active-opt' : '' }}" data-val="" data-label="All Roads">
                        All Roads
                      </div>
                      @if(isset($roads))
                      @foreach ($roads as $road)
                      <div
                        class="custom-opt {{ (string)request('road_number') === (string)$road->number ? 'active-opt' : '' }}"
                        data-val="{{ $road->number }}"
                        data-label="Road {{ $road->number }}">
                        Road {{ $road->number }}
                      </div>
                      @endforeach
                      @endif
                    </div>

                    <input type="hidden" name="road_number" id="roadHiddenValue" value="{{ request('road_number') }}">
                  </div>
                </div>

                <!-- {{-- 5. Plot Type Picker (Custom Select) --}} -->
                <div>
                  <label class="form-label fw-semibold small mb-1" style="font-size: 11.5px; color: var(--ink-800);">Plot Type</label>
                  <div class="position-relative plot-type-picker-container w-100">
                    @php
                    $selectedPlotTypeName = '';
                    if (request('plot_type_id') && isset($plotTypes)) {
                    $foundType = $plotTypes->firstWhere('id', request('plot_type_id'));
                    $selectedPlotTypeName = $foundType ? $foundType->name : '';
                    }
                    @endphp
                    <input
                      type="text"
                      id="plotTypeSearchInput"
                      class="input w-100"
                      placeholder="All Types"
                      value="{{ $selectedPlotTypeName }}"
                      autocomplete="off"
                      readonly
                      style="cursor: pointer; padding-right: 28px; background-color: var(--card); font-size: 12.5px; color: var(--ink-700); user-select: none;">
                    <span class="position-absolute top-50 end-0 translate-middle-y pe-2 text-muted" style="pointer-events: none; opacity: .65;">
                      <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <path d="m6 9 6 6 6-6" />
                      </svg>
                    </span>

                    <div
                      id="plotTypeDropdownMenu"
                      class="road-custom-popup"
                      style="
                        display: none;
                        position: absolute;
                        top: calc(100% - 1px);
                        left: 0;
                        width: 100%;
                        max-height: 155px;
                        overflow-y: auto;
                        background: var(--card);
                        border: 1px solid var(--line);
                        border-top-left-radius: 0;
                        border-top-right-radius: 0;
                        border-bottom-left-radius: var(--radius-s);
                        border-bottom-right-radius: var(--radius-s);
                        box-shadow: 0 4px 14px rgba(23, 56, 34, 0.08);
                        z-index: 1070;
                        padding: 3px 0;
                      ">
                      <div class="custom-opt {{ !request('plot_type_id') ? 'active-opt' : '' }}" data-val="" data-label="All Types">
                        All Types
                      </div>
                      @if(isset($plotTypes))
                      @foreach ($plotTypes as $type)
                      <div
                        class="custom-opt {{ (string)request('plot_type_id') === (string)$type->id ? 'active-opt' : '' }}"
                        data-val="{{ $type->id }}"
                        data-label="{{ $type->name }}">
                        {{ $type->name }}
                      </div>
                      @endforeach
                      @endif
                    </div>

                    <input type="hidden" name="plot_type_id" id="plotTypeHiddenValue" value="{{ request('plot_type_id') }}">
                  </div>
                </div>

                <!-- {{-- Apply & Reset Buttons Inside Popup --}} -->
                <div class="pt-2 border-top d-flex gap-2">
                  <button type="submit" class="btn btn-primary w-100 justify-content-center py-2 small" style="font-size: 13px;">
                    Apply Filters
                  </button>
                  @if($activeAdvancedFiltersCount > 0)
                  <a href="{{ route('admin.bills.index') }}" class="btn btn-secondary justify-content-center py-2 px-3 small" title="Clear all filters" style="font-size: 13px;">
                    Reset
                  </a>
                  @endif
                </div>

              </div>
            </div>
          </div>

          <!-- Quick Clear Link outside -->
          @if($activeAdvancedFiltersCount > 0)
          <a href="{{ route('admin.bills.index') }}" class="btn btn-ghost px-2 text-muted" title="Clear all filters" style="height: 38px; line-height: 24px; font-size: 13px;">
            Reset
          </a>
          @endif

        </div>
      </form>
    </div>

    <!-- Right: Run Cycle Action Button -->
    <div class="col-12 col-md-5 text-md-end mt-2 mt-md-0">
      @if(hasPermission('bill_generator','send_sms'))
      <form action="{{ route('admin.bills.send.messages') }}" method="POST" class="d-inline send-message-form">
        @csrf
        <button type="submit" class="btn btn-primary d-flex d-md-inline-flex justify-content-center align-items-center gap-2 text-nowrap" style="height: 38px;">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="2" y="4" width="20" height="16" rx="2"></rect>
            <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>
          </svg>
          <span>Send Message to Members</span>
        </button>
      </form>
      @endif
      @if(hasPermission('bill_generator','create'))
      <button type="button" class="btn btn-primary d-flex d-md-inline-flex justify-content-center align-items-center gap-2 text-nowrap" style="height: 38px;" data-bs-toggle="modal" data-bs-target="#generateModal">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
          <circle cx="12" cy="12" r="3"></circle>
          <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
        </svg>
        <span>Run Billing Cycle</span>
      </button>
    </div>
    @endif
  </div>

  <!-- 2. Compact Overview Metric Row (5-Columns) -->
  <div class="row row-cols-2 row-cols-sm-3 row-cols-lg-5 g-2 mb-3">

    <!-- Metric 1: Total Invoiced -->
    <div class="col">
      <div class="card p-2 h-100 d-flex flex-column justify-content-between" style="background: var(--card); border: 1px solid var(--line); border-radius: var(--radius-s);">
        <div class="d-flex align-items-center justify-content-between mb-1">
          <span class="fw-bold text-truncate" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; color: var(--ink-700);">
            Total Billed
          </span>
          <span class="badge green px-1 py-0" style="font-size: 10px; line-height: 1.4;">{{ $bills->total() }}</span>
        </div>
        <div class="d-flex align-items-baseline gap-1" style="font-family: var(--font-ledger);">
          <span class="fw-bold" style="font-size: 16px; color: var(--forest-800);">
            ৳{{ number_format($stats['total_billed'] ?? 0) }}
          </span>
          <span class="hint small" style="font-size: 10px; color: var(--ink-500);">/ month</span>
        </div>
      </div>
    </div>

    <!-- Metric 2: Collected -->
    <div class="col">
      <div class="card p-2 h-100 d-flex flex-column justify-content-between" style="background: var(--card); border: 1px solid var(--line); border-radius: var(--radius-s);">
        <div class="d-flex align-items-center justify-content-between mb-1">
          <span class="fw-bold text-truncate" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; color: var(--ink-700);">
            Collected
          </span>
          <span class="badge green px-1 py-0" style="font-size: 10px; line-height: 1.4;">Paid</span>
        </div>
        <div class="d-flex align-items-baseline gap-1" style="font-family: var(--font-ledger);">
          <span class="fw-bold" style="font-size: 16px; color: var(--forest-800);">
            ৳{{ number_format($stats['total_paid'] ?? 0) }}
          </span>
          <span class="hint small" style="font-size: 10px; color: var(--ink-500);">received</span>
        </div>
      </div>
    </div>

    <!-- Metric 3: Pending Balance -->
    <div class="col">
      <div class="card p-2 h-100 d-flex flex-column justify-content-between" style="background: var(--card); border: 1px solid var(--line); border-radius: var(--radius-s);">
        <div class="d-flex align-items-center justify-content-between mb-1">
          <span class="fw-bold text-truncate" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; color: var(--ink-700);">
            Pending Due
          </span>
          <span class="badge yellow px-1 py-0" style="font-size: 10px; line-height: 1.4;">Due</span>
        </div>
        <div class="d-flex align-items-baseline gap-1" style="font-family: var(--font-ledger);">
          <span class="fw-bold text-danger" style="font-size: 16px;">
            ৳{{ number_format(max(0, ($stats['total_billed'] ?? 0) - ($stats['total_paid'] ?? 0))) }}
          </span>
          <span class="hint small" style="font-size: 10px; color: var(--ink-500);">to collect</span>
        </div>
      </div>
    </div>

    <!-- {{-- Metric 4: Unpaid Holdings --}} -->
    <div class="col">
      <div class="card p-2 h-100 d-flex flex-column justify-content-between" style="background: var(--card); border: 1px solid var(--line); border-radius: var(--radius-s);">
        <div class="d-flex align-items-center justify-content-between mb-1">
          <span class="fw-bold text-truncate" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; color: var(--ink-700);">
            Unpaid Units
          </span>
          <span class="badge red px-1 py-0" style="font-size: 10px; line-height: 1.4;">Attention</span>
        </div>
        <div class="d-flex align-items-baseline gap-1" style="font-family: var(--font-ledger);">
          <span class="fw-bold" style="font-size: 16px; color: var(--ink-900);">
            {{ $stats['unpaid_count'] ?? 0 }}
          </span>
          <span class="hint small" style="font-size: 10px; color: var(--ink-500);">units</span>
        </div>
      </div>
    </div>

    <!-- {{-- Metric 5: Collection Rate --}} -->
    <div class="col">
      <div class="card p-2 h-100 d-flex flex-column justify-content-between" style="background: var(--card); border: 1px solid var(--line); border-radius: var(--radius-s);">
        @php
        $collectionPercentage = ($stats['total_billed'] ?? 0) > 0
        ? round((($stats['total_paid'] ?? 0) / $stats['total_billed']) * 100, 1)
        : 0;
        @endphp
        <div class="d-flex align-items-center justify-content-between mb-1">
          <span class="fw-bold text-truncate" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; color: var(--ink-700);">
            Efficiency
          </span>
          <span class="badge green px-1 py-0" style="font-size: 10px; line-height: 1.4;">Target</span>
        </div>
        <div class="d-flex align-items-baseline gap-1" style="font-family: var(--font-ledger);">
          <span class="fw-bold" style="font-size: 16px; color: var(--forest-800);">
            {{ $collectionPercentage }}%
          </span>
          <span class="hint small" style="font-size: 10px; color: var(--ink-500);">released</span>
        </div>
      </div>
    </div>

  </div>

  <!-- {{-- 3. Register Ledger Table --}} -->
  <div class="card p-0 overflow-hidden">
    <div class="table-wrap">
      <table class="ledger text-nowrap w-100">
        <thead>
          <tr>
            <th>SL</th>
            <th>Image</th>
            <th>Bill / Date</th>
            <th>Resident / Contact</th>
            <th>Road / Holding</th>
            <th>Units &amp; Rate</th>
            <th class="num">Net Due</th>
            <th>Status</th>
            @if(hasPermission('bill_generator','collect'))
            <th class="text-end pe-3">Action</th>
            @endif
          </tr>
        </thead>
        <tbody>
          @forelse($bills as $bill)
          <tr>
            <td>{{ $bills->firstItem() + $loop->index }}</td>
            <td class="text-center">
                <img src="{{ $bill->plotAndUnit?->user?->profile_image && file_exists(public_path($bill->plotAndUnit->user->profile_image)) ? asset($bill->plotAndUnit->user->profile_image) : asset('assets/images/default-user.svg') }}" alt="{{ $bill->plotAndUnit?->name }}" class="rounded-circle" style="width: 36px; height: 36px; object-fit: cover;">
            </td>
            <!-- 1. Bill / Date -->
            <td>
              <div class="fw-bold font-monospace" style="color: var(--forest-900);">{{ $bill->bill_number }}</div>
              <span class="hint small" style="font-size: 11px;">Month: {{ \Carbon\Carbon::parse($bill->billing_month)->format('Y-M') }} &bull; Due: {{ $bill->due_date->format('d M') }}</span>
            </td>

            <!-- 2. Holding & Resident -->
            <td>
              <div class="fw-medium text-dark">{{ $bill->plotAndUnit->name ?? '—' }}</div>
              <span class="hint small">{{ $bill->plotAndUnit->phone ?? '—' }}</span>
            </td>

            <!-- 3. Type -->
            <td>
              <div>{{ $bill->plot_type_name }}</div>
              <span class="hint small">Road: {{ $bill->plotAndUnit->road->number ?? '-' }} &bull; {{ $bill->plotAndUnit->holding_no ?? '-' }}</span>
            </td>

            <!-- 4. Units & Rate -->
            <td>
              <div>{{ $bill->billing_units }} unit(s) &times; {{ number_format($bill->rate_snapshot) }}৳</div>
              @if($bill->discount_snapshot > 0)
              <div class="text-muted" style="font-size: 10px;">Disc: -৳{{ number_format($bill->discount_snapshot) }}</div>
              @endif
            </td>

            <!-- 5. Net Due -->
            <td class="num">
              <div><span class="fw-bold">{{ number_format($bill->due_balance, 2) }}</span>৳</div>
              <div class="hint" style="font-size: 10px;">Paid: {{ number_format($bill->paid_amount, 2) }}৳</div>
            </td>

            <!-- 6. Status -->
            <td>
              @if($bill->status === 'Paid')
              <span class="badge green"><i class="dot"></i>Paid</span>
              @elseif($bill->status === 'Partial')
              <span class="badge gold"><i class="dot"></i>Partial</span>
              @elseif($bill->status === 'Overdue')
              <span class="badge red"><i class="dot"></i>Overdue</span>
              @else
              <span class="badge red"><i class="dot"></i>Unpaid</span>
              @endif
            </td>

            <!-- 7. Action -->
            @if(hasPermission('bill_generator','collect'))
            <td class="text-end pe-3">
              @if($bill->due_balance > 0)
              <button type="button"
                class="btn btn-primary btn-sm py-1 px-2"
                style="font-size: 12px;"
                onclick="openPaymentModal({{ $bill->id }}, '{{ $bill->bill_number }}', {{ $bill->due_balance }})">
                Collect
              </button>
              @else
              <span class="text-muted small"><i class="bi bi-check-all text-success"></i> Settled</span>
              @endif
            </td>
            @endif
          </tr>
          @empty
          <tr>
            <td colspan="{{ hasPermission('bill_generator','collect') ? 8 : 7 }}" class="text-center py-5 text-muted">
              <div class="empty-note">No billing records found for this criteria.</div>
            </td>
          </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @if($bills->hasPages())
    <div class="pagination-footer px-3 py-2 border-top d-flex align-items-center justify-content-between flex-wrap gap-2">
      <div class="hint small text-muted" style="font-size: 12px;">
        Showing <span class="fw-semibold text-dark">{{ $bills->firstItem() }}</span> to <span class="fw-semibold text-dark">{{ $bills->lastItem() }}</span> of <span class="fw-semibold text-dark">{{ $bills->total() }}</span> results
      </div>
      <div>
        {{ $bills->onEachSide(1)->links('pagination::bootstrap-5') }}
      </div>
    </div>
    @endif
  </div>

</section>

<!-- Modal 1: Generate Billing Run (With Custom Month Picker & Formatted Due Date) -->
<div class="modal fade" id="generateModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered" style="max-width: 420px;">
    <form action="{{ route('admin.bills.generate') }}" method="POST" class="modal-content border-0 shadow">
      @csrf
      <div class="modal-header py-2 px-3 border-bottom" style="background: var(--paper-100);">
        <h6 class="modal-title fw-bold" style="color: var(--forest-900);">Generate Monthly Cycle</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-3">

        <!-- Billing Month: Custom Grid Picker (Matches Filter Design Exactly) -->
        <div class="mb-3">
          <label class="form-label small fw-semibold mb-1">Billing Month</label>
          <div class="position-relative month-picker-container w-100" id="genMonthPickerWrapper">
            <input
              type="text"
              id="displayBillingMonth"
              class="input w-100"
              placeholder="Select Month"
              autocomplete="off"
              readonly
              style="cursor: pointer; padding-right: 28px; background-color: var(--card); font-size: 12.5px; color: var(--ink-700); user-select: none;"
              required>
            <span class="position-absolute top-50 end-0 translate-middle-y pe-2 text-muted" style="pointer-events: none; opacity: .65;">
              <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                <path d="m6 9 6 6 6-6" />
              </svg>
            </span>

            <div
              id="genMonthDropdown"
              class="month-year-popup road-custom-popup"
              style="
                display: none;
                position: absolute;
                top: calc(100% + 4px);
                left: 0;
                width: 230px;
                max-width: 90vw;
                background: var(--card);
                border: 1px solid var(--line);
                border-radius: var(--radius-s);
                box-shadow: 0 4px 14px rgba(23, 56, 34, 0.08);
                z-index: 1075;
                padding: 10px;
              ">
              <div class="d-flex align-items-center justify-content-between mb-2">
                <button type="button" class="my-year-nav-btn" id="genMonthYearPrev">&laquo;</button>
                <span class="fw-semibold" id="genMonthYearLabel" style="font-size: 13px; color: var(--ink-900);"></span>
                <button type="button" class="my-year-nav-btn" id="genMonthYearNext">&raquo;</button>
              </div>
              <div class="d-grid" id="genMonthGrid" style="grid-template-columns: repeat(3, 1fr); gap: 4px;"></div>
            </div>

            <input
              type="hidden"
              name="billing_month"
              id="nativeBillingMonth"
              value="{{ now()->format('Y-m') }}"
              required>
          </div>
        </div>

        <!-- Due Date: Custom Calendar Picker (Displays e.g. "10 November, 2026") -->
        <div class="mb-3">
          <label class="form-label small fw-semibold mb-1">Due Date</label>
          <div class="position-relative date-picker-container w-100" id="genDueDatePickerWrapper">
            <input
              type="text"
              id="displayDueDate"
              class="input w-100"
              placeholder="Select Date"
              autocomplete="off"
              readonly
              style="cursor: pointer; padding-right: 28px; background-color: var(--card); font-size: 12.5px; color: var(--ink-700); user-select: none;"
              required>
            <span class="position-absolute top-50 end-0 translate-middle-y pe-2 text-muted" style="pointer-events: none; opacity: .65;">
              <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                <path d="m6 9 6 6 6-6" />
              </svg>
            </span>

            <div
              id="genDueDateDropdown"
              class="date-picker-popup road-custom-popup"
              style="
                display: none;
                position: absolute;
                top: calc(100% + 4px);
                left: 0;
                width: 240px;
                max-width: 90vw;
                background: var(--card);
                border: 1px solid var(--line);
                border-radius: var(--radius-s);
                box-shadow: 0 4px 14px rgba(23, 56, 34, 0.08);
                z-index: 1075;
                padding: 10px;
              ">
              <div class="d-flex align-items-center justify-content-between mb-2">
                <button type="button" class="dp-nav-btn" id="genDueDatePrev">&laquo;</button>
                <span class="fw-semibold" id="genDueDateMonthYearLabel" style="font-size: 13px; color: var(--ink-900);"></span>
                <button type="button" class="dp-nav-btn" id="genDueDateNext">&raquo;</button>
              </div>
              <div class="dp-weekday-row">
                <span class="dp-weekday">Su</span>
                <span class="dp-weekday">Mo</span>
                <span class="dp-weekday">Tu</span>
                <span class="dp-weekday">We</span>
                <span class="dp-weekday">Th</span>
                <span class="dp-weekday">Fr</span>
                <span class="dp-weekday">Sa</span>
              </div>
              <div class="dp-day-grid" id="genDueDateGrid"></div>
            </div>

            <input
              type="hidden"
              name="due_date"
              id="nativeDueDate"
              value="{{ now()->day(20)->toDateString() }}"
              required>
          </div>
        </div>

        <p class="hint small mb-0" style="font-size: 11.5px;">Existing holdings for this month are automatically skipped to avoid double invoicing.</p>
      </div>
      <div class="modal-footer py-2 px-3 border-top d-flex justify-content-end align-items-center gap-2">
        <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary m-0">Run Generation</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal 2: Collect Payment -->
<div class="modal fade" id="payModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered" style="max-width: 400px;">
    <form id="payForm" method="POST" class="modal-content border-0 shadow">
      @csrf
      <div class="modal-header py-2 px-3 border-bottom" style="background: var(--paper-100);">
        <h6 class="modal-title fw-bold" id="payModalTitle" style="color: var(--forest-900);">Record Payment</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <!-- Modal Body -->
      <div class="modal-body p-3">
        <div class="mb-2">
          <label class="form-label small fw-semibold">Payment Amount (৳)</label>
          <input type="number" step="0.01" name="amount" id="payAmountInput" class="input w-100" required>
        </div>

        <!-- Payment Date: Custom Calendar Picker -->
        <div class="mb-2">
          <label class="form-label fw-semibold small mb-1">Payment Date</label>
          <div class="position-relative date-picker-container w-100" id="payDatePickerWrapper">
            <input
              type="text"
              id="displayPaymentDate"
              class="input w-100"
              placeholder="Select Date"
              autocomplete="off"
              readonly
              style="cursor: pointer; padding-right: 28px; background-color: var(--card); font-size: 12.5px; color: var(--ink-700); user-select: none;">
            <span class="position-absolute top-50 end-0 translate-middle-y pe-2 text-muted" style="pointer-events: none; opacity: .65;">
              <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                <path d="m6 9 6 6 6-6" />
              </svg>
            </span>

            <div
              id="paymentDateDropdown"
              class="date-picker-popup road-custom-popup"
              style="
                display: none;
                position: absolute;
                top: calc(100% + 4px);
                left: 0;
                width: 240px;
                max-width: 90vw;
                background: var(--card);
                border: 1px solid var(--line);
                border-radius: var(--radius-s);
                box-shadow: 0 4px 14px rgba(23, 56, 34, 0.08);
                z-index: 1075;
                padding: 10px;
              ">
              <div class="d-flex align-items-center justify-content-between mb-2">
                <button type="button" class="dp-nav-btn" id="paymentDatePrev">&laquo;</button>
                <span class="fw-semibold" id="paymentDateMonthYearLabel" style="font-size: 13px; color: var(--ink-900);"></span>
                <button type="button" class="dp-nav-btn" id="paymentDateNext">&raquo;</button>
              </div>
              <div class="dp-weekday-row">
                <span class="dp-weekday">Su</span>
                <span class="dp-weekday">Mo</span>
                <span class="dp-weekday">Tu</span>
                <span class="dp-weekday">We</span>
                <span class="dp-weekday">Th</span>
                <span class="dp-weekday">Fr</span>
                <span class="dp-weekday">Sa</span>
              </div>
              <div class="dp-day-grid" id="paymentDateGrid"></div>
            </div>

            <input type="hidden" name="payment_date" id="nativePaymentDate" value="{{ now()->toDateString() }}">
          </div>
        </div>

        <!-- Payment Method: Custom Select Dropdown -->
        <div class="mb-2">
          <label class="form-label small fw-semibold">Method</label>
          <div class="position-relative method-picker-container w-100">
            <input
              type="text"
              id="payMethodInput"
              class="input w-100"
              placeholder="Select Method"
              value="Cash"
              autocomplete="off"
              readonly
              style="cursor: pointer; padding-right: 28px; background-color: var(--card); font-size: 12.5px; color: var(--ink-700); user-select: none;">
            <span class="position-absolute top-50 end-0 translate-middle-y pe-2 text-muted" style="pointer-events: none; opacity: .65;">
              <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                <path d="m6 9 6 6 6-6" />
              </svg>
            </span>

            <div
              id="payMethodDropdownMenu"
              class="road-custom-popup"
              style="
                display: none;
                position: absolute;
                top: calc(100% - 1px);
                left: 0;
                width: 100%;
                max-height: 160px;
                overflow-y: auto;
                background: var(--card);
                border: 1px solid var(--line);
                border-top-left-radius: 0;
                border-top-right-radius: 0;
                border-bottom-left-radius: var(--radius-s);
                border-bottom-right-radius: var(--radius-s);
                box-shadow: 0 4px 14px rgba(23, 56, 34, 0.08);
                z-index: 1070;
                padding: 3px 0;
              ">
              @foreach(['Cash', 'bKash', 'Nagad', 'Bank Transfer', 'Cheque'] as $methodOpt)
              <div class="custom-opt {{ $methodOpt === 'Cash' ? 'active-opt' : '' }}" data-val="{{ $methodOpt }}" data-label="{{ $methodOpt }}">
                {{ $methodOpt }}
              </div>
              @endforeach
            </div>

            <input type="hidden" name="method" id="payMethodHidden" value="Cash">
          </div>
        </div>

        <!-- Transaction / Slip Ref -->
        <div class="mb-1">
          <label class="form-label small fw-semibold mb-1">
            Transaction / Slip Ref
            <span class="text-muted fw-normal" style="font-size: 11px;">(Optional)</span>
          </label>
          <div class="position-relative w-100">
            <input
              type="text"
              name="transaction_ref"
              id="payTrxRefInput"
              class="input w-100 font-monospace"
              placeholder="Auto-generated if left blank"
              style="padding-right: 32px;">
            <button
              type="button"
              id="regenerateTrxBtn"
              onclick="generateTrxRef()"
              title="Generate reference"
              tabindex="-1"
              style="
                position: absolute;
                right: 11px;
                top: 50%;
                transform: translateY(-50%);
                border: 0 !important;
                background: transparent !important;
                box-shadow: none !important;
                padding: 0 !important;
                margin: 0 !important;
                width: 16px;
                height: 16px;
                display: flex;
                align-items: center;
                justify-content: center;
                color: var(--ink-500, #6d7469);
                cursor: pointer;
                z-index: 5;
              ">
              <i class="bi bi-arrow-clockwise" style="font-size: 15px; line-height: 1;"></i>
            </button>
          </div>
          <span class="hint small text-muted" style="font-size: 10.5px;">Click the icon to generate, enter a reference, or leave blank to auto-generate.</span>
        </div>
      </div>

      <!-- Modal Footer -->
      <div class="modal-footer py-2 px-3 border-top d-flex justify-content-end align-items-center gap-2" style="padding-right: 1rem !important;">
        <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Close</button>
        <button type="submit" class="btn btn-primary m-0" style="margin-right: 0 !important;">Save Payment</button>
      </div>
    </form>
  </div>
</div>
@endsection

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', function() {
    const toggleBtn = document.getElementById('toggleFilterPopupBtn');
    const closeBtn = document.getElementById('closeFilterPopupBtn');
    const popupPanel = document.getElementById('filterPopupPanel');

    if (toggleBtn && popupPanel) {
      toggleBtn.addEventListener('click', function(e) {
        e.stopPropagation();
        const isVisible = popupPanel.style.display === 'block';
        popupPanel.style.display = isVisible ? 'none' : 'block';
      });
    }

    if (closeBtn && popupPanel) {
      closeBtn.addEventListener('click', function(e) {
        e.stopPropagation();
        popupPanel.style.display = 'none';
      });
    }

    document.addEventListener('click', function(e) {
      if (popupPanel && !popupPanel.contains(e.target) && !toggleBtn.contains(e.target)) {
        popupPanel.style.display = 'none';
      }
    });

    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape' && popupPanel) {
        popupPanel.style.display = 'none';
      }
    });

    // =========================================================================
    // Generic Custom Select Dropdown Handler (Road, Plot Type, Payment Method, Status)
    // =========================================================================
    function setupCustomSelect({
      inputId,
      hiddenId,
      menuId,
      containerClass
    }) {
      const displayInput = document.getElementById(inputId);
      const hiddenInput = document.getElementById(hiddenId);
      const menu = document.getElementById(menuId);
      if (!displayInput || !menu || !hiddenInput) return;

      const items = menu.querySelectorAll('.custom-opt');

      function toggleDropdown() {
        const isVisible = menu.style.display === 'block';
        if (isVisible) {
          closeDropdown();
        } else {
          document.querySelectorAll('.road-custom-popup').forEach(p => {
            if (p !== menu && !p.classList.contains('month-year-popup') && !p.classList.contains('date-picker-popup')) {
              p.style.display = 'none';
            }
          });

          menu.style.display = 'block';
          displayInput.style.borderBottomLeftRadius = '0';
          displayInput.style.borderBottomRightRadius = '0';

          const activeItem = menu.querySelector('.custom-opt.active-opt');
          if (activeItem) {
            menu.scrollTop = activeItem.offsetTop - (menu.clientHeight / 2) + (activeItem.clientHeight / 2);
          }
        }
      }

      function closeDropdown() {
        menu.style.display = 'none';
        displayInput.style.borderBottomLeftRadius = '';
        displayInput.style.borderBottomRightRadius = '';
      }

      displayInput.addEventListener('click', function(e) {
        e.stopPropagation();
        toggleDropdown();
      });

      items.forEach(item => {
        item.addEventListener('click', function(e) {
          e.stopPropagation();
          const val = this.getAttribute('data-val');
          const label = this.getAttribute('data-label');

          hiddenInput.value = val;
          displayInput.value = val ? label : '';

          items.forEach(el => el.classList.remove('active-opt'));
          this.classList.add('active-opt');

          closeDropdown();
        });
      });

      document.addEventListener('click', function(e) {
        if (!e.target.closest('.' + containerClass)) {
          closeDropdown();
        }
      });
    }

    // 1. Road Picker Dropdown
    setupCustomSelect({
      inputId: 'roadSearchInput',
      hiddenId: 'roadHiddenValue',
      menuId: 'roadDropdownMenu',
      containerClass: 'road-picker-container'
    });

    // 2. Plot Type Picker Dropdown
    setupCustomSelect({
      inputId: 'plotTypeSearchInput',
      hiddenId: 'plotTypeHiddenValue',
      menuId: 'plotTypeDropdownMenu',
      containerClass: 'plot-type-picker-container'
    });

    // 3. Payment Status Dropdown
    setupCustomSelect({
      inputId: 'statusSearchInput',
      hiddenId: 'statusHiddenValue',
      menuId: 'statusDropdownMenu',
      containerClass: 'status-picker-container'
    });

    // 4. Payment Method Dropdown
    setupCustomSelect({
      inputId: 'payMethodInput',
      hiddenId: 'payMethodHidden',
      menuId: 'payMethodDropdownMenu',
      containerClass: 'method-picker-container'
    });

    // Shared month names
    const monthNames = [
      "January", "February", "March", "April", "May", "June",
      "July", "August", "September", "October", "November", "December"
    ];
    const monthShort = [
      "Jan", "Feb", "Mar", "Apr", "May", "Jun",
      "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"
    ];

    function pad2(n) {
      return String(n).padStart(2, '0');
    }

    // ===================================================
    // Custom Year/Month Picker (Re-usable for Filter & Modal)
    // ===================================================
    function initMonthYearPicker({
      wrapperId,
      displayId,
      dropdownId,
      gridId,
      yearLabelId,
      prevBtnId,
      nextBtnId,
      hiddenId,
      clearBtnId,
      onSelectCallback,
      closeOnSelect = true
    }) {
      const wrapper = document.getElementById(wrapperId);
      const display = document.getElementById(displayId);
      const dropdown = document.getElementById(dropdownId);
      const grid = document.getElementById(gridId);
      const yearLabel = document.getElementById(yearLabelId);
      const prevBtn = document.getElementById(prevBtnId);
      const nextBtn = document.getElementById(nextBtnId);
      const hidden = document.getElementById(hiddenId);
      const clearBtn = document.getElementById(clearBtnId);

      if (!wrapper || !display || !dropdown || !grid || !hidden) return;

      const now = new Date();
      let viewYear = now.getFullYear();

      if (hidden.value && hidden.value.trim() !== '') {
        const parts = hidden.value.split('-');
        if (parts.length >= 1 && !isNaN(parts[0])) {
          viewYear = parseInt(parts[0], 10);
        }
      }

      function formatDisplay(year, month) {
        return `${year}-${monthNames[month - 1]}`;
      }

      function syncDisplayFromHidden() {
        if (hidden.value && hidden.value.trim() !== '') {
          const [y, m] = hidden.value.split('-').map(Number);
          display.value = formatDisplay(y, m);
        } else {
          display.value = '';
        }
      }

      function renderGrid() {
        yearLabel.textContent = viewYear;
        grid.innerHTML = '';

        const [selYear, selMonth] = (hidden.value && hidden.value.trim() !== '') ?
        hidden.value.split('-').map(Number): [null, null];

        monthShort.forEach((label, idx) => {
          const monthNum = idx + 1;
          const cell = document.createElement('div');
          cell.className = 'my-month-cell';
          cell.textContent = label;

          if (selYear === viewYear && selMonth === monthNum) {
            cell.classList.add('active-month');
          }

          cell.addEventListener('click', function(e) {
            e.stopPropagation();
            const chosenMonthStr = `${viewYear}-${pad2(monthNum)}`;
            hidden.value = chosenMonthStr;
            syncDisplayFromHidden();

            if (typeof onSelectCallback === 'function') {
              onSelectCallback(chosenMonthStr);
            }

            if (closeOnSelect) {
              dropdown.style.display = 'none';
            } else {
              renderGrid();
            }
          });

          grid.appendChild(cell);
        });
      }

      function openDropdown() {
        if (hidden.value && hidden.value.trim() !== '') {
          const [y] = hidden.value.split('-').map(Number);
          viewYear = y;
        } else {
          viewYear = now.getFullYear();
        }
        renderGrid();
        dropdown.style.display = 'block';
      }

      function closeDropdown() {
        dropdown.style.display = 'none';
      }

      display.addEventListener('click', function(e) {
        e.stopPropagation();
        const isVisible = dropdown.style.display === 'block';
        isVisible ? closeDropdown() : openDropdown();
      });

      dropdown.addEventListener('click', function(e) {
        e.stopPropagation();
      });

      if (clearBtn) {
        clearBtn.addEventListener('click', function(e) {
          e.stopPropagation();
          hidden.value = '';
          syncDisplayFromHidden();
          closeDropdown();
        });
      }

      if (prevBtn) {
        prevBtn.addEventListener('click', function(e) {
          e.stopPropagation();
          viewYear -= 1;
          renderGrid();
        });
      }

      if (nextBtn) {
        nextBtn.addEventListener('click', function(e) {
          e.stopPropagation();
          viewYear += 1;
          renderGrid();
        });
      }

      document.addEventListener('click', function(e) {
        if (!wrapper.contains(e.target)) {
          closeDropdown();
        }
      });

      document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
          closeDropdown();
        }
      });

      syncDisplayFromHidden();

      return {
        refresh: function() {
          syncDisplayFromHidden();
        }
      };
    }

    // Filter Billing Month Picker
    initMonthYearPicker({
      wrapperId: 'filterMonthPickerWrapper',
      displayId: 'filterMonthDisplay',
      dropdownId: 'filterMonthDropdown',
      gridId: 'filterMonthGrid',
      yearLabelId: 'filterMonthYearLabel',
      prevBtnId: 'filterMonthYearPrev',
      nextBtnId: 'filterMonthYearNext',
      hiddenId: 'filterMonthHidden',
      clearBtnId: 'clearFilterMonthBtn',
    });

    // ===================================================
    // Custom Calendar Date Picker (Payment Date & Due Date)
    // ===================================================
    function initDatePicker({
      wrapperId,
      displayId,
      dropdownId,
      gridId,
      monthYearLabelId,
      prevBtnId,
      nextBtnId,
      hiddenId,
      displayFormat = 'slash',
      closeOnSelect = true
    }) {
      const wrapper = document.getElementById(wrapperId);
      const display = document.getElementById(displayId);
      const dropdown = document.getElementById(dropdownId);
      const grid = document.getElementById(gridId);
      const label = document.getElementById(monthYearLabelId);
      const prevBtn = document.getElementById(prevBtnId);
      const nextBtn = document.getElementById(nextBtnId);
      const hidden = document.getElementById(hiddenId);

      if (!wrapper || !display || !dropdown || !grid || !hidden) return;

      function parseHidden() {
        const now = new Date();
        if (!hidden.value) {
          return {
            y: now.getFullYear(),
            m: now.getMonth() + 1,
            d: now.getDate()
          };
        }
        const [y, m, d] = hidden.value.split('-').map(Number);
        return {
          y,
          m,
          d
        };
      }

      let sel = parseHidden();
      let viewYear = sel.y;
      let viewMonth = sel.m;

      function formatDisplay(y, m, d) {
        if (displayFormat === 'human') {
          // "10 November, 2026"
          return `${d} ${monthNames[m - 1]}, ${y}`;
        }
        // Default: "10/11/2026"
        return `${pad2(d)}/${pad2(m)}/${y}`;
      }

      function syncDisplayFromHidden() {
        if (hidden.value) {
          const [y, m, d] = hidden.value.split('-').map(Number);
          display.value = formatDisplay(y, m, d);
        } else {
          display.value = '';
        }
      }

      function daysInMonth(y, m) {
        return new Date(y, m, 0).getDate();
      }

      function renderGrid() {
        label.textContent = `${monthNames[viewMonth - 1]} ${viewYear}`;
        grid.innerHTML = '';

        const firstWeekday = new Date(viewYear, viewMonth - 1, 1).getDay();
        const totalDays = daysInMonth(viewYear, viewMonth);
        const today = new Date();
        const selected = hidden.value ? hidden.value.split('-').map(Number) : [null, null, null];

        for (let i = 0; i < firstWeekday; i++) {
          const empty = document.createElement('div');
          empty.className = 'dp-day-cell dp-empty';
          grid.appendChild(empty);
        }

        for (let day = 1; day <= totalDays; day++) {
          const cell = document.createElement('div');
          cell.className = 'dp-day-cell';
          cell.textContent = day;

          const isSelected = selected[0] === viewYear && selected[1] === viewMonth && selected[2] === day;
          const isToday = today.getFullYear() === viewYear && (today.getMonth() + 1) === viewMonth && today.getDate() === day;

          if (isSelected) cell.classList.add('active-day');
          if (isToday) cell.classList.add('today-day');

          cell.addEventListener('click', function(e) {
            e.stopPropagation();
            hidden.value = `${viewYear}-${pad2(viewMonth)}-${pad2(day)}`;
            syncDisplayFromHidden();

            if (typeof window.syncPaymentDateDisplay === 'function' && hiddenId === 'nativePaymentDate') {
              window.syncPaymentDateDisplay();
            }

            if (closeOnSelect) {
              dropdown.style.display = 'none';
            } else {
              renderGrid();
            }
          });

          grid.appendChild(cell);
        }
      }

      function openDropdown() {
        const cur = parseHidden();
        viewYear = cur.y;
        viewMonth = cur.m;
        renderGrid();
        dropdown.style.display = 'block';
      }

      function closeDropdown() {
        dropdown.style.display = 'none';
      }

      display.addEventListener('click', function(e) {
        e.stopPropagation();
        const isVisible = dropdown.style.display === 'block';
        isVisible ? closeDropdown() : openDropdown();
      });

      dropdown.addEventListener('click', function(e) {
        e.stopPropagation();
      });

      if (prevBtn) {
        prevBtn.addEventListener('click', function(e) {
          e.stopPropagation();
          viewMonth -= 1;
          if (viewMonth < 1) {
            viewMonth = 12;
            viewYear -= 1;
          }
          renderGrid();
        });
      }

      if (nextBtn) {
        nextBtn.addEventListener('click', function(e) {
          e.stopPropagation();
          viewMonth += 1;
          if (viewMonth > 12) {
            viewMonth = 1;
            viewYear += 1;
          }
          renderGrid();
        });
      }

      document.addEventListener('click', function(e) {
        if (!wrapper.contains(e.target)) {
          closeDropdown();
        }
      });

      document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
          closeDropdown();
        }
      });

      syncDisplayFromHidden();

      return {
        refresh: function() {
          syncDisplayFromHidden();
        },
        setDate: function(dateStr) {
          hidden.value = dateStr;
          syncDisplayFromHidden();
        }
      };
    }

    // 1. Payment Date Picker
    const paymentDatePicker = initDatePicker({
      wrapperId: 'payDatePickerWrapper',
      displayId: 'displayPaymentDate',
      dropdownId: 'paymentDateDropdown',
      gridId: 'paymentDateGrid',
      monthYearLabelId: 'paymentDateMonthYearLabel',
      prevBtnId: 'paymentDatePrev',
      nextBtnId: 'paymentDateNext',
      hiddenId: 'nativePaymentDate',
      displayFormat: 'slash'
    });
    window.__paymentDatePicker = paymentDatePicker;

    // 2. Generate Modal Due Date Picker (Human Format: "10 November, 2026")
    const genDueDatePicker = initDatePicker({
      wrapperId: 'genDueDatePickerWrapper',
      displayId: 'displayDueDate',
      dropdownId: 'genDueDateDropdown',
      gridId: 'genDueDateGrid',
      monthYearLabelId: 'genDueDateMonthYearLabel',
      prevBtnId: 'genDueDatePrev',
      nextBtnId: 'genDueDateNext',
      hiddenId: 'nativeDueDate',
      displayFormat: 'human'
    });
    window.__genDueDatePicker = genDueDatePicker;

    // 3. Generate Modal: Custom Month/Year Picker (Auto sets Due Date to 20th of selected month)
    const genMonthPicker = initMonthYearPicker({
      wrapperId: 'genMonthPickerWrapper',
      displayId: 'displayBillingMonth',
      dropdownId: 'genMonthDropdown',
      gridId: 'genMonthGrid',
      yearLabelId: 'genMonthYearLabel',
      prevBtnId: 'genMonthYearPrev',
      nextBtnId: 'genMonthYearNext',
      hiddenId: 'nativeBillingMonth',
      onSelectCallback: function(selectedMonthStr) {
        if (selectedMonthStr) {
          const [y, m] = selectedMonthStr.split('-').map(Number);
          const autoDueDate = `${y}-${pad2(m)}-20`;
          if (genDueDatePicker && typeof genDueDatePicker.setDate === 'function') {
            genDueDatePicker.setDate(autoDueDate);
          }
        }
      }
    });
    window.__genMonthPicker = genMonthPicker;

    // Modal show event: refresh pickers
    const generateModal = document.getElementById('generateModal');
    if (generateModal) {
      generateModal.addEventListener('show.bs.modal', function() {
        if (window.__genMonthPicker && typeof window.__genMonthPicker.refresh === 'function') {
          window.__genMonthPicker.refresh();
        }
        if (window.__genDueDatePicker && typeof window.__genDueDatePicker.refresh === 'function') {
          window.__genDueDatePicker.refresh();
        }
      });
    }

    // Sync Payment Date display initially
    const nativePayDate = document.getElementById('nativePaymentDate');
    const displayPayDate = document.getElementById('displayPaymentDate');

    window.syncPaymentDateDisplay = function() {
      if (nativePayDate && displayPayDate && nativePayDate.value) {
        const [year, month, day] = nativePayDate.value.split('-');
        displayPayDate.value = `${day}/${month}/${year}`;
      }
    };

    window.syncPaymentDateDisplay();
  });

  function openPaymentModal(billId, billNumber, dueBalance) {
    const form = document.getElementById('payForm');
    form.action = `/admin/bills/${billId}/pay`;
    document.getElementById('payModalTitle').innerText = `Pay: ${billNumber}`;

    const amountInput = document.getElementById('payAmountInput');
    amountInput.value = dueBalance.toFixed(2);
    amountInput.max = dueBalance;

    // Reset payment date to today
    const nativePayDate = document.getElementById('nativePaymentDate');
    if (nativePayDate) {
      nativePayDate.value = new Date().toISOString().slice(0, 10);
      if (typeof window.syncPaymentDateDisplay === 'function') {
        window.syncPaymentDateDisplay();
      }
      if (window.__paymentDatePicker && typeof window.__paymentDatePicker.refresh === 'function') {
        window.__paymentDatePicker.refresh();
      }
    }

    // Reset method to Cash
    const methodInput = document.getElementById('payMethodInput');
    const methodHidden = document.getElementById('payMethodHidden');
    if (methodInput && methodHidden) {
      methodInput.value = 'Cash';
      methodHidden.value = 'Cash';
      const methodOpts = document.querySelectorAll('#payMethodDropdownMenu .custom-opt');
      methodOpts.forEach(el => {
        el.classList.toggle('active-opt', el.getAttribute('data-val') === 'Cash');
      });
    }

    // Start empty so operator is not obstructed
    const refInput = document.getElementById('payTrxRefInput');
    if (refInput) {
      refInput.value = '';
    }

    new bootstrap.Modal(document.getElementById('payModal')).show();
  }

  function generateTrxRef() {
    const dateStr = new Date().toISOString().slice(0, 10).replace(/-/g, '');
    const randomChars = Math.random().toString(36).substring(2, 7).toUpperCase();
    const refInput = document.getElementById('payTrxRefInput');
    const btn = document.getElementById('regenerateTrxBtn');

    if (refInput) {
      refInput.value = `TRX-${dateStr}-${randomChars}`;
    }

    if (btn) {
      const icon = btn.querySelector('i');
      if (icon) {
        icon.style.transition = 'transform 0.35s ease';
        icon.style.transform = 'rotate(360deg)';
        setTimeout(() => {
          icon.style.transition = 'none';
          icon.style.transform = 'rotate(0deg)';
        }, 350);
      }
    }
  }
</script>
@endpush
