<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Base data: admin user, the two sections, default page texts. Safe to run repeatedly.
     * Demo catalog: php artisan db:seed --class=DemoSeeder
     */
    public function run(): void
    {
        $admin = config('shop.admin');
        if ($admin['password'] && ! User::where('email', $admin['email'])->exists()) {
            User::create($admin);
        }

        $this->call([SectionSeeder::class, PageSeeder::class]);
    }
}
