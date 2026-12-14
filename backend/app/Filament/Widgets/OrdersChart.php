<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Support\Period;
use Filament\Widgets\ChartWidget;

class OrdersChart extends ChartWidget
{
    use PeriodFilter;

    protected static bool $isLazy = false;

    protected static ?int $sort = 3;

    protected ?string $heading = 'Заказы и выручка по дням';

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '260px';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $daily = Order::where('status', '!=', OrderStatus::Cancelled)->where('created_at', '>=', Period::start($this->days()))
            ->selectRaw('DATE(created_at) d, COUNT(*) c, SUM(total) s')->groupBy('d')->get()->keyBy('d');
        [$labels, $counts] = Period::series($this->days(), $daily->map->c);
        [, $sums] = Period::series($this->days(), $daily->map->s);

        return [
            'labels' => $labels,
            'datasets' => [
                ['label' => 'Заказы', 'data' => $counts, 'backgroundColor' => '#b08d57', 'yAxisID' => 'y', 'borderRadius' => 4],
                ['label' => 'Выручка', 'data' => $sums, 'type' => 'line', 'borderColor' => '#3f6b55', 'backgroundColor' => '#3f6b55', 'yAxisID' => 'y1', 'tension' => 0.3, 'pointRadius' => 0],
            ],
        ];
    }

    protected function getOptions(): array
    {
        return [
            'scales' => [
                'y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0], 'position' => 'left'],
                'y1' => ['beginAtZero' => true, 'position' => 'right', 'grid' => ['drawOnChartArea' => false]],
            ],
            'plugins' => ['legend' => ['position' => 'bottom']],
        ];
    }
}
