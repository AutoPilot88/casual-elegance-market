<?php

namespace App\Filament\Resources\TelegramRecipients;

use App\Filament\Resources\TelegramRecipients\Pages\CreateTelegramRecipient;
use App\Filament\Resources\TelegramRecipients\Pages\EditTelegramRecipient;
use App\Filament\Resources\TelegramRecipients\Pages\ListTelegramRecipients;
use App\Models\TelegramRecipient;
use App\Services\Telegram;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use RuntimeException;
use UnitEnum;

class TelegramRecipientResource extends Resource
{
    protected static ?string $model = TelegramRecipient::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaperAirplane;

    protected static string|UnitEnum|null $navigationGroup = 'Настройки';

    protected static ?string $navigationLabel = 'Telegram-уведомления';

    protected static ?string $modelLabel = 'получатель';

    protected static ?string $pluralModelLabel = 'Получатели уведомлений';

    protected static ?string $slug = 'telegram-recipients';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(['default' => 1, 'md' => 2])->schema([
                TextInput::make('name')->label('Имя')->required()->maxLength(255)
                    ->placeholder('Например: Айгуль, менеджер'),
                TextInput::make('chat_id')->label('Chat ID')->required()->maxLength(32)
                    ->unique(ignoreRecord: true)
                    ->regex('/^-?\d+$/')
                    ->validationMessages(['regex' => 'Chat ID — это число, например 123456789 (у групп начинается с «-»).'])
                    ->helperText('Проще всего: человек пишет боту /start, затем на списке нажмите «Найти в боте».'),
                TextInput::make('username')->label('Username')->prefix('@')->maxLength(255),
                Toggle::make('is_active')->label('Получает уведомления о заказах')->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->stackedOnMobile()
            ->defaultSort('name')
            ->emptyStateHeading('Никто не получает уведомления')
            ->emptyStateDescription('Попросите сотрудников написать боту /start и нажмите «Найти в боте».')
            ->columns([
                TextColumn::make('name')->label('Имя')->weight('medium')->searchable()
                    ->description(fn (TelegramRecipient $record) => $record->username ? '@'.$record->username : null),
                TextColumn::make('chat_id')->label('Chat ID')->color('gray')->copyable(),
                TextColumn::make('last_error')->label('Статус')
                    ->state(fn (TelegramRecipient $record) => $record->last_error
                        ? 'Ошибка: '.$record->last_error
                        : ($record->last_sent_at ? 'Доставлено '.$record->last_sent_at->format('d.m H:i') : 'Ещё не отправляли'))
                    ->color(fn (TelegramRecipient $record) => $record->last_error ? 'danger' : 'gray')
                    ->wrap(),
                ToggleColumn::make('is_active')->label('Получает'),
            ])
            ->recordActions([
                Action::make('test')->label('Тест')->icon(Heroicon::OutlinedPaperAirplane)->color('gray')
                    ->action(function (TelegramRecipient $record, Telegram $telegram) {
                        try {
                            $telegram->sendTo($record->chat_id, '✅ Тестовое сообщение: уведомления о заказах <b>'.e(config('shop.name')).'</b> будут приходить сюда.');
                            $record->forceFill(['last_sent_at' => now(), 'last_error' => null, 'last_error_at' => null])->save();
                            Notification::make()->success()->title('Сообщение отправлено')->send();
                        } catch (RuntimeException $e) {
                            $record->forceFill(['last_error' => $e->getMessage(), 'last_error_at' => now()])->save();
                            Notification::make()->danger()->title('Не отправлено')->body($e->getMessage())->send();
                        }
                    }),
                EditAction::make(),
                DeleteAction::make()->iconButton(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTelegramRecipients::route('/'),
            'create' => CreateTelegramRecipient::route('/create'),
            'edit' => EditTelegramRecipient::route('/{record}/edit'),
        ];
    }
}
