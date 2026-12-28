@extends('admin.layouts.app')

@section('content')
@push('styles')
<style>
  .profile-tab-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 16px;
  }
  .profile-tab-btn {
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
  .profile-tab-btn:hover {
    border-color: var(--forest-600);
    color: var(--forest-800);
  }
  .profile-tab-btn.active {
    background: var(--forest-800);
    border-color: var(--forest-800);
    color: #ffffff;
  }
</style>
@endpush

@php
  $activeTab = request('tab', 'overview');
  if ($errors->hasAny(['name', 'email', 'phone', 'profile_image'])) {
      $activeTab = 'edit';
  } elseif ($errors->hasAny(['current_password', 'new_password', 'confirm_password'])) {
      $activeTab = 'password';
  }
@endphp

<section class="panel active" id="panel-profile">
  @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show py-2 small" role="alert">
      {{ session('success') }}
      <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert"></button>
    </div>
  @endif

  {{-- Top Profile Banner --}}
  <div class="card p-3 p-md-4 mb-3" style="border-top: 3px solid var(--forest-800);">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
      <div class="d-flex align-items-center gap-3">
        @if ($user->profile_image && file_exists(public_path($user->profile_image)))
          <img id="headerProfilePreview" src="{{ asset($user->profile_image) }}" alt="{{ $user->name }}" class="rounded-circle flex-shrink-0" style="width: 56px; height: 56px; object-fit: cover;">
        @else
          <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 text-white fw-bold" style="width: 56px; height: 56px; background: var(--forest-800); font-family: var(--font-display); font-size: 21px;">
            {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->name, 0, 1)) }}
          </div>
        @endif
        <div>
          <h3 class="m-0" style="font-family: var(--font-display); font-size: 22px; color: var(--ink-900);">{{ $user->name }}</h3>
          <div class="hint small">
            {{ $user->email ?: 'No email' }}
            @if($user->phone) · {{ $user->phone }} @endif
            · Joined {{ $user->created_at?->format('d M, Y') }}
          </div>
        </div>
      </div>
      <span class="badge green px-3 py-2"><span class="dot"></span>{{ ucfirst($user->role) }}</span>
    </div>
  </div>

  {{-- Forest Green Tab Bar --}}
  <div class="profile-tab-bar" role="tablist">
    <button type="button" class="profile-tab-btn {{ $activeTab === 'overview' ? 'active' : '' }}" data-tab-target="#profileOverview">
      <i class="bi bi-person-vcard me-1"></i>Overview
    </button>
    <button type="button" class="profile-tab-btn {{ $activeTab === 'edit' ? 'active' : '' }}" data-tab-target="#profileEdit">
      <i class="bi bi-pencil-square me-1"></i>Edit Info
    </button>
    <button type="button" class="profile-tab-btn {{ $activeTab === 'password' ? 'active' : '' }}" data-tab-target="#profilePassword">
      <i class="bi bi-shield-lock me-1"></i>Change Password
    </button>
  </div>

  {{-- TAB 1: OVERVIEW --}}
  <div class="profile-pane {{ $activeTab === 'overview' ? '' : 'd-none' }}" id="profileOverview">
    <div class="card p-3 p-md-4 mb-3">
      <h4 class="mb-3" style="font-size:16px; font-weight:600;">Account Information</h4>
      <div class="row g-3">
        <div class="col-6 col-md-3">
          <div class="hint small mb-1">Full Name</div>
          <div class="fw-semibold">{{ $user->name }}</div>
        </div>
        <div class="col-6 col-md-3">
          <div class="hint small mb-1">Email</div>
          <div class="fw-semibold">{{ $user->email ?: '—' }}</div>
        </div>
        <div class="col-6 col-md-3">
          <div class="hint small mb-1">Phone</div>
          <div class="fw-semibold">{{ $user->phone ?: '—' }}</div>
        </div>
        <div class="col-6 col-md-3">
          <div class="hint small mb-1">Role</div>
          <div class="fw-semibold">{{ ucfirst($user->role) }}</div>
        </div>
      </div>
    </div>

    @if ($user->role === 'member')
      <div class="d-flex justify-content-between align-items-center mb-2">
        <h4 class="m-0" style="font-size:15px; font-weight:600;">Linked Plots &amp; Units ({{ $plots->count() }})</h4>
      </div>
      @forelse ($plots as $plot)
        @php
          $totalFlats = (int) $plot->total_flat;
          $occupiedFlats = (int) $plot->occupied_flat;
          $occupancyPercent = $totalFlats > 0 ? min(round(($occupiedFlats / $totalFlats) * 100), 100) : 0;
        @endphp
        <div class="card p-3 p-md-4 mb-3">
          <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3 pb-2 border-bottom">
            <div>
              <h6 class="mb-1 fw-bold text-success">{{ $plot->building_name ?: 'Holding ' . $plot->holding_no }}</h6>
              <span class="hint small">UID: <code>{{ $plot->unique_id }}</code></span>
            </div>
            <span class="badge {{ $plot->status === 'Active' ? 'green' : 'neutral' }}"><span class="dot"></span>{{ $plot->status }}</span>
          </div>
          <div class="row g-3">
            <div class="col-6 col-md-3"><span class="d-block hint small">Plot Type</span><strong>{{ $plot->plotType?->name ?? 'N/A' }}</strong></div>
            <div class="col-6 col-md-3"><span class="d-block hint small">Road / Holding</span><strong>Road {{ $plot->road?->number ?? '—' }} · {{ $plot->holding_no }}</strong></div>
            <div class="col-6 col-md-3"><span class="d-block hint small">Occupied / Total</span><strong>{{ $occupiedFlats }} / {{ $totalFlats }} ({{ $occupancyPercent }}%)</strong></div>
            <div class="col-6 col-md-3"><span class="d-block hint small">Collection Mode</span><span class="badge neutral">{{ $plot->collection_type ?? 'N/A' }}</span></div>
            <div class="col-12">
              <span class="d-block hint small mb-1">Registered Flat Units</span>
              @if ($plot->flat_numbers)
                <div class="d-flex flex-wrap gap-1">
                  @foreach (explode(',', $plot->flat_numbers) as $flat)
                    <span class="badge green">{{ trim($flat) }}</span>
                  @endforeach
                </div>
              @else
                <span class="hint small">No individual flat tags registered.</span>
              @endif
            </div>
          </div>
        </div>
      @empty
        <div class="card p-4 text-center hint">No plot or unit is linked to this member account.</div>
      @endforelse
    @endif
  </div>

  {{-- TAB 2: EDIT INFO --}}
  <div class="profile-pane {{ $activeTab === 'edit' ? '' : 'd-none' }}" id="profileEdit">
    <div class="card p-3 p-md-4" style="max-width: 720px;">
      <h4 class="mb-1" style="font-size:16px; font-weight:600;">Edit Profile Information</h4>
      <p class="hint mb-3">Update your display name, contact details, or profile picture.</p>

      <form action="{{ route('admin.profile.update') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="row g-3">
          <div class="col-12">
            <label for="name" class="form-label">Full Name <span class="text-danger">*</span></label>
            <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}" required>
            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>

          <div class="col-md-6">
            <label for="email" class="form-label">Email Address @if($user->role !== 'member')<span class="text-danger">*</span>@endif</label>
            <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $user->email) }}" @if($user->role !== 'member') required @endif>
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>

          <div class="col-md-6">
            <label for="phone" class="form-label">Phone Number <span class="text-danger">*</span></label>
            <input type="text" name="phone" id="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $user->phone) }}" required>
            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>

          <div class="col-12">
            <label for="profile_image" class="form-label">Profile Image</label>
            <input type="file" name="profile_image" id="profile_image" class="form-control @error('profile_image') is-invalid @enderror" accept="image/jpeg,image/png,image/webp">
            <div class="form-text">JPG, PNG, or WebP; maximum 2 MB.</div>
            @error('profile_image')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>

          <div class="col-12 pt-1">
            <button type="submit" class="btn btn-primary btn-sm px-4">
              <i class="bi bi-check-lg me-1"></i>Save Changes
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>

  {{-- TAB 3: CHANGE PASSWORD --}}
  <div class="profile-pane {{ $activeTab === 'password' ? '' : 'd-none' }}" id="profilePassword">
    <div class="card p-3 p-md-4" style="max-width: 680px;">
      <h4 class="mb-1" style="font-size:16px; font-weight:600;">Change Password</h4>
      <p class="hint mb-3">Choose a strong password for your account.</p>

      <form action="{{ route('admin.password.update') }}" method="POST">
        @csrf
        @method('PUT')

        <div class="row g-3">
          <div class="col-12">
            <label for="current_password" class="form-label">Current Password <span class="text-danger">*</span></label>
            <input type="password" name="current_password" id="current_password" class="form-control @error('current_password') is-invalid @enderror" autocomplete="current-password" required>
            @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>

          <div class="col-md-6">
            <label for="new_password" class="form-label">New Password <span class="text-danger">*</span></label>
            <input type="password" name="new_password" id="new_password" class="form-control @error('new_password') is-invalid @enderror" autocomplete="new-password" required>
            @error('new_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
            <ul class="password-requirements list-unstyled small mt-2 mb-0" aria-live="polite">
              <li data-rule="length" class="text-muted"><span aria-hidden="true">○</span> At least 6 characters</li>
              <li data-rule="uppercase" class="text-muted"><span aria-hidden="true">○</span> At least 1 capital letter</li>
              <li data-rule="number" class="text-muted"><span aria-hidden="true">○</span> At least 1 number</li>
              <li data-rule="special" class="text-muted"><span aria-hidden="true">○</span> At least 1 special character</li>
            </ul>
          </div>

          <div class="col-md-6">
            <label for="confirm_password" class="form-label">Confirm New Password <span class="text-danger">*</span></label>
            <input type="password" name="confirm_password" id="confirm_password" class="form-control @error('confirm_password') is-invalid @enderror" autocomplete="new-password" required>
            @error('confirm_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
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
  document.querySelectorAll('.profile-tab-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.querySelectorAll('.profile-tab-btn').forEach(b => b.classList.remove('active'));
      document.querySelectorAll('.profile-pane').forEach(p => p.classList.add('d-none'));
      btn.classList.add('active');
      const target = document.querySelector(btn.dataset.tabTarget);
      if (target) target.classList.remove('d-none');
    });
  });

  const passwordInput = document.getElementById('new_password');
  const requirements = document.querySelectorAll('.password-requirements [data-rule]');
  if (passwordInput && requirements.length > 0) {
    const rules = {
      length: value => value.length >= 6,
      uppercase: value => /[A-Z]/.test(value),
      number: value => /[0-9]/.test(value),
      special: value => /[^A-Za-z0-9\s]/.test(value),
    };
    function updatePasswordRequirements() {
      requirements.forEach(function (item) {
        const passed = rules[item.dataset.rule](passwordInput.value);
        item.classList.toggle('text-success', passed);
        item.classList.toggle('text-muted', !passed);
        const mark = item.querySelector('span');
        if (mark) mark.textContent = passed ? '✓' : '○';
      });
    }
    passwordInput.addEventListener('input', updatePasswordRequirements);
    updatePasswordRequirements();
  }
});
</script>
@endpush
