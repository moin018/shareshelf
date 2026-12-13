<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Categories are needed everywhere, including production.
        $this->call(CategorySeeder::class);

        // Demo members, items and requests are for local development only.
        // In production create your first admin with:
        //   php artisan shareshelf:make-admin you@example.com
        if (app()->environment('local')) {
            $this->call(DemoSeeder::class);
        }
    }
}
