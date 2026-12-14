<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Support\Period;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class OrdersOverview extends StatsOverviewWidget
{
    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 1;

    protected ?string $heading = 'Заказы';

    protected ?string $pollingInterval = '60s';

    protected function getColumns(): int|array|null
    {
        return ['default' => 2, 'lg' => 4];
    }

    protected function getStats(): array
    {
        $valid = fn () => Order::where('status', '!=', OrderStatus::Cancelled);
        $from = Period::start(30);
        $daily = $valid()->where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) d, COUNT(*) c, SUM(total) s')->groupBy('d')->get()->keyBy('d');
        [, $counts] = Period::series(30, $daily->map->c);
        [, $sums] = Period::series(30, $daily->map->s);

        $count30 = array_sum($counts);
        $sum30 = array_sum($sums);
        $new = Order::where('status', OrderStatus::New)->count();

        return [
            Stat::make('Новые (необработанные)', $new)
                ->color($new ? 'info' : 'gray')
                ->url(OrderResource::getUrl('index', ['activeTab' => 'new'])),
            Stat::make('Сегодня', $valid()->whereDate('created_at', today())->count())
                ->description('Вчера: '.$valid()->whereDate('created_at', today()->subDay())->count()),
            Stat::make('Заказов за 30 дней', $count30)->chart(array_slice($counts, -14))->color('primary'),
            Stat::make('Выручка за 30 дней', OrderResource::money($sum30))
                ->description('Средний чек: '.OrderResource::money($count30 ? $sum30 / $count30 : 0))
                ->chart(array_slice($sums, -14))->color('success'),
        ];
    }
}
