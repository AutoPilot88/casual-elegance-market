<?php

namespace App\Filament\Widgets;

use App\Models\AnalyticsEvent;
use App\Support\Period;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class VisitsOverview extends StatsOverviewWidget
{
    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 2;

    protected ?string $heading = 'Посещения';

    protected ?string $pollingInterval = '60s';

    protected function getColumns(): int|array|null
    {
        return ['default' => 2, 'lg' => 4];
    }

    private function visitors($from, $to = null, ?string $type = null): int
    {
        return AnalyticsEvent::where('created_at', '>=', $from)
            ->when($to, fn ($q) => $q->where('created_at', '<', $to))
            ->when($type, fn ($q) => $q->where('type', $type))
            ->distinct()->count('visitor_id');
    }

    protected function getStats(): array
    {
        $from = Period::start(30);
        $daily = AnalyticsEvent::where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) d, COUNT(DISTINCT visitor_id) c')->groupBy('d')->pluck('c', 'd');
        [, $series] = Period::series(30, $daily);

        $v30 = $this->visitors($from);
        $buyers = $this->visitors($from, null, 'order_placed');
        $mobile = AnalyticsEvent::where('created_at', '>=', $from)->where('device', 'mobile')->distinct()->count('visitor_id');

        return [
            Stat::make('Посетители сегодня', $this->visitors(today()))
                ->description('Вчера: '.$this->visitors(today()->subDay(), today())),
            Stat::make('За 7 дней', $this->visitors(Period::start(7))),
            Stat::make('За 30 дней', $v30)->chart(array_slice($series, -14))->color('primary'),
            Stat::make('Конверсия в заказ', $v30 ? round($buyers / $v30 * 100, 1).'%' : '—')
                ->description('С телефона: '.($v30 ? round($mobile / $v30 * 100).'%' : '—')),
        ];
    }
}
