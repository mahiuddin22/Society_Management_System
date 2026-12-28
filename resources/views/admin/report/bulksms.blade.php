@extends('admin.layouts.app')
@section('content')
<section class="panel active" id="panel-report">
  <div class="d-flex justify-content-end mb-3">
    @include('admin.report.exports')
  </div>

  <div class="section-row row g-3 mb-3">
    <div class="col-6 col-md-3">
      <div class="stat-card h-100">
        <div class="label">Total SMS</div>
        <div class="value">{{ number_format($summary['total']) }}</div>
        <div class="delta">Selected date range</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-card h-100">
        <div class="label">Sent</div>
        <div class="value">{{ number_format($summary['sent']) }}</div>
        <div class="delta">Delivered / Dispatched</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-card gold h-100">
        <div class="label">Pending / Scheduled</div>
        <div class="value">{{ number_format($summary['pending']) }}</div>
        <div class="delta">Queued for delivery</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-card due h-100">
        <div class="label">Canceled</div>
        <div class="value">{{ number_format($summary['canceled']) }}</div>
        <div class="delta">Not sent</div>
      </div>
    </div>
  </div>

  @include('admin.report.filters')

  <div class="card">
    <div class="card-head">
      <h3>SMS History</h3>
      <span class="hint">{{ $rows->count() }} of {{ $rows->total() }} messages shown</span>
    </div>
    <div class="table-wrap">
      <table class="ledger text-nowrap">
        <thead><tr><th>SL</th><th>Sent at</th><th>Phone</th><th>Type</th><th>Language</th><th>Message</th><th>Sending method</th><th>Scheduled at</th><th>Status</th></tr></thead>
        <tbody>
          @forelse($rows as $row)
          <tr>
            <td>{{ $rows->firstItem() + $loop->index }}</td>
            <td>{{ $row->created_at?->format('Y-m-d H:i') }}</td>
            <td>{{ $row->phone_no }}</td>
            <td>{{ ucfirst($row->sms_type) }}</td>
            <td>{{ ucfirst($row->language) }}</td>
            <td>{{ $row->sms_type==='draft' ? ($row->draftsms?->message ?? 'Draft unavailable') : $row->custom_sms }}</td>
            <td>{{ str_replace('_',' ',ucfirst($row->sending_method)) }}</td>
            <td>{{ $row->schedule_time ?: '—' }}</td>
            <td>{{ ucfirst($row->status) }}</td>
          </tr>
          @empty
          <tr><td colspan="9" class="text-center">No SMS history found for this date range.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if($rows->hasPages())
    <div class="pagination-footer px-3 py-2 border-top">
      {{ $rows->onEachSide(1)->links('pagination::bootstrap-5') }}
    </div>
    @endif
  </div>
</section>
@endsection
