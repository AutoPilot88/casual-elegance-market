<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Support\Period;
use Filament\Widgets\ChartWidget;

class OrdersByStatusChart extends ChartWidget
{
    use PeriodFilter;

    protected static bool $isLazy = false;

    protected ?string $heading = 'Заказы по статусам';

    protected ?string $maxHeight = '260px';

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $counts = Order::where('created_at', '>=', Period::start($this->days()))
            ->selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status');
        $colors = ['new' => '#3b82f6', 'processing' => '#f59e0b', 'completed' => '#22c55e', 'cancelled' => '#9ca3af'];

        return [
            'labels' => array_map(fn ($s) => $s->getLabel(), OrderStatus::cases()),
            'datasets' => [[
                'data' => array_map(fn ($s) => (int) ($counts[$s->value] ?? 0), OrderStatus::cases()),
                'backgroundColor' => array_values($colors),
            ]],
        ];
    }

    protected function getOptions(): array
    {
        return ['plugins' => ['legend' => ['position' => 'bottom']], 'scales' => ['x' => ['display' => false], 'y' => ['display' => false]]];
    }
}
