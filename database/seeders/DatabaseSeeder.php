<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(AdminUserSeeder::class);
        $this->call(ServiceSeeder::class);
        $this->call(CourseSeeder::class);
        $this->call(PlanSeeder::class);
        $this->call(ActivitySeeder::class);
        $this->call(EventSeeder::class);
        $this->call(DashboardAnalyticsSeeder::class);
    }
}
