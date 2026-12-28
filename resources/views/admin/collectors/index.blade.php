@extends('admin.layouts.app')

@section('content')
<style>
  .col-avatar {
    width: 44px;
    height: 44px;
    border-radius: 10px;
    background: var(--forest-100, #e6f0e9);
    color: var(--forest-800, #173822);
    font-family: var(--font-display);
    font-size: 16px;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
  }
  .col-road-pill {
    display: inline-flex;
    align-items: center;
    padding: 3px 9px;
    border-radius: 999px;
    font-size: 11.5px;
    font-weight: 600;
    background: #ffffff;
    border: 1px solid var(--line);
    color: var(--ink-800);
  }
  .col-kpi-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 8px;
    margin-top: 14px;
    padding-top: 12px;
    border-top: 1px dashed var(--line);
  }
  .col-kpi-box {
    background: #ffffff;
    border: 1px solid var(--line);
    border-radius: var(--radius-s, 6px);
    padding: 8px 10px;
  }
  .col-kpi-label {
    font-size: 10.5px;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--ink-500);
    font-weight: 600;
  }
  .col-kpi-val {
    font-size: 13.5px;
    font-weight: 700;
    color: var(--ink-900);
    margin-top: 2px;
  }
</style>

<section class="panel active" id="panel-collectors">
  <form action="" method="GET" class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <div class="search" style="min-width:260px;">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#6d7469" stroke-width="2">
        <circle cx="11" cy="11" r="7" />
        <path d="m21 21-4.3-4.3" />
      </svg>
      <input class="input" name="search" value="{{ request('search') }}" placeholder="Search by name, email or phone">
    </div>
    <button type="submit" class="btn btn-primary">Filter</button>
    @if(request()->filled('search'))
      <a href="{{ route('admin.collectors.index') }}" class="btn btn-outline-secondary">Reset</a>
    @endif
    <span class="hint ms-auto">{{ $collectors->count() }} of {{ $collectors->total() }} collectors shown</span>
  </form>

  <div class="row g-3">
    @forelse($collectors as $user)
      @php
        $st = $collectorStats[$user->id] ?? ['units' => 0, 'target' => 0, 'collected' => 0, 'due' => 0];
        $initials = collect(explode(' ', trim((string) $user->name)))
            ->filter()
            ->take(2)
            ->map(fn ($w) => strtoupper(mb_substr($w, 0, 1)))
            ->implode('') ?: 'C';
        $indivHoldings = $user->assignedPlots->unique(fn ($plot) => $plot->holdingAssignmentKey())->count();
      @endphp
      <div class="col-12 col-lg-6">
        <article class="stat-card h-100 d-flex flex-column justify-content-between" style="padding: 20px 22px;">
          <div>
            <div class="d-flex align-items-start justify-content-between gap-2 mb-3">
              <div class="d-flex align-items-center gap-3">
                <div class="col-avatar">{{ $initials }}</div>
                <div>
                  <h3 style="font-family:var(--font-display); font-size:19px; font-weight:600; color:var(--ink-900); margin:0 0 2px; line-height:1.25;">{{ $user->name }}</h3>
                  <div class="hint" style="font-size:12.5px;">
                    {{ $user->email ?: 'No email' }}
                    @if($user->phone)
                      · {{ $user->phone }}
                    @endif
                  </div>
                </div>
              </div>
              <div class="d-flex align-items-center gap-2">
                <span class="badge green"><i class="dot"></i>Collector</span>
                @if(hasPermission('collectors', 'edit'))
                <button type="button"
                        class="btn btn-outline-secondary btn-sm py-1 px-2"
                        title="Edit Collector"
                        data-bs-toggle="modal"
                        data-bs-target="#editCollectorModal"
                        data-id="{{ $user->id }}"
                        data-name="{{ $user->name }}"
                        data-email="{{ $user->email }}"
                        data-phone="{{ $user->phone }}">
                  <i class="bi bi-pencil-square"></i>
                </button>
                @endif
              </div>
            </div>

            <div style="background:var(--paper-100); border:1px solid var(--line); border-radius:var(--radius-m); padding:14px 16px;">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="hint" style="text-transform:uppercase; font-size:11px; font-weight:600; letter-spacing:.05em;">Assigned Roads ({{ $user->assignedRoads->count() }})</span>
                <span class="hint" style="font-size:11.5px;"><strong>{{ number_format($st['units']) }}</strong> active units · <strong>{{ $indivHoldings }}</strong> individual</span>
              </div>

              @if($user->assignedRoads->isNotEmpty())
                <div class="d-flex flex-wrap gap-1">
                  @foreach($user->assignedRoads as $road)
                    <span class="col-road-pill">Road {{ ctype_digit((string) $road->number) ? str_pad((string) $road->number, 2, '0', STR_PAD_LEFT) : $road->number }}</span>
                  @endforeach
                </div>
              @else
                <span class="hint">No roads assigned</span>
              @endif

              <div class="col-kpi-grid">
                <div class="col-kpi-box">
                  <div class="col-kpi-label">Target ({{ $billingMonth }})</div>
                  <div class="col-kpi-val">৳{{ number_format($st['target'], 0) }}</div>
                </div>
                <div class="col-kpi-box">
                  <div class="col-kpi-label">Collected</div>
                  <div class="col-kpi-val text-success">৳{{ number_format($st['collected'], 0) }}</div>
                </div>
                <div class="col-kpi-box">
                  <div class="col-kpi-label">Due Balance</div>
                  <div class="col-kpi-val text-danger">৳{{ number_format($st['due'], 0) }}</div>
                </div>
              </div>
            </div>
          </div>

          <footer class="d-flex flex-wrap align-items-center gap-2 pt-3 mt-3 border-top">
            @if(hasPermission('collectors', 'assign'))
              <a href="{{ route('admin.collectors.assign.road', $user->id) }}" class="btn btn-primary btn-sm flex-fill text-nowrap">
                <i class="bi bi-signpost-2 me-1"></i>Assign Roads &amp; Holdings
              </a>
            @endif
            <a href="{{ route('admin.collectors.payment-history', $user->id) }}" class="btn btn-outline-secondary btn-sm flex-fill text-nowrap">
              <i class="bi bi-receipt me-1"></i>Details &amp; Payments
            </a>
          </footer>
        </article>
      </div>
    @empty
      <div class="col-12">
        <div class="card text-center p-5">
          <div class="empty-note">No collector data available.</div>
        </div>
      </div>
    @endforelse
  </div>

  @if($collectors->hasPages())
    <div class="pagination-footer mt-3 pt-3 border-top">
      {{ $collectors->onEachSide(1)->links('pagination::bootstrap-5') }}
    </div>
  @endif
