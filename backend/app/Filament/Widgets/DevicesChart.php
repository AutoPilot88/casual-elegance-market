<?php

namespace App\Filament\Widgets;

use App\Models\AnalyticsEvent;
use App\Support\Period;
use Filament\Widgets\ChartWidget;

class DevicesChart extends ChartWidget
{
    use PeriodFilter;

    protected static bool $isLazy = false;

    protected ?string $heading = 'Устройства';

    protected ?string $maxHeight = '260px';

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $c = AnalyticsEvent::where('created_at', '>=', Period::start($this->days()))
            ->selectRaw('device, COUNT(DISTINCT visitor_id) c')->groupBy('device')->pluck('c', 'device');

        return [
            'labels' => ['Телефон', 'Планшет', 'Компьютер'],
            'datasets' => [['data' => [(int) ($c['mobile'] ?? 0), (int) ($c['tablet'] ?? 0), (int) ($c['desktop'] ?? 0)], 'backgroundColor' => ['#b08d57', '#3f6b55', '#9ca3af']]],
        ];
    }

    protected function getOptions(): array
    {
        return ['plugins' => ['legend' => ['position' => 'bottom']], 'scales' => ['x' => ['display' => false], 'y' => ['display' => false]]];
    }
}
