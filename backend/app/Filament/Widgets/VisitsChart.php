<?php

namespace App\Filament\Widgets;

use App\Models\AnalyticsEvent;
use App\Support\Period;
use Filament\Widgets\ChartWidget;

class VisitsChart extends ChartWidget
{
    use PeriodFilter;

    protected static bool $isLazy = false;

    protected ?string $heading = 'Посещаемость по дням';

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '260px';

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $base = AnalyticsEvent::where('created_at', '>=', Period::start($this->days()));
        $visitors = (clone $base)->selectRaw('DATE(created_at) d, COUNT(DISTINCT visitor_id) c')->groupBy('d')->pluck('c', 'd');
        $views = (clone $base)->where('type', 'page_view')->selectRaw('DATE(created_at) d, COUNT(*) c')->groupBy('d')->pluck('c', 'd');
        [$labels, $v] = Period::series($this->days(), $visitors);
        [, $p] = Period::series($this->days(), $views);

        return [
            'labels' => $labels,
            'datasets' => [
                ['label' => 'Посетители', 'data' => $v, 'borderColor' => '#b08d57', 'backgroundColor' => 'rgba(176,141,87,.15)', 'fill' => true, 'tension' => 0.3, 'pointRadius' => 0],
                ['label' => 'Просмотры страниц', 'data' => $p, 'borderColor' => '#3f6b55', 'tension' => 0.3, 'pointRadius' => 0],
            ],
        ];
    }

    protected function getOptions(): array
    {
        return ['plugins' => ['legend' => ['position' => 'bottom']], 'scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]]];
    }
}
