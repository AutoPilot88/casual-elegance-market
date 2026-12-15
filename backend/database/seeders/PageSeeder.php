<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

/** Default texts; existing (edited) pages are never overwritten. */
class PageSeeder extends Seeder
{
    public function run(): void
    {
        Page::firstOrCreate(['slug' => Page::AGREEMENT], [
            'title' => 'Пользовательское соглашение',
            'body' => file_get_contents(database_path('seeders/pages/agreement.html')),
        ]);
        Page::firstOrCreate(['slug' => Page::PRIVACY], [
            'title' => 'Политика конфиденциальности',
            'body' => file_get_contents(database_path('seeders/pages/privacy.html')),
        ]);
    }
}
