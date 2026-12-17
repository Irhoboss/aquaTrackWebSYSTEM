<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Container;
use App\Models\ContainerInspection;
use App\Models\ContainerMaintenanceRecord;
use App\Models\Device;
use App\Models\Reading;
use App\Support\Fmt;
use App\Support\Setting;
use Carbon\Carbon;

// Dito kinukuha at inaayos ang rows, summaries, at chart data ng bawat report.
class ReportService
{
    public const TYPES = [
        'ph_summary' => 'pH readings (day / week / month)',
        'ph_out_of_range' => 'pH readings outside thresholds',
        'sensor_availability' => 'Sensor availability and missing periods',
        'container_inspections' => 'Container inspection history',
        'overdue_inspections' => 'Overdue inspections',
        'container_maintenance' => 'Container maintenance and replacements',
        'user_activity' => 'User activity (owner only)',
    ];

    /** Pare-pareho ang format ng report data: title, columns, rows, summary, at puwedeng charts. */
    public static function build(string $type, ?string $from, ?string $to, string $group = 'day'): array
    {
        $fromUtc = Fmt::dayStart($from);
        $toUtc = Fmt::dayEnd($to);

        return match ($type) {
            'ph_summary' => self::phSummary($fromUtc, $toUtc, $group),
            'ph_out_of_range' => self::phOut($fromUtc, $toUtc),
            'sensor_availability' => self::availability($fromUtc, $toUtc),
            'container_inspections' => self::inspections($from, $to),
            'overdue_inspections' => self::overdue(),
            'container_maintenance' => self::maintenance($from, $to),
            'user_activity' => self::activity($fromUtc, $toUtc),
            default => self::empty('Report'),
        };
    }

    private static function empty(string $title): array
    {
        return ['title' => $title, 'columns' => [], 'rows' => [], 'summary' => [], 'charts' => []];
    }

    private static function range($q, ?Carbon $from, ?Carbon $to, string $col = 'measured_at')
    {
        return $q->when($from, fn ($x) => $x->where($col, '>=', $from))->when($to, fn ($x) => $x->where($col, '<=', $to));
    }

    private static function phSummary(?Carbon $from, ?Carbon $to, string $group): array
    {
        $buckets = [];
        $count = 0;
        $sum = 0;
        $minimum = null;
        $maximum = null;
        $inRange = 0;
        $outOfRange = 0;
        $q = self::range(Reading::whereIn('status', ['low', 'normal', 'high'])->orderBy('measured_at'), $from, $to);
        foreach ($q->cursor() as $r) {
            $local = $r->measured_at->copy()->timezone(Fmt::tz());
            [$key, $label] = match ($group) {
                'week' => [$local->format('o-W'), 'Week '.$local->format('W, o')],
                'month' => [$local->format('Y-m'), $local->format('F Y')],
                default => [$local->format('Y-m-d'), $local->format('M d, Y')],
            };
            $b = &$buckets[$key];
            $b ??= ['label' => $label, 'n' => 0, 'sum' => 0, 'min' => 99, 'max' => -99, 'in' => 0, 'out' => 0];
            $b['n']++;
            $b['sum'] += $r->ph_value;
            $b['min'] = min($b['min'], $r->ph_value);
            $b['max'] = max($b['max'], $r->ph_value);
            $count++;
            $sum += $r->ph_value;
            $minimum = $minimum === null ? $r->ph_value : min($minimum, $r->ph_value);
            $maximum = $maximum === null ? $r->ph_value : max($maximum, $r->ph_value);
            if ($r->status === 'normal') {
                $b['in']++;
                $inRange++;
            } else {
                $b['out']++;
                $outOfRange++;
            }
            unset($b);
        }
        ksort($buckets);
        $rows = collect($buckets)->map(fn ($b) => [$b['label'], $b['n'], Fmt::num($b['sum'] / $b['n']), Fmt::num($b['min']), Fmt::num($b['max']), $b['in'], $b['out']])->values()->all();
        $labels = array_column($rows, 0);
        $periods = array_values($buckets);
        $charts = $rows ? [
            [
                'type' => 'line',
                'title' => 'Average, minimum, and maximum pH',
                'labels' => $labels,
                'beginAtZero' => false,
                'datasets' => [
                    ['label' => 'Average pH', 'values' => array_map(fn ($b) => $b['sum'] / $b['n'], $periods), 'color' => '#14998b'],
                    ['label' => 'Minimum pH', 'values' => array_column($periods, 'min'), 'color' => '#3b82c4'],
                    ['label' => 'Maximum pH', 'values' => array_column($periods, 'max'), 'color' => '#d98a12'],
                ],
            ],
            [
                'type' => 'bar',
                'title' => 'In-range vs out-of-range readings',
                'labels' => $labels,
                'stacked' => true,
                'datasets' => [
                    ['label' => 'In range', 'values' => array_column($periods, 'in'), 'color' => '#2bc4b4'],
                    ['label' => 'Out of range', 'values' => array_column($periods, 'out'), 'color' => '#d64545'],
                ],
            ],
        ] : [];

        return [
            'title' => 'pH readings by '.$group,
            'columns' => ['Period', 'Readings', 'Average pH', 'Min pH', 'Max pH', 'In range', 'Out of range'],
            'rows' => $rows,
            'summary' => $count ? [
                'Readings' => $count,
                'Average pH' => Fmt::num($sum / $count),
                'Min pH' => Fmt::num($minimum),
                'Max pH' => Fmt::num($maximum),
                'In range' => $inRange,
                'Out of range' => $outOfRange,
                'In-range rate' => round($inRange / $count * 100, 1).'%',
            ] : ['Readings' => 0],
            'charts' => $charts,
        ];
    }

