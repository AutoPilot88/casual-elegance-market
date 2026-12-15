<?php

namespace App\Services;

use App\Models\TelegramRecipient;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class Telegram
{
    public function hasToken(): bool
    {
        return (bool) config('shop.telegram.token');
    }

    public function enabled(): bool
    {
        return $this->hasToken() && TelegramRecipient::active()->exists();
    }

    /**
     * Send an HTML message to every active recipient.
     * Returns chat ids that received it. A failing recipient (blocked the bot, wrong id) is marked with last_error and doesn't block the others;
     * throws only when nobody got the message, so the queue retries.
     */
    public function broadcast(string $html, array $buttons = []): array
    {
        $delivered = [];
        $failed = 0;
        foreach (TelegramRecipient::active()->get() as $recipient) {
            try {
                $this->sendTo($recipient->chat_id, $html, $buttons);
                $recipient->forceFill(['last_sent_at' => now(), 'last_error' => null, 'last_error_at' => null])->save();
                $delivered[] = $recipient->chat_id;
            } catch (RuntimeException $e) {
                $failed++;
                $recipient->forceFill(['last_error' => mb_substr($e->getMessage(), 0, 500), 'last_error_at' => now()])->save();
                Log::warning('Telegram recipient failed', ['chat_id' => $recipient->chat_id, 'error' => $e->getMessage()]);
            }
        }
        if ($failed && ! $delivered) {
            throw new RuntimeException('Telegram: no recipient received the message');
        }

        return $delivered;
    }

    /** Send to one chat; throws with Telegram's description on failure. */
    public function sendTo(string $chatId, string $html, array $buttons = []): void
    {
        $payload = [
            'chat_id' => $chatId,
            'text' => $html,
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => true,
        ];
        if ($buttons) {
            $payload['reply_markup'] = json_encode(['inline_keyboard' => [$buttons]]);
        }
        $res = $this->call('sendMessage', $payload);
        if (! $res['ok']) {
            throw new RuntimeException($res['description'] ?? 'Telegram error');
        }
    }

    /**
     * Chats that recently wrote to the bot (/start). Telegram keeps updates ~24h.
     * @return array<string, array{name: string, username: ?string}> keyed by chat id
     */
    public function recentChats(): array
    {
        $res = $this->call('getUpdates', ['allowed_updates' => json_encode(['message', 'my_chat_member'])]);
        if (! $res['ok']) {
            throw new RuntimeException($res['description'] ?? 'Telegram error');
        }
        $chats = [];
        foreach ($res['result'] ?? [] as $update) {
            $chat = $update['message']['chat'] ?? $update['my_chat_member']['chat'] ?? null;
            if (! $chat) {
                continue;
            }
            $name = $chat['title'] ?? trim(($chat['first_name'] ?? '').' '.($chat['last_name'] ?? ''));
            $chats[(string) $chat['id']] = [
                'name' => $name !== '' ? $name : (string) $chat['id'],
                'username' => $chat['username'] ?? null,
            ];
        }

        return $chats;
    }

    private function call(string $method, array $payload): array
    {
        $token = config('shop.telegram.token');
        if (! $token) {
            return ['ok' => false, 'description' => 'TELEGRAM_BOT_TOKEN не задан в .env'];
        }
        try {
            $res = Http::timeout(10)->asForm()->post("https://api.telegram.org/bot{$token}/{$method}", $payload);
        } catch (\Throwable $e) {
            return ['ok' => false, 'description' => 'Нет связи с Telegram: '.$e->getMessage()];
        }

        return (array) ($res->json() ?? ['ok' => false, 'description' => 'HTTP '.$res->status()]);
    }
}
