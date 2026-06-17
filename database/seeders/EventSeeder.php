<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Service;
use Illuminate\Database\Seeder;

class EventSeeder extends Seeder
{
    public function run(): void
    {
        $services = Service::pluck('id', 'name');

        Event::firstOrCreate(
            ['name' => 'Summer Fitness Challenge', 'service_id' => $services['Gym']],
            [
                'description' => 'A 6-week fitness transformation challenge with prizes and team support.',
                'images' => [
                    'https://images.unsplash.com/photo-1517836357463-d25dfeac3438?w=800',
                    'https://images.unsplash.com/photo-1571019613454-1cb2f99b2d8b?w=800',
                ],
                'format' => 'team',
                'max_participants' => 50,
                'registration_deadline' => now()->addDays(10),
                'start_date' => now()->addDays(14),
                'end_date' => now()->addDays(56),
                'requires_check_in' => true,
            ]
        );

        Event::firstOrCreate(
            ['name' => 'New Year Transformation', 'service_id' => $services['Gym']],
            [
                'description' => 'Kickstart your new year with a structured 30-day fitness program.',
                'images' => [
                    'https://images.unsplash.com/photo-1532029837206-abbe2b7620e3?w=800',
                    'https://images.unsplash.com/photo-1581009146145-b5ef050c2e1e?w=800',
                ],
                'format' => 'individual',
                'max_participants' => 100,
                'registration_deadline' => now()->addDays(30),
                'start_date' => now()->addDays(35),
                'end_date' => now()->addDays(65),
                'requires_check_in' => false,
            ]
        );

        Event::firstOrCreate(
            ['name' => 'Swimming Competition', 'service_id' => $services['Swimming Pool']],
            [
                'description' => 'Annual swimming competition featuring multiple strokes and distances.',
                'images' => [
                    'https://images.unsplash.com/photo-1530549387789-4c1017266636?w=800',
                    'https://images.unsplash.com/photo-1576610616656-d3aa88d1a0d8?w=800',
                ],
                'format' => 'individual',
                'max_participants' => 32,
                'registration_deadline' => now()->addDays(7),
                'start_date' => now()->addDays(10),
                'end_date' => now()->addDays(10),
                'requires_check_in' => true,
            ]
        );

        Event::firstOrCreate(
            ['name' => 'Pool Party', 'service_id' => $services['Swimming Pool']],
            [
                'description' => 'Family-friendly pool party with games, music, and refreshments.',
                'images' => [
                    'https://images.unsplash.com/photo-1567016526105-22da7c13161a?w=800',
                    'https://images.unsplash.com/photo-1537884944314-892da5b1d020?w=800',
                ],
                'format' => 'social',
                'max_participants' => 80,
                'registration_deadline' => now()->addDays(3),
                'start_date' => now()->addDays(5),
                'end_date' => now()->addDays(5),
                'requires_check_in' => false,
            ]
        );

        Event::firstOrCreate(
            ['name' => 'Wellness Retreat', 'service_id' => $services['Spa & Wellness']],
            [
                'description' => 'A weekend wellness retreat with spa treatments, yoga, and healthy meals.',
                'images' => [
                    'https://images.unsplash.com/photo-1544161515-4ab6ce6db874?w=800',
                    'https://images.unsplash.com/photo-1600334089648-b0d9d3028eb2?w=800',
                ],
                'format' => 'retreat',
                'max_participants' => 20,
                'registration_deadline' => now()->addDays(14),
                'start_date' => now()->addDays(21),
                'end_date' => now()->addDays(23),
                'requires_check_in' => true,
            ]
        );

        Event::firstOrCreate(
            ['name' => 'Yoga Workshop', 'service_id' => $services['Yoga Studio']],
            [
                'description' => 'Intensive yoga workshop exploring advanced asanas and alignment principles.',
                'images' => [
                    'https://images.unsplash.com/photo-1544367567-0f2fcb009e0b?w=800',
                    'https://images.unsplash.com/photo-1545205597-3d9d02c29597?w=800',
                ],
                'format' => 'workshop',
                'max_participants' => 25,
                'registration_deadline' => now()->addDays(5),
                'start_date' => now()->addDays(7),
                'end_date' => now()->addDays(7),
                'requires_check_in' => true,
            ]
        );

        Event::firstOrCreate(
            ['name' => 'Meditation Retreat', 'service_id' => $services['Yoga Studio']],
            [
                'description' => 'A day-long meditation retreat focused on mindfulness and inner peace.',
                'images' => [
                    'https://images.unsplash.com/photo-1508672019048-805c876b67e2?w=800',
                    'https://images.unsplash.com/photo-1506126613408-eca07ce68773?w=800',
                ],
                'format' => 'retreat',
                'max_participants' => 15,
                'registration_deadline' => now()->addDays(3),
                'start_date' => now()->addDays(5),
                'end_date' => now()->addDays(5),
                'requires_check_in' => true,
            ]
        );

        Event::firstOrCreate(
            ['name' => 'Tennis Tournament', 'service_id' => $services['Tennis Court']],
            [
                'description' => 'Singles and doubles tennis tournament with categories for all levels.',
                'images' => [
                    'https://images.unsplash.com/photo-1554068865-24cecd4e34b8?w=800',
                    'https://images.unsplash.com/photo-1595435934249-5df7ed86e1c0?w=800',
                ],
                'format' => '1v1',
                'max_participants' => 32,
                'registration_deadline' => now()->addDays(7),
                'start_date' => now()->addDays(10),
                'end_date' => now()->addDays(12),
                'requires_check_in' => true,
            ]
        );

        Event::firstOrCreate(
            ['name' => '3v3 Basketball Tournament', 'service_id' => $services['Basketball Arena']],
            [
                'description' => 'Fast-paced 3-on-3 basketball tournament with cash prizes.',
                'images' => [
                    'https://images.unsplash.com/photo-1546519638-68e109498ffc?w=800',
                    'https://images.unsplash.com/photo-1504450758481-7338eba7524a?w=800',
                ],
                'format' => '3v3',
                'max_participants' => 48,
                'registration_deadline' => now()->addDays(5),
                'start_date' => now()->addDays(7),
                'end_date' => now()->addDays(7),
                'requires_check_in' => true,
            ]
        );

        Event::firstOrCreate(
            ['name' => 'Slam Dunk Contest', 'service_id' => $services['Basketball Arena']],
            [
                'description' => 'Showcase your best dunks in front of a live audience and judges.',
                'images' => [
                    'https://images.unsplash.com/photo-1574623452331-d4e0ac2b2cc2?w=800',
                    'https://images.unsplash.com/photo-1546519638-68e109498ffc?w=800',
                ],
                'format' => 'individual',
                'max_participants' => 16,
                'registration_deadline' => now()->addDays(10),
                'start_date' => now()->addDays(14),
                'end_date' => now()->addDays(14),
                'requires_check_in' => true,
            ]
        );

        Event::firstOrCreate(
            ['name' => 'Hydrotherapy Workshop', 'service_id' => $services['Sauna & Steam']],
            [
                'description' => 'Learn about the health benefits of sauna and steam therapy techniques.',
                'images' => [
                    'https://images.unsplash.com/photo-1545389336-cf090694435e?w=800',
                    'https://images.unsplash.com/photo-1580619305218-8423a7ef79b4?w=800',
                ],
                'format' => 'workshop',
                'max_participants' => 20,
                'registration_deadline' => now()->addDays(7),
                'start_date' => now()->addDays(10),
                'end_date' => now()->addDays(10),
                'requires_check_in' => false,
            ]
        );

        Event::firstOrCreate(
            ['name' => 'Fitness Expo', 'service_id' => $services['Personal Training']],
            [
                'description' => 'A day of fitness demonstrations, guest speakers, and health screenings.',
                'images' => [
                    'https://images.unsplash.com/photo-1599058917765-a780eda07a3e?w=800',
                    'https://images.unsplash.com/photo-1571019614242-c5c5dee9f50b?w=800',
                ],
                'format' => 'expo',
                'max_participants' => 200,
                'registration_deadline' => now()->addDays(20),
                'start_date' => now()->addDays(25),
                'end_date' => now()->addDays(25),
                'requires_check_in' => false,
            ]
        );
    }
}
