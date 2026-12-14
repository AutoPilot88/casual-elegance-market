<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class Telegram
{
    public function enabled(): bool
    {
        return config('shop.telegram.token') && config('shop.telegram.chat_ids');
    }

    /** Send HTML message to every configured chat. Throws on failure so the job retries. */
    public function send(string $html, array $buttons = []): void
    {
        $token = config('shop.telegram.token');
        foreach (config('shop.telegram.chat_ids') as $chatId) {
            $payload = [
                'chat_id' => $chatId,
                'text' => $html,
                'parse_mode' => 'HTML',
                'disable_web_page_preview' => true,
            ];
            if ($buttons) {
                $payload['reply_markup'] = json_encode(['inline_keyboard' => [$buttons]]);
            }
            $res = Http::timeout(10)->asForm()->post("https://api.telegram.org/bot{$token}/sendMessage", $payload);
            if (! $res->successful() || ! $res->json('ok')) {
                throw new RuntimeException('Telegram error: '.$res->body());
            }
        }
    }
}
