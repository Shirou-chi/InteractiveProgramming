<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

namespace Database\Seeders;

use App\Models\Category;
use App\Models\DamageReport;
use App\Models\Facility;
use App\Models\Price;
use App\Models\Unit;
use Illuminate\Database\Seeder;

class TarumtFacilitySeeder extends Seeder
{
    public function run(): void
    {
        $this->dropMockFacilities();

        foreach ($this->facilities() as $data) {
            $this->seedFacility($data);
        }
    }

    private function dropMockFacilities(): void
    {
        foreach ([['Football Field', 'Skyfield Arena'], ['Basketball full court', 'Outdoor Facilities']] as [$name, $building]) {
            $facility = Facility::where('name', $name)->where('building', $building)->first();

            if ($facility === null || $facility->bookings()->exists()) {
                continue;
            }

            if (DamageReport::whereIn('unit_id', $facility->units()->pluck('id'))->exists()) {
                continue;
            }

            $facility->closures()->delete();
            $facility->units()->delete();
            $facility->prices()->delete();
            $facility->equipment()->delete();
            $facility->delete();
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
                'allow_alumni' => isset($data['prices']['alumni']),
                'allow_public' => isset($data['prices']['public']),
                'photo' => $data['photo'],
                'gallery_photos' => Facility::STOCK_GALLERY[$data['photo']] ?? null,
            ]
        );

        [$names, $minPax, $maxPax] = $data['units'];

        foreach ($names as $name) {
            Unit::updateOrCreate(
                ['facility_id' => $facility->id, 'name' => $name],
                ['floor' => $data['floor'], 'min_pax' => $minPax, 'max_pax' => $maxPax, 'is_active' => true]
            );
        }

        $facility->units()->whereNotIn('name', $names)->whereDoesntHave('bookings')->update(['is_active' => false]);

        $facility->prices()->whereNotIn('role', array_keys($data['prices']))->delete();

