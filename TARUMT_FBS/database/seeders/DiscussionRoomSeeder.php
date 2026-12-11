<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Facility;
use App\Models\Unit;
use Illuminate\Database\Seeder;

class DiscussionRoomSeeder extends Seeder
{
    public function run(): void
    {
        $category = Category::firstOrCreate(['name' => 'Study']);
        $facility = Facility::updateOrCreate(
            ['name' => 'Library Discussion Rooms', 'building' => 'Library'],
            [
                'category_id' => $category->id,
                'booking_mode' => 'unit',
                'opens_at' => '08:00',
                'closes_at' => '22:00',
                'allow_alumni' => false,
                'allow_public' => false,
                'is_active' => true,
            ],
        );

        $rooms = array_merge(
            array_map(fn ($number) => ['A' . $number, '1A Zone A'], range(1, 9)),
            array_map(fn ($number) => ['A' . $number, '1A Zone A'], range(11, 18)),
            array_map(fn ($number) => ['B' . $number, '2A Zone B'], range(1, 19)),
        );

        foreach ($rooms as [$name, $floor]) {
            Unit::updateOrCreate(
                ['facility_id' => $facility->id, 'name' => $name],
                [
                    'floor' => $floor,
                    'min_pax' => 2,
                    'max_pax' => 6,
                    'is_active' => true,
                ],
            );
        }

        $arena = Facility::updateOrCreate(
            ['name' => 'Discussion Rooms', 'building' => 'Skyfield Arena'],
            [
                'category_id' => $category->id,
                'booking_mode' => 'unit',
                'opens_at' => '08:00',
                'closes_at' => '22:00',
                'allow_alumni' => false,
                'allow_public' => false,
                'is_active' => true,
            ],
        );

        foreach (range(1, 10) as $number) {
            Unit::updateOrCreate(
                ['facility_id' => $arena->id, 'name' => 'TA/263 (' . $number . ')'],
                [
                    'floor' => '6th Floor',
                    'min_pax' => 2,
                    'max_pax' => 10,
                    'is_active' => true,
                ],
            );
        }
    }
}
