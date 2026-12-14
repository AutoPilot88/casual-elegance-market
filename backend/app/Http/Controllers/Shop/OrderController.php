<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Jobs\SendOrderToTelegram;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', 'string', 'max:32', 'regex:/^\+?[0-9\s\-()]{6,20}$/'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'visitor_id' => ['nullable', 'string', 'max:64'],
        ], [], ['name' => 'имя', 'phone' => 'телефон']);

        $quantities = collect($data['items'])->groupBy('product_id')->map->sum('quantity');
        $products = Product::active()->whereIn('id', $quantities->keys())->get()->keyBy('id');

        $missing = $quantities->keys()->diff($products->keys());
        if ($missing->isNotEmpty()) {
            throw ValidationException::withMessages([
                'items' => 'Некоторые товары больше недоступны. Обновите корзину.',
            ])->status(422);
        }

        $order = DB::transaction(function () use ($data, $quantities, $products) {
            $order = Order::create([
                'customer_name' => trim($data['name']),
                'customer_phone' => trim($data['phone']),
                'visitor_id' => $data['visitor_id'] ?? null,
            ]);
            foreach ($quantities as $productId => $qty) {
                $p = $products[$productId];
                $order->items()->create([
                    'product_id' => $p->id,
                    'product_name' => $p->name,
                    'price' => $p->price,
                    'quantity' => $qty,
                ]);
            }
            $order->recalculateTotal();

            return $order;
        });

        SendOrderToTelegram::dispatch($order->id)->afterCommit();

        return response()->json([
            'data' => ['id' => $order->id, 'number' => $order->number, 'total' => (float) $order->total],
        ], 201);
    }
}
