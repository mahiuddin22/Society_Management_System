@extends('admin.layouts.app')

@section('content')
<section class="panel active" id="panel-draft-sms">
  <form action="{{ route('admin.draft.index') }}" method="GET" class="row g-2 align-items-end mb-3 bg-white p-3 rounded shadow-sm">
    <div class="col-6 col-md-3">
      <label class="form-label">Template Name / Type</label>
      <input type="text" name="type" class="form-control" value="{{ request('type') }}" placeholder="Template name / type">
    </div>
    <div class="col-6 col-md-3">
      <label class="form-label">Message</label>
      <input type="text" name="message" class="form-control" value="{{ request('message') }}" placeholder="Search message text">
    </div>
    <div class="col-6 col-md-2">
      <label class="form-label">Language</label>
      <select name="language" class="form-select">
        <option value="">All Languages</option>
        <option value="English" @selected(request('language') === 'English')>English</option>
        <option value="Bangla" @selected(request('language') === 'Bangla')>Bangla</option>
      </select>
    </div>
    <div class="col-6 col-md-2">
      <label class="form-label">Length</label>
      <input type="number" name="length" class="form-control" value="{{ request('length') }}" placeholder="Chars">
    </div>
    <div class="col-12 col-md-auto d-flex gap-2">
      <button type="submit" class="btn btn-primary">Filter</button>
      @if(request()->hasAny(['type', 'message', 'language', 'length']))
        <a href="{{ route('admin.draft.index') }}" class="btn btn-outline-secondary">Reset</a>
      @endif
    </div>
  </form>

  <div class="card">
    <div class="card-head">
      <div>
        <h3 class="mb-1">SMS Templates</h3>
        <span class="hint">{{ $drafts->total() }} reusable SMS templates</span>
      </div>
      <div class="d-flex gap-2">
        <a href="{{ route('admin.bulksms.index') }}" class="btn btn-ghost btn-sm"><i class="bi bi-send me-1"></i>Bulk SMS</a>
        @if(hasPermission('draft_sms', 'create'))
          <a href="{{ route('admin.draft.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i>New Template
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
            <th>Message</th>
            <th>Language</th>
            <th>Length</th>
            <th>SMS/Recipient</th>
            <th>Saved</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          @forelse($drafts as $draft)
            <tr>
              <td>{{ $drafts->firstItem() + $loop->index }}</td>
              <td class="fw-medium">{{ $draft->type }}</td>
              <td style="max-width:340px; white-space:normal;">{{ $draft->message }}</td>
              <td>{{ $draft->language }}</td>
              <td>{{ $draft->length }} chars</td>
              <td>{{ $draft->length > 0 ? ceil($draft->length / ($draft->language === 'Bangla' ? 67 : 160)) : 0 }}</td>
              <td>{{ $draft->created_at?->format('d-M-Y') }}</td>
              <td>
                <div class="d-flex justify-content-center gap-2">
                  @if(hasPermission('draft_sms', 'edit'))
                    <a href="{{ route('admin.draft.edit', $draft->id) }}" class="btn btn-outline-secondary btn-sm" title="Edit Template">
                      <i class="bi bi-pencil"></i>
                    </a>
                  @endif
                  @if(hasPermission('draft_sms', 'delete'))
                    <form action="{{ route('admin.draft.destroy', $draft->id) }}" method="POST" onsubmit="return confirm('Delete this SMS template?');">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-outline-danger btn-sm" title="Delete Template">
                        <i class="bi bi-trash"></i>
                      </button>
                    </form>
                  @endif
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="8" class="text-center py-4">No SMS templates found.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @if($drafts->hasPages())
      <div class="pagination-footer px-3 py-2 border-top">
        {{ $drafts->onEachSide(1)->links('pagination::bootstrap-5') }}
      </div>
    @endif
  </div>
</section>
@endsection