    private static function phOut(?Carbon $from, ?Carbon $to): array
    {
        $q = self::range(Reading::with('device')->where('status', '!=', 'normal')->latest('measured_at'), $from, $to);
        $total = (clone $q)->count();
        $rows = $q->limit(1000)->get()->map(fn ($r) => [Fmt::dt($r->measured_at), $r->device?->device_id, $r->ph_value === null ? '—' : Fmt::num($r->ph_value), $r->status_label])->all();
        $byStatus = self::range(Reading::where('status', '!=', 'normal'), $from, $to)->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
        $statusCounts = $byStatus->sortDesc();

        return [
            'title' => 'Readings outside thresholds', 'columns' => ['Measured at', 'Device', 'pH', 'Status'], 'rows' => $rows,
            'summary' => ['Total flagged' => $total] + $statusCounts->mapWithKeys(fn ($c, $s) => [Reading::STATUS[$s][0] ?? $s => $c])->all(),
            'charts' => $statusCounts->isNotEmpty() ? [[
                'type' => 'bar',
                'title' => 'Flagged readings by status',
                'labels' => $statusCounts->keys()->map(fn ($s) => Reading::STATUS[$s][0] ?? $s)->all(),
                'datasets' => [['label' => 'Readings', 'values' => $statusCounts->values()->all(), 'color' => '#d64545']],
            ]] : [],
        ];
    }

