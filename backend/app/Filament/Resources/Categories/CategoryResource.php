<?php

namespace App\Filament\Resources\Categories;

use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Models\Category;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Support\Collection;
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
                    ->default(fn () => request()->integer('parent') ?: null)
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

    /**
     * The list works like folders: it shows one level (ListCategories::$parent),
     * tapping a category with subcategories opens them; search looks through all levels.
     */
    public static function table(Table $table): Table
    {
        return $table
            ->stackedOnMobile()
            ->modifyQueryUsing(fn ($query, ListCategories $livewire) => $query
                ->with('parent.parent')
                ->withCount('children')
                ->when(blank($livewire->getTableSearch()), fn ($q) => $q->where('parent_id', $livewire->parent)))
            ->defaultSort('sort')
            ->reorderable('sort')
            ->paginated(false)
            ->recordUrl(fn (Category $record) => $record->children_count
                ? static::getUrl('index', ['parent' => $record->id])
                : static::getUrl('edit', ['record' => $record]))
            ->emptyStateHeading(fn (ListCategories $livewire) => $livewire->parent ? 'Подкатегорий пока нет' : 'Категорий пока нет')
            ->emptyStateIcon(Heroicon::OutlinedFolderOpen)
            ->columns([
                ImageColumn::make('image')->label('')->disk('public')->square()->imageSize(44),
                TextColumn::make('name')->label('Название')->searchable()->weight('medium')
                    ->description(fn (Category $record, ListCategories $livewire) => self::rowSummary($record, $livewire)),
                ToggleColumn::make('is_active')->label('Активна'),
            ])
            ->recordActions([
                Action::make('children')->label(fn (Category $record) => $record->children_count ? 'Открыть' : 'Подкатегория')
                    ->icon(fn (Category $record) => $record->children_count ? Heroicon::OutlinedFolderOpen : Heroicon::OutlinedPlus)
                    ->color('gray')
                    ->url(fn (Category $record) => $record->children_count
                        ? static::getUrl('index', ['parent' => $record->id])
                        : static::getUrl('create', ['parent' => $record->id])),
                EditAction::make(),
            ])
            ->toolbarActions([BulkActionGroup::make([
                BulkAction::make('move')->label('Переместить в…')->icon(Heroicon::OutlinedArrowsRightLeft)
                    ->schema([
                        Select::make('parent_id')->label('Новая родительская категория')
                            ->options(fn () => Category::selectOptions())
                            ->searchable()->placeholder('— верхний уровень —'),
                    ])
                    ->action(function (Collection $records, array $data) {
                        $target = $data['parent_id'] ? (int) $data['parent_id'] : null;
                        $moved = 0;
                        foreach ($records as $record) {
                            // can't move a category into itself or its own subcategory
                            if ($target && in_array($target, Category::subtreeIds($record->id), true)) {
                                continue;
                            }
                            $record->update(['parent_id' => $target]);
                            $moved++;
                        }
                        $skipped = $records->count() - $moved;
                        Notification::make()->success()
                            ->title("Перемещено: {$moved}")
                            ->body($skipped ? "Пропущено {$skipped}: нельзя переместить категорию внутрь самой себя." : null)
                            ->send();
                    })
                    ->deselectRecordsAfterCompletion(),
                DeleteBulkAction::make(),
            ])]);
    }

    /** "3 подкатегории · 12 товаров" (products incl. subcategories); while searching — also where it lives. */
    private static function rowSummary(Category $record, ListCategories $livewire): string
    {
        $products = once(fn () => Category::subtreeProductCounts())[$record->id] ?? 0;
        $parts = [];
        if (filled($livewire->getTableSearch()) && $record->parent) {
            $parts[] = $record->parent->path_name;
        }
        if ($record->children_count) {
            $parts[] = $record->children_count.' '.self::plural($record->children_count, 'подкатегория', 'подкатегории', 'подкатегорий');
        }
        $parts[] = $products.' '.self::plural($products, 'товар', 'товара', 'товаров');

        return implode(' · ', $parts);
    }

    public static function plural(int $n, string $one, string $few, string $many): string
    {
        $n = abs($n) % 100;
        $n1 = $n % 10;

        return match (true) {
            $n > 10 && $n < 20 => $many,
            $n1 === 1 => $one,
            $n1 >= 2 && $n1 <= 4 => $few,
            default => $many,
        };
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
