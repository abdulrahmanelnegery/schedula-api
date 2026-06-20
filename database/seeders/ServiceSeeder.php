<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            ['title' => 'Haircut', 'duration' => 30, 'price' => 2500],
            ['title' => 'Hair Coloring', 'duration' => 90, 'price' => 8000],
            ['title' => 'Beard Trim', 'duration' => 20, 'price' => 1500],
            ['title' => 'Deep Conditioning', 'duration' => 45, 'price' => 4000],
            ['title' => 'Full Hair Treatment', 'duration' => 120, 'price' => 12000],
        ];

        foreach ($services as $data) {
            Service::firstOrCreate(
                ['slug' => Str::slug($data['title'])],
                $data
            );
        }
    }
}
