@extends('admin.layouts.app')

@section('content')
@push('styles')
<style>
  .sms-topbar-strip {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    background: var(--card, #fff);
    border: 1px solid var(--line);
    border-radius: var(--radius-m, 10px);
    padding: 10px 16px;
    margin-bottom: 14px;
  }
  .sms-metric-pills {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 16px;
    font-size: 13px;
    color: var(--ink-700);
  }
  .sms-metric-item strong {
    color: var(--ink-900);
    font-weight: 700;
  }
  .sms-seg-group {
    display: inline-flex;
    flex-wrap: wrap;
    gap: 6px;
  }
  .sms-seg-btn {
    border: 1px solid var(--line);
    background: var(--paper-50, #fafaf7);
    color: var(--ink-700);
    border-radius: 8px;
    padding: 6px 12px;
    font-size: 12.5px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.14s ease;
  }
  .sms-seg-btn:hover {
    border-color: var(--forest-600);
    color: var(--forest-800);
  }
  .sms-seg-btn.active {
    background: var(--forest-800);
    border-color: var(--forest-800);
    color: #ffffff;
  }
  .sms-step-label {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: var(--forest-800);
    margin-bottom: 8px;
    display: block;
  }
  .sms-member-list {
    max-height: 210px;
    overflow-y: auto;
    border: 1px solid var(--line);
    border-radius: 8px;
    background: #fff;
  }
  .sms-member-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 7px 11px;
    border-bottom: 1px solid var(--line);
    cursor: pointer;
    font-size: 12.5px;
    transition: background 0.12s ease;
  }
  .sms-member-row:last-child { border-bottom: none; }
  .sms-member-row:hover { background: var(--paper-50, #fafaf7); }
  .sms-member-row.selected { background: var(--forest-50, #eef5f0); }
  .sms-phone-mockup {
    background: #f3f6f4;
    border: 1px solid var(--line);
    border-radius: 14px;
    padding: 14px;
  }
  .sms-phone-header {
    font-size: 11px;
    font-weight: 700;
    color: var(--forest-800);
    margin-bottom: 8px;
    display: flex;
    justify-content: space-between;
  }
  .sms-bubble {
    background: #ffffff;
    border: 1px solid var(--line);
    border-radius: 12px 12px 12px 4px;
    padding: 11px 13px;
    font-size: 12.5px;
    line-height: 1.5;
    color: var(--ink-900);
    white-space: pre-wrap;
    word-break: break-word;
    min-height: 68px;
  }
  .sms-tag-chip {
    border: 1px solid var(--forest-200, #c8dccf);
    background: var(--forest-50, #eef5f0);
    color: var(--forest-800);
    border-radius: 6px;
    padding: 3px 9px;
    font-size: 11.5px;
    font-weight: 600;
    cursor: pointer;
  }
  .sms-tag-chip:hover {
    background: var(--forest-800);
    color: #fff;
    border-color: var(--forest-800);
  }
</style>
@endpush

<section class="panel active" id="panel-sms">
  {{-- Slim Top Status & Navigation Strip --}}
  <div class="sms-topbar-strip">
    <div class="sms-metric-pills">
        <span class="sms-metric-item">
        Balance:
        <strong>{{ $amount !== null ? '৳' . number_format((float) $amount, 2) : 'Not Connected' }}</strong>
      </span>
      <span class="text-muted">·</span>
      <span class="sms-metric-item">Sent ({{ now()->format('M') }}): <strong>{{ number_format($totalSent ?? 0) }}</strong></span>
      <span class="text-muted">·</span>
      <a href="{{ route('admin.bulksms.smshistory', ['status' => 'pending']) }}" class="text-decoration-none sms-metric-item">
        Scheduled Pending: <strong class="text-warning-emphasis">{{ number_format($pendingCount ?? 0) }}</strong>
      </a>
    </div>

    <div class="d-flex flex-wrap gap-2">
      <button type="button" class="btn btn-ghost btn-sm" data-bs-toggle="modal" data-bs-target="#smsSettingsModal">
        <i class="bi bi-sliders me-1"></i>Recharge &amp; Settings
      </button>
      <a href="{{ route('admin.draft.index') }}" class="btn btn-ghost btn-sm">
        <i class="bi bi-file-text me-1"></i>Templates
      </a>
      <a href="{{ route('admin.bulksms.smshistory') }}" class="btn btn-ghost btn-sm">
        <i class="bi bi-clock-history me-1"></i>History
      </a>
    </div>
  </div>

  @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show py-2 small" role="alert">
      {{ session('success') }}
      <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert"></button>
    </div>
  @endif
  @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show py-2 small" role="alert">
      {{ session('error') }}
      <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert"></button>
    </div>
  @endif
  @if($errors->any())
    <div class="alert alert-danger py-2 small">
      <ul class="mb-0 ps-3">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
    </div>
  @endif

  <form id="bulkSmsForm" action="{{ route('admin.bulksms.store') }}" method="POST" autocomplete="off">
    @csrf
    <input type="hidden" name="member_type" id="memberTypeInput" value="existing_member">
    <input type="hidden" name="recipient_ids" id="recipientIdsInput" value="[]">
    <input type="hidden" name="sms_type" id="smsTypeInput" value="custom">
    <input type="hidden" name="draft_id" id="draftIdInput" value="">
    <input type="hidden" name="language" id="languageInput" value="English">
    <input type="hidden" name="sending_method" id="sendingMethodInput" value="send_now">

    <div class="row g-3">
      {{-- Left Column: 1. Audience -> 2. Message -> 3. Delivery --}}
      <div class="col-lg-7">
        <div class="card p-3 p-md-4">

          {{-- STEP 1: AUDIENCE --}}
          <div class="mb-4">
            <span class="sms-step-label">1. Who should receive this SMS?</span>
            <div class="sms-seg-group mb-2" id="audienceModeGroup">
              <button type="button" class="sms-seg-btn active" data-mode="due">Due / Overdue ({{ count($dueMemberIds) }})</button>
              <button type="button" class="sms-seg-btn" data-mode="road">By Road</button>
              <button type="button" class="sms-seg-btn" data-mode="pick">Pick Members</button>
              <button type="button" class="sms-seg-btn" data-mode="all">All Active ({{ $members->count() }})</button>
              <button type="button" class="sms-seg-btn" data-mode="single">Single Phone</button>
            </div>

            {{-- Mode: By Road --}}
            <div id="modeRoadBox" class="d-none mt-2">
              <select id="roadPresetSelect" class="form-select form-select-sm" data-native-select>
                <option value="">— Select a Road to auto-select its members —</option>
                @foreach($roads as $r)
                  <option value="{{ $r->id }}">Road {{ $r->number }}</option>
                @endforeach
              </select>
            </div>

            {{-- Mode: Pick Members --}}
            <div id="modePickBox" class="d-none mt-2">
              <div class="d-flex gap-2 mb-2">
                <input type="search" id="memberSearchInput" class="form-control form-control-sm" placeholder="Search by name, holding, road or phone...">
                <button type="button" class="btn btn-ghost btn-sm text-nowrap" id="clearPickedBtn">Clear</button>
              </div>
              <div class="sms-member-list" id="memberListContainer">
                @foreach($members as $m)
                  @php($hasPhone = filled($m->phone))
                  <label class="sms-member-row {{ !$hasPhone ? 'opacity-50' : '' }}"
                         data-id="{{ $m->id }}"
                         data-road="{{ $m->road_id }}"
                         data-search="{{ strtolower($m->name . ' ' . $m->holding_no . ' ' . $m->phone . ' road ' . ($m->road?->number ?? '')) }}">
                    <div class="d-flex align-items-center gap-2">
                      <input type="checkbox" class="form-check-input member-cb m-0" value="{{ $m->id }}" {{ !$hasPhone ? 'disabled' : '' }}>
                      <div>
                        <span class="fw-semibold">{{ $m->name }}</span>
                        <small class="hint ms-1">Road {{ $m->road?->number ?? '—' }} · Holding {{ $m->holding_no }}</small>
                      </div>
                    </div>
                    <span class="hint">{{ $m->phone ?: 'No phone' }}</span>
                  </label>
                @endforeach
              </div>
            </div>

            {{-- Mode: Single Phone --}}
            <div id="modeSingleBox" class="d-none mt-2">
              <input type="text" name="target_recipient" id="singlePhoneInput" class="form-control form-control-sm" placeholder="Enter mobile number (e.g. 017XXXXXXXX)">
            </div>

            <div class="mt-2 small text-muted" id="audienceSummaryNote">
              <i class="bi bi-check-circle-fill text-success me-1"></i>
              <span id="audienceCountLabel">0</span> recipient(s) with valid phone numbers selected.
            </div>
          </div>

          {{-- STEP 2: MESSAGE --}}
          <div class="mb-4 border-top pt-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
              <span class="sms-step-label mb-0">2. Message Content</span>
              <div class="sms-seg-group" id="langGroup">
                <button type="button" class="sms-seg-btn active" data-lang="English">English (160/SMS)</button>
                <button type="button" class="sms-seg-btn" data-lang="Bangla">বাংলা (67/SMS)</button>
              </div>
            </div>

            <div class="mb-2">
              <select id="draftTemplateSelect" class="form-select form-select-sm" data-native-select>
                <option value="">— Write custom message or load an SMS template —</option>
                @foreach($drafts as $d)
                  <option value="{{ $d->id }}" data-lang="{{ $d->language }}" data-msg="{{ $d->message }}">{{ $d->type }} ({{ $d->language }})</option>
                @endforeach
              </select>
            </div>

            <textarea name="custom_sms" id="smsMessageInput" rows="4" class="form-control" placeholder="Type your SMS message here..." required></textarea>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2">
              <div class="d-flex flex-wrap gap-1" id="tagButtonsWrap">
                <button type="button" class="sms-tag-chip" data-tag="{name}">+ Name</button>
                <button type="button" class="sms-tag-chip" data-tag="{amount}">+ Due Amount</button>
                <button type="button" class="sms-tag-chip" data-tag="{due_month}">+ Due Month</button>
              </div>
              <small class="hint" id="charCountLabel">0 chars · 0 SMS</small>
            </div>
          </div>

          {{-- STEP 3: DELIVERY --}}
          <div class="border-top pt-3">
            <span class="sms-step-label">3. Delivery Timing</span>
            <div class="d-flex flex-wrap align-items-center gap-3">
              <div class="sms-seg-group" id="deliveryGroup">
                <button type="button" class="sms-seg-btn active" data-delivery="send_now">Send Now</button>
                <button type="button" class="sms-seg-btn" data-delivery="scheduled_message">Schedule Later</button>
              </div>
              <div id="scheduleTimeBox" class="d-none">
                <input type="datetime-local" name="schedule_time" id="scheduleTimeInput" class="form-control form-control-sm">
              </div>
            </div>
          </div>

        </div>
      </div>

      {{-- Right Column: Live Phone Preview + Cost Summary + Send --}}
      <div class="col-lg-5">
        <div class="card p-3 p-md-4 mb-3">
          <span class="sms-step-label">Live Phone Preview</span>
          <div class="sms-phone-mockup">
            <div class="sms-phone-header">
              <span>Uttara Sector 3</span>
              <span>SMS Preview</span>
            </div>
            <div class="sms-bubble" id="livePreviewBubble">Your message preview will appear here...</div>
          </div>
          <small class="hint mt-2 d-block">Dynamic tags like <code>{name}</code> and <code>{amount}</code> are replaced automatically per member.</small>
        </div>

        <div class="card p-3 p-md-4">
          <span class="sms-step-label">Campaign Summary</span>
          <div class="d-flex justify-content-between py-1 border-bottom small">
            <span class="text-muted">Recipients selected</span>
            <strong id="sumRecipients">0</strong>
          </div>
          <div class="d-flex justify-content-between py-1 border-bottom small">
            <span class="text-muted">SMS parts per recipient</span>
            <strong id="sumParts">0</strong>
          </div>
          <div class="d-flex justify-content-between py-1 border-bottom small">
            <span class="text-muted">Total SMS to dispatch</span>
            <strong id="sumTotalSms">0</strong>
          </div>
          <div class="d-flex justify-content-between py-2 small">
            <span class="fw-semibold">Estimated Cost</span>
            <strong class="text-success fs-6" id="sumCost">৳0.00</strong>
          </div>

          <button type="submit" id="sendSmsBtn" class="btn btn-primary w-100 mt-2">
            <i class="bi bi-send-fill me-1"></i><span id="sendBtnLabel">Send SMS Now</span>
          </button>
        </div>
      </div>
    </div>
  </form>
</section>

{{-- Recharge & Settings Modal --}}
<div class="modal fade" id="smsSettingsModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" style="max-width: 440px;">
    <div class="modal-content" style="border-radius:var(--radius-l); border:1px solid var(--line); background:var(--card);">
      <div class="modal-header border-bottom">
        <h5 class="modal-title fw-semibold">SMS Gateway &amp; Balance</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body small">
        <div class="p-3 rounded mb-3" style="background:var(--paper-100); border:1px solid var(--line);">
          <div class="hint mb-1">Current Gateway Balance</div>
          <div class="fs-4 fw-bold">{{ $amount !== null ? '৳' . number_format((float) $amount, 2) : 'Not Connected' }}</div>
          <div class="hint mt-1">Provider: Covex SMS Gateway (config/services.php)</div>
        </div>
        <p class="text-muted mb-0">To recharge your SMS credits or update API credentials, contact your SMS gateway provider or update <code>SMS_API_KEY</code> and <code>SMS_SECRET_KEY</code> in <code>.env</code>.</p>
      </div>
      <div class="modal-footer border-top">
        <button type="button" class="btn btn-primary btn-sm" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const members = @json($membersJson);
  const dueIds = new Set(@json($dueMemberIds));
  const currentMonthLabel = @json(now()->format('F Y'));

  let activeMode = 'due';
  let selectedIds = new Set();

  const memberTypeInput = document.getElementById('memberTypeInput');
  const recipientIdsInput = document.getElementById('recipientIdsInput');
  const smsTypeInput = document.getElementById('smsTypeInput');
  const draftIdInput = document.getElementById('draftIdInput');
  const languageInput = document.getElementById('languageInput');
  const sendingMethodInput = document.getElementById('sendingMethodInput');

  const modeRoadBox = document.getElementById('modeRoadBox');
  const modePickBox = document.getElementById('modePickBox');
  const modeSingleBox = document.getElementById('modeSingleBox');
  const roadPresetSelect = document.getElementById('roadPresetSelect');
  const singlePhoneInput = document.getElementById('singlePhoneInput');
  const memberSearchInput = document.getElementById('memberSearchInput');
  const draftTemplateSelect = document.getElementById('draftTemplateSelect');
  const smsMessageInput = document.getElementById('smsMessageInput');
  const tagButtonsWrap = document.getElementById('tagButtonsWrap');
  const scheduleTimeBox = document.getElementById('scheduleTimeBox');
  const scheduleTimeInput = document.getElementById('scheduleTimeInput');

  function recomputeRecipients() {
    selectedIds.clear();
    if (activeMode === 'due') {
      members.forEach(m => { if (m.phone && dueIds.has(m.id)) selectedIds.add(m.id); });
    } else if (activeMode === 'all') {
      members.forEach(m => { if (m.phone) selectedIds.add(m.id); });
    } else if (activeMode === 'road') {
      const rId = parseInt(roadPresetSelect.value || '0', 10);
      if (rId > 0) members.forEach(m => { if (m.phone && m.road_id === rId) selectedIds.add(m.id); });
    } else if (activeMode === 'pick') {
      document.querySelectorAll('.member-cb:checked').forEach(cb => selectedIds.add(parseInt(cb.value, 10)));
    }

    if (activeMode === 'single') {
      memberTypeInput.value = 'custom_member';
      recipientIdsInput.value = '[]';
      tagButtonsWrap.classList.add('opacity-50');
    } else {
      memberTypeInput.value = 'existing_member';
      recipientIdsInput.value = JSON.stringify(Array.from(selectedIds));
      tagButtonsWrap.classList.remove('opacity-50');
    }
    updatePreviewAndCost();
  }

  function updatePreviewAndCost() {
    const text = smsMessageInput.value || '';
    const lang = languageInput.value;
    const len = text.length;
    const singleLimit = lang === 'Bangla' ? 67 : 160;
    const multiLimit = lang === 'Bangla' ? 63 : 153;
    const parts = len === 0 ? 0 : (len <= singleLimit ? 1 : Math.ceil(len / multiLimit));

    const recCount = activeMode === 'single'
      ? (singlePhoneInput.value.trim() !== '' ? 1 : 0)
      : selectedIds.size;

    const totalSms = recCount * parts;
    const cost = totalSms * 0.35;

    document.getElementById('audienceCountLabel').textContent = recCount;
    document.getElementById('charCountLabel').textContent = `${len} chars · ${parts} SMS`;
    document.getElementById('sumRecipients').textContent = recCount;
    document.getElementById('sumParts').textContent = parts;
    document.getElementById('sumTotalSms').textContent = totalSms;
    document.getElementById('sumCost').textContent = '৳' + cost.toFixed(2);

    const isSched = sendingMethodInput.value === 'scheduled_message';
    document.getElementById('sendBtnLabel').textContent = isSched
      ? `Schedule SMS (${recCount})`
      : `Send SMS Now (${recCount})`;

    // Live phone preview
    let preview = text || 'Your message preview will appear here...';
    if (activeMode === 'single') {
      preview = preview.replace(/\{(?:name|amount|due_month)\}/g, '');
    } else {
      const firstId = Array.from(selectedIds)[0];
      const sample = members.find(m => m.id === firstId) || members[0] || { name: 'Sayed Dilara Aziz', amount: '250.00' };
      preview = preview
        .replace(/\{name\}/g, sample.name || 'Member')
        .replace(/\{amount\}/g, sample.amount || '250.00')
        .replace(/\{due_month\}/g, currentMonthLabel);
    }
    document.getElementById('livePreviewBubble').textContent = preview;
  }

  // Audience mode switching
  document.querySelectorAll('#audienceModeGroup .sms-seg-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('#audienceModeGroup .sms-seg-btn').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      activeMode = btn.dataset.mode;

      modeRoadBox.classList.toggle('d-none', activeMode !== 'road');
      modePickBox.classList.toggle('d-none', activeMode !== 'pick');
      modeSingleBox.classList.toggle('d-none', activeMode !== 'single');
      singlePhoneInput.required = (activeMode === 'single');
      recomputeRecipients();
    });
  });

  roadPresetSelect.addEventListener('change', recomputeRecipients);
  singlePhoneInput.addEventListener('input', updatePreviewAndCost);
  document.querySelectorAll('.member-cb').forEach(cb => {
    cb.addEventListener('change', function () {
      this.closest('.sms-member-row')?.classList.toggle('selected', this.checked);
      recomputeRecipients();
    });
  });
  document.getElementById('clearPickedBtn').addEventListener('click', () => {
    document.querySelectorAll('.member-cb').forEach(cb => {
      cb.checked = false;
      cb.closest('.sms-member-row')?.classList.remove('selected');
    });
    recomputeRecipients();
  });
  memberSearchInput.addEventListener('input', function () {
    const q = this.value.trim().toLowerCase();
    document.querySelectorAll('.sms-member-row').forEach(row => {
      row.style.display = row.dataset.search.includes(q) ? '' : 'none';
    });
  });

  // Language switching
  document.querySelectorAll('#langGroup .sms-seg-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('#langGroup .sms-seg-btn').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      languageInput.value = btn.dataset.lang;
      updatePreviewAndCost();
    });
  });

  // Draft template selection
  draftTemplateSelect.addEventListener('change', function () {
    const opt = this.options[this.selectedIndex];
    if (!this.value) {
      smsTypeInput.value = 'custom';
      draftIdInput.value = '';
      return;
    }
    smsTypeInput.value = 'draft';
    draftIdInput.value = this.value;
    smsMessageInput.value = opt.dataset.msg || '';
    const lang = opt.dataset.lang || 'English';
    document.querySelectorAll('#langGroup .sms-seg-btn').forEach(b => {
      b.classList.toggle('active', b.dataset.lang === lang);
    });
    languageInput.value = lang;
    updatePreviewAndCost();
  });

  // If user edits message text manually after loading a draft, switch to custom so edits aren't lost
  smsMessageInput.addEventListener('input', function () {
    if (smsTypeInput.value === 'draft') {
      const opt = draftTemplateSelect.options[draftTemplateSelect.selectedIndex];
      if (opt && this.value !== (opt.dataset.msg || '')) {
        smsTypeInput.value = 'custom';
        draftIdInput.value = '';
      }
    }
    updatePreviewAndCost();
  });

  // Insert personalization tags
  document.querySelectorAll('.sms-tag-chip').forEach(chip => {
    chip.addEventListener('click', () => {
      if (activeMode === 'single') return;
      const tag = chip.dataset.tag;
      const start = smsMessageInput.selectionStart ?? smsMessageInput.value.length;
      const end = smsMessageInput.selectionEnd ?? smsMessageInput.value.length;
      smsMessageInput.value = smsMessageInput.value.slice(0, start) + tag + smsMessageInput.value.slice(end);
      smsMessageInput.focus();
      smsMessageInput.dispatchEvent(new Event('input'));
    });
  });

  // Delivery timing switching
  document.querySelectorAll('#deliveryGroup .sms-seg-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('#deliveryGroup .sms-seg-btn').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      sendingMethodInput.value = btn.dataset.delivery;
      const isSched = btn.dataset.delivery === 'scheduled_message';
      scheduleTimeBox.classList.toggle('d-none', !isSched);
      scheduleTimeInput.required = isSched;
      updatePreviewAndCost();
    });
  });

  recomputeRecipients();
});
</script>
@endsection