    private static function availability(?Carbon $from, ?Carbon $to): array
    {
        $interval = max(10, (int) Setting::get('reporting_interval_seconds'));
        $gapLimit = max($interval * 3, 300);
        $rows = [];
        $summary = [];
        $chartLabels = [];
        $chartValues = [];
        foreach (Device::orderBy('device_id')->get() as $device) {
            $q = self::range(Reading::where('device_id', $device->id)->orderBy('measured_at'), $from, $to);
            $count = 0;
            $prev = null;
            $first = null;
            foreach ($q->cursor() as $r) {
                $count++;
                $first ??= $r->measured_at;
                if ($prev && $prev->diffInSeconds($r->measured_at) > $gapLimit) {
                    $rows[] = [$device->device_id, Fmt::dt($prev), Fmt::dt($r->measured_at), round($prev->diffInSeconds($r->measured_at) / 60, 1)];
                }
                $prev = $r->measured_at;
            }
            $start = $from ?? $first;
            $end = $to && $to->lt(now()) ? $to : now();
            $expected = $start ? max(1, (int) floor($start->diffInSeconds($end) / $interval)) : 0;
            $availability = $expected ? min(100, round($count / $expected * 100, 1)) : null;
            $summary[$device->device_id.' availability'] = $availability !== null ? $availability.'% ('.$count.' readings)' : 'No data';
            if ($availability !== null) {
                $chartLabels[] = $device->device_id;
                $chartValues[] = $availability;
            }
        }

        return [
            'title' => 'Sensor availability and missing periods',
            'columns' => ['Device', 'Last reading before gap', 'Next reading', 'Gap (minutes)'],
            'rows' => $rows,
            'summary' => $summary,
            'charts' => $chartLabels ? [[
                'type' => 'bar',
                'title' => 'Estimated reporting availability',
                'labels' => $chartLabels,
                'suggestedMax' => 100,
                'datasets' => [['label' => 'Availability (%)', 'values' => $chartValues, 'color' => '#14998b']],
            ]] : [],
        ];
    }

    private static function inspections(?string $from, ?string $to): array
    {
        $q = ContainerInspection::with(['container', 'inspector'])->when($from, fn ($x) => $x->whereDate('inspected_at', '>=', $from))->when($to, fn ($x) => $x->whereDate('inspected_at', '<=', $to))->orderByDesc('inspected_at');
        $list = $q->limit(2000)->get();
        $by = $list->groupBy('result')->map->count();

        return [
            'title' => 'Container inspection history', 'columns' => ['Date', 'Container', 'Inspector', 'Result', 'Condition', 'Findings', 'Corrective action'],
            'rows' => $list->map(fn ($i) => [Fmt::d($i->inspected_at), $i->container?->code, $i->inspector?->name, ucfirst(str_replace('_', ' ', $i->result)), ucfirst($i->condition), $i->findings, $i->corrective_action])->all(),
            'summary' => ['Inspections' => $list->count(), 'Pass rate' => $list->count() ? round(($by['pass'] ?? 0) / $list->count() * 100, 1).'%' : '0%'] + $by->mapWithKeys(fn ($c, $r) => [ucfirst(str_replace('_', ' ', $r)) => $c])->all(),
            'charts' => $by->isNotEmpty() ? [[
                'type' => 'bar',
                'title' => 'Inspections by result',
                'labels' => $by->keys()->map(fn ($r) => ucfirst(str_replace('_', ' ', $r)))->all(),
                'datasets' => [['label' => 'Inspections', 'values' => $by->values()->all(), 'color' => '#14998b']],
            ]] : [],
        ];
    }

    private static function overdue(): array
    {
        $list = Container::with('assignee')->where('status', '!=', 'retired')->whereDate('next_inspection_date', '<', today())->orderBy('next_inspection_date')->get();
        $daysOverdue = $list->map(fn ($container) => (int) $container->next_inspection_date->diffInDays(today()));
        $byStatus = $list->groupBy('status')->map->count();
        $oldest = $list->take(10);

        return [
            'title' => 'Overdue inspections', 'columns' => ['Container', 'Type', 'Status', 'Last inspected', 'Was due', 'Days overdue', 'Assigned to'],
            'rows' => $list->map(fn ($c) => [$c->code, $c->type, $c->status_label, Fmt::d($c->last_inspection_date), Fmt::d($c->next_inspection_date), (int) $c->next_inspection_date->diffInDays(today()), $c->assignee?->name])->all(),
            'summary' => [
                'Overdue containers' => $list->count(),
                'Average days overdue' => $daysOverdue->count() ? round($daysOverdue->avg(), 1) : 0,
                'Most overdue (days)' => $daysOverdue->max() ?? 0,
            ],
            'charts' => $list->isNotEmpty() ? [
                [
                    'type' => 'bar',
                    'title' => 'Overdue containers by status',
                    'labels' => $byStatus->keys()->map(fn ($status) => ucfirst(str_replace('_', ' ', $status)))->all(),
                    'datasets' => [['label' => 'Containers', 'values' => $byStatus->values()->all(), 'color' => '#d98a12']],
                ],
                [
                    'type' => 'bar',
                    'title' => 'Most overdue containers',
                    'labels' => $oldest->map(fn ($container) => $container->code)->all(),
                    'datasets' => [['label' => 'Days overdue', 'values' => $oldest->map(fn ($container) => (int) $container->next_inspection_date->diffInDays(today()))->all(), 'color' => '#d64545']],
                ],
            ] : [],
        ];
    }

