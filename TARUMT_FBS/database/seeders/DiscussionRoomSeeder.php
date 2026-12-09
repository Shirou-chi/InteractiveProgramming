<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Facility;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DiscussionRoomSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $category = Category::firstOrCreate(['name' => 'Discussion Room']);

            $library = $this->facility($category, 'Library', 'Library Discussion Rooms');
            $this->units($library, '1A Zone A', 'A%s', [
                [[...range(1, 9), 11, 12, 13], 4, 6],
                [range(14, 17), 6, 8],
            ]);
            $this->units($library, '2A Zone B', 'B%s', [
                [[1, 2], 8, 9],
                [[3, 4, 8], 4, 5],
                [[5, 9, 19, 20], 5, 6],
                [[6], 6, 8],
                [[7], 9, 10],
                [range(10, 18), 2, 3],
            ]);

            // The 1 PC availability screen supplies room IDs only.
            $citc = $this->facility($category, 'CITC', 'CITC Discussion Rooms');
            $this->units($citc, 'Ground Floor', 'CC%s', [
                [[108, 109, 110, 113, 116, 119, 121, 123, 125, 129, 131], 2, 6],
            ]);

            $arena = $this->facility($category, 'Skyfield Arena', 'TAR UMT Arena Discussion Rooms');
            $this->units($arena, 'Level 2', 'TA/263 (%s)', [
                [[1, 10], 8, 10],
                [[2, 3, 11, 15, 17], 4, 6],
                [[...range(4, 9), 12, 13, 14, 16], 2, 4],
            ]);
            $this->units($arena, 'Level 2', 'TA/264 (%s)', [
                [[...range(1, 4), ...range(8, 19)], 2, 4],
                [['5/5A', '6/6A', '7/7A'], 6, 8],
            ]);
        });
    }

    private function facility(Category $category, string $venue, string $name): Facility
    {
        $facility = Facility::firstOrCreate(['building' => $venue, 'name' => $name], [
            'category_id' => $category->id,
            'booking_mode' => 'unit',
            // The grid does not establish the actual booking hours.
            'opens_at' => '08:00',
            'closes_at' => '17:00',
            'allow_alumni' => false,
            'allow_public' => false,
            'is_active' => true,
        ]);

        foreach (['student', 'staff'] as $role) {
            foreach (['weekday', 'weekend'] as $dayType) {
                $facility->prices()->firstOrCreate(['role' => $role, 'day_type' => $dayType], ['amount' => 0]);
            }
        }

        return $facility;
    }

    private function units(Facility $facility, string $floor, string $nameFormat, array $groups): void
    {
        foreach ($groups as [$roomNumbers, $minPax, $maxPax]) {
            foreach ($roomNumbers as $number) {
                $facility->units()->firstOrCreate(['name' => sprintf($nameFormat, $number)], [
                    'floor' => $floor,
                    'min_pax' => $minPax,
                    'max_pax' => $maxPax,
                    'is_active' => true,
                ]);
            }
        }
    }
}
