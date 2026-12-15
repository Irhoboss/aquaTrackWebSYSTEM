@extends('layouts.app')
@section('title', 'Dashboard')
@section('subtitle', 'Good day, '.explode(' ', auth()->user()->name)[0])
@section('content')
@php $can = $stats['can_monitor']; $isStaff = auth()->user()->role === 'staff'; @endphp

@if($isStaff)
<section class="staff-dashboard" aria-label="Staff dashboard">
  <div class="staff-dashboard-welcome at-card">
    <div class="staff-dashboard-welcome-copy">
      <span class="staff-dashboard-eyebrow"><i class="bi bi-grid-1x2" aria-hidden="true"></i> STAFF WORKSPACE</span>
      <h2>Station at a glance</h2>
      <p>Keep orders, alerts, and container checks moving smoothly.</p>
    </div>
    <div class="staff-dashboard-today">
      <div class="staff-dashboard-date"><span class="staff-dashboard-date-icon"><i class="bi bi-calendar3" aria-hidden="true"></i></span><span><small>Today</small><strong>{{ now()->timezone('Asia/Manila')->format('D, M j') }}</strong></span></div>
      <span id="staffDashboardHealth" class="staff-dashboard-health {{ ($stats['active_alerts'] + $stats['needs_inspection'] + $stats['due_replacement']) > 0 ? 'needs-attention' : '' }}"><i id="staffDashboardHealthIcon" class="bi {{ ($stats['active_alerts'] + $stats['needs_inspection'] + $stats['due_replacement']) > 0 ? 'bi-exclamation-circle' : 'bi-check-circle' }}" aria-hidden="true"></i><span id="staffDashboardHealthText">{{ ($stats['active_alerts'] + $stats['needs_inspection'] + $stats['due_replacement']) > 0 ? 'Needs attention' : 'All clear' }}</span></span>
    </div>
  </div>

  <div class="staff-dashboard-stats">
    <article class="at-card staff-dashboard-stat"><span class="staff-dashboard-stat-icon"><i class="bi bi-bell" aria-hidden="true"></i></span><div><span>Active alerts</span><strong id="sAlerts">{{ $stats['active_alerts'] }}</strong><small id="staffAlertHint">{{ $stats['active_alerts'] ? 'Review alerts that need action' : 'No alerts need your attention' }}</small></div></article>
    <article class="at-card staff-dashboard-stat"><span class="staff-dashboard-stat-icon"><i class="bi bi-clipboard2-check" aria-hidden="true"></i></span><div><span>Inspections due</span><strong id="sInsp">{{ $stats['needs_inspection'] }}</strong><small id="staffInspectionHint">{{ $stats['needs_inspection'] ? 'Containers are ready for checking' : 'No inspections are due' }}</small></div></article>
    <article class="at-card staff-dashboard-stat"><span class="staff-dashboard-stat-icon"><i class="bi bi-arrow-repeat" aria-hidden="true"></i></span><div><span>Replacements due</span><strong id="sRepl">{{ $stats['due_replacement'] }}</strong><small id="staffReplacementHint">{{ $stats['due_replacement'] ? 'Review containers for replacement' : 'No replacements are due' }}</small></div></article>
  </div>

  <nav class="staff-dashboard-actions" aria-label="Quick actions">
    <a class="at-card staff-dashboard-action" href="{{ route('operations.orders.index') }}"><span class="staff-dashboard-action-icon"><i class="bi bi-receipt" aria-hidden="true"></i></span><span class="staff-dashboard-action-copy"><strong>Review orders</strong><small>Confirm and prepare deliveries</small></span><i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
    <a class="at-card staff-dashboard-action" href="{{ route('containers.index') }}"><span class="staff-dashboard-action-icon"><i class="bi bi-clipboard2-check" aria-hidden="true"></i></span><span class="staff-dashboard-action-copy"><strong>Inspect containers</strong><small>Check status and due dates</small></span><i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
    <a class="at-card staff-dashboard-action" href="{{ route('alerts.index', ['status' => 'new']) }}"><span class="staff-dashboard-action-icon"><i class="bi bi-bell" aria-hidden="true"></i></span><span class="staff-dashboard-action-copy"><strong>View new alerts</strong><small>See issues that need attention</small></span><i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
  </nav>

  <div class="staff-dashboard-lists">
    <section class="at-card staff-dashboard-list">
      <div class="card-head"><h2>Recent alerts</h2><a class="small fw-bold" href="{{ route('alerts.index') }}">All alerts</a></div>
      @forelse($alerts as $alert)
        <div class="staff-dashboard-row"><span class="pill pill-{{ $alert->severity_class }}">{{ ucfirst($alert->severity) }}</span><div><strong>{{ $alert->title }}</strong><span>{{ $alert->description }}</span></div></div>
      @empty
        <div class="staff-dashboard-empty"><span><i class="bi bi-check2-circle" aria-hidden="true"></i></span><div><strong>All clear</strong><small>There are no active alerts right now.</small></div></div>
      @endforelse
    </section>

    <section class="at-card staff-dashboard-list">
      <div class="card-head"><h2>Upcoming inspections</h2><a class="small fw-bold" href="{{ route('containers.index') }}">All containers</a></div>
      @forelse($inspections as $container)
        <a class="staff-dashboard-row staff-dashboard-inspection" href="{{ route('containers.show', $container) }}"><span class="staff-dashboard-inspection-icon"><i class="bi bi-box-seam" aria-hidden="true"></i></span><div><strong>{{ $container->code }}</strong><span>{{ $container->type }}</span></div><time>@d($container->next_inspection_date)</time></a>
      @empty
        <div class="staff-dashboard-empty"><span><i class="bi bi-bucket" aria-hidden="true"></i></span><div><strong>No inspections due</strong><small>Container checks will appear here when scheduled.</small></div></div>
      @endforelse
    </section>
  </div>
