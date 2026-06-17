<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\Event;
use App\Models\LoyaltyPoint;
use App\Models\Member;
use App\Models\OccupancyHourlyAggregate;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\RevenueSnapshot;
use App\Models\Service;
use App\Models\Subscription;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DashboardAnalyticsSeeder extends Seeder
{
    public function run(): void
    {
        // Disable foreign key checks for clean seeding if needed, but we'll just be careful

        $this->command->info('Seeding high-density dashboard analytics...');

        $plans = Plan::all();
        $services = Service::all();
        $activities = Activity::all();
        $events = Event::all();

        if ($plans->isEmpty() || $services->isEmpty()) {
            $this->command->error('Plans or Services not found. Please run ServiceSeeder and PlanSeeder first.');

            return;
        }

        // 1. Create a large pool of members (250)
        $this->command->info('Creating 250 members...');
        $members = Member::factory()->count(250)->create();

        // 2. Seed historical data for the last 90 days
        $this->command->info('Seeding 90 days of historical data...');
        $this->seedHistoricalData($members, $plans, $activities, $events);

        // 3. Seed hourly occupancy for the last 14 days
        $this->command->info('Seeding 14 days of hourly occupancy...');
        $this->seedOccupancyData();

        $this->command->info('Dashboard analytics seeding completed!');
    }

    private function seedHistoricalData($members, $plans, $activities, $events): void
    {
        $startDate = Carbon::now()->subDays(90);

        for ($i = 0; $i <= 90; $i++) {
            $currentDate = (clone $startDate)->addDays($i);

            // On each day, some new members join and subscribe
            $newMembersCount = rand(1, 5);
            $dailyJoiners = $members->slice(rand(0, 200), $newMembersCount);

            foreach ($dailyJoiners as $member) {
                $plan = $plans->random();
                $startsAt = (clone $currentDate);
                $endsAt = (clone $startsAt)->addDays($plan->duration_days);

                // Create subscription
                Subscription::create([
                    'member_id' => $member->id,
                    'plan_id' => $plan->id,
                    'status' => $endsAt->isPast() ? 'expired' : 'active',
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                    'amount_paid' => $plan->price,
                    'payment_method' => collect(['cash', 'konnect', 'loyalty_points'])->random(),
                    'created_at' => $startsAt,
                ]);

                // Create payment
                Payment::create([
                    'member_id' => $member->id,
                    'amount' => $plan->price,
                    'status' => 'completed',
                    'type' => 'subscription',
                    'gateway' => collect(['cash', 'konnect'])->random(),
                    'created_at' => $startsAt,
                ]);

                // Reward loyalty points for joining
                LoyaltyPoint::create([
                    'member_id' => $member->id,
                    'points' => 100,
                    'transaction_type' => 'earn',
                    'created_at' => $startsAt,
                ]);
            }

            // Some members spend points
            if (rand(1, 10) > 7) {
                $spender = $members->random();
                LoyaltyPoint::create([
                    'member_id' => $spender->id,
                    'points' => -50,
                    'transaction_type' => 'spend',
                    'created_at' => $currentDate,
                ]);
            }

            // Create Revenue Snapshot for the day
            $this->createSnapshot($currentDate, $plans);
        }
    }

    private function createSnapshot($date, $plans): void
    {
        // Calculate plausible daily metrics
        $dayIndex = $date->diffInDays(Carbon::now()->subDays(90));
        $growthFactor = 1 + ($dayIndex / 200); // Slight upward trend

        $baseRevenue = 400 * $growthFactor;
        $totalRevenue = $baseRevenue + rand(-50, 150);

        $activeSubs = 120 + ($dayIndex * 1.2) + rand(-5, 5);
        $expiredSubs = 15 + rand(0, 10);
        $churnRate = ($expiredSubs / max(1, $activeSubs + $expiredSubs)) * 100;

        RevenueSnapshot::create([
            'date' => $date,
            'total_revenue' => $totalRevenue,
            'active_subscriptions' => (int) $activeSubs,
            'expired_subscriptions' => (int) $expiredSubs,
            'churn_rate' => number_format($churnRate, 2, '.', ''),
            'revenue_by_method' => [
                'Konnect' => round($totalRevenue * 0.65, 2),
                'Loyalty Points' => round($totalRevenue * 0.15, 2),
                'Cash' => round($totalRevenue * 0.20, 2),
            ],
            'plan_metrics' => [
                'Basic' => rand(60, 100),
                'Premium' => rand(40, 70),
                'Annual' => rand(10, 30),
                'Junior' => rand(20, 40),
            ],
            'member_metrics' => [
                'new_members' => rand(2, 8),
                'active_members' => (int) $activeSubs,
                'retention_rate' => 95 + rand(-2, 3),
            ],
            'event_metrics' => [
                'total_events' => rand(1, 3),
                'total_participants' => rand(40, 150),
                'event_revenue' => rand(200, 800),
            ],
            'activity_metrics' => [
                'total_reservations' => rand(80, 250),
                'top_activity' => collect(['Gym', 'Swimming', 'Tennis', 'Yoga'])->random(),
                'avg_utilization' => 65 + rand(-10, 20),
            ],
        ]);
    }

    private function seedOccupancyData(): void
    {
        $startDate = Carbon::now()->subDays(14);

        for ($i = 0; $i <= 14; $i++) {
            $date = (clone $startDate)->addDays($i);
            $isWeekend = $date->isWeekend();

            // Seed 24 hours
            for ($hour = 0; $hour < 24; $hour++) {
                if ($hour < 6 || $hour > 22) {
                    // Closed or very slow
                    $entries = rand(0, 2);
                    $exits = rand(0, 2);
                    $avgOccupancy = rand(0, 5);
                } else {
                    // Business hours
                    if ($isWeekend) {
                        // Weekends have mid-day peaks
                        $isPeak = ($hour >= 10 && $hour <= 16);
                        $entries = $isPeak ? rand(30, 60) : rand(10, 25);
                        $exits = $isPeak ? rand(25, 50) : rand(10, 25);
                        $avgOccupancy = $isPeak ? rand(70, 110) : rand(20, 40);
                    } else {
                        // Weekdays have morning/evening peaks
                        $isPeak = ($hour >= 7 && $hour <= 9) || ($hour >= 17 && $hour <= 20);
                        $entries = $isPeak ? rand(40, 80) : rand(5, 20);
                        $exits = $isPeak ? rand(30, 70) : rand(5, 20);
                        $avgOccupancy = $isPeak ? rand(80, 150) : rand(15, 35);
                    }
                }

                OccupancyHourlyAggregate::create([
                    'date' => $date,
                    'hour' => $hour,
                    'entries_count' => $entries,
                    'exits_count' => $exits,
                    'avg_occupancy' => $avgOccupancy,
                ]);
            }
        }
    }
}
