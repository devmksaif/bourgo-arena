<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        Service::firstOrCreate(
            ['name' => 'Gym'],
            [
                'description' => 'State-of-the-art fitness facility with modern equipment and professional trainers.',
                'image_url' => 'https://images.unsplash.com/photo-1534438327276-14e5300c3a48?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1534438327276-14e5300c3a48?w=800',
                    'https://images.unsplash.com/photo-1538108149393-fbbd81895907?w=800',
                ],
                'status' => 'active',
            ]
        );

        Service::firstOrCreate(
            ['name' => 'Swimming Pool'],
            [
                'description' => 'Olympic-sized swimming pool with dedicated lanes and professional coaching.',
                'image_url' => 'https://images.unsplash.com/photo-1576610616656-d3aa88d1a0d8?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1576610616656-d3aa88d1a0d8?w=800',
                    'https://images.unsplash.com/photo-1560090995-01632a28895b?w=800',
                ],
                'status' => 'active',
            ]
        );

        Service::firstOrCreate(
            ['name' => 'Spa & Wellness'],
            [
                'description' => 'Luxurious spa treatments and wellness programs for relaxation and rejuvenation.',
                'image_url' => 'https://images.unsplash.com/photo-1544161515-4ab6ce6db874?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1544161515-4ab6ce6db874?w=800',
                    'https://images.unsplash.com/photo-1600334089648-b0d9d3028eb2?w=800',
                ],
                'status' => 'active',
            ]
        );

        Service::firstOrCreate(
            ['name' => 'Yoga Studio'],
            [
                'description' => 'Serene yoga studio offering various classes for all skill levels.',
                'image_url' => 'https://images.unsplash.com/photo-1544367567-0f2fcb009e0b?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1544367567-0f2fcb009e0b?w=800',
                    'https://images.unsplash.com/photo-1599901860904-17e6ed7083a0?w=800',
                ],
                'status' => 'active',
            ]
        );

        Service::firstOrCreate(
            ['name' => 'Tennis Court'],
            [
                'description' => 'Professional-grade tennis courts with lighting for evening play.',
                'image_url' => 'https://images.unsplash.com/photo-1554068865-24cecd4e34b8?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1554068865-24cecd4e34b8?w=800',
                    'https://images.unsplash.com/photo-1622279457486-28e24c2b8c2c?w=800',
                ],
                'status' => 'active',
            ]
        );

        Service::firstOrCreate(
            ['name' => 'Basketball Arena'],
            [
                'description' => 'Full-sized indoor basketball court with premium flooring and seating.',
                'image_url' => 'https://images.unsplash.com/photo-1504450758481-7338eba7524a?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1504450758481-7338eba7524a?w=800',
                    'https://images.unsplash.com/photo-1546519638-68e109498ffc?w=800',
                ],
                'status' => 'active',
            ]
        );

        Service::firstOrCreate(
            ['name' => 'Sauna & Steam'],
            [
                'description' => 'Traditional Finnish sauna and steam rooms for detox and relaxation.',
                'image_url' => 'https://images.unsplash.com/photo-1545389336-cf090694435e?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1545389336-cf090694435e?w=800',
                    'https://images.unsplash.com/photo-1580619305218-8423a7ef79b4?w=800',
                ],
                'status' => 'active',
            ]
        );

        Service::firstOrCreate(
            ['name' => 'Personal Training'],
            [
                'description' => 'One-on-one personal training sessions with certified fitness professionals.',
                'image_url' => 'https://images.unsplash.com/photo-1571019614242-c5c5dee9f50b?w=800',
                'images' => [
                    'https://images.unsplash.com/photo-1571019614242-c5c5dee9f50b?w=800',
                    'https://images.unsplash.com/photo-1599058917765-a780eda07a3e?w=800',
                ],
                'status' => 'active',
            ]
        );
    }
}
