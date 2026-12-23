<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Dayflow starts with no placeholder records. In the local environment an
     * empty database receives the opt-in demo dataset so the UI can be
     * explored immediately; production and test environments stay untouched.
     * Run `php artisan db:seed --class=DemoDataSeeder` to add it explicitly.
     */
    public function run(): void
    {
        if (app()->environment('local') && User::query()->doesntExist()) {
            $this->call(DemoDataSeeder::class);
        }
    }
}