        foreach ($data['prices'] as $role => $amount) {
            foreach (['weekday', 'weekend'] as $dayType) {
                Price::updateOrCreate(
                    ['facility_id' => $facility->id, 'role' => $role, 'day_type' => $dayType],
                    ['amount' => $amount]
                );
            }
        }
    }

    private function facilities(): array
    {
        $members = ['student' => 0, 'staff' => 0];
        $courts = fn (int $count) => array_map(fn ($i) => 'Court ' . $i, range(1, $count));

        return [
            ['name' => 'Badminton', 'category' => 'Sports', 'building' => 'Sports Complex', 'floor' => 'Ground Floor', 'mode' => 'unit', 'opens' => '09:00', 'closes' => '21:00', 'photo' => 'badminton1.jpg', 'units' => [['Court 1', 'Court 2', 'Court 3', 'Court 4', 'Court 6'], 2, 8], 'prices' => $members + ['alumni' => 15, 'public' => 25]],
            ['name' => 'Squash', 'category' => 'Sports', 'building' => 'Sports Complex', 'floor' => 'Ground Floor', 'mode' => 'unit', 'opens' => '09:00', 'closes' => '21:00', 'photo' => 'squash.jpg', 'units' => [$courts(3), 1, 6], 'prices' => $members + ['alumni' => 40, 'public' => 70]],
            ['name' => 'Gymnasium', 'category' => 'Fitness', 'building' => 'Sports Complex', 'floor' => '1st Floor', 'mode' => 'shared', 'opens' => '09:00', 'closes' => '21:00', 'photo' => 'gym2.jpg', 'units' => [['Gym floor 1'], 1, 20], 'prices' => $members + ['alumni' => 2.50]],
            ['name' => 'Tennis', 'category' => 'Sports', 'building' => 'Sports Complex', 'floor' => 'Roof Top', 'mode' => 'unit', 'opens' => '09:00', 'closes' => '21:00', 'photo' => 'tennis1.jpg', 'units' => [$courts(2), 1, 8], 'prices' => $members + ['alumni' => 10, 'public' => 20]],
            ['name' => 'Pickleball', 'category' => 'Sports', 'building' => 'Sports Complex', 'floor' => 'Roof Top', 'mode' => 'unit', 'opens' => '09:00', 'closes' => '21:00', 'photo' => 'pickleball-sportcomplex1.jpg', 'units' => [$courts(4), 2, 8], 'prices' => $members + ['alumni' => 20]],
            ['name' => 'Futsal', 'category' => 'Sports', 'building' => 'Skyfield Arena', 'floor' => '6th Floor', 'mode' => 'unit', 'opens' => '09:00', 'closes' => '21:00', 'photo' => 'futsal1.jpg', 'units' => [$courts(1), 10, 15], 'prices' => $members + ['alumni' => 125, 'public' => 150]],
            ['name' => 'Pickleball', 'category' => 'Sports', 'building' => 'Skyfield Arena', 'floor' => '6th Floor', 'mode' => 'unit', 'opens' => '09:00', 'closes' => '21:00', 'photo' => 'pickleball1.jpg', 'units' => [$courts(4), 2, 4], 'prices' => $members + ['alumni' => 40, 'public' => 50]],
            ['name' => 'Track', 'category' => 'Fitness', 'building' => 'Skyfield Arena', 'floor' => '6th Floor', 'mode' => 'shared', 'opens' => '07:00', 'closes' => '22:00', 'photo' => 'track1.jpg', 'units' => [['Track 1'], 1, 300], 'prices' => ['staff' => 0, 'alumni' => 2, 'public' => 2]],
            ['name' => 'Football', 'category' => 'Sports', 'building' => 'Skyfield Arena', 'floor' => '6th Floor', 'mode' => 'unit', 'opens' => '09:00', 'closes' => '21:00', 'photo' => 'football1.jpg', 'units' => [['Football Field'], 1, 50], 'prices' => []],
            ['name' => 'Gymnasium', 'category' => 'Fitness', 'building' => 'Skyfield Arena', 'floor' => '1st Floor', 'mode' => 'shared', 'opens' => '09:00', 'closes' => '21:00', 'photo' => 'gym-arenaskyfield1.jpg', 'units' => [['Gym floor 1'], 1, 40], 'prices' => $members],
            ['name' => 'Swimming Pool', 'category' => 'Aquatics', 'building' => 'Club House', 'floor' => 'Ground Floor', 'mode' => 'shared', 'opens' => '09:00', 'closes' => '21:00', 'photo' => 'swimming2.jpg', 'units' => [['Pool 1'], 1, 50], 'prices' => $members + ['alumni' => 2.50]],
            ['name' => 'Squash', 'category' => 'Sports', 'building' => 'Club House', 'floor' => 'Ground Floor', 'mode' => 'unit', 'opens' => '09:00', 'closes' => '21:00', 'photo' => 'squash1.jpg', 'units' => [$courts(2), 1, 4], 'prices' => $members + ['alumni' => 10]],
            ['name' => 'Snooker', 'category' => 'Recreation', 'building' => 'Club House', 'floor' => 'Ground Floor', 'mode' => 'unit', 'opens' => '09:00', 'closes' => '21:00', 'photo' => 'snooker1.jpg', 'units' => [['Snooker'], 1, 6], 'prices' => $members],
            ['name' => 'Martial Art Foyer', 'category' => 'Sports', 'building' => 'Club House', 'floor' => 'Ground Floor', 'mode' => 'shared', 'opens' => '09:00', 'closes' => '21:00', 'photo' => 'martialartfoyer1.jpg', 'units' => [['Foyer 1'], 1, 30], 'prices' => $members],
            ['name' => 'Gymnasium', 'category' => 'Fitness', 'building' => 'Club House', 'floor' => 'Ground & 1st Floor', 'mode' => 'shared', 'opens' => '09:00', 'closes' => '21:00', 'photo' => 'gym1.jpg', 'units' => [['Gym floor 1'], 1, 20], 'prices' => $members + ['alumni' => 2.50]],
            ['name' => 'Karaoke Room', 'category' => 'Recreation', 'building' => 'Club House', 'floor' => '1st Floor', 'mode' => 'unit', 'opens' => '09:00', 'closes' => '21:00', 'photo' => 'karaoke.jpeg', 'units' => [['Karaoke Room'], 1, 10], 'prices' => $members],
            ['name' => 'Basketball 3x3', 'category' => 'Sports', 'building' => 'Outdoor Facilities', 'floor' => 'Ground Floor', 'mode' => 'unit', 'opens' => '09:00', 'closes' => '21:00', 'photo' => 'basketball3x31.jpg', 'units' => [$courts(1), 6, 10], 'prices' => $members + ['alumni' => 50, 'public' => 100]],
            ['name' => 'Basketball', 'category' => 'Sports', 'building' => 'Outdoor Facilities', 'floor' => 'Ground Floor', 'mode' => 'unit', 'opens' => '09:00', 'closes' => '21:00', 'photo' => 'basketballfull1.jpg', 'units' => [$courts(2), 1, 15], 'prices' => []],
            ['name' => 'Sports Complex (Whole Hall)', 'category' => 'Sports', 'building' => 'Sports Complex', 'floor' => 'Ground Floor', 'mode' => 'unit', 'opens' => '09:00', 'closes' => '21:00', 'photo' => null, 'units' => [['Whole hall'], 1, 200], 'prices' => []],
        ];
    }
}
