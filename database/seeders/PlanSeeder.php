<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Plan;
use App\Models\Service;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $services = Service::all();
        $courses = Course::all();

        foreach ($services as $service) {
            // Basic Plan: Only some courses
            $basicPlan = Plan::firstOrCreate(
                ['name' => "Basic {$service->name}", 'service_id' => $service->id],
                [
                    'description' => "Entry-level access to {$service->name} services with select courses.",
                    'price' => 29.99,
                    'duration_days' => 30,
                    'has_all_courses' => false,
                    'level' => 1,
                    'is_child_only' => false,
                    'is_archived' => false,
                ]
            );

            // Link some courses to the basic plan
            $serviceCourses = $courses->where('service_id', $service->id);
            if ($serviceCourses->isNotEmpty()) {
                $basicPlan->courses()->sync($serviceCourses->take(1)->pluck('id'));
            }

            // Premium Plan: All courses
            Plan::firstOrCreate(
                ['name' => "Premium {$service->name}", 'service_id' => $service->id],
                [
                    'description' => "Full access to all {$service->name} courses and premium facilities.",
                    'price' => 59.99,
                    'duration_days' => 30,
                    'has_all_courses' => true,
                    'level' => 2,
                    'is_child_only' => false,
                    'is_archived' => false,
                ]
            );

            // Annual Plan: Better value
            Plan::firstOrCreate(
                ['name' => "Annual {$service->name}", 'service_id' => $service->id],
                [
                    'description' => "Best value! One year of full access to {$service->name}.",
                    'price' => 499.99,
                    'duration_days' => 365,
                    'has_all_courses' => true,
                    'level' => 3,
                    'is_child_only' => false,
                    'is_archived' => false,
                ]
            );

            // Child Only Plan (if applicable)
            if (in_array($service->name, ['Swimming Pool', 'Basketball Arena', 'Gym'])) {
                Plan::firstOrCreate(
                    ['name' => "Junior {$service->name}", 'service_id' => $service->id],
                    [
                        'description' => "Specialized access for children to {$service->name} facilities and youth programs.",
                        'price' => 19.99,
                        'duration_days' => 30,
                        'has_all_courses' => true,
                        'level' => 1,
                        'is_child_only' => true,
                        'is_archived' => false,
                    ]
                );
            }
        }
    }
}