</section>
@else
<div class="row g-3 mb-3" data-scroll-reveal>
  @if($can)
  <div class="col-lg-5">
    <div class="at-hero h-100 aq-tilt-card" id="hero" data-tilt-card data-tilt-strength="14">
      <div class="small fw-bold opacity-75">Latest pH reading</div>
      <div class="d-flex align-items-end gap-3 my-2">
        <div class="big" id="latestPh">{{ $stats['latest']['ph'] ?? '—' }}</div>
        <span class="pill bg-white text-dark mb-1" id="latestStatus">{{ $stats['latest']['status'] ?? 'No readings yet' }}</span>
      </div>
      <div class="small opacity-90" id="latestAt">{{ $stats['latest']['at'] ?? 'Waiting for the first upload from the ESP32' }}</div>
      <hr class="border-white opacity-25">
      <div class="d-flex justify-content-between small">
        <span><span class="dot {{ $stats['device_online'] ? 'on' : 'off' }}" id="devDot"></span><span id="devText">{{ $stats['device_online'] ? 'ESP32 online' : 'ESP32 offline' }}</span></span>
        <span>Last upload: <span id="lastUpload">{{ $stats['last_upload'] ?? 'never' }}</span></span>
      </div>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="at-card h-100 card-body-pad aq-tilt-card" data-tilt-card>
      <div class="row g-3 align-items-center">
        <div class="col-auto"><div class="ring" id="ring" style="--v: {{ $stats['in_range_pct'] ?? 0 }}"><span id="ringText">{{ $stats['in_range_pct'] !== null ? $stats['in_range_pct'].'%' : '—' }}</span></div></div>
        <div class="col"><div class="fw-bold">Readings in range today</div><div class="small text-muted">Share of today’s readings inside the configured pH range ({{ $stats['ph_min'] }}–{{ $stats['ph_max'] }}).</div></div>
      </div>
      <div class="row g-2 mt-2">
        <div class="col-6 col-md-6"><div class="at-tile"><div class="v" id="sToday">{{ $stats['today_count'] }}</div><div class="l">Readings today</div></div></div>
        <div class="col-6 col-md-6"><div class="at-tile"><div class="v" id="sAlerts">{{ $stats['active_alerts'] }}</div><div class="l">Active alerts</div></div></div>
      </div>
    </div>
  </div>
  @else
  <div class="col-12"><div class="at-card card-body-pad"><div class="row g-2">
    <div class="col-12 col-md-12"><div class="at-tile"><div class="v" id="sAlerts">{{ $stats['active_alerts'] }}</div><div class="l">Active alerts</div></div></div>
  </div></div></div>
  @endif
