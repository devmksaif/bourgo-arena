<?php

namespace Database\Seeders;

use App\Models\NotificationType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class NotificationTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['name' => 'System Alert', 'description' => 'System maintenance and alerts', 'category' => 'system', 'icon' => 'bell'],
            ['name' => 'Booking Confirmation', 'description' => 'Confirmation for bookings', 'category' => 'booking', 'icon' => 'check-circle'],
            ['name' => 'Payment Receipt', 'description' => 'Receipt for successful payments', 'category' => 'billing', 'icon' => 'currency-dollar'],
            ['name' => 'Event Reminder', 'description' => 'Reminder for upcoming events', 'category' => 'event', 'icon' => 'calendar'],
            ['name' => 'Promotional Offer', 'description' => 'Special offers and discounts', 'category' => 'marketing', 'icon' => 'gift'],
        ];

        foreach ($types as $data) {
            NotificationType::firstOrCreate(
                ['slug' => Str::slug($data['name'])],
                [
                    'name' => $data['name'],
                    'description' => $data['description'],
                    'category' => $data['category'],
                    'icon' => $data['icon'],
                    'push_enabled' => true,
                    'email_enabled' => true,
                    'sms_enabled' => false,
                    'is_active' => true,
                ]
            );
        }
    }
}
