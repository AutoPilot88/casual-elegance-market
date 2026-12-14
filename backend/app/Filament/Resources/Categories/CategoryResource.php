<?php

namespace App\Filament\Resources\Categories;

use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Models\Category;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFolder;

    protected static string|UnitEnum|null $navigationGroup = 'Каталог';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'категория';

    protected static ?string $pluralModelLabel = 'Категории';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(['default' => 1, 'md' => 2])->schema([
                TextInput::make('name')->label('Название')->required()->maxLength(255),
                Select::make('parent_id')->label('Родительская категория')
                    ->options(fn (?Category $record) => Category::selectOptions($record?->id))
                    ->searchable()->placeholder('— верхний уровень —'),
                TextInput::make('slug')->label('Адрес (slug)')->helperText('Оставьте пустым — заполнится автоматически')
                    ->unique(ignoreRecord: true)->maxLength(255),
                TextInput::make('sort')->label('Порядок')->numeric()->default(0),
                FileUpload::make('image')->label('Картинка')->image()->disk('public')->directory('categories')
                    ->imageResizeMode('contain')->imageResizeTargetWidth('800')->imageResizeUpscale(false)
                    ->columnSpanFull(),
                Toggle::make('is_active')->label('Показывать в магазине')->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->stackedOnMobile()
            ->modifyQueryUsing(fn ($query) => $query->with('parent')->withCount('products'))
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                ImageColumn::make('image')->label('')->disk('public')->square()->imageSize(44),
                TextColumn::make('name')->label('Название')->searchable()->weight('medium')
                    ->description(fn (Category $r) => $r->parent?->name),
                TextColumn::make('products_count')->label('Товаров')->badge()->color('gray'),
                ToggleColumn::make('is_active')->label('Активна'),
            ])
            ->filters([
                SelectFilter::make('parent_id')->label('Родитель')
                    ->options(fn () => Category::whereNull('parent_id')->orderBy('name')->pluck('name', 'id')),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCategories::route('/'),
            'create' => CreateCategory::route('/create'),
            'edit' => EditCategory::route('/{record}/edit'),
        ];
    }
}
