<?php

namespace Database\Seeders;

use App\Models\Section;
use Illuminate\Database\Seeder;

class SectionSeeder extends Seeder
{
    public function run(): void
    {
        Section::firstOrCreate(['slug' => Section::IN_STOCK], ['name' => 'В наличии', 'color' => '#2f7d4f', 'sort' => 1]);
        Section::firstOrCreate(['slug' => Section::PREORDER], ['name' => 'Предзаказ', 'color' => '#b7791f', 'sort' => 2]);
    }
}