</div>

<div class="row g-2 mb-3" data-scroll-reveal>
  <div class="col-6 col-md-6"><div class="at-tile"><div class="v" id="sInsp">{{ $stats['needs_inspection'] }}</div><div class="l">Need inspection</div></div></div>
  <div class="col-6 col-md-6"><div class="at-tile"><div class="v" id="sRepl">{{ $stats['due_replacement'] }}</div><div class="l">Due for replacement</div></div></div>
</div>

<div class="row g-2 mb-3" data-scroll-reveal>
  @can('inspections.record')<div class="col-6 col-md-4"><a class="at-qa" href="{{ route('containers.index') }}"><i class="bi bi-clipboard2-check"></i>Inspect container</a></div>@endcan
  @can('alerts.view')<div class="col-6 col-md-4"><a class="at-qa" href="{{ route('alerts.index', ['status' => 'new']) }}"><i class="bi bi-bell"></i>View alerts</a></div>@endcan
  @can('orders.manage')<div class="col-6 col-md-4"><a class="at-qa" href="{{ route('operations.orders.index') }}"><i class="bi bi-receipt"></i>Review orders</a></div>@endcan
</div>

@if($can)
<div class="row g-3 mb-3" data-scroll-reveal>
  <div class="col-12"><div class="at-card h-100 aq-tilt-card" data-tilt-card><div class="card-head"><h2>pH trend</h2><a class="small fw-bold" href="{{ route('monitoring.index') }}">Open monitor</a></div>
    <div class="card-body-pad dashboard-trend-chart" style="height:290px"><canvas id="trend"></canvas><div class="dashboard-chart-empty" id="trendEmpty"><i class="bi bi-graph-up-arrow"></i><strong>No pH readings yet</strong><span>The trend will appear here after the sensor sends its first reading.</span></div></div></div></div>
</div>
<div class="row g-3 mb-3" data-scroll-reveal>
  <div class="col-lg-4"><div class="at-card h-100 aq-tilt-card" data-tilt-card><div class="card-head"><h2>Reading quality today</h2><span class="small text-muted">{{ now()->format('M j') }}</span></div><div class="quality-chart"><canvas id="qualityMix"></canvas><div class="dashboard-chart-empty compact" id="qualityEmpty"><i class="bi bi-droplet"></i><strong>No readings today</strong><span>Quality breakdown will show after the first upload.</span></div></div></div></div>
  <div class="col-lg-8"><div class="at-card h-100 aq-tilt-card" data-tilt-card><div class="card-head"><h2>Recent pH readings</h2><a class="small fw-bold" href="{{ route('readings.index') }}">All readings</a></div>
    <div class="table-responsive"><table class="table"><thead><tr><th>Time</th><th>pH</th><th>Status</th></tr></thead><tbody id="recentBody">
      @forelse($stats['recent'] as $r)<tr><td class="small">{{ $r['at'] }}</td><td class="fw-bold">{{ $r['ph'] }}</td><td><span class="pill pill-{{ $r['class'] }}">{{ $r['status'] }}</span></td></tr>
      @empty<tr><td colspan="3">@include('partials.empty', ['icon' => 'bi-droplet', 'title' => 'No readings yet', 'text' => 'Readings appear here once the ESP32 uploads data.'])</td></tr>@endforelse
    </tbody></table></div></div></div>
</div>
@endif

@if(auth()->user()->can('orders.manage') && !$isStaff)
<div class="row g-3 mb-3" data-scroll-reveal>
  @can('orders.manage')
    <div class="col-12"><div class="at-card h-100 aq-tilt-card" data-tilt-card><div class="card-head"><h2>Orders by status</h2><a class="small fw-bold" href="{{ route('operations.orders.index') }}">Manage orders</a></div><div class="dashboard-chart-box"><canvas id="ordersMix"></canvas></div></div></div>
  @endcan
</div>
@endif

