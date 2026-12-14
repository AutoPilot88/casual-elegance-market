<?php

namespace App\Filament\Widgets;

use App\Models\AnalyticsEvent;
use App\Support\Period;
use Filament\Widgets\ChartWidget;

class SourcesChart extends ChartWidget
{
    use PeriodFilter;

    protected static bool $isLazy = false;

    protected ?string $heading = 'Источники переходов';

    protected ?string $description = 'По меткам utm_source или сайту-источнику';

    protected ?string $maxHeight = '260px';

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        // first event of each visitor in the period defines the source
        $rows = AnalyticsEvent::where('created_at', '>=', Period::start($this->days()))
            ->where(fn ($q) => $q->whereNotNull('utm_source')->orWhereNotNull('referrer'))
            ->get(['visitor_id', 'utm_source', 'referrer'])->unique('visitor_id');
        $total = AnalyticsEvent::where('created_at', '>=', Period::start($this->days()))->distinct()->count('visitor_id');

        $counts = $rows->countBy(function ($r) {
            if ($r->utm_source) {
                return mb_strtolower($r->utm_source);
            }
            $host = parse_url((string) $r->referrer, PHP_URL_HOST) ?: 'другое';

            return preg_replace('/^(www\.|m\.|l\.)/', '', $host);
        })->sortDesc();
        $top = $counts->take(6);
        $other = $counts->skip(6)->sum();
        $direct = max(0, $total - $rows->count());

        $labels = array_merge(['Прямые заходы'], $top->keys()->all(), $other ? ['Прочие'] : []);
        $data = array_merge([$direct], $top->values()->all(), $other ? [$other] : []);

        return [
            'labels' => $labels,
            'datasets' => [['data' => $data, 'backgroundColor' => ['#9ca3af', '#b08d57', '#3f6b55', '#c2410c', '#0e7490', '#7c3aed', '#db2777', '#4b5563']]],
        ];
    }

    protected function getOptions(): array
    {
        return ['plugins' => ['legend' => ['position' => 'bottom']], 'scales' => ['x' => ['display' => false], 'y' => ['display' => false]]];
    }
}
