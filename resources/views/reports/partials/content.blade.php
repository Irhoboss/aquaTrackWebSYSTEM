<div class="row g-2 mb-3">
  @foreach($report['summary'] as $label => $value)<div class="col-6 col-md-3"><div class="at-tile h-100"><div class="v">{{ $value }}</div><div class="l">{{ $label }}</div></div></div>@endforeach
</div>

@if($report['charts'])
<div class="row g-3 mb-3" data-scroll-reveal>
  @foreach($report['charts'] as $chart)
    <div class="col-12 {{ count($report['charts']) > 1 ? 'col-xl-6' : '' }}">
      <div class="at-card h-100 aq-tilt-card" data-tilt-card>
        <div class="card-head"><h2>{{ $chart['title'] }}</h2></div>
        <div class="report-chart-box"><canvas id="reportChart{{ $loop->index }}" data-chart="{{ json_encode($chart, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}"></canvas></div>
      </div>
    </div>
  @endforeach
</div>
@endif

<div class="at-card"><div class="card-head"><h2>{{ $report['title'] }}</h2></div>
  <div class="table-responsive"><table class="table table-hover"><thead><tr>@foreach($report['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead><tbody>
  @forelse($report['rows'] as $row)<tr>@foreach($row as $cell)<td class="small">{{ $cell }}</td>@endforeach</tr>
  @empty<tr><td colspan="{{ max(1, count($report['columns'])) }}">@include('partials.empty', ['icon' => 'bi-bar-chart', 'title' => 'No data for this report', 'text' => 'Try a wider date range.'])</td></tr>@endforelse
  </tbody></table></div></div>
@if(str_starts_with($type, 'ph_') || $type === 'sensor_availability')<div class="mt-3">@include('partials.disclaimer')</div>@endif
