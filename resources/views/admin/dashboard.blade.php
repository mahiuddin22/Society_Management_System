@extends('admin.layouts.app')
@section('content')
<section class="panel active" id="panel-dashboard">
  @php
    $money = fn ($value) => number_format((float) $value, 0);
    $maxValue = max(1, (float) $chartMonths->max(fn ($item) => max($item['billed'], $item['collected'])));
    $circumference = 502.65;
    $paidRatio = $monthBilled > 0 ? min(1, $monthPaid / $monthBilled) : 0;
    $paidPercent = round($paidRatio * 100);
  @endphp

  @if (auth()->user()?->role === 'admin' && !empty($adminOverview['missing_flat_nos_units']) && $adminOverview['missing_flat_nos_units'] > 0)
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 px-3 py-2 mb-3 rounded-2" style="background: #fef3c7; border: 1px solid #f59e0b40; color: #92400e;">
      <div class="small fw-medium">
        <i class="bi bi-exclamation-triangle-fill me-1"></i>
        <strong>{{ number_format($adminOverview['missing_flat_nos_units']) }}</strong> active unit(s) still have <strong>Flat Nos Missing</strong>. Bills are generated as normal, please update their flat numbers in Units &amp; Members.
      </div>
      <a href="{{ route('admin.plot-and-units.index') }}" class="btn btn-sm" style="background: #92400e; color: #ffffff; font-size: 12px;">
        Review Units
      </a>
    </div>
  @endif

  <div class="section-row row g-3">
    <div class="col-md-3"><div class="stat-card"><div class="label">Today's Collections</div><div class="value"><span class="sym">৳</span>{{ $money($stats['today_collected']) }}</div><div class="delta">Payments recorded today</div></div></div>
    <div class="col-md-3"><div class="stat-card"><div class="label">This Month Collected</div><div class="value"><span class="sym">৳</span>{{ $money($stats['month_collected']) }}</div><div class="delta">Payments recorded this month</div></div></div>
    <div class="col-md-3"><div class="stat-card due"><div class="label">Outstanding Dues</div><div class="value"><span class="sym">৳</span>{{ $money($stats['outstanding']) }}</div><div class="delta">{{ number_format($stats['unpaid_bills']) }} bills with a balance</div></div></div>
    @if (auth()->user()?->role === 'admin')
    <div class="col-md-3"><div class="stat-card gold"><div class="label">Total Flats</div><div class="value">{{ number_format($totalFlats) }}</div><div class="delta">Flats listed across all plots / units</div></div></div>
    @else
    <div class="col-md-3"><div class="stat-card gold"><div class="label">Active Plots / Units</div><div class="value">{{ number_format($stats['active_plots']) }}</div><div class="delta">Currently active records</div></div></div>
    <div class="col-md-3"><div class="stat-card"><div class="label">Bills This Month</div><div class="value">{{ number_format($monthBillCount) }}</div><div class="delta">Billed ৳{{ $money($monthBilled) }}</div></div></div>
    @endif
  </div>

  @if ($isCollector)
  <div class="section-row">
    <div class="section-title">
      <span>My Collection Summary</span>
      <small>Assigned roads only</small>
    </div>
    <div class="grid grid-5">
      <div class="stat-card"><div class="label">Monthly Collection Target</div><div class="value"><span class="sym">৳</span>{{ $money($collectorSummary['monthly_target']) }}</div><div class="delta">Bills issued this month</div></div>
      <div class="stat-card"><div class="label">Collected This Month</div><div class="value"><span class="sym">৳</span>{{ $money($collectorSummary['monthly_collected']) }}</div><div class="delta">Payments received this month</div></div>
      <div class="stat-card due"><div class="label">Remaining Monthly Dues</div><div class="value"><span class="sym">৳</span>{{ $money($collectorSummary['monthly_due']) }}</div><div class="delta">Outstanding on this month's bills</div></div>
      <div class="stat-card gold"><div class="label">Lifetime Collection</div><div class="value"><span class="sym">৳</span>{{ $money($collectorSummary['lifetime_collected']) }}</div><div class="delta">Payments from assigned roads</div></div>
      <div class="stat-card due"><div class="label">Lifetime Outstanding Dues</div><div class="value"><span class="sym">৳</span>{{ $money($collectorSummary['lifetime_due']) }}</div><div class="delta">Current balance on all bills</div></div>
    </div>
  </div>
  @endif

  @if (auth()->user()?->role === 'admin' && !empty($adminOverview))
  {{-- Action-Required Alerts & Society Structure --}}
  <div class="section-row row g-3">
    <div class="col-6 col-md-3">
      <a href="{{ route('admin.bills.index', ['status' => 'Overdue']) }}" class="text-decoration-none d-block h-100">
        <div class="stat-card due h-100">
          <div class="label">Overdue Bills</div>
          <div class="value">{{ number_format($adminOverview['overdue_count']) }}</div>
          <div class="delta">৳{{ $money($adminOverview['overdue_amount']) }} past due date →</div>
        </div>
      </a>
    </div>
    <div class="col-6 col-md-3">
      <a href="{{ route('admin.missing-flats.index') }}" class="text-decoration-none d-block h-100">
        <div class="stat-card gold h-100">
          <div class="label">Missing Flats</div>
          <div class="value">{{ number_format($adminOverview['missing_flat_plots']) }}</div>
          <div class="delta">Plots with unassigned flats →</div>
        </div>
      </a>
    </div>
    <div class="col-6 col-md-3">
      <a href="{{ route('admin.plot-and-units.index') }}" class="text-decoration-none d-block h-100">
        <div class="stat-card gold h-100">
          <div class="label">Flat Nos Missing</div>
          <div class="value">{{ number_format($adminOverview['missing_flat_nos_units']) }}</div>
          <div class="delta">Active units needing tags →</div>
        </div>
      </a>
    </div>
    <div class="col-6 col-md-3">
      <a href="{{ route('admin.plots.index') }}" class="text-decoration-none d-block h-100">
        <div class="stat-card h-100">
          <div class="label">Society Structure</div>
          <div class="value">{{ number_format($adminOverview['total_plots']) }}</div>
          <div class="delta">{{ $adminOverview['total_roads'] }} roads · {{ $adminOverview['active_units'] }} active units · {{ $adminOverview['hold_plots'] }} hold</div>
        </div>
      </a>
    </div>
  </div>

  {{-- Payment Methods & SMS Summary --}}
  <div class="section-row row g-3">
    <div class="col-6 col-md-3"><div class="stat-card h-100"><div class="label">Cash (This Month)</div><div class="value"><span class="sym">৳</span>{{ $money($adminOverview['methods']['Cash']) }}</div><div class="delta">In-person cash receipts</div></div></div>
    <div class="col-6 col-md-3"><div class="stat-card h-100"><div class="label">bKash (This Month)</div><div class="value"><span class="sym">৳</span>{{ $money($adminOverview['methods']['bKash']) }}</div><div class="delta">bKash mobile payments</div></div></div>
    <div class="col-6 col-md-3"><div class="stat-card h-100"><div class="label">Nagad / Bank</div><div class="value"><span class="sym">৳</span>{{ $money($adminOverview['methods']['Nagad'] + $adminOverview['methods']['Other']) }}</div><div class="delta">Nagad, bank &amp; cheque</div></div></div>
    <div class="col-6 col-md-3">
      <a href="{{ route('admin.bulksms.smshistory') }}" class="text-decoration-none d-block h-100">
        <div class="stat-card h-100"><div class="label">SMS This Month</div><div class="value">{{ number_format($adminOverview['sms_sent_month']) }}</div><div class="delta">{{ $adminOverview['sms_pending'] }} scheduled pending</div></div>
      </a>
    </div>
  </div>

  <div class="section-row">
    <div class="section-title">
      <span>Billing Summary</span>
      <form method="GET" action="{{ route('admin.home') }}" class="d-flex align-items-center gap-2">
        <label for="dashboardSummaryPeriod" class="small mb-0">Period</label>
        <select class="form-select form-select-sm" name="summary_period" id="dashboardSummaryPeriod" onchange="this.form.submit()">
          <option value="week" @selected($dashboardPeriod === 'week')>This week</option>
          <option value="month" @selected($dashboardPeriod === 'month')>This month</option>
          <option value="year" @selected($dashboardPeriod === 'year')>This year</option>
          <option value="total" @selected($dashboardPeriod === 'total')>All time</option>
        </select>
      </form>
    </div>
    <div class="row g-3">
      <div class="col-md-3"><div class="stat-card"><div class="label">Total Amount</div><div class="value"><span class="sym">৳</span>{{ $money($dashboardSummary['total']) }}</div></div></div>
      <div class="col-md-3"><div class="stat-card due"><div class="label">Due Amount</div><div class="value"><span class="sym">৳</span>{{ $money($dashboardSummary['due']) }}</div></div></div>
      <div class="col-md-3"><div class="stat-card gold"><div class="label">Paid Amount</div><div class="value"><span class="sym">৳</span>{{ $money($dashboardSummary['paid']) }}</div></div></div>
      <div class="col-md-3"><div class="stat-card"><div class="label">Bills This Month</div><div class="value"><span class="sym">৳</span>{{ $money($monthBilled) }}</div></div></div>
    </div>
  </div>

  {{-- Data Health, Audit & Collection Velocity --}}
  <div class="section-row row g-3">
    <div class="col-6 col-md-3">
      <a href="{{ route('admin.plot-and-units.index', ['invalid_phone' => 1]) }}" class="text-decoration-none d-block h-100">
        <div class="stat-card due h-100">
          <div class="label">Invalid / Missing Phone</div>
          <div class="value">{{ number_format($adminOverview['invalid_phone_count']) }}</div>
          <div class="delta">Blocked from OTP &amp; SMS →</div>
        </div>
      </a>
    </div>
    <div class="col-6 col-md-3">
      <a href="{{ route('admin.plot-and-units.index', ['custom_rate' => 1]) }}" class="text-decoration-none d-block h-100">
        <div class="stat-card gold h-100">
          <div class="label">Custom Rate Units</div>
          <div class="value">{{ number_format($adminOverview['custom_rate_count']) }}</div>
          <div class="delta">Audit override fees →</div>
        </div>
      </a>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-card due h-100">
        <div class="label">Chronic Defaulters (2+ Mo)</div>
        <div class="value">{{ number_format($adminOverview['chronic_count']) }}</div>
        <div class="delta">৳{{ $money($adminOverview['chronic_amount']) }} multi-month due</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-card h-100">
        <div class="label">Daily Target Run-Rate</div>
        <div class="value"><span class="sym">৳</span>{{ $money($adminOverview['required_daily']) }}</div>
        <div class="delta">7d avg: ৳{{ $money($adminOverview['daily_avg_7d']) }}/day · {{ $adminOverview['remaining_days'] }}d left</div>
      </div>
    </div>
  </div>

  {{-- Sector-3 Road Pulse Heatmap --}}
  <div class="section-row">
    <div class="card">
      <div class="card-head">
        <h3>Sector-3 Road Pulse ({{ now()->format('M Y') }})</h3>
        <div class="d-flex align-items-center gap-2 small">
          <span class="badge green">≥80% Paid</span>
          <span class="badge" style="background: #fef3c7; color: #92400e;">40–79%</span>
          <span class="badge red">&lt;40%</span>
        </div>
      </div>
      <div class="row row-cols-2 row-cols-sm-4 row-cols-md-6 row-cols-xl-9 g-2">
        @foreach($adminOverview['road_pulse'] as $rp)
          @php
            $bg = $rp['pct'] >= 80 ? '#ecfdf5' : ($rp['pct'] >= 40 ? '#fffbeb' : '#fef2f2');
            $bd = $rp['pct'] >= 80 ? '#a7f3d0' : ($rp['pct'] >= 40 ? '#fde68a' : '#fecaca');
            $fg = $rp['pct'] >= 80 ? '#065f46' : ($rp['pct'] >= 40 ? '#92400e' : '#991b1b');
          @endphp
          <div class="col">
            <a href="{{ route('admin.roads.show', $rp['id']) }}" class="text-decoration-none d-block p-2 rounded-2 h-100" style="background: {{ $bg }}; border: 1px solid {{ $bd }}; color: {{ $fg }};">
              <div class="d-flex justify-content-between align-items-center">
                <span class="fw-bold" style="font-size: 12px;">Rd {{ $rp['number'] }}</span>
                <span class="fw-semibold" style="font-family: var(--font-ledger); font-size: 11px;">{{ $rp['pct'] }}%</span>
              </div>
              <div class="mt-1" style="font-family: var(--font-ledger); font-size: 11px; opacity: .9;">
                ৳{{ $money($rp['due']) }} due
              </div>
            </a>
          </div>
        @endforeach
      </div>
    </div>
  </div>

  {{-- Revenue Architecture & High-Value Unpaid Buildings --}}
  <div class="section-row row row-cols-1 row-cols-xl-2 g-3">
    <div class="col">
      <div class="card h-100">
        <div class="card-head"><h3>Monthly Revenue Architecture</h3><span class="hint">Active recurring potential</span></div>
        @php
          $groupShare = $adminOverview['mode_share']['Group'] ?? ['units' => 0, 'rev' => 0, 'pct' => 0];
          $indivShare = $adminOverview['mode_share']['Individual'] ?? ['units' => 0, 'rev' => 0, 'pct' => 0];
        @endphp
        <div class="mb-3">
          <div class="d-flex justify-content-between small fw-semibold mb-1">
            <span>Group ({{ $groupShare['units'] }} units · {{ $groupShare['pct'] }}%) — ৳{{ $money($groupShare['rev']) }}</span>
            <span>Individual ({{ $indivShare['units'] }} · {{ $indivShare['pct'] }}%) — ৳{{ $money($indivShare['rev']) }}</span>
          </div>
          <div class="progress" style="height: 10px; background: var(--paper-100); border-radius: 6px; overflow: hidden;">
            <div class="progress-bar" style="width: {{ $groupShare['pct'] }}%; background: var(--forest-800);"></div>
            <div class="progress-bar" style="width: {{ $indivShare['pct'] }}%; background: #d97706;"></div>
          </div>
        </div>
        <div class="table-wrap">
          <table class="ledger text-nowrap w-100">
            <thead><tr><th>Plot Type</th><th class="num">Units</th><th class="num">Monthly Potential</th><th class="num">Share</th></tr></thead>
            <tbody>
              @foreach($adminOverview['revenue_by_type'] as $rt)
                <tr>
                  <td class="fw-medium">{{ $rt['name'] }}</td>
                  <td class="num">{{ number_format($rt['units']) }}</td>
                  <td class="num fw-semibold">৳{{ $money($rt['rev']) }}</td>
                  <td class="num"><span class="badge green">{{ $rt['pct'] }}%</span></td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col">
      <div class="card h-100">
        <div class="card-head"><h3>Top High-Value Unpaid Buildings</h3><a href="{{ route('admin.plots.index') }}" class="btn btn-ghost btn-sm">All plots →</a></div>
        <div class="table-wrap">
          <table class="ledger text-nowrap w-100">
            <thead><tr><th>Building / Holding</th><th>Contact</th><th class="num">Total Due</th></tr></thead>
            <tbody>
              @forelse($adminOverview['top_due_buildings'] as $tb)
                <tr>
                  <td>
                    <a href="{{ route('admin.plots.show', $tb->plot_id) }}" class="fw-medium">Holding {{ $tb->holding_no }} · Rd {{ $tb->road }}</a>
                    <div class="hint small">{{ $tb->building_name ?: 'No building name' }}</div>
                  </td>
                  <td class="small">{{ $tb->phone ?: '—' }}</td>
                  <td class="num fw-bold" style="color: #b8392c;">৳{{ $money($tb->due_total) }}</td>
                </tr>
              @empty
                <tr><td colspan="3" class="text-center hint py-3">No unpaid buildings.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  {{-- Collector Performance & Top Due Roads --}}
  <div class="section-row row row-cols-1 row-cols-xl-2 g-3">
    <div class="col">
      <div class="card h-100">
        <div class="card-head"><h3>Collector Performance ({{ now()->format('M Y') }})</h3><a href="{{ route('admin.collectors.index') }}" class="btn btn-ghost btn-sm">All collectors →</a></div>
        <div class="table-wrap">
          <table class="ledger text-nowrap w-100">
            <thead><tr><th>Collector</th><th class="num">Target</th><th class="num">Collected</th><th class="num">Due</th><th class="num">Rate</th></tr></thead>
            <tbody>
              @forelse($adminOverview['collectors'] as $c)
                <tr>
                  <td><a href="{{ route('admin.collectors.payment-history', $c['id']) }}">{{ $c['name'] }}</a></td>
                  <td class="num">৳{{ $money($c['target']) }}</td>
                  <td class="num">৳{{ $money($c['collected']) }}</td>
                  <td class="num">৳{{ $money($c['due']) }}</td>
                  <td class="num"><span class="badge {{ $c['rate'] >= 80 ? 'green' : 'gold' }}">{{ $c['rate'] }}%</span></td>
                </tr>
              @empty
                <tr><td colspan="5" class="text-center hint py-3">No collectors found.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
    <div class="col">
      <div class="card h-100">
        <div class="card-head"><h3>Top Due Roads</h3><a href="{{ route('admin.roads.index') }}" class="btn btn-ghost btn-sm">All roads →</a></div>
        <div class="table-wrap">
          <table class="ledger text-nowrap w-100">
            <thead><tr><th>Road</th><th class="num">Due Bills</th><th class="num">Total Due</th></tr></thead>
            <tbody>
              @forelse($adminOverview['top_due_roads'] as $r)
                <tr>
                  <td><a href="{{ route('admin.roads.show', $r->id) }}">Road - {{ $r->number }}</a></td>
                  <td class="num">{{ number_format($r->bill_count) }}</td>
                  <td class="num fw-semibold" style="color: #b8392c;">৳{{ $money($r->due_total) }}</td>
                </tr>
              @empty
                <tr><td colspan="3" class="text-center hint py-3">No outstanding dues.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
  @endif

  <div class="section-row grid grid-2">
    <div class="card">
      <div class="card-head"><h3>Billing &amp; Collection Trend</h3><span class="hint">Last six months</span></div>
      <div class="table-wrap">
        <svg viewBox="0 0 640 220" width="100%" height="220" role="img" aria-label="Monthly billed and collected amounts">
          <g stroke="#ddd6c2"><line x1="35" y1="20" x2="630" y2="20"/><line x1="35" y1="95" x2="630" y2="95"/><line x1="35" y1="170" x2="630" y2="170"/></g>
          <g font-family="IBM Plex Mono" font-size="9" fill="#6d7469"><text x="2" y="174">৳0</text><text x="2" y="99">৳{{ $money($maxValue / 2) }}</text><text x="2" y="24">৳{{ $money($maxValue) }}</text></g>
          @foreach($chartMonths as $index => $item)
            @php $x = 59 + ($index * 96); $billedHeight = ($item['billed'] / $maxValue) * 150; $collectedHeight = ($item['collected'] / $maxValue) * 150; @endphp
            <rect x="{{ $x }}" y="{{ 170 - $billedHeight }}" width="25" height="{{ $billedHeight }}" rx="2" fill="#b8392c"><title>{{ $item['label'] }} bills: ৳{{ $money($item['billed']) }}</title></rect>
            <rect x="{{ $x + 31 }}" y="{{ 170 - $collectedHeight }}" width="25" height="{{ $collectedHeight }}" rx="2" fill="#2b6242"><title>{{ $item['label'] }} collections: ৳{{ $money($item['collected']) }}</title></rect>
            <text x="{{ $x + 28 }}" y="192" text-anchor="middle" font-family="IBM Plex Mono" font-size="10" fill="#6d7469">{{ $item['label'] }}</text>
          @endforeach
        </svg>
      </div>
      <div class="legend"><span><i style="background:#b8392c"></i> Bills raised</span><span><i style="background:#2b6242"></i> Payments received</span></div>
    </div>
    <div class="card">
      <div class="card-head"><h3>This Month: Paid vs Due</h3><span class="hint">{{ now()->format('F Y') }}</span></div>
      <svg viewBox="0 0 220 220" width="100%" height="220" role="img" aria-label="{{ $paidPercent }} percent of this month's bills collected">
        <g transform="translate(110,110)">
          <circle r="80" fill="none" stroke="#b8392c" stroke-width="24"/>
          <circle r="80" fill="none" stroke="#2b6242" stroke-width="24" stroke-dasharray="{{ $circumference * $paidRatio }} {{ $circumference * (1 - $paidRatio) }}" transform="rotate(-90)"/>
          <text text-anchor="middle" y="-2" font-family="IBM Plex Mono" font-size="21" font-weight="600" fill="#20241e">{{ $paidPercent }}%</text>
          <text text-anchor="middle" y="16" font-family="Inter" font-size="10.5" fill="#6d7469">collected</text>
        </g>
      </svg>
      <div class="legend"><span><i style="background:#2b6242"></i> Paid — ৳{{ $money($monthPaid) }}</span><span><i style="background:#b8392c"></i> Due — ৳{{ $money($monthDue) }}</span></div>
    </div>
  </div>
</section>
@endsection