</section>

{{-- Edit Collector Modal --}}
<div class="modal fade" id="editCollectorModal" tabindex="-1" aria-labelledby="editCollectorModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" style="max-width: 440px;">
    <form method="POST" id="editCollectorForm" class="modal-content" style="border-radius:var(--radius-l); border:1px solid var(--line); background:var(--card);">
      @csrf
      @method('PUT')
      <input type="hidden" name="role" value="collector">
      <div class="modal-header border-bottom">
        <h5 class="modal-title fw-semibold" id="editCollectorModalLabel">Edit Collector</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">Name <span class="text-danger">*</span></label>
          <input type="text" name="name" id="editColName" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Email <span class="text-danger">*</span></label>
          <input type="email" name="email" id="editColEmail" class="form-control" required>
        </div>
        <div class="mb-1">
          <label class="form-label">Phone</label>
          <input type="text" name="phone" id="editColPhone" class="form-control" placeholder="01XXXXXXXXX">
        </div>
      </div>
      <div class="modal-footer border-top">
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const modal = document.getElementById('editCollectorModal');
  if (!modal) return;
  modal.addEventListener('show.bs.modal', function (event) {
    const btn = event.relatedTarget;
    if (!btn) return;
    const id = btn.getAttribute('data-id');
    document.getElementById('editCollectorForm').action = "{{ url('admin/collectors') }}/" + id;
    document.getElementById('editColName').value = btn.getAttribute('data-name') || '';
    document.getElementById('editColEmail').value = btn.getAttribute('data-email') || '';
    document.getElementById('editColPhone').value = btn.getAttribute('data-phone') || '';
  });
});
</script>
@endsection
