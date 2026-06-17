<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\Service;
use Illuminate\Database\Seeder;

class ActivitySeeder extends Seeder
{
    public function run(): void
    {
        $services = Service::pluck('id', 'name');

        Activity::firstOrCreate(
            ['title' => 'Group Fitness Class', 'service_id' => $services['Gym']],
            [
                'description' => 'Energetic group workout sessions led by certified fitness instructors.',
                'base_price' => 15.00,
                'capacity' => 30,
                'image_url' => 'https://images.unsplash.com/photo-1571902943202-507ec2618e8f?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1571902943202-507ec2618e8f?w=800',
                    'https://images.unsplash.com/photo-1518611012118-696072aa579a?w=800',
                ],
                'features' => ['Professional trainer', 'All equipment provided', 'Music & motivation'],
                'is_active' => true,
            ]
        );

        Activity::firstOrCreate(
            ['title' => 'CrossFit Session', 'service_id' => $services['Gym']],
            [
                'description' => 'High-intensity functional training combining weightlifting and cardio.',
                'base_price' => 20.00,
                'capacity' => 20,
                'image_url' => 'https://images.unsplash.com/photo-1534258936925-c58bed479fcb?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1534258936925-c58bed479fcb?w=800',
                    'https://images.unsplash.com/photo-1576678927484-cc907957088c?w=800',
                ],
                'features' => ['Competitive atmosphere', 'Scaled workouts', 'Timed challenges'],
                'is_active' => true,
            ]
        );

        Activity::firstOrCreate(
            ['title' => 'Lap Swimming', 'service_id' => $services['Swimming Pool']],
            [
                'description' => 'Unlimited lap swimming in designated lanes during open hours.',
                'base_price' => 10.00,
                'capacity' => 20,
                'image_url' => 'https://images.unsplash.com/photo-1621277224642-1edee7f5bb72?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1621277224642-1edee7f5bb72?w=800',
                    'https://images.unsplash.com/photo-1530549387789-4c1017266636?w=800',
                ],
                'features' => ['Dedicated lanes', 'Timing clock', 'Showers & lockers'],
                'is_active' => true,
            ]
        );

        Activity::firstOrCreate(
            ['title' => 'Aqua Zumba', 'service_id' => $services['Swimming Pool']],
            [
                'description' => 'Fun water-based dance workout combining Zumba moves with aquatic resistance.',
                'base_price' => 12.00,
                'capacity' => 25,
                'image_url' => 'https://images.unsplash.com/photo-1567016526105-22da7c13161a?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1567016526105-22da7c13161a?w=800',
                    'https://images.unsplash.com/photo-1537884944314-892da5b1d020?w=800',
                ],
                'features' => ['No swimming skills needed', 'Upbeat music', 'Low impact'],
                'is_active' => true,
            ]
        );

        Activity::firstOrCreate(
            ['title' => 'Hot Stone Massage', 'service_id' => $services['Spa & Wellness']],
            [
                'description' => 'Therapeutic massage using heated stones to relax muscles and improve circulation.',
                'base_price' => 80.00,
                'capacity' => 1,
                'image_url' => 'https://images.unsplash.com/photo-1544161515-4ab6ce6db874?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1544161515-4ab6ce6db874?w=800',
                    'https://images.unsplash.com/photo-1600334089648-b0d9d3028eb2?w=800',
                ],
                'features' => ['60-minute session', 'Aromatherapy oils', 'Private suite'],
                'is_active' => true,
            ]
        );

        Activity::firstOrCreate(
            ['title' => 'Facial Treatment', 'service_id' => $services['Spa & Wellness']],
            [
                'description' => 'Rejuvenating facial treatment customized to your skin type and concerns.',
                'base_price' => 65.00,
                'capacity' => 1,
                'image_url' => 'https://images.unsplash.com/photo-1570172619644-dfd03ed5d881?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1570172619644-dfd03ed5d881?w=800',
                    'https://images.unsplash.com/photo-1512290923902-8a9f81dc236c?w=800',
                ],
                'features' => ['Deep cleansing', 'Mask & serum', 'Neck & shoulder massage'],
                'is_active' => true,
            ]
        );

        Activity::firstOrCreate(
            ['title' => 'Sunrise Yoga', 'service_id' => $services['Yoga Studio']],
            [
                'description' => 'Gentle morning yoga practice to awaken the body and calm the mind.',
                'base_price' => 12.00,
                'capacity' => 20,
                'image_url' => 'https://images.unsplash.com/photo-1506126613408-eca07ce68773?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1506126613408-eca07ce68773?w=800',
                    'https://images.unsplash.com/photo-1508672019048-805c876b67e2?w=800',
                ],
                'features' => ['Early morning session', 'Breathing exercises', 'All levels welcome'],
                'is_active' => true,
            ]
        );

        Activity::firstOrCreate(
            ['title' => 'Evening Yin', 'service_id' => $services['Yoga Studio']],
            [
                'description' => 'Slow-paced yoga focusing on deep tissue release and relaxation before bed.',
                'base_price' => 14.00,
                'capacity' => 15,
                'image_url' => 'https://images.unsplash.com/photo-1545205597-3d9d02c29597?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1545205597-3d9d02c29597?w=800',
                    'https://images.unsplash.com/photo-1506126613408-eca07ce68773?w=800',
                ],
                'features' => ['Candlelit studio', 'Bolsters & props', 'Calming music'],
                'is_active' => true,
            ]
        );

        Activity::firstOrCreate(
            ['title' => 'Private Tennis Lesson', 'service_id' => $services['Tennis Court']],
            [
                'description' => 'One-on-one tennis instruction tailored to your skill level and goals.',
                'base_price' => 50.00,
                'capacity' => 1,
                'image_url' => 'https://images.unsplash.com/photo-1595435934249-5df7ed86e1c0?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1595435934249-5df7ed86e1c0?w=800',
                    'https://images.unsplash.com/photo-1622279457486-28e24c2b8c2c?w=800',
                ],
                'features' => ['Personal coach', 'Video analysis', 'Flexible scheduling'],
                'is_active' => true,
            ]
        );

        Activity::firstOrCreate(
            ['title' => 'Court Rental', 'service_id' => $services['Tennis Court']],
            [
                'description' => 'Book a court for casual play with friends or practice sessions.',
                'base_price' => 25.00,
                'capacity' => 4,
                'image_url' => 'https://images.unsplash.com/photo-1622279457486-28e24c2b8c2c?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1622279457486-28e24c2b8c2c?w=800',
                    'https://images.unsplash.com/photo-1554068865-24cecd4e34b8?w=800',
                ],
                'features' => ['Floodlights available', 'Equipment rental', 'Pro shop access'],
                'is_active' => true,
            ]
        );

        Activity::firstOrCreate(
            ['title' => 'Pickup Basketball', 'service_id' => $services['Basketball Arena']],
            [
                'description' => 'Casual pickup games for players looking to have fun and stay active.',
                'base_price' => 8.00,
                'capacity' => 20,
                'image_url' => 'https://images.unsplash.com/photo-1546519638-68e109498ffc?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1546519638-68e109498ffc?w=800',
                    'https://images.unsplash.com/photo-1504450758481-7338eba7524a?w=800',
                ],
                'features' => ['Team matching', 'Scorekeeping', 'Music & atmosphere'],
                'is_active' => true,
            ]
        );

        Activity::firstOrCreate(
            ['title' => 'Skills Clinic', 'service_id' => $services['Basketball Arena']],
            [
                'description' => 'Focused basketball skills training covering shooting, dribbling, and defense.',
                'base_price' => 30.00,
                'capacity' => 15,
                'image_url' => 'https://images.unsplash.com/photo-1574623452331-d4e0ac2b2cc2?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1574623452331-d4e0ac2b2cc2?w=800',
                    'https://images.unsplash.com/photo-1546519638-68e109498ffc?w=800',
                ],
                'features' => ['Professional coaching', 'Drill circuits', 'Skill assessment'],
                'is_active' => true,
            ]
        );

        Activity::firstOrCreate(
            ['title' => 'Sauna Session', 'service_id' => $services['Sauna & Steam']],
            [
                'description' => 'Traditional dry sauna experience for detoxification and muscle recovery.',
                'base_price' => 15.00,
                'capacity' => 8,
                'image_url' => 'https://images.unsplash.com/photo-1580619305218-8423a7ef79b4?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1580619305218-8423a7ef79b4?w=800',
                    'https://images.unsplash.com/photo-1545389336-cf090694435e?w=800',
                ],
                'features' => ['Eucalyptus oil', 'Cold plunge pool', 'Relaxation lounge'],
                'is_active' => true,
            ]
        );

        Activity::firstOrCreate(
            ['title' => 'Steam Room Session', 'service_id' => $services['Sauna & Steam']],
            [
                'description' => 'Humid steam therapy for respiratory health and skin rejuvenation.',
                'base_price' => 15.00,
                'capacity' => 6,
                'image_url' => 'https://images.unsplash.com/photo-1545389336-cf090694435e?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1545389336-cf090694435e?w=800',
                    'https://images.unsplash.com/photo-1580619305218-8423a7ef79b4?w=800',
                ],
                'features' => ['Aromatherapy steam', 'Chromotherapy lighting', 'Cool-down area'],
                'is_active' => true,
            ]
        );

        Activity::firstOrCreate(
            ['title' => 'Fitness Assessment', 'service_id' => $services['Personal Training']],
            [
                'description' => 'Comprehensive fitness evaluation including body composition and strength tests.',
                'base_price' => 40.00,
                'capacity' => 1,
                'image_url' => 'https://images.unsplash.com/photo-1571019614242-c5c5dee9f50b?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1571019614242-c5c5dee9f50b?w=800',
                    'https://images.unsplash.com/photo-1599058917765-a780eda07a3e?w=800',
                ],
                'features' => ['Body fat analysis', 'Flexibility test', 'Custom program design'],
                'is_active' => true,
            ]
        );

        Activity::firstOrCreate(
            ['title' => 'Nutrition Coaching', 'service_id' => $services['Personal Training']],
            [
                'description' => 'Personalized nutrition guidance to support your fitness and health goals.',
                'base_price' => 55.00,
                'capacity' => 1,
                'image_url' => 'https://images.unsplash.com/photo-1490645935967-10de6ba17061?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1490645935967-10de6ba17061?w=800',
                    'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?w=800',
                ],
                'features' => ['Meal planning', 'Supplement guidance', 'Progress tracking'],
                'is_active' => true,
            ]
        );
    }
}