    private static function maintenance(?string $from, ?string $to): array
    {
        $list = ContainerMaintenanceRecord::with(['container', 'user'])->when($from, fn ($x) => $x->whereDate('performed_at', '>=', $from))->when($to, fn ($x) => $x->whereDate('performed_at', '<=', $to))->orderByDesc('performed_at')->limit(2000)->get();
        $monthly = $list->groupBy(fn ($record) => $record->performed_at->format('Y-m'));
        $byType = $list->groupBy('type')->map->count();

        return [
            'title' => 'Container maintenance and replacements', 'columns' => ['Date', 'Container', 'Type', 'Description', 'Cost (PHP)', 'Recorded by'],
            'rows' => $list->map(fn ($m) => [Fmt::d($m->performed_at), $m->container?->code, ucfirst($m->type), $m->description, $m->cost === null ? '—' : Fmt::num($m->cost), $m->user?->name])->all(),
            'summary' => [
                'Records' => $list->count(),
                'Total cost (PHP)' => Fmt::num($list->sum('cost')),
                'Maintenance / repairs' => ($byType['maintenance'] ?? 0) + ($byType['repair'] ?? 0),
                'Replacements' => $byType['replacement'] ?? 0,
            ],
            'charts' => $list->isNotEmpty() ? [
                [
                    'type' => 'bar',
                    'title' => 'Maintenance cost by month',
                    'labels' => $monthly->keys()->values()->all(),
                    'datasets' => [['label' => 'Cost (PHP)', 'values' => $monthly->map(fn ($records) => (float) $records->sum('cost'))->values()->all(), 'color' => '#14998b']],
                ],
                [
                    'type' => 'bar',
                    'title' => 'Maintenance records by type',
                    'labels' => $byType->keys()->map(fn ($type) => ucfirst($type))->all(),
                    'datasets' => [['label' => 'Records', 'values' => $byType->values()->all(), 'color' => '#3b82c4']],
                ],
            ] : [],
        ];
    }

    private static function activity(?Carbon $from, ?Carbon $to): array
    {
        $list = self::range(AuditLog::with('user')->latest('created_at'), $from, $to, 'created_at')->limit(2000)->get();
        $byAction = $list->groupBy('action')->map->count()->sortDesc()->take(10);

        return [
            'title' => 'User activity', 'columns' => ['Date', 'User', 'Action', 'Record', 'IP'],
            'rows' => $list->map(fn ($l) => [Fmt::dt($l->created_at), $l->user?->name ?? 'System / guest', $l->action, trim(($l->subject_type ?? '').' '.($l->subject_label ?? '')), $l->ip])->all(),
            'summary' => ['Events' => $list->count(), 'Unique users' => $list->pluck('user_id')->filter()->unique()->count()],
            'charts' => $byAction->isNotEmpty() ? [[
                'type' => 'bar',
                'title' => 'Most common actions',
                'labels' => $byAction->keys()->all(),
                'datasets' => [['label' => 'Events', 'values' => $byAction->values()->all(), 'color' => '#3b82c4']],
            ]] : [],
        ];
    }
}
