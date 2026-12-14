<?php

namespace App\Filament\Resources\Products;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\Category;
use App\Models\Product;
use App\Models\Section as SectionModel;
use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ReplicateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use UnitEnum;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static string|UnitEnum|null $navigationGroup = 'Каталог';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'товар';

    protected static ?string $pluralModelLabel = 'Товары';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        $cur = config('shop.currency');

        return $schema->columns(['default' => 1, 'lg' => 3])->components([
            Section::make('Фотографии')->columnSpan(['lg' => 2])->schema([
                // Stored in product_images; many photos can be picked from the phone gallery at once
                FileUpload::make('photos')->hiddenLabel()
                    ->image()->multiple()->reorderable()->appendFiles()
                    ->disk('public')->directory('products')
                    ->panelLayout('grid')->maxFiles(20)->maxSize(15360)
                    ->imageResizeMode('contain')->imageResizeTargetWidth('1600')->imageResizeTargetHeight('1600')->imageResizeUpscale(false)
                    ->helperText('Можно выбрать сразу несколько фото. Первое фото — обложка. Перетаскивайте для порядка.')
                    ->dehydrated(false)
                    ->afterStateHydrated(fn (FileUpload $component, ?Product $record) => $record
                        ? $component->state($record->images()->pluck('path')->all()) : null)
                    ->saveRelationshipsUsing(function (Product $record, $state) {
                        $paths = array_values(array_filter((array) $state));
                        $record->images()->whereNotIn('path', $paths)->get()->each->delete();
                        foreach ($paths as $i => $path) {
                            $record->images()->updateOrCreate(['path' => $path], ['sort' => $i]);
                        }
                    }),
            ]),
            Section::make('Публикация')->columnSpan(['lg' => 1])->schema([
                ToggleButtons::make('section_id')->label('Раздел')->inline()
                    ->options(fn () => SectionModel::orderBy('sort')->pluck('name', 'id'))
                    ->default(fn () => SectionModel::orderBy('sort')->value('id')),
                Select::make('category_id')->label('Категория')->options(fn () => Category::selectOptions())
                    ->searchable()->required(),
                TextInput::make('price')->label('Цена')->numeric()->minValue(0)->required()->suffix($cur)->inputMode('decimal'),
                Toggle::make('is_active')->label('Показывать в магазине')->default(true),
            ]),
            Section::make('Описание')->columnSpanFull()->columns(['default' => 1, 'md' => 2])->schema([
                TextInput::make('name')->label('Название')->required()->maxLength(255)->columnSpanFull(),
                Textarea::make('description')->label('Описание')->rows(6)->autosize()->columnSpanFull(),
                TextInput::make('sizes')->label('Размеры')->placeholder('S, M, L или 42–48'),
                TextInput::make('dimensions')->label('Габариты')->placeholder('30 × 25 × 10 см'),
                TextInput::make('slug')->label('Адрес (slug)')->unique(ignoreRecord: true)
                    ->helperText('Пусто — заполнится автоматически'),
                TextInput::make('sort')->label('Порядок')->numeric()->default(0),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $cur = config('shop.currency');

        return $table
            ->stackedOnMobile()
            ->modifyQueryUsing(fn ($query) => $query->with(['cover', 'category', 'section']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                ImageColumn::make('cover.path')->label('')->disk('public')->imageSize(56)->square(),
                TextColumn::make('name')->label('Товар')->searchable()->weight('medium')->wrap()
                    ->description(fn (Product $r) => $r->category?->name),
                TextColumn::make('price')->label('Цена')->sortable()
                    ->formatStateUsing(fn ($state) => number_format((float) $state, 0, '.', ' ').' '.$cur),
                TextColumn::make('section.name')->label('Раздел')->badge()
                    ->color(fn (Product $r) => $r->section?->slug === SectionModel::PREORDER ? 'warning' : 'success'),
                ToggleColumn::make('is_active')->label('Активен'),
                TextColumn::make('created_at')->label('Добавлен')->date('d.m.Y')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('section_id')->label('Раздел')->relationship('section', 'name'),
                SelectFilter::make('category_id')->label('Категория')->options(fn () => Category::selectOptions())->searchable(),
                TernaryFilter::make('is_active')->label('Активность'),
            ])
            ->recordActions([
                EditAction::make(),
                ReplicateAction::make()->label('Копия')->iconButton()
                    ->excludeAttributes(['slug'])
                    ->beforeReplicaSaved(fn (Product $replica) => $replica->name .= ' (копия)'),
            ])
            ->toolbarActions([BulkActionGroup::make([
                BulkAction::make('moveSection')->label('Сменить раздел')->icon(Heroicon::OutlinedArrowsRightLeft)
                    ->schema([Select::make('section_id')->label('Раздел')->options(fn () => SectionModel::pluck('name', 'id'))->required()])
                    ->action(fn (Collection $records, array $data) => $records->each->update(['section_id' => $data['section_id']]))
                    ->deselectRecordsAfterCompletion(),
                DeleteBulkAction::make(),
            ])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProducts::route('/'),
            'create' => CreateProduct::route('/create'),
            'edit' => EditProduct::route('/{record}/edit'),
        ];
    }
}