<div class="row g-3 mb-3" data-scroll-reveal>
  <div class="col-12"><div class="at-card h-100"><div class="card-head"><h2>Recent alerts</h2><a class="small fw-bold" href="{{ route('alerts.index') }}">All</a></div>
    @forelse($alerts as $a)
      <div class="d-flex gap-2 align-items-start px-3 py-2 border-top" style="border-color:var(--at-line)!important">
        <span class="pill pill-{{ $a->severity_class }} mt-1">{{ ucfirst($a->severity) }}</span>
        <div class="flex-grow-1"><div class="fw-bold">{{ $a->title }}</div><div class="small text-muted">{{ $a->description }}</div><div class="small text-muted">@dt($a->created_at) · {{ ucfirst($a->status) }}</div></div>
      </div>
    @empty @include('partials.empty', ['icon' => 'bi-check2-circle', 'title' => 'No active alerts', 'text' => 'Everything looks fine right now.']) @endforelse
  </div></div>
</div>

<div class="row g-3" data-scroll-reveal>
  <div class="col-lg-{{ $isStaff ? '12' : '6' }}"><div class="at-card h-100"><div class="card-head"><h2>Upcoming container inspections</h2><a class="small fw-bold" href="{{ route('containers.index') }}">All</a></div>
    @forelse($inspections as $c)
      <a href="{{ route('containers.show', $c) }}" class="d-flex justify-content-between align-items-center px-3 py-2 border-top text-decoration-none text-body" style="border-color:var(--at-line)!important">
        <div><div class="fw-bold">{{ $c->code }}</div><div class="small text-muted">{{ $c->type }}</div></div>
        <div class="text-end"><div class="small">@d($c->next_inspection_date)</div>@if($c->is_inspection_overdue)<span class="pill pill-bad">Overdue</span>@else<span class="pill pill-ok">Scheduled</span>@endif</div>
      </a>
    @empty @include('partials.empty', ['icon' => 'bi-bucket', 'title' => 'No scheduled inspections']) @endforelse
  </div></div>
  @unless($isStaff)<div class="col-lg-6"><div class="at-card h-100"><div class="card-head"><h2>Recent activity</h2>@can('audit.view')<a class="small fw-bold" href="{{ route('audit.index') }}">Audit log</a>@endcan</div>
    @forelse($activity as $l)
      <div class="px-3 py-2 border-top" style="border-color:var(--at-line)!important"><div class="fw-bold small">{{ $l->action }} <span class="fw-normal text-muted">{{ $l->subject_label }}</span></div><div class="small text-muted">{{ $l->user?->name ?? 'System' }} · @dt($l->created_at)</div></div>
    @empty @include('partials.empty', ['icon' => 'bi-journal', 'title' => 'No activity yet']) @endforelse
  </div></div>@endunless
</div>
@endif
@endsection

