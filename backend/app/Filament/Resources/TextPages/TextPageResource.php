<?php

namespace App\Filament\Resources\TextPages;

use App\Filament\Resources\TextPages\Pages\EditTextPage;
use App\Filament\Resources\TextPages\Pages\ListTextPages;
use App\Models\Page;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/** Fixed set of shop text pages (seeded): edit only, no create/delete. */
class TextPageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Настройки';

    protected static ?string $navigationLabel = 'Тексты страниц';

    protected static ?string $modelLabel = 'страница';

    protected static ?string $pluralModelLabel = 'Тексты страниц';

    protected static ?string $slug = 'text-pages';

    protected static ?string $recordTitleAttribute = 'title';

    /** where each page lives in the shop */
    public static function shopPath(Page $page): string
    {
        return '/'.$page->slug;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->schema([
                TextInput::make('title')->label('Заголовок')->required()->maxLength(255),
                RichEditor::make('body')->label('Текст')->required()
                    ->toolbarButtons([
                        ['bold', 'italic', 'link'],
                        ['h2', 'h3'],
                        ['bulletList', 'orderedList'],
                        ['undo', 'redo'],
                    ])
                    ->extraInputAttributes(['style' => 'min-height: 24rem']),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->stackedOnMobile()
            ->paginated(false)
            ->columns([
                TextColumn::make('title')->label('Страница')->weight('medium')
                    ->description(fn (Page $record) => self::shopPath($record)),
                TextColumn::make('updated_at')->label('Обновлено')->dateTime('d.m.Y H:i')->color('gray'),
            ])
            ->recordActions([
                Action::make('open')->label('В магазине')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                    ->url(fn (Page $record) => self::shopPath($record), shouldOpenInNewTab: true),
                EditAction::make(),
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTextPages::route('/'),
            'edit' => EditTextPage::route('/{record}/edit'),
        ];
    }
}
