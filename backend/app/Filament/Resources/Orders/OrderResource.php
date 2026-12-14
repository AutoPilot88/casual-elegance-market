<?php

namespace App\Filament\Resources\Orders;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\Pages\CreateOrder;
use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Models\Order;
use App\Models\Product;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Продажи';

    protected static ?int $navigationSort = 0;

    protected static ?string $modelLabel = 'заказ';

    protected static ?string $pluralModelLabel = 'Заказы';

    protected static ?string $recordTitleAttribute = 'number';

    public static function getNavigationBadge(): ?string
    {
        $n = Order::where('status', OrderStatus::New)->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'info';
    }

    public static function money($v): string
    {
        return number_format((float) $v, 0, '.', ' ').' '.config('shop.currency');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(['default' => 1, 'lg' => 3])->components([
            Section::make('Клиент')->columnSpan(['lg' => 1])->schema([
                ToggleButtons::make('status')->label('Статус')->options(OrderStatus::class)
                    ->default(OrderStatus::New)->inline()->required(),
                TextInput::make('customer_name')->label('Имя')->required(),
                TextInput::make('customer_phone')->label('Телефон')->tel()->required()
                    ->suffixAction(fn (?string $state) => $state ? Action::make('call')->icon(Heroicon::OutlinedPhone)
                        ->url('tel:'.preg_replace('/[^\d+]/', '', $state)) : null),
                Textarea::make('comment')->label('Комментарий менеджера')->rows(3)->autosize(),
                Placeholder::make('created_at')->label('Создан')
                    ->content(fn (?Order $r) => $r?->created_at?->format('d.m.Y H:i') ?? '—'),
            ]),
            Section::make('Товары')->columnSpan(['lg' => 2])->schema([
                Repeater::make('items')->hiddenLabel()->relationship()
                    ->columns(['default' => 2, 'md' => 4])
                    ->schema([
                        Select::make('product_id')->label('Товар')->columnSpan(['default' => 2, 'md' => 2])
                            ->options(fn () => Product::orderBy('name')->pluck('name', 'id'))->searchable()
                            ->live()
                            ->afterStateUpdated(function ($state, Set $set) {
                                if ($p = Product::find($state)) {
                                    $set('product_name', $p->name);
                                    $set('price', $p->price);
                                }
                            }),
                        TextInput::make('product_name')->label('Название')->required()->columnSpanFull()
                            ->hidden(fn (Get $get) => filled($get('product_id')))->dehydratedWhenHidden(),
                        TextInput::make('price')->label('Цена')->numeric()->required()->live(onBlur: true),
                        TextInput::make('quantity')->label('Кол-во')->numeric()->minValue(1)->default(1)->required()->live(onBlur: true),
                    ])
                    ->itemLabel(fn (array $state) => ($state['product_name'] ?? '').(isset($state['price'], $state['quantity'])
                        ? ' — '.static::money((float) $state['price'] * (int) $state['quantity']) : ''))
                    ->addActionLabel('Добавить товар')
                    ->collapsible()->defaultItems(1)->minItems(1),
                Placeholder::make('total_preview')->label('Итого')
                    ->content(fn (Get $get) => static::money(collect($get('items'))->sum(fn ($i) => (float) ($i['price'] ?? 0) * (int) ($i['quantity'] ?? 0)))),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->stackedOnMobile()
            ->modifyQueryUsing(fn ($query) => $query->withCount('items'))
            ->defaultSort('created_at', 'desc')
            ->poll('30s')
            ->columns([
                TextColumn::make('number')->label('№')->searchable()->weight('bold')
                    ->description(fn (Order $r) => $r->created_at->format('d.m.Y H:i')),
                TextColumn::make('customer_name')->label('Клиент')->searchable()
                    ->description(fn (Order $r) => $r->customer_phone),
                TextColumn::make('customer_phone')->label('Телефон')->searchable()->hidden(),
                TextColumn::make('total')->label('Сумма')->sortable()->weight('medium')
                    ->formatStateUsing(fn ($state) => static::money($state))
                    ->description(fn (Order $r) => $r->items_count.' поз.'),
                TextColumn::make('status')->label('Статус')->badge(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Статус')->options(OrderStatus::class)->multiple(),
                Filter::make('created_at')->schema([
                    DatePicker::make('from')->label('С'),
                    DatePicker::make('until')->label('По'),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
                    ->when($data['until'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))),
            ])
            ->recordActions([
                Action::make('call')->label('Позвонить')->icon(Heroicon::OutlinedPhone)->iconButton()->color('success')
                    ->url(fn (Order $r) => 'tel:'.preg_replace('/[^\d+]/', '', $r->customer_phone)),
                EditAction::make()->iconButton(),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'create' => CreateOrder::route('/create'),
            'edit' => EditOrder::route('/{record}/edit'),
        ];
    }
}
