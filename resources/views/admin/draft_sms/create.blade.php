@extends('admin.layouts.app')

@section('content')
<section class="panel active" id="panel-draft-create">
  <div class="card">
    <div class="card-head">
      <div>
        <h3 class="mb-1">Create SMS Template</h3>
        <span class="hint">Create a reusable SMS template for Bulk SMS campaigns</span>
      </div>
      <a href="{{ route('admin.draft.index') }}" class="btn btn-ghost btn-sm">Back to Templates</a>
    </div>

    <div class="p-3 p-md-4">
      @if($errors->any())
        <div class="alert alert-danger py-2 small">
          <ul class="mb-0 ps-3">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
        </div>
      @endif

      <form action="{{ route('admin.draft.store') }}" method="POST" class="needs-validation" novalidate>
        @csrf
        <div class="row g-3">
          <div class="col-md-6">
            <label for="type" class="form-label">Template Name / Type <span class="text-danger">*</span></label>
            <input type="text" id="type" name="type" class="form-control" value="{{ old('type') }}" placeholder="e.g. Monthly Bill Reminder" required>
          </div>

          <div class="col-md-6">
            <label for="language" class="form-label">Language <span class="text-danger">*</span></label>
            <select name="language" id="language" class="form-select" required>
              <option value="English" @selected(old('language', 'English') === 'English')>English (160 chars/SMS)</option>
              <option value="Bangla" @selected(old('language') === 'Bangla')>Bangla (67 chars/SMS)</option>
            </select>
          </div>

          <div class="col-12">
            <label for="message" class="form-label">Message <span class="text-danger">*</span></label>
            <textarea id="message" name="message" class="form-control" rows="4" placeholder="Write draft SMS message..." required>{{ old('message') }}</textarea>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2">
              <div class="d-flex flex-wrap gap-1">
                <button type="button" class="btn btn-ghost btn-sm py-1 px-2 draft-tag-btn" data-tag="{name}">+ Name</button>
                <button type="button" class="btn btn-ghost btn-sm py-1 px-2 draft-tag-btn" data-tag="{amount}">+ Due Amount</button>
                <button type="button" class="btn btn-ghost btn-sm py-1 px-2 draft-tag-btn" data-tag="{due_month}">+ Due Month</button>
              </div>
              <small class="hint">
                <span id="characterCount">0</span> chars · <span id="smsCount">0</span> SMS / recipient
              </small>
            </div>
          </div>
        </div>

        <div class="border-top mt-4 pt-3 d-flex justify-content-end gap-2">
          <a href="{{ route('admin.draft.index') }}" class="btn btn-outline-secondary btn-sm px-3">Cancel</a>
          <button type="submit" class="btn btn-primary btn-sm px-4">
            <i class="bi bi-check-lg me-1"></i>Save Template
          </button>
        </div>
      </form>
    </div>
  </div>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  const message = document.getElementById('message');
  const language = document.getElementById('language');
  const characterCount = document.getElementById('characterCount');
  const smsCount = document.getElementById('smsCount');

  function updateCount() {
    const characters = message.value.length;
    const limit = language.value === 'Bangla' ? 67 : 160;
    characterCount.textContent = characters;
    smsCount.textContent = characters === 0 ? 0 : Math.ceil(characters / limit);
  }

  document.querySelectorAll('.draft-tag-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      const tag = btn.dataset.tag;
      const start = message.selectionStart ?? message.value.length;
      const end = message.selectionEnd ?? message.value.length;
      message.value = message.value.slice(0, start) + tag + message.value.slice(end);
      message.focus();
      updateCount();
    });
  });

  message.addEventListener('input', updateCount);
  language.addEventListener('change', updateCount);
  updateCount();
});
</script>
@endpush
