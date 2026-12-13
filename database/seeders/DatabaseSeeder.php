<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Production-safe default: only plans. Demo data: `db:seed --class=DemoSeeder`. */
    public function run(): void
    {
        $this->call(PlanSeeder::class);
    }
}
