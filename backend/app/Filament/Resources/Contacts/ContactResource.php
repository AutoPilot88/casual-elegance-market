<?php

namespace App\Filament\Resources\Contacts;

use App\Enums\ContactType;
use App\Filament\Resources\Contacts\Pages\CreateContact;
use App\Filament\Resources\Contacts\Pages\EditContact;
use App\Filament\Resources\Contacts\Pages\ListContacts;
use App\Models\Contact;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

class ContactResource extends Resource
{
    protected static ?string $model = Contact::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhone;

    protected static string|UnitEnum|null $navigationGroup = 'Настройки';

    protected static ?string $modelLabel = 'контакт';

    protected static ?string $pluralModelLabel = 'Контакты';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(['default' => 1, 'md' => 2])->schema([
                Select::make('type')->label('Тип')->options(ContactType::class)->required()->native(false),
                TextInput::make('label')->label('Подпись')->placeholder('Например: Менеджер'),
                TextInput::make('value')->label('Значение')->required()
                    ->helperText('Телефон: +993 65 000000 · Соцсети: @username'),
                TextInput::make('url')->label('Ссылка')->url()
                    ->helperText('Необязательно — сформируется автоматически из значения'),
                TextInput::make('sort')->label('Порядок')->numeric()->default(0),
                Toggle::make('is_active')->label('Показывать')->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->stackedOnMobile()
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                TextColumn::make('type')->label('Тип')->badge(),
                TextColumn::make('value')->label('Значение')->weight('medium')->description(fn (Contact $r) => $r->label),
                ToggleColumn::make('is_active')->label('Показывать'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()->iconButton()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListContacts::route('/'),
            'create' => CreateContact::route('/create'),
            'edit' => EditContact::route('/{record}/edit'),
        ];
    }
}
