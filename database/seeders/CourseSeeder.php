<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Service;
use Illuminate\Database\Seeder;

class CourseSeeder extends Seeder
{
    public function run(): void
    {
        $services = Service::pluck('id', 'name');

        Course::firstOrCreate(
            ['name' => 'Strength Training', 'service_id' => $services['Gym']],
            [
                'description' => 'Build muscle and increase strength with guided weight training programs.',
                'image_url' => 'https://images.unsplash.com/photo-1581009146145-b5ef050c2e1e?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1581009146145-b5ef050c2e1e?w=800',
                    'https://images.unsplash.com/photo-1532029837206-abbe2b7620e3?w=800',
                ],
                'status' => 'active',
            ]
        );

        Course::firstOrCreate(
            ['name' => 'Cardio Blast', 'service_id' => $services['Gym']],
            [
                'description' => 'High-intensity cardio workouts to improve endurance and burn calories.',
                'image_url' => 'https://images.unsplash.com/photo-1571019613454-1cb2f99b2d8b?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1571019613454-1cb2f99b2d8b?w=800',
                    'https://images.unsplash.com/photo-1517836357463-d25dfeac3438?w=800',
                ],
                'status' => 'active',
            ]
        );

        Course::firstOrCreate(
            ['name' => 'Functional Fitness', 'service_id' => $services['Gym']],
            [
                'description' => 'Practical workouts that improve everyday movement and body mechanics.',
                'image_url' => 'https://images.unsplash.com/photo-1534258936925-c58bed479fcb?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1534258936925-c58bed479fcb?w=800',
                    'https://images.unsplash.com/photo-1576678927484-cc907957088c?w=800',
                ],
                'status' => 'active',
            ]
        );

        Course::firstOrCreate(
            ['name' => 'Beginner Swimming', 'service_id' => $services['Swimming Pool']],
            [
                'description' => 'Learn the basics of swimming with patient and experienced instructors.',
                'image_url' => 'https://images.unsplash.com/photo-1530549387789-4c1017266636?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1530549387789-4c1017266636?w=800',
                    'https://images.unsplash.com/photo-1560090995-01632a28895b?w=800',
                ],
                'status' => 'active',
            ]
        );

        Course::firstOrCreate(
            ['name' => 'Advanced Techniques', 'service_id' => $services['Swimming Pool']],
            [
                'description' => 'Refine your strokes and improve lap times with advanced coaching.',
                'image_url' => 'https://images.unsplash.com/photo-1576610616656-d3aa88d1a0d8?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1576610616656-d3aa88d1a0d8?w=800',
                    'https://images.unsplash.com/photo-1621277224642-1edee7f5bb72?w=800',
                ],
                'status' => 'active',
            ]
        );

        Course::firstOrCreate(
            ['name' => 'Water Aerobics', 'service_id' => $services['Swimming Pool']],
            [
                'description' => 'Low-impact aerobic exercises performed in water for all fitness levels.',
                'image_url' => 'https://images.unsplash.com/photo-1537884944314-892da5b1d020?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1537884944314-892da5b1d020?w=800',
                    'https://images.unsplash.com/photo-1567016526105-22da7c13161a?w=800',
                ],
                'status' => 'active',
            ]
        );

        Course::firstOrCreate(
            ['name' => 'Aromatherapy', 'service_id' => $services['Spa & Wellness']],
            [
                'description' => 'Therapeutic use of essential oils to enhance physical and emotional well-being.',
                'image_url' => 'https://images.unsplash.com/photo-1600612253971-422e7f7faeb6?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1600612253971-422e7f7faeb6?w=800',
                    'https://images.unsplash.com/photo-1544367567-0f2fcb009e0b?w=800',
                ],
                'status' => 'active',
            ]
        );

        Course::firstOrCreate(
            ['name' => 'Massage Therapy', 'service_id' => $services['Spa & Wellness']],
            [
                'description' => 'Professional massage techniques to relieve tension and promote relaxation.',
                'image_url' => 'https://images.unsplash.com/photo-1600334089648-b0d9d3028eb2?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1600334089648-b0d9d3028eb2?w=800',
                    'https://images.unsplash.com/photo-1544161515-4ab6ce6db874?w=800',
                ],
                'status' => 'active',
            ]
        );

        Course::firstOrCreate(
            ['name' => 'Hatha Yoga', 'service_id' => $services['Yoga Studio']],
            [
                'description' => 'Traditional yoga focusing on basic postures and breathing techniques.',
                'image_url' => 'https://images.unsplash.com/photo-1506126613408-eca07ce68773?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1506126613408-eca07ce68773?w=800',
                    'https://images.unsplash.com/photo-1599901860904-17e6ed7083a0?w=800',
                ],
                'status' => 'active',
            ]
        );

        Course::firstOrCreate(
            ['name' => 'Vinyasa Flow', 'service_id' => $services['Yoga Studio']],
            [
                'description' => 'Dynamic yoga sequences that synchronize movement with breath.',
                'image_url' => 'https://images.unsplash.com/photo-1545205597-3d9d02c29597?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1545205597-3d9d02c29597?w=800',
                    'https://images.unsplash.com/photo-1544367567-0f2fcb009e0b?w=800',
                ],
                'status' => 'active',
            ]
        );

        Course::firstOrCreate(
            ['name' => 'Meditation', 'service_id' => $services['Yoga Studio']],
            [
                'description' => 'Guided meditation sessions to cultivate mindfulness and inner peace.',
                'image_url' => 'https://images.unsplash.com/photo-1508672019048-805c876b67e2?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1508672019048-805c876b67e2?w=800',
                    'https://images.unsplash.com/photo-1545205597-3d9d02c29597?w=800',
                ],
                'status' => 'active',
            ]
        );

        Course::firstOrCreate(
            ['name' => 'Beginner Tennis', 'service_id' => $services['Tennis Court']],
            [
                'description' => 'Learn tennis fundamentals including grips, strokes, and basic rules.',
                'image_url' => 'https://images.unsplash.com/photo-1595435934249-5df7ed86e1c0?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1595435934249-5df7ed86e1c0?w=800',
                    'https://images.unsplash.com/photo-1622279457486-28e24c2b8c2c?w=800',
                ],
                'status' => 'active',
            ]
        );

        Course::firstOrCreate(
            ['name' => 'Advanced Tennis', 'service_id' => $services['Tennis Court']],
            [
                'description' => 'Competitive training for experienced players looking to elevate their game.',
                'image_url' => 'https://images.unsplash.com/photo-1554068865-24cecd4e34b8?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1554068865-24cecd4e34b8?w=800',
                    'https://images.unsplash.com/photo-1595435934249-5df7ed86e1c0?w=800',
                ],
                'status' => 'active',
            ]
        );

        Course::firstOrCreate(
            ['name' => 'Youth Basketball', 'service_id' => $services['Basketball Arena']],
            [
                'description' => 'Fun and educational basketball program for young athletes.',
                'image_url' => 'https://images.unsplash.com/photo-1574623452331-d4e0ac2b2cc2?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1574623452331-d4e0ac2b2cc2?w=800',
                    'https://images.unsplash.com/photo-1546519638-68e109498ffc?w=800',
                ],
                'status' => 'active',
            ]
        );

        Course::firstOrCreate(
            ['name' => 'Adult League', 'service_id' => $services['Basketball Arena']],
            [
                'description' => 'Competitive basketball league for adult players of all skill levels.',
                'image_url' => 'https://images.unsplash.com/photo-1504450758481-7338eba7524a?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1504450758481-7338eba7524a?w=800',
                    'https://images.unsplash.com/photo-1574623452331-d4e0ac2b2cc2?w=800',
                ],
                'status' => 'active',
            ]
        );

        Course::firstOrCreate(
            ['name' => 'Spa Therapy', 'service_id' => $services['Sauna & Steam']],
            [
                'description' => 'Combined sauna and steam sessions for deep detoxification and relaxation.',
                'image_url' => 'https://images.unsplash.com/photo-1545389336-cf090694435e?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1545389336-cf090694435e?w=800',
                    'https://images.unsplash.com/photo-1580619305218-8423a7ef79b4?w=800',
                ],
                'status' => 'active',
            ]
        );

        Course::firstOrCreate(
            ['name' => 'Weight Loss Program', 'service_id' => $services['Personal Training']],
            [
                'description' => 'Structured training and nutrition program designed for sustainable weight loss.',
                'image_url' => 'https://images.unsplash.com/photo-1599058917765-a780eda07a3e?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1599058917765-a780eda07a3e?w=800',
                    'https://images.unsplash.com/photo-1571019614242-c5c5dee9f50b?w=800',
                ],
                'status' => 'active',
            ]
        );

        Course::firstOrCreate(
            ['name' => 'Muscle Building', 'service_id' => $services['Personal Training']],
            [
                'description' => 'Personalized strength training programs to maximize muscle growth.',
                'image_url' => 'https://images.unsplash.com/photo-1532029837206-abbe2b7620e3?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1532029837206-abbe2b7620e3?w=800',
                    'https://images.unsplash.com/photo-1581009146145-b5ef050c2e1e?w=800',
                ],
                'status' => 'active',
            ]
        );
    }
}