@push('scripts')
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
(function () {
  const stats = @json($stats);
  const set = (id, v) => { const e = document.getElementById(id); if (e) e.textContent = v; };
  let chart = null;
  const canvas = document.getElementById('trend');
  if (canvas) { chart = AQ.lineChart(canvas); chart.data.datasets[0].pointRadius = 2; chart.data.datasets[0].pointHoverRadius = 6; AQ.setChart(chart, stats.chart.labels, stats.chart.values, stats.ph_min, stats.ph_max); }
  const mixCanvas = document.getElementById('qualityMix');
  const mixChart = mixCanvas ? new Chart(mixCanvas, { type: 'doughnut', data: { labels: stats.status_mix.labels, datasets: [{ data: stats.status_mix.values, backgroundColor: ['#2bc4b4','#d98a12','#d64545','#8b98a5'], borderWidth: 0, hoverOffset: 10 }] }, options: { responsive: true, maintainAspectRatio: false, cutout: '72%', animation: { duration: 1000, easing: 'easeOutBack', animateRotate: true }, plugins: { legend: { display: stats.today_count > 0, position: 'bottom', labels: { usePointStyle: true, boxWidth: 9, boxHeight: 9, padding: 10, font: { size: 11 } } } } } }) : null;
  const ordersCanvas = document.getElementById('ordersMix');
  const ordersChart = ordersCanvas ? new Chart(ordersCanvas, { type: 'bar', data: { labels: stats.order_mix.labels, datasets: [{ label: 'Orders', data: stats.order_mix.values, backgroundColor: ['#2bc4b4','#3b82c4','#8b98a5','#d98a12','#ef9d67','#0b6d64','#d64545'], borderRadius: 9, borderSkipped: false }] }, options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, animation: { duration: 1100, easing: 'easeOutBack', delay: context => context.type === 'data' ? context.dataIndex * 90 : 0 }, plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: 'rgba(20,50,58,.06)' } }, y: { grid: { display: false } } } } }) : null;

  function render(s) {
    ['active_alerts:sAlerts', 'needs_inspection:sInsp', 'due_replacement:sRepl'].forEach(p => { const [k, id] = p.split(':'); set(id, s[k]); });
    const activeAlerts = Number(s.active_alerts || 0);
    const inspectionsDue = Number(s.needs_inspection || 0);
    const replacementsDue = Number(s.due_replacement || 0);
    set('staffAlertHint', activeAlerts ? 'Review alerts that need action' : 'No alerts need your attention');
    set('staffInspectionHint', inspectionsDue ? 'Containers are ready for checking' : 'No inspections are due');
    set('staffReplacementHint', replacementsDue ? 'Review containers for replacement' : 'No replacements are due');
    const needsAttention = activeAlerts + inspectionsDue + replacementsDue > 0;
    set('staffDashboardHealthText', needsAttention ? 'Needs attention' : 'All clear');
    const health = document.getElementById('staffDashboardHealth');
    const healthIcon = document.getElementById('staffDashboardHealthIcon');
    if (health) health.classList.toggle('needs-attention', needsAttention);
    if (healthIcon) healthIcon.className = 'bi ' + (needsAttention ? 'bi-exclamation-circle' : 'bi-check-circle');
    if (ordersChart && s.order_mix) {
      ordersChart.data.labels = s.order_mix.labels;
      ordersChart.data.datasets[0].data = s.order_mix.values;
      ordersChart.update();
    }
    if (!s.can_monitor) return;
    set('latestPh', s.latest ? s.latest.ph : '—');
    set('latestStatus', s.latest ? s.latest.status : 'No readings yet');
    set('latestAt', s.latest ? s.latest.at : 'Waiting for the first upload from the ESP32');
    set('sToday', s.today_count); set('lastUpload', s.last_upload || 'never');
    set('devText', s.device_online ? 'ESP32 online' : 'ESP32 offline');
    document.getElementById('devDot').className = 'dot ' + (s.device_online ? 'on' : 'off');
    set('ringText', s.in_range_pct === null ? '—' : s.in_range_pct + '%');
    document.getElementById('ring').style.setProperty('--v', s.in_range_pct || 0);
    if (chart) AQ.setChart(chart, s.chart.labels, s.chart.values, s.ph_min, s.ph_max);
    if (mixChart) {
      mixChart.data.labels = s.status_mix.labels;
      mixChart.data.datasets[0].data = s.status_mix.values;
      mixChart.options.plugins.legend.display = s.today_count > 0;
      mixChart.update();
    }
    const trendEmpty = document.getElementById('trendEmpty');
    if (trendEmpty) trendEmpty.hidden = s.chart.values.length > 0;
    const qualityEmpty = document.getElementById('qualityEmpty');
    if (qualityEmpty) qualityEmpty.hidden = s.today_count > 0;
    const body = document.getElementById('recentBody');
    if (body && s.recent.length) {
      body.replaceChildren(...s.recent.map(r => {
        const row = document.createElement('tr');
        const at = document.createElement('td');
        at.className = 'small';
        at.textContent = String(r.at ?? '');
        const ph = document.createElement('td');
        ph.className = 'fw-bold';
        ph.textContent = String(r.ph ?? '—');
        const statusCell = document.createElement('td');
        const badge = document.createElement('span');
        const allowed = ['ok', 'warn', 'bad', 'info', 'muted'];
        badge.className = 'pill pill-' + (allowed.includes(r.class) ? r.class : 'muted');
        badge.textContent = String(r.status ?? 'Unknown');
        statusCell.append(badge);
        row.append(at, ph, statusCell);
        return row;
      }));
    }
  }
  render(stats);
  AQ.poll('{{ route('dashboard.stats') }}', render, 5000);
})();
</script>
@endpush
