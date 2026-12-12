<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Equipment;
use App\Models\Facility;
use App\Models\Price;
use App\Models\Unit;
use Illuminate\Database\Seeder;

class FacilitySeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->facilities() as $data) {
            $this->seedFacility($data);
        }

        $badminton = Facility::where('name', 'Badminton')->first();

        if ($badminton) {
            $badminton->update(['photo' => 'badminton1.jpg']);
            $this->seedEquipment($badminton, [['Yonex racket', 14, 3], ['Shuttle tube (6)', 30, 12]]);
        }
    }

    private function seedFacility(array $data): void
    {
        $facility = Facility::updateOrCreate(
            ['name' => $data['name'], 'building' => $data['building']],
            [
                'category_id' => Category::firstOrCreate(['name' => $data['category']])->id,
                'booking_mode' => $data['mode'],
                'opens_at' => $data['opens'],
                'closes_at' => $data['closes'],
                'allow_alumni' => $data['alumni'],
                'allow_public' => $data['public'],
                'photo' => $data['photo'],
                'gallery_photos' => Facility::STOCK_GALLERY[$data['photo']] ?? null,
            ]
        );

        [$unitName, $count, $minPax, $maxPax] = $data['units'];

        for ($i = 1; $i <= $count; $i++) {
            Unit::updateOrCreate(
                ['facility_id' => $facility->id, 'name' => $unitName . ' ' . $i],
                ['floor' => $data['floor'], 'min_pax' => $minPax, 'max_pax' => $maxPax]
            );
        }

        $this->seedPrices($facility, $data['prices']);
        $this->seedEquipment($facility, $data['equipment'] ?? []);
    }

    private function seedPrices(Facility $facility, array $prices): void
    {
        if (empty($prices)) {
            return;
        }

        $prices = ['student' => 0, 'staff' => 0] + $prices;

        foreach ($prices as $role => $amount) {
            foreach (['weekday', 'weekend'] as $dayType) {
                Price::updateOrCreate(
                    ['facility_id' => $facility->id, 'role' => $role, 'day_type' => $dayType],
                    ['amount' => $amount]
                );
            }
        }
    }

    private function seedEquipment(Facility $facility, array $items): void
    {
        foreach ($items as [$name, $stock, $price]) {
            Equipment::updateOrCreate(
                ['facility_id' => $facility->id, 'name' => $name],
                ['stock' => $stock, 'rental_price' => $price]
            );
        }
    }

    private function facilities(): array
    {
        return [
            ['name' => 'Squash', 'category' => 'Sports', 'building' => 'Sports Complex', 'floor' => 'GF', 'mode' => 'unit', 'opens' => '08:00', 'closes' => '22:00', 'alumni' => true, 'public' => false, 'photo' => 'squash.jpg', 'units' => ['Court', 3, 2, 4], 'prices' => ['alumni' => 10], 'equipment' => [['Squash racket', 10, 3], ['Squash ball', 20, 2]]],
            ['name' => 'Gymnasium', 'category' => 'Fitness', 'building' => 'Sports Complex', 'floor' => '1F', 'mode' => 'shared', 'opens' => '07:00', 'closes' => '23:00', 'alumni' => true, 'public' => false, 'photo' => 'gym2.jpg', 'units' => ['Gym floor', 1, 1, 20], 'prices' => ['alumni' => 0]],
            ['name' => 'Tennis', 'category' => 'Sports', 'building' => 'Sports Complex', 'floor' => 'Rooftop', 'mode' => 'unit', 'opens' => '08:00', 'closes' => '22:00', 'alumni' => true, 'public' => true, 'photo' => 'tennis1.jpg', 'units' => ['Court', 3, 2, 4], 'prices' => ['alumni' => 20, 'public' => 30], 'equipment' => [['Tennis racket', 8, 5]]],
            ['name' => 'Pickleball', 'category' => 'Sports', 'building' => 'Sports Complex', 'floor' => 'Rooftop', 'mode' => 'unit', 'opens' => '08:00', 'closes' => '22:00', 'alumni' => true, 'public' => true, 'photo' => 'pickleball-sportcomplex1.jpg', 'units' => ['Court', 4, 2, 4], 'prices' => ['alumni' => 20, 'public' => 30], 'equipment' => [['Pickleball paddle', 12, 3]]],
            ['name' => 'Futsal', 'category' => 'Sports', 'building' => 'Skyfield Arena', 'floor' => '6F', 'mode' => 'unit', 'opens' => '08:00', 'closes' => '22:00', 'alumni' => true, 'public' => true, 'photo' => 'futsal1.jpg', 'units' => ['Pitch', 2, 10, 14], 'prices' => ['alumni' => 62.50, 'public' => 80]],
            ['name' => 'Pickleball', 'category' => 'Sports', 'building' => 'Skyfield Arena', 'floor' => '6F', 'mode' => 'unit', 'opens' => '08:00', 'closes' => '22:00', 'alumni' => true, 'public' => false, 'photo' => 'pickleball1.jpg', 'units' => ['Court', 4, 2, 4], 'prices' => ['alumni' => 20]],
            ['name' => 'Track', 'category' => 'Fitness', 'building' => 'Skyfield Arena', 'floor' => '6F', 'mode' => 'shared', 'opens' => '06:00', 'closes' => '22:00', 'alumni' => true, 'public' => false, 'photo' => 'track1.jpg', 'units' => ['Track', 1, 1, 30], 'prices' => ['alumni' => 0]],
            ['name' => 'Football Field', 'category' => 'Sports', 'building' => 'Skyfield Arena', 'floor' => '6F', 'mode' => 'unit', 'opens' => '08:00', 'closes' => '22:00', 'alumni' => true, 'public' => false, 'photo' => 'football1.jpg', 'units' => ['Field', 1, 14, 22], 'prices' => []],
            ['name' => 'Gymnasium', 'category' => 'Fitness', 'building' => 'Skyfield Arena', 'floor' => '1F', 'mode' => 'shared', 'opens' => '07:00', 'closes' => '23:00', 'alumni' => false, 'public' => false, 'photo' => 'gym-arenaskyfield1.jpg', 'units' => ['Gym floor', 1, 1, 20], 'prices' => ['student' => 0]],
            ['name' => 'Swimming Pool', 'category' => 'Aquatics', 'building' => 'Club House', 'floor' => 'GF', 'mode' => 'shared', 'opens' => '07:00', 'closes' => '21:00', 'alumni' => true, 'public' => true, 'photo' => 'swimming2.jpg', 'units' => ['Pool', 1, 1, 40], 'prices' => ['alumni' => 5, 'public' => 8]],
            ['name' => 'Squash', 'category' => 'Sports', 'building' => 'Club House', 'floor' => 'GF', 'mode' => 'unit', 'opens' => '08:00', 'closes' => '22:00', 'alumni' => true, 'public' => false, 'photo' => 'squash1.jpg', 'units' => ['Court', 2, 2, 4], 'prices' => ['alumni' => 10]],
            ['name' => 'Snooker', 'category' => 'Recreation', 'building' => 'Club House', 'floor' => 'GF', 'mode' => 'unit', 'opens' => '10:00', 'closes' => '22:00', 'alumni' => false, 'public' => false, 'photo' => 'snooker1.jpg', 'units' => ['Table', 4, 2, 4], 'prices' => ['student' => 0]],
            ['name' => 'Martial Art Foyer', 'category' => 'Sports', 'building' => 'Club House', 'floor' => 'GF', 'mode' => 'unit', 'opens' => '08:00', 'closes' => '22:00', 'alumni' => false, 'public' => false, 'photo' => 'martialartfoyer1.jpg', 'units' => ['Foyer', 1, 2, 30], 'prices' => ['student' => 0]],
            ['name' => 'Gymnasium', 'category' => 'Fitness', 'building' => 'Club House', 'floor' => 'GF & 1F', 'mode' => 'shared', 'opens' => '07:00', 'closes' => '23:00', 'alumni' => true, 'public' => false, 'photo' => 'gym1.jpg', 'units' => ['Gym floor', 1, 1, 30], 'prices' => ['alumni' => 0]],
            ['name' => 'Karaoke Room', 'category' => 'Recreation', 'building' => 'Club House', 'floor' => '1F', 'mode' => 'unit', 'opens' => '10:00', 'closes' => '22:00', 'alumni' => false, 'public' => false, 'photo' => 'karaoke.jpeg', 'units' => ['Room', 3, 1, 8], 'prices' => ['student' => 0]],
            ['name' => 'Basketball 3x3', 'category' => 'Sports', 'building' => 'Outdoor Facilities', 'floor' => 'GF', 'mode' => 'unit', 'opens' => '08:00', 'closes' => '22:00', 'alumni' => true, 'public' => true, 'photo' => 'basketball3x31.jpg', 'units' => ['Court', 2, 4, 8], 'prices' => ['alumni' => 50, 'public' => 60], 'equipment' => [['Basketball', 6, 2]]],
            ['name' => 'Basketball full court', 'category' => 'Sports', 'building' => 'Outdoor Facilities', 'floor' => 'GF', 'mode' => 'unit', 'opens' => '08:00', 'closes' => '22:00', 'alumni' => true, 'public' => false, 'photo' => 'basketballfull1.jpg', 'units' => ['Court', 1, 10, 20], 'prices' => []],
        ];
    }
}
