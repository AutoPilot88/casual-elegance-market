<?php

namespace App\Console\Commands;

use Database\Seeders\SectionSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Wipes catalog, orders, analytics and contacts (e.g. demo data) before going live.
 * Keeps admin users, Telegram recipients and sections (re-creates the default ones).
 */
class ResetShopData extends Command
{
    protected $signature = 'shop:reset
        {--force : не спрашивать подтверждение}
        {--keep-catalog : оставить категории, товары, фото и контакты — удалить только заказы и статистику}';

    protected $description = 'Очистить данные магазина (демо-каталог, заказы, статистику) перед запуском';

    private const ACTIVITY = ['order_items', 'orders', 'analytics_events', 'jobs', 'failed_jobs'];

    private const CATALOG = ['product_images', 'products', 'categories', 'contacts'];

    public function handle(): int
    {
        $tables = $this->option('keep-catalog') ? self::ACTIVITY : [...self::ACTIVITY, ...self::CATALOG];

        $this->table(['Таблица', 'Строк'], array_map(fn ($t) => [$t, DB::table($t)->count()], $tables));
        $this->line('Останутся: администраторы, получатели Telegram, разделы.');

        if (! $this->option('force') && ! $this->confirm('Удалить эти данные безвозвратно?')) {
            $this->warn('Отменено.');

            return self::FAILURE;
        }

        // truncate also resets ids, so order numbers start from 1 again
        Schema::withoutForeignKeyConstraints(function () use ($tables) {
            foreach ($tables as $table) {
                DB::table($table)->truncate();
            }
        });

        if (! $this->option('keep-catalog')) {
            $disk = Storage::disk('public');
            foreach (['products', 'categories', 'livewire-tmp'] as $dir) {
                $disk->deleteDirectory($dir);
            }
        }

        $this->callSilently('db:seed', ['--class' => SectionSeeder::class, '--force' => true]);
        $this->callSilently('cache:clear');

        $this->info('Готово: данные очищены.');

        return self::SUCCESS;
    }
}
