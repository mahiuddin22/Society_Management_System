<div class="d-flex flex-wrap align-items-center gap-2">
  <a class="btn btn-ghost btn-sm d-inline-flex align-items-center gap-1" href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}">
    <i class="bi bi-filetype-csv"></i><span>CSV</span>
  </a>
  <a class="btn btn-ghost btn-sm d-inline-flex align-items-center gap-1" href="{{ request()->fullUrlWithQuery(['export' => 'xlsx']) }}">
    <i class="bi bi-file-earmark-excel"></i><span>Excel</span>
  </a>
  <a class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1" href="{{ request()->fullUrlWithQuery(['export' => 'print']) }}" target="_blank" rel="noopener">
    <i class="bi bi-printer"></i><span>Print / Save PDF</span>
  </a>
</div>
