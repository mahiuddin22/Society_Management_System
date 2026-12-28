@extends('admin.layouts.app')

@section('content')
@push('styles')
<style>
  .settings-tab-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 16px;
  }
  .settings-tab-btn {
    border: 1px solid var(--line);
    background: #ffffff;
    color: var(--ink-700);
    border-radius: 8px;
    padding: 8px 16px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.14s ease;
  }
  .settings-tab-btn:hover {
    border-color: var(--forest-600);
    color: var(--forest-800);
  }
  .settings-tab-btn.active {
    background: var(--forest-800);
    border-color: var(--forest-800);
    color: #ffffff;
  }
  .settings-upload-box {
    position: relative;
    border: 1px dashed var(--line-strong, #cbd5e1);
    border-radius: 10px;
    background: var(--paper-50, #fafaf7);
    height: 155px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    cursor: pointer;
    transition: border-color 0.15s ease;
  }
  .settings-upload-box:hover {
    border-color: var(--forest-700);
  }
  .settings-upload-badge {
    position: absolute;
    bottom: 8px;
    right: 8px;
    background: rgba(23, 56, 34, 0.85);
    color: #ffffff;
    font-size: 11px;
    font-weight: 600;
    padding: 3px 9px;
    border-radius: 999px;
  }
</style>
@endpush

@php
  $activeTab = request('tab', 'basic');
  if ($errors->hasAny(['mail_mailer', 'mail_host', 'mail_port', 'mail_username', 'mail_password', 'mail_encryption', 'mail_from_address', 'mail_from_name'])) {
      $activeTab = 'email';
  } elseif ($errors->hasAny(['current_password', 'new_password', 'password_confirmation'])) {
      $activeTab = 'password';
  }
@endphp

<section class="panel active" id="panel-settings">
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

  <div class="settings-tab-bar" role="tablist">
    <button type="button" class="settings-tab-btn {{ $activeTab === 'basic' ? 'active' : '' }}" data-tab-target="#basic-settings">
      <i class="bi bi-building me-1"></i>Basic &amp; Branding
    </button>
    <button type="button" class="settings-tab-btn {{ $activeTab === 'email' ? 'active' : '' }}" data-tab-target="#email-settings">
      <i class="bi bi-envelope me-1"></i>Email (SMTP)
    </button>
    <button type="button" class="settings-tab-btn {{ $activeTab === 'password' ? 'active' : '' }}" data-tab-target="#change-password">
      <i class="bi bi-shield-lock me-1"></i>Change Password
    </button>
  </div>

  {{-- TAB 1: BASIC & BRANDING --}}
  <div class="settings-pane {{ $activeTab === 'basic' ? '' : 'd-none' }}" id="basic-settings">
    <form action="{{ route('admin.settings.basic.update') }}" method="POST" enctype="multipart/form-data">
      @csrf
      @method('PUT')

      <div class="row g-3">
        <div class="col-lg-7">
          <div class="card p-3 p-md-4 h-100">
            <h4 class="mb-3" style="font-size:16px; font-weight:600;">Society Information</h4>
            <div class="row g-3">
              <div class="col-12">
                <label for="name" class="form-label">Society / Site Name <span class="text-danger">*</span></label>
                <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $settings->name ?? '') }}" placeholder="Uttara Sector 3 Welfare Society" required>
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>

              <div class="col-md-6">
                <label for="contact" class="form-label">Contact Phone <span class="text-danger">*</span></label>
                <input type="text" name="contact" id="contact" class="form-control @error('contact') is-invalid @enderror" value="{{ old('contact', $settings->contact ?? '') }}" placeholder="01XXXXXXXXX" required>
                @error('contact')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>

              <div class="col-md-6">
                <label for="email" class="form-label">Official Email <span class="text-danger">*</span></label>
                <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $settings->email ?? '') }}" placeholder="office@example.com" required>
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>

              <div class="col-12">
                <label for="address" class="form-label">Office Address <span class="text-danger">*</span></label>
                <textarea name="address" id="address" rows="3" class="form-control @error('address') is-invalid @enderror" placeholder="Enter office address" required>{{ old('address', $settings->address ?? '') }}</textarea>
                @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>

              <div class="col-12 pt-1">
                <button type="submit" class="btn btn-primary btn-sm px-4">
                  <i class="bi bi-check-lg me-1"></i>Save Basic Settings
                </button>
              </div>
            </div>
          </div>
        </div>

        <div class="col-lg-5">
          <div class="card p-3 p-md-4 h-100">
            <h4 class="mb-3" style="font-size:16px; font-weight:600;">Logo &amp; Login Visuals</h4>
            <div class="row g-3">
              <div class="col-12">
                <label class="form-label small fw-semibold">Society Logo</label>
                <div id="logo-upload-area" class="settings-upload-box" style="height: 110px;">
                  <img id="logo-preview" src="{{ !empty($settings->logo) ? asset('uploads/settings/'.$settings->logo) : asset('uploads/settings/default.png') }}" alt="Logo Preview" style="max-height: 86px; max-width: 90%; object-fit: contain;">
                  <span class="settings-upload-badge"><i class="bi bi-camera me-1"></i>Change</span>
                </div>
                <input type="file" name="logo" id="logo" class="d-none @error('logo') is-invalid @enderror" accept="image/*">
                @error('logo')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
              </div>

              <div class="col-md-6">
                <label class="form-label small fw-semibold">Login Background</label>
                <div id="login-background-upload-area" class="settings-upload-box" style="height: 120px;">
                  <img id="login-background-preview" src="{{ !empty($settings->login_background_image) ? asset('uploads/settings/'.$settings->login_background_image) : asset('assets/images/4.jpg') }}" alt="Login background" style="width:100%; height:100%; object-fit:cover;">
                  <span class="settings-upload-badge"><i class="bi bi-camera me-1"></i>Change</span>
                </div>
                <input type="file" name="login_background_image" id="login_background_image" class="d-none" accept="image/jpeg,image/png,image/webp">
                @error('login_background_image')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
              </div>

              <div class="col-md-6">
                <label class="form-label small fw-semibold">Login Side Panel</label>
                <div id="login-panel-upload-area" class="settings-upload-box" style="height: 120px;">
                  <img id="login-panel-preview" src="{{ !empty($settings->login_panel_image) ? asset('uploads/settings/'.$settings->login_panel_image) : asset('assets/images/2.jpg') }}" alt="Login panel" style="width:100%; height:100%; object-fit:cover;">
                  <span class="settings-upload-badge"><i class="bi bi-camera me-1"></i>Change</span>
                </div>
                <input type="file" name="login_panel_image" id="login_panel_image" class="d-none" accept="image/jpeg,image/png,image/webp">
                @error('login_panel_image')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
              </div>
            </div>
          </div>
        </div>
      </div>
    </form>
  </div>

  {{-- TAB 2: EMAIL SETTINGS --}}
  <div class="settings-pane {{ $activeTab === 'email' ? '' : 'd-none' }}" id="email-settings">
    <div class="card p-3 p-md-4">
      <h4 class="mb-1" style="font-size:16px; font-weight:600;">SMTP Mail Configuration</h4>
      <p class="hint mb-3">Used for system notifications and password reset emails.</p>

      <form action="{{ route('admin.settings.email.update') }}" method="POST">
        @csrf
        @method('PUT')

        <div class="row g-3">
          <div class="col-md-4">
            <label for="mail_mailer" class="form-label">Mail Mailer <span class="text-danger">*</span></label>
            <select name="mail_mailer" id="mail_mailer" class="form-select @error('mail_mailer') is-invalid @enderror">
              <option value="smtp" @selected(old('mail_mailer', $settings->mail_driver ?? 'smtp') === 'smtp')>SMTP</option>
              <option value="sendmail" @selected(old('mail_mailer', $settings->mail_driver ?? '') === 'sendmail')>Sendmail</option>
            </select>
            @error('mail_mailer')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>

          <div class="col-md-4">
            <label for="mail_host" class="form-label">Mail Host <span class="text-danger">*</span></label>
            <input type="text" name="mail_host" id="mail_host" class="form-control @error('mail_host') is-invalid @enderror" value="{{ old('mail_host', $settings->mail_host ?? '') }}" placeholder="smtp.example.com" required>
            @error('mail_host')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>

          <div class="col-md-4">
            <label for="mail_port" class="form-label">Mail Port <span class="text-danger">*</span></label>
            <input type="number" name="mail_port" id="mail_port" class="form-control @error('mail_port') is-invalid @enderror" value="{{ old('mail_port', $settings->mail_port ?? '') }}" placeholder="587" required>
            @error('mail_port')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>

          <div class="col-md-4">
            <label for="mail_username" class="form-label">Mail Username <span class="text-danger">*</span></label>
            <input type="text" name="mail_username" id="mail_username" class="form-control @error('mail_username') is-invalid @enderror" value="{{ old('mail_username', $settings->mail_username ?? '') }}" placeholder="username@example.com" required>
            @error('mail_username')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>

          <div class="col-md-4">
            <label for="mail_password" class="form-label">Mail Password <span class="text-danger">*</span></label>
            <input type="password" name="mail_password" id="mail_password" class="form-control @error('mail_password') is-invalid @enderror" value="{{ old('mail_password', $settings->mail_password ?? '') }}" placeholder="••••••••" required>
            @error('mail_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>

          <div class="col-md-4">
            <label for="mail_encryption" class="form-label">Encryption <span class="text-danger">*</span></label>
            <select name="mail_encryption" id="mail_encryption" class="form-select @error('mail_encryption') is-invalid @enderror">
              <option value="tls" @selected(old('mail_encryption', $settings->mail_encryption ?? 'tls') === 'tls')>TLS</option>
              <option value="ssl" @selected(old('mail_encryption', $settings->mail_encryption ?? '') === 'ssl')>SSL</option>
            </select>
            @error('mail_encryption')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>

          <div class="col-md-6">
            <label for="mail_from_address" class="form-label">From Email <span class="text-danger">*</span></label>
            <input type="email" name="mail_from_address" id="mail_from_address" class="form-control @error('mail_from_address') is-invalid @enderror" value="{{ old('mail_from_address', $settings->mail_from_address ?? '') }}" placeholder="noreply@example.com" required>
            @error('mail_from_address')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>

          <div class="col-md-6">
            <label for="mail_from_name" class="form-label">From Name <span class="text-danger">*</span></label>
            <input type="text" name="mail_from_name" id="mail_from_name" class="form-control @error('mail_from_name') is-invalid @enderror" value="{{ old('mail_from_name', $settings->mail_from_name ?? '') }}" placeholder="Uttara Sector 3 Welfare Society" required>
            @error('mail_from_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>

          <div class="col-12 pt-1">
            <button type="submit" class="btn btn-primary btn-sm px-4">
              <i class="bi bi-check-lg me-1"></i>Save Email Settings
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>

  {{-- TAB 3: CHANGE PASSWORD --}}
  <div class="settings-pane {{ $activeTab === 'password' ? '' : 'd-none' }}" id="change-password">
    <div class="card p-3 p-md-4" style="max-width: 680px;">
      <h4 class="mb-1" style="font-size:16px; font-weight:600;">Update Account Password</h4>
      <p class="hint mb-3">Choose a strong password for your admin account.</p>

      <form action="{{ route('admin.settings.password.update') }}" method="POST">
        @csrf
        @method('PUT')

        <div class="row g-3">
          <div class="col-12">
            <label for="current_password" class="form-label">Current Password <span class="text-danger">*</span></label>
            <input type="password" name="current_password" id="current_password" class="form-control @error('current_password') is-invalid @enderror" placeholder="Enter current password" required>
            @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>

          <div class="col-md-6">
            <label for="password" class="form-label">New Password <span class="text-danger">*</span></label>
            <input type="password" name="new_password" id="password" class="form-control @error('new_password') is-invalid @enderror" placeholder="Enter new password" required>
            @error('new_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
            <div id="settingsPasswordRules" class="small mt-2" aria-live="polite">
              <div class="password-rule text-danger" data-rule="length"><i class="bi bi-x-circle me-1"></i>At least 6 characters</div>
              <div class="password-rule text-danger" data-rule="uppercase"><i class="bi bi-x-circle me-1"></i>At least one uppercase letter</div>
              <div class="password-rule text-danger" data-rule="number"><i class="bi bi-x-circle me-1"></i>At least one number</div>
              <div class="password-rule text-danger" data-rule="special"><i class="bi bi-x-circle me-1"></i>At least one special character</div>
            </div>
          </div>

          <div class="col-md-6">
            <label for="password_confirmation" class="form-label">Confirm New Password <span class="text-danger">*</span></label>
            <input type="password" name="password_confirmation" id="password_confirmation" class="form-control @error('password_confirmation') is-invalid @enderror" placeholder="Confirm new password" required>
            @error('password_confirmation')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>

          <div class="col-12 pt-1">
            <button type="submit" class="btn btn-primary btn-sm px-4">
              <i class="bi bi-key me-1"></i>Update Password
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  // Custom Forest Green Tabs
  document.querySelectorAll('.settings-tab-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.querySelectorAll('.settings-tab-btn').forEach(b => b.classList.remove('active'));
      document.querySelectorAll('.settings-pane').forEach(p => p.classList.add('d-none'));
      btn.classList.add('active');
      const target = document.querySelector(btn.dataset.tabTarget);
      if (target) target.classList.remove('d-none');
    });
  });

  // Live Password Strength Rules
  const settingsPassword = document.getElementById('password');
  const settingsPasswordRules = document.getElementById('settingsPasswordRules');
  if (settingsPassword && settingsPasswordRules) {
    function updateSettingsPasswordRules() {
      const value = settingsPassword.value;
      const satisfied = {
        length: value.length >= 6,
        uppercase: /[A-Z]/.test(value),
        number: /[0-9]/.test(value),
        special: /[^A-Za-z0-9\s]/.test(value)
      };
      settingsPasswordRules.querySelectorAll('.password-rule').forEach(function (rule) {
        const valid = satisfied[rule.dataset.rule];
        rule.classList.toggle('text-success', valid);
        rule.classList.toggle('text-danger', !valid);
        rule.querySelector('i').className = valid ? 'bi bi-check-circle-fill me-1' : 'bi bi-x-circle me-1';
      });
      settingsPassword.setCustomValidity(Object.values(satisfied).every(Boolean) ? '' : 'Password must meet all listed requirements.');
    }
    settingsPassword.addEventListener('input', updateSettingsPasswordRules);
    updateSettingsPasswordRules();
  }

  // Click-to-upload image previews
  [
    { area: 'logo-upload-area', input: 'logo', preview: 'logo-preview' },
    { area: 'login-background-upload-area', input: 'login_background_image', preview: 'login-background-preview' },
    { area: 'login-panel-upload-area', input: 'login_panel_image', preview: 'login-panel-preview' }
  ].forEach(function (imageField) {
    const area = document.getElementById(imageField.area);
    const input = document.getElementById(imageField.input);
    const preview = document.getElementById(imageField.preview);
    if (!area || !input || !preview) return;

    area.addEventListener('click', () => input.click());
    input.addEventListener('change', function (event) {
      const file = event.target.files[0];
      if (!file) return;
      const reader = new FileReader();
      reader.onload = e => { preview.src = e.target.result; };
      reader.readAsDataURL(file);
    });
  });
});
</script>
@endpush
