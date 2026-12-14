<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\AnalyticsEvent;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class EventController extends Controller
{
    public function store(Request $request)
    {
        // sendBeacon posts text/plain, so decode body manually when needed
        $payload = $request->json()->all() ?: (json_decode($request->getContent(), true) ?: []);
        $events = array_slice((array) ($payload['events'] ?? []), 0, 50);
        $visitor = Str::limit((string) ($payload['visitor_id'] ?? ''), 64, '');
        $session = Str::limit((string) ($payload['session_id'] ?? ''), 64, '');
        if (! $visitor || ! $session) {
            return response()->noContent();
        }

        $device = $this->device((string) $request->userAgent());
        $productIds = Product::whereIn('id', collect($events)->pluck('product_id')->filter()->map(fn ($v) => (int) $v))->pluck('id')->flip();

        $rows = [];
        foreach ($events as $e) {
            if (! is_array($e) || ! in_array($e['type'] ?? null, AnalyticsEvent::TYPES, true)) {
                continue;
            }
            $pid = isset($e['product_id']) ? (int) $e['product_id'] : null;
            $ts = isset($e['ts']) && is_numeric($e['ts']) ? (int) ($e['ts'] / 1000) : time();
            $ts = min(max($ts, time() - 86400), time());
            $rows[] = [
                'visitor_id' => $visitor,
                'session_id' => $session,
                'type' => $e['type'],
                'path' => Str::limit((string) ($e['path'] ?? ''), 250, ''),
                'product_id' => $pid && $productIds->has($pid) ? $pid : null,
                'referrer' => Str::limit((string) ($e['referrer'] ?? ''), 250, '') ?: null,
                'utm_source' => Str::limit((string) ($e['utm_source'] ?? ''), 100, '') ?: null,
                'utm_medium' => Str::limit((string) ($e['utm_medium'] ?? ''), 100, '') ?: null,
                'utm_campaign' => Str::limit((string) ($e['utm_campaign'] ?? ''), 100, '') ?: null,
                'device' => $device,
                'created_at' => date('Y-m-d H:i:s', $ts),
            ];
        }
        if ($rows) {
            AnalyticsEvent::insert($rows);
        }

        return response()->noContent();
    }

    private function device(string $ua): string
    {
        if (preg_match('/iPad|Tablet/i', $ua)) {
            return 'tablet';
        }

        return preg_match('/Mobile|Android|iPhone/i', $ua) ? 'mobile' : 'desktop';
    }
}
