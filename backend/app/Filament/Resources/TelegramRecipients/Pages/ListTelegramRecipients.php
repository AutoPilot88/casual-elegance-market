<?php

namespace App\Filament\Resources\TelegramRecipients\Pages;

use App\Filament\Resources\TelegramRecipients\TelegramRecipientResource;
use App\Models\TelegramRecipient;
use App\Services\Telegram;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Text;
use Filament\Support\Icons\Heroicon;
use RuntimeException;

class ListTelegramRecipients extends ListRecords
{
    protected static string $resource = TelegramRecipientResource::class;

    /** chats found via getUpdates that aren't recipients yet: chat_id => [name, username] */
    public array $foundChats = [];

    public function getTitle(): string
    {
        return 'Telegram-уведомления';
    }

    public function getSubheading(): ?string
    {
        return app(Telegram::class)->hasToken()
            ? 'Эти люди получают сообщение в Telegram о каждом новом заказе.'
            : 'Бот не настроен: укажите TELEGRAM_BOT_TOKEN в .env и перезапустите контейнеры app и queue.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('discover')->label('Найти в боте')->icon(Heroicon::OutlinedMagnifyingGlass)->color('gray')
                ->disabled(fn () => ! app(Telegram::class)->hasToken())
                ->modalHeading('Кто написал боту')
                ->modalSubmitActionLabel('Добавить')
                // fetch once on open; the schema below reads $this->foundChats lazily
                ->mountUsing(function (?Schema $schema, Telegram $telegram) {
                    try {
                        $existing = TelegramRecipient::pluck('chat_id')->all();
                        $this->foundChats = array_diff_key($telegram->recentChats(), array_flip($existing));
                    } catch (RuntimeException $e) {
                        $this->foundChats = [];
                        Notification::make()->danger()->title('Не удалось получить данные бота')->body($e->getMessage())->send();
                    }
                    $schema?->fill();
                })
                ->modalSubmitAction(fn (Action $action) => $this->foundChats ? $action : false)
                ->schema([
                    CheckboxList::make('chats')->label('Отметьте сотрудников')->required()
                        ->visible(fn () => (bool) $this->foundChats)
                        ->options(fn () => collect($this->foundChats)->map(
                            fn ($c) => $c['name'].($c['username'] ? ' (@'.$c['username'].')' : '')
                        )->all()),
                    Text::make('Новых чатов не найдено. Попросите сотрудника открыть бота, нажать «Start» (или написать любое сообщение) и повторите. Telegram хранит сообщения боту около суток.')
                        ->visible(fn () => ! $this->foundChats),
                ])
                ->action(function (array $data) {
                    $added = 0;
                    foreach ($data['chats'] ?? [] as $chatId) {
                        $chat = $this->foundChats[$chatId] ?? null;
                        if (! $chat) {
                            continue;
                        }
                        TelegramRecipient::firstOrCreate(['chat_id' => (string) $chatId], [
                            'name' => $chat['name'],
                            'username' => $chat['username'],
                        ]);
                        $added++;
                    }
                    Notification::make()->success()->title("Добавлено получателей: {$added}")->send();
                }),
            CreateAction::make(),
        ];
    }
}
