<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

namespace Database\Seeders;

use App\Models\Equipment;
use App\Models\Facility;
use Illuminate\Database\Seeder;

class TarumtEquipmentSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['Badminton', 'Sports Complex', 'Badminton racket', 20, 3.50],
            ['Badminton', 'Sports Complex', 'Shuttlecock tube', 10, 5.00],
            ['Futsal', 'Skyfield Arena', 'Futsal ball', 6, 4.00],
            ['Basketball 3x3', 'Outdoor Facilities', 'Basketball', 4, 3.00],
            ['Basketball', 'Outdoor Facilities', 'Basketball', 8, 3.00],
            ['Pickleball', 'Sports Complex', 'Pickleball paddle', 8, 5.00],
            ['Pickleball', 'Sports Complex', 'Pickleball ball', 20, 2.00],
            ['Pickleball', 'Skyfield Arena', 'Pickleball paddle', 8, 5.00],
            ['Pickleball', 'Skyfield Arena', 'Pickleball ball', 20, 2.00],
        ];

        foreach ($items as [$facilityName, $building, $name, $stock, $price]) {
            $facility = Facility::where('name', $facilityName)
                ->where('building', $building)
                ->first();

            if (! $facility) {
                continue;
            }

            Equipment::updateOrCreate(
                ['facility_id' => $facility->id, 'name' => $name],
                ['stock' => $stock, 'rental_price' => $price]
            );
        }
    }
}
