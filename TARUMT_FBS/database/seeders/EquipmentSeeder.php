<?php

namespace Database\Seeders;

use App\Models\Facility;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EquipmentSeeder extends Seeder
{
    public function run(): void
    {
        // Sample stock and prices for local demonstrations.
        $inventory = [
            'Sports Complex' => [
                'Badminton' => [['Badminton racket', 20, '3.00']],
                'Squash' => [['Squash racket', 8, '4.00']],
                'Tennis' => [['Tennis racket', 8, '5.00'], ['Tennis ball set', 6, '3.00']],
                'Pickleball' => [['Pickleball paddle', 12, '4.00'], ['Pickleball', 8, '2.00']],
                'Gymnasium' => [['Exercise mat', 12, '2.00']],
            ],
            'Skyfield Arena' => [
                'Futsal' => [['Futsal ball', 6, '4.00']],
                'Football' => [['Football', 6, '4.00']],
                'Pickleball' => [['Pickleball paddle', 16, '4.00'], ['Pickleball', 10, '2.00']],
                'Gymnasium' => [['Exercise mat', 20, '2.00']],
            ],
            'Club House' => [
                'Gymnasium' => [['Exercise mat', 12, '2.00']],
                'Squash' => [['Squash racket', 6, '4.00']],
                'Snooker' => [['Snooker cue', 6, '4.00']],
            ],
            'Outdoor Facilities' => [
                'Basketball 3x3' => [['Basketball', 4, '3.00']],
                'Basketball' => [['Basketball', 8, '3.00']],
            ],
        ];

        DB::transaction(function () use ($inventory) {
            foreach ($inventory as $venue => $facilities) {
                foreach ($facilities as $name => $items) {
                    $facility = Facility::where(['building' => $venue, 'name' => $name])->first();
                    if ($facility === null) {
                        continue;
                    }

                    foreach ($items as [$item, $stock, $price]) {
                        $facility->equipment()->firstOrCreate(['name' => $item], [
                            'stock' => $stock,
                            'rental_price' => $price,
                        ]);
                    }
                }
            }
        });
    }
}
