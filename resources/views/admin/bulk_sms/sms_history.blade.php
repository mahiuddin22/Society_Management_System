@extends('admin.layouts.app')

@section('content')
<section class="panel active" id="panel-sms-history">
  <div class="section-row row g-3 mb-3">
    <div class="col-6 col-md-3">
      <div class="stat-card h-100">
        <div class="label">Total SMS</div>
        <div class="value">{{ number_format($summary['total'] ?? $sms_histories->total()) }}</div>
        <div class="delta">Matching filters</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-card h-100">
        <div class="label">Sent</div>
        <div class="value">{{ number_format($summary['sent'] ?? 0) }}</div>
        <div class="delta">Dispatched successfully</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-card gold h-100">
        <div class="label">Pending</div>
        <div class="value">{{ number_format($summary['pending'] ?? 0) }}</div>
        <div class="delta">Scheduled queue</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-card due h-100">
        <div class="label">Canceled</div>
        <div class="value">{{ number_format($summary['canceled'] ?? 0) }}</div>
        <div class="delta">Failed / canceled</div>
      </div>
    </div>
  </div>

  <form action="{{ url()->current() }}" method="GET" class="row g-2 align-items-end mb-3 bg-white p-3 rounded shadow-sm">
    <div class="col-6 col-md-3">
      <label class="form-label">Mobile No</label>
      <input type="text" name="mobile_no" class="form-control" value="{{ request('mobile_no') }}" placeholder="01XXXXXXXXX">
    </div>
    <div class="col-6 col-md-2">
      <label class="form-label">Status</label>
      <select name="status" class="form-select">
        <option value="">All Status</option>
        <option value="sent" @selected(request('status') === 'sent')>Sent</option>
        <option value="pending" @selected(request('status') === 'pending')>Pending</option>
        <option value="canceled" @selected(request('status') === 'canceled')>Canceled</option>
      </select>
    </div>
    <div class="col-6 col-md-2">
      <label class="form-label">Date From</label>
      <input type="date" name="from_date" class="form-control" value="{{ request('from_date') }}">
    </div>
    <div class="col-6 col-md-2">
      <label class="form-label">Date To</label>
      <input type="date" name="to_date" class="form-control" value="{{ request('to_date') }}">
    </div>
    <div class="col-12 col-md-auto d-flex gap-2">
      <button type="submit" class="btn btn-primary">Filter</button>
      <a href="{{ url()->current() }}" class="btn btn-outline-secondary">Reset</a>
    </div>
  </form>

  <div class="card mb-3">
    <div class="card-head flex-wrap gap-2">
      <div>
        <h3 class="mb-1">SMS History</h3>
        <span class="hint">{{ $sms_histories->total() }} total SMS logs</span>
      </div>
      <div class="d-flex gap-2">
        <a href="{{ route('admin.bulksms.index') }}" class="btn btn-ghost btn-sm"><i class="bi bi-send me-1"></i>Send Bulk SMS</a>
        @if(hasPermission('sms_history', 'download'))
          <a href="{{ route('admin.report.bulksms', ['export' => 'xlsx', 'date_from' => request('from_date', now()->startOfMonth()->toDateString()), 'date_to' => request('to_date', now()->toDateString()), 'status' => request('status'), 'mobile_no' => request('mobile_no')]) }}" class="btn btn-primary btn-sm">
            <i class="bi bi-download me-1"></i>Download Excel
          </a>
        @endif
      </div>
    </div>

    <div class="table-wrap">
      <table class="ledger text-nowrap">
        <thead>
          <tr>
            <th>SL</th>
            <th>Type</th>
            <th>Mobile No</th>
            <th>Message</th>
            <th>Length</th>
            <th>Status</th>
            <th>Request Time</th>
          </tr>
        </thead>
        <tbody>
          @forelse($sms_histories as $item)
            @php
              $msgText = $item->sms_type === 'custom'
                  ? (string) ($item->custom_sms ?? '')
                  : (string) ($item->draftsms?->message ?? 'N/A');
              $statusClass = $item->status === 'sent' ? 'green' : ($item->status === 'pending' ? 'gold' : 'red');
              $statusLabel = ucfirst($item->status ?? 'canceled');
            @endphp
            <tr>
              <td>{{ $sms_histories->firstItem() + $loop->index }}</td>
              <td>{{ ucfirst($item->sms_type) }}</td>
              <td>{{ $item->phone_no ?: '—' }}</td>
              <td style="max-width:340px; white-space:normal;">{{ $msgText }}</td>
              <td>{{ mb_strlen($msgText) }} chars</td>
              <td>
                <span class="badge {{ $statusClass }}"><i class="dot"></i>{{ $statusLabel }}</span>
              </td>
              <td>
                {{ $item->created_at?->format('d M Y, h:i A') ?? '—' }}
                @if($item->created_at)
                  <br><small class="hint">{{ $item->created_at->diffForHumans() }}</small>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" class="text-center py-4">No SMS history found.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @if($sms_histories->hasPages())
      <div class="pagination-footer px-3 py-2 border-top">
        {{ $sms_histories->onEachSide(1)->links('pagination::bootstrap-5') }}
      </div>
    @endif
  </div>
</section>
@endsection
