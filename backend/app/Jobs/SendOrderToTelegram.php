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

    public function __construct(public int $orderId) {}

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
            "📞 <a href=\"tel:{$e($order->customer_phone)}\">{$e($order->customer_phone)}</a>",
            '',
        ];
        foreach ($order->items as $i => $item) {
            $lines[] = ($i + 1).". {$e($item->product_name)} — {$item->quantity} × {$money($item->price)} = <b>{$money($item->subtotal)}</b>";
        }
        $lines[] = '';
        $lines[] = "💰 <b>Итого: {$money($order->total)}</b>";

        $url = rtrim(config('app.url'), '/')."/admin/orders/{$order->id}/edit";
        $buttons = str_starts_with($url, 'https://') ? [['text' => 'Открыть в админке', 'url' => $url]] : [];
        if (! $buttons) {
            $lines[] = '';
            $lines[] = $e($url);
        }

        $telegram->send(implode("\n", $lines), $buttons);
        $order->forceFill(['telegram_sent_at' => now()])->saveQuietly();
    }
}
