<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestOrders extends TableWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Последние заказы';

    public function table(Table $table): Table
    {
        return $table
            ->query(Order::query()->latest()->limit(10))
            ->paginated(false)
            ->stackedOnMobile()
            ->recordUrl(fn (Order $r) => OrderResource::getUrl('edit', ['record' => $r]))
            ->columns([
                TextColumn::make('number')->label('№')->weight('bold')->description(fn (Order $r) => $r->created_at->format('d.m H:i')),
                TextColumn::make('customer_name')->label('Клиент')->description(fn (Order $r) => $r->customer_phone),
                TextColumn::make('total')->label('Сумма')->formatStateUsing(fn ($state) => OrderResource::money($state)),
                TextColumn::make('status')->label('Статус')->badge(),
            ]);
    }
}
