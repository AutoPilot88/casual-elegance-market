<?php

namespace App\Jobs;

use App\Models\Order;
use App\Services\Telegram;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendOrderToTelegram implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public array $backoff = [10, 60, 300, 900];

    public const DIVIDER = '━━━━━━━━━━━━━━━━━━';

    public function __construct(public int $orderId) {}

    /** "+993 65 12-34-56" → "+99365123456" */
    public static function plainPhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);

        return (str_starts_with(trim($phone), '+') ? '+' : '').$digits;
    }

    public function handle(Telegram $telegram): void
    {
        $order = Order::with('items')->find($this->orderId);
        if (! $order || $order->telegram_sent_at || ! $telegram->enabled()) {
            return;
        }

        $cur = config('shop.currency');
        $e = fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES);
        $money = fn ($v) => number_format((float) $v, 2, '.', ' ').' '.$cur;

        $lines = [
            "🛍 <b>Новый заказ №{$e($order->number)}</b>",
            '',
            "👤 {$e($order->customer_name)}",
            // digits only, no spaces/tags: Telegram then recognises it as a tappable phone number
            '📞 '.self::plainPhone($order->customer_phone),
            '',
        ];
        foreach ($order->items as $i => $item) {
            $lines[] = ($i + 1).". {$e($item->product_name)} — {$item->quantity} × {$money($item->price)} = <b>{$money($item->subtotal)}</b>";
        }
        $lines[] = '';
        $lines[] = "💰 <b>Итого: {$money($order->total)}</b>";
        $lines[] = '';
        $url = rtrim(config('app.url'), '/')."/admin/orders/{$order->id}/edit";
        $lines[] = "🔗 <a href=\"{$e($url)}\">Перейти к заказу</a>";
        // visual divider so consecutive notifications are easy to tell apart
        $lines[] = self::DIVIDER;

        $telegram->broadcast(implode("\n", $lines));
        $order->forceFill(['telegram_sent_at' => now()])->saveQuietly();
    }
}
