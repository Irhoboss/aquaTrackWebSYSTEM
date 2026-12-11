@extends('layouts.app')
@section('title', 'Reports')
@section('subtitle', 'All figures are calculated from recorded data')
@section('content')
<div class="at-card card-body-pad mb-3">
  <form class="row g-2 align-items-end" method="get">
    <div class="col-12 col-md-4"><label class="form-label">Report</label><select name="type" class="form-select">@foreach($types as $k => $v)<option value="{{ $k }}" @selected($type === $k)>{{ $v }}</option>@endforeach</select></div>
    <div class="col-6 col-md-2"><label class="form-label">From</label><input type="date" name="from" value="{{ $from }}" class="form-control"></div>
    <div class="col-6 col-md-2"><label class="form-label">To</label><input type="date" name="to" value="{{ $to }}" class="form-control"></div>
    <div class="col-6 col-md-2"><label class="form-label">Group pH by</label><select name="group" class="form-select">@foreach(['day', 'week', 'month'] as $g)<option value="{{ $g }}" @selected($group === $g)>{{ ucfirst($g) }}</option>@endforeach</select></div>
    <div class="col-6 col-md-2"><button class="btn btn-primary w-100">Generate</button></div>
  </form>
</div>

<div class="d-flex flex-wrap align-items-center gap-2 mb-3 no-print report-actions">
  <a class="btn btn-soft" href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}"><i class="bi bi-download me-1"></i>Download CSV</a>
  <a class="btn btn-soft" target="_blank" href="{{ request()->fullUrlWithQuery(['print' => 1]) }}"><i class="bi bi-printer me-1"></i>Print version</a>
  <button class="btn btn-primary ms-auto" type="button" data-report-refresh><i class="bi bi-arrow-clockwise me-1"></i>Refresh now</button>
  <span class="small text-muted align-self-center" data-report-updated role="status" aria-live="polite">Live updates every 15 seconds</span>
</div>

<div id="reportLiveContent" data-fragment-url="{{ request()->fullUrlWithQuery(['fragment' => 1]) }}">
  @include('reports.partials.content')
</div>
@endsection

@push('scripts')
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
(() => {
  const content = document.getElementById('reportLiveContent');
  const updated = document.querySelector('[data-report-updated]');
  const refreshButton = document.querySelector('[data-report-refresh]');
  let charts = [];
  let refreshing = false;

  const renderCharts = () => {
    charts.forEach(chart => chart.destroy());
    charts = [];
    content.querySelectorAll('canvas[id^="reportChart"]').forEach((canvas, index) => {
      const chart = JSON.parse(canvas.dataset.chart);
      const isBar = chart.type === 'bar';
      charts.push(new Chart(canvas, {
        type: chart.type,
        data: {
          labels: chart.labels,
          datasets: chart.datasets.map(dataset => ({
            label: dataset.label,
            data: dataset.values,
            borderColor: dataset.color,
            backgroundColor: isBar ? dataset.color : `${dataset.color}22`,
            borderWidth: isBar ? 0 : 2,
            borderRadius: isBar ? 8 : 0,
            borderSkipped: false,
            tension: .3,
            fill: false,
            stack: chart.stacked ? 'report' : undefined,
            pointRadius: chart.labels.length > 30 ? 0 : 2,
            pointHoverRadius: 5
          }))
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          interaction: { mode: 'index', intersect: false },
          plugins: { legend: { display: chart.datasets.length > 1, position: 'bottom' } },
          scales: {
            x: { stacked: !!chart.stacked, grid: { display: false }, ticks: { autoSkip: true, maxTicksLimit: 12 } },
            y: { stacked: !!chart.stacked, beginAtZero: chart.beginAtZero !== false, suggestedMax: chart.suggestedMax }
          }
        }
      }));
    });
  };

  const refresh = async() => {
    if (refreshing || document.hidden) return;
    refreshing = true;
    refreshButton.disabled = true;
    updated.textContent = 'Updating reports…';
    try {
      const response = await fetch(content.dataset.fragmentUrl, {
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
        credentials: 'same-origin',
        cache: 'no-store'
      });
      if (!response.ok) throw new Error(`Report refresh failed (${response.status}).`);
      content.innerHTML = await response.text();
      renderCharts();
      updated.textContent = `Updated ${new Intl.DateTimeFormat(undefined, { hour: 'numeric', minute: '2-digit', second: '2-digit' }).format(new Date())} · Live updates every 15 seconds`;
    } catch (error) {
      updated.textContent = 'Could not update reports. Check your connection and try again.';
      console.error(error);
    } finally {
      refreshing = false;
      refreshButton.disabled = false;
    }
  };

  renderCharts();
  refreshButton.addEventListener('click', refresh);
  window.setInterval(refresh, 15000);
  document.addEventListener('visibilitychange', () => {
    if (!document.hidden) refresh();
  });
})();
</script>
@endpush
