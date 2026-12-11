<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>{{ $report['title'] }}</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>body{font-family:system-ui,sans-serif;padding:24px}.print-charts{display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:20px}.print-charts section{break-inside:avoid}.print-chart-box{position:relative;height:260px}@media print{.no-print{display:none}}</style></head>
<body>
<h3>{{ $brand['name'] }}</h3><h5>{{ $report['title'] }}</h5>
<p class="text-muted small">Generated @dt(now()) @if(!str_contains($type, 'overdue'))· Period: {{ $from }} to {{ $to }}@endif</p>
@if($report['summary'])<p>@foreach($report['summary'] as $l => $v)<strong>{{ $l }}:</strong> {{ $v }} &nbsp; @endforeach</p>@endif
@if($report['charts'])
<div class="print-charts">
  @foreach($report['charts'] as $chart)
    <section><h6>{{ $chart['title'] }}</h6><div class="print-chart-box"><canvas id="printChart{{ $loop->index }}"></canvas></div></section>
  @endforeach
</div>
@endif
<table class="table table-sm table-bordered"><thead><tr>@foreach($report['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead><tbody>
@forelse($report['rows'] as $row)<tr>@foreach($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>@empty<tr><td colspan="{{ max(1, count($report['columns'])) }}" class="text-center">No data.</td></tr>@endforelse
</tbody></table>
<p class="small text-muted">Monitoring aid only. Sensor readings alone do not certify water as potable.</p>
<button class="btn btn-primary no-print" type="button" data-print>Print</button>
@if($report['charts'])
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
const printCharts = @json($report['charts']);
printCharts.forEach((chart, index) => new Chart(document.getElementById(`printChart${index}`), {
  type: chart.type,
  data: {
    labels: chart.labels,
    datasets: chart.datasets.map(dataset => ({
      label: dataset.label,
      data: dataset.values,
      borderColor: dataset.color,
      backgroundColor: chart.type === 'bar' ? dataset.color : `${dataset.color}22`,
      borderWidth: chart.type === 'bar' ? 0 : 2,
      borderRadius: chart.type === 'bar' ? 6 : 0,
      stack: chart.stacked ? 'report' : undefined,
      tension: .3,
      fill: false
    }))
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    plugins: { legend: { display: chart.datasets.length > 1, position: 'bottom' } },
    scales: {
      x: { stacked: !!chart.stacked, grid: { display: false } },
      y: { stacked: !!chart.stacked, beginAtZero: chart.beginAtZero !== false, suggestedMax: chart.suggestedMax }
    }
  }
}));
</script>
@endif
<script nonce="{{ request()->attributes->get('csp_nonce') }}">window.addEventListener('load', () => window.print()); document.querySelector('[data-print]')?.addEventListener('click', () => window.print());</script>
</body></html>
