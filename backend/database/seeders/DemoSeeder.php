<?php

namespace Database\Seeders;

use App\Enums\ContactType;
use App\Enums\OrderStatus;
use App\Models\AnalyticsEvent;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Order;
use App\Models\Product;
use App\Models\Section;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Demo catalog with generated placeholder images, sample orders and visits. */
class DemoSeeder extends Seeder
{
    private array $palette = [[232, 222, 210], [214, 196, 180], [200, 210, 205], [225, 215, 228], [205, 198, 190], [236, 228, 216]];

    public function run(): void
    {
        $this->call(SectionSeeder::class);
        $sections = Section::orderBy('sort')->get();

        $tree = [
            'Женская одежда' => ['Платья', 'Блузы и рубашки', 'Брюки'],
            'Мужская одежда' => ['Рубашки', 'Пиджаки'],
            'Сумки' => [],
            'Аксессуары' => ['Ремни', 'Платки'],
        ];

        $sort = 0;
        foreach ($tree as $parentName => $children) {
            $parent = Category::create(['name' => $parentName, 'slug' => Str::slug($parentName), 'sort' => ++$sort]);
            $leafs = $children ? collect($children)->map(fn ($n, $i) => Category::create([
                'name' => $n, 'slug' => Str::slug($parentName.' '.$n), 'parent_id' => $parent->id, 'sort' => $i,
            ])) : collect([$parent]);

            foreach ($leafs as $leaf) {
                for ($i = 1; $i <= 6; $i++) {
                    $p = Product::create([
                        'category_id' => $leaf->id,
                        'section_id' => $sections->random()->id,
                        'name' => $leaf->name.' «'.fake()->randomElement(['Мила', 'Верона', 'Лана', 'Сиена', 'Алиса', 'Ника', 'Тоскана', 'Ривьера']).'»',
                        'description' => "Изделие из коллекции Casual Elegance.\n\nСостав: 70% хлопок, 30% лён. Уход: деликатная стирка при 30°.",
                        'sizes' => fake()->randomElement(['S, M, L', 'XS, S, M, L, XL', '42, 44, 46, 48', 'Единый размер']),
                        'dimensions' => fake()->randomElement([null, '30 × 25 × 10 см', 'Длина 110 см', '120 × 3,5 см']),
                        'price' => fake()->numberBetween(25, 400) * 10,
                    ]);
                    $p->created_at = now()->subDays(rand(0, 60));
                    $p->save();
                    for ($k = 0; $k < rand(2, 4); $k++) {
                        $p->images()->create(['path' => $this->image($p->name, $k), 'sort' => $k]);
                    }
                }
            }
        }

        $contacts = [
            [ContactType::Phone, 'Менеджер', '+993 65 000000'],
            [ContactType::Whatsapp, null, '+993 65 000000'],
            [ContactType::Telegram, null, '@casual_elegance'],
            [ContactType::Instagram, null, '@casual.elegance'],
            [ContactType::Tiktok, null, '@casual.elegance'],
            [ContactType::Wechat, null, 'casual_elegance'],
        ];
        foreach ($contacts as $i => [$type, $label, $value]) {
            Contact::create(['type' => $type, 'label' => $label, 'value' => $value, 'sort' => $i]);
        }

        $products = Product::all();
        for ($d = 30; $d >= 0; $d--) {
            $day = now()->subDays($d);
            $visitors = rand(20, 60);
            for ($v = 0; $v < $visitors; $v++) {
                $vid = 'demo-'.$d.'-'.$v;
                $at = $day->copy()->setTime(rand(8, 23), rand(0, 59));
                $device = rand(1, 10) <= 9 ? 'mobile' : 'desktop';
                $src = fake()->randomElement([null, null, 'instagram', 'tiktok', 'telegram']);
                $rows = [['type' => 'page_view', 'path' => '/']];
                $prod = $products->random();
                if (rand(1, 100) <= 70) {
                    $rows[] = ['type' => 'product_view', 'path' => '/product/'.$prod->slug, 'product_id' => $prod->id];
                }
                if (rand(1, 100) <= 25) {
                    $rows[] = ['type' => 'add_to_cart', 'path' => '/product/'.$prod->slug, 'product_id' => $prod->id];
                }
                if (rand(1, 100) <= 12) {
                    $rows[] = ['type' => 'checkout_start', 'path' => '/checkout'];
                }
                AnalyticsEvent::insert(array_map(fn ($r) => array_merge([
                    'visitor_id' => $vid, 'session_id' => $vid, 'product_id' => null, 'device' => $device,
                    'utm_source' => $src, 'created_at' => $at,
                ], $r), $rows));
            }

            for ($o = 0; $o < rand(0, 4); $o++) {
                $order = Order::create([
                    'customer_name' => fake('ru_RU')->firstName(),
                    'customer_phone' => '+993 6'.rand(1, 5).' '.rand(100000, 999999),
                    'status' => $d > 3 ? fake()->randomElement([OrderStatus::Completed, OrderStatus::Completed, OrderStatus::Cancelled]) : OrderStatus::New,
                    'telegram_sent_at' => now(),
                ]);
                foreach ($products->random(rand(1, 3)) as $p) {
                    $order->items()->create(['product_id' => $p->id, 'product_name' => $p->name, 'price' => $p->price, 'quantity' => rand(1, 2)]);
                }
                $order->recalculateTotal();
                $order->created_at = $day->copy()->setTime(rand(9, 22), rand(0, 59));
                $order->saveQuietly();
                AnalyticsEvent::insert(['visitor_id' => 'demo-o'.$order->id, 'session_id' => 'demo-o'.$order->id, 'type' => 'order_placed', 'path' => '/checkout', 'device' => 'mobile', 'created_at' => $order->created_at]);
            }
        }
    }

    private function image(string $title, int $k): string
    {
        [$r, $g, $b] = $this->palette[array_rand($this->palette)];
        $img = imagecreatetruecolor(900, 1200);
        imagefill($img, 0, 0, imagecolorallocate($img, $r, $g, $b));
        $dark = imagecolorallocate($img, max(0, $r - 70), max(0, $g - 70), max(0, $b - 70));
        imagefilledellipse($img, 450, 520 + $k * 40, 420, 560, imagecolorallocate($img, min(255, $r + 15), min(255, $g + 15), min(255, $b + 15)));
        imagestring($img, 5, 40, 1140, Str::ascii($title).' #'.($k + 1), $dark);
        ob_start();
        imagejpeg($img, null, 82);
        $path = 'products/demo/'.Str::random(16).'.jpg';
        Storage::disk('public')->put($path, ob_get_clean());
        imagedestroy($img);

        return $path;
    }
}
