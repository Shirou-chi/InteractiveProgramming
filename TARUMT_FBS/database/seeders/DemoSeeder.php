<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\AlumniProfile;
use App\Models\Booking;
use App\Models\Category;
use App\Models\Facility;
use App\Models\Member;
use App\Models\OpenMatch;
use App\Models\Price;
use App\Models\PromoCode;
use App\Models\StudentProfile;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $memberUser = User::updateOrCreate(
            ['email' => 'demo@student.tarc.edu.my'],
            ['name' => 'Demo Student', 'password' => Hash::make('password'), 'status' => 'active', 'email_verified_at' => now()]
        );

        $member = Member::firstOrCreate(
            ['user_id' => $memberUser->id],
            ['member_no' => 'M0001', 'joined_at' => now(), 'email' => $memberUser->email]
        );

        StudentProfile::firstOrCreate(
            ['member_id' => $member->user_id],
            ['student_id' => '24WMR00001', 'programme' => 'Software Engineering']
        );

        $adminUser = User::updateOrCreate(
            ['email' => 'admin@tarc.edu.my'],
            ['name' => 'Demo Admin', 'password' => Hash::make('password'), 'status' => 'active', 'email_verified_at' => now()]
        );

        Admin::firstOrCreate(
            ['user_id' => $adminUser->id],
            ['granted_at' => now()]
        );

        $category = Category::firstOrCreate(['name' => 'Sports']);

        $facility = Facility::updateOrCreate(
            ['name' => 'Badminton'],
            [
                'category_id' => $category->id,
                'building' => 'Sports Complex',
                'booking_mode' => 'unit',
                'opens_at' => '08:00',
                'closes_at' => '22:00',
                'allow_alumni' => true,
            ]
        );

        $units = [];
        for ($i = 1; $i <= 4; $i++) {
            $units[] = Unit::updateOrCreate(
                ['facility_id' => $facility->id, 'name' => 'Court ' . $i],
                ['floor' => 'GF', 'min_pax' => 2, 'max_pax' => 4]
            );
        }

        Price::updateOrCreate(
            ['facility_id' => $facility->id, 'role' => 'student', 'day_type' => 'weekday'],
            ['amount' => 0]
        );

        Price::updateOrCreate(
            ['facility_id' => $facility->id, 'role' => 'alumni', 'day_type' => 'weekday'],
            ['amount' => 15]
        );

        Price::updateOrCreate(
            ['facility_id' => $facility->id, 'role' => 'student', 'day_type' => 'weekend'],
            ['amount' => 0]
        );

        Price::updateOrCreate(
            ['facility_id' => $facility->id, 'role' => 'alumni', 'day_type' => 'weekend'],
            ['amount' => 18]
        );

        Price::updateOrCreate(
            ['facility_id' => $facility->id, 'role' => 'staff', 'day_type' => 'weekday'],
            ['amount' => 0]
        );

        Price::updateOrCreate(
            ['facility_id' => $facility->id, 'role' => 'staff', 'day_type' => 'weekend'],
            ['amount' => 0]
        );

        $gym = Facility::firstOrCreate(
            ['name' => 'Gym'],
            [
                'category_id' => $category->id,
                'building' => 'Sports Complex',
                'booking_mode' => 'shared',
                'opens_at' => '08:00',
                'closes_at' => '22:00',
                'allow_alumni' => true,
            ]
        );

        Unit::firstOrCreate(
            ['facility_id' => $gym->id, 'name' => 'Gym floor'],
            ['floor' => '1F', 'min_pax' => 1, 'max_pax' => 20]
        );

        Price::firstOrCreate(
            ['facility_id' => $gym->id, 'role' => 'student', 'day_type' => 'weekday'],
            ['amount' => 0]
        );

        Price::firstOrCreate(
            ['facility_id' => $gym->id, 'role' => 'staff', 'day_type' => 'weekday'],
            ['amount' => 0]
        );

        Price::firstOrCreate(
            ['facility_id' => $gym->id, 'role' => 'alumni', 'day_type' => 'weekday'],
            ['amount' => 8]
        );

        Price::firstOrCreate(
            ['facility_id' => $gym->id, 'role' => 'student', 'day_type' => 'weekend'],
            ['amount' => 0]
        );

        Price::firstOrCreate(
            ['facility_id' => $gym->id, 'role' => 'staff', 'day_type' => 'weekend'],
            ['amount' => 0]
        );

        Price::firstOrCreate(
            ['facility_id' => $gym->id, 'role' => 'alumni', 'day_type' => 'weekend'],
            ['amount' => 10]
        );

        for ($i = 0; $i < 3; $i++) {
            $startsAt = today()->addDays($i + 1)->setTime(19, 0);

            $booking = Booking::firstOrNew(
                ['member_id' => $member->user_id, 'unit_id' => $units[$i]->id]
            );

            $booking->booking_as = 'student';
            $booking->starts_at = $startsAt;
            $booking->ends_at = $startsAt->copy()->addHour();
            $booking->status = 'confirmed';
            $booking->qr_token ??= Str::random(32);
            $booking->save();
        }

        $eventStartsAt = today()->addDays(30)->setTime(9, 0);

        $event = Booking::firstOrNew(
            ['member_id' => $member->user_id, 'unit_id' => $units[3]->id]
        );

        $event->booking_as = 'student';
        $event->starts_at = $eventStartsAt;
        $event->ends_at = $eventStartsAt->copy()->setTime(13, 0);
        $event->status = 'confirmed';
        $event->purpose = 'Club tournament';
        $event->approved_by = $adminUser->id;
        $event->qr_token ??= Str::random(32);
        $event->save();

        $secondUser = User::updateOrCreate(
            ['email' => 'demo2@student.tarc.edu.my'],
            ['name' => 'Demo Student Two', 'password' => Hash::make('password'), 'status' => 'active', 'email_verified_at' => now()]
        );

        $secondMember = Member::firstOrCreate(
            ['user_id' => $secondUser->id],
            ['member_no' => 'M9002', 'joined_at' => now(), 'email' => $secondUser->email]
        );

        StudentProfile::firstOrCreate(
            ['member_id' => $secondMember->user_id],
            ['student_id' => '24WMR09002', 'programme' => 'Software Engineering']
        );

        $alumniUser = User::updateOrCreate(
            ['email' => 'demo.alumni@example.com'],
            ['name' => 'Demo Alumni', 'password' => Hash::make('password'), 'status' => 'active', 'email_verified_at' => now()]
        );

        $alumniMember = Member::firstOrCreate(
            ['user_id' => $alumniUser->id],
            ['member_no' => 'M9010', 'joined_at' => now(), 'email' => $alumniUser->email]
        );

        AlumniProfile::firstOrCreate(
            ['member_id' => $alumniMember->user_id],
            ['alumni_id' => 'A20-09003', 'graduation_year' => 2020, 'former_programme' => 'Software Engineering', 'verified_at' => now(), 'verified_by' => $adminUser->id]
        );

        $pendingStartsAt = today()->addDays(5)->setTime(10, 0);

        $pending = Booking::firstOrNew(
            ['member_id' => $alumniMember->user_id, 'unit_id' => $units[1]->id, 'status' => 'pending']
        );

        $pending->booking_as = 'alumni';
        $pending->starts_at = $pendingStartsAt;
        $pending->ends_at = $pendingStartsAt->copy()->addHour();
        $pending->qr_token ??= Str::random(32);
        $pending->save();

        $matchStartsAt = today()->addDays(2)->setTime(20, 0);

        $matchBooking = Booking::firstOrNew(
            ['member_id' => $secondMember->user_id, 'unit_id' => $units[3]->id]
        );

        $matchBooking->booking_as = 'student';
        $matchBooking->starts_at = $matchStartsAt;
        $matchBooking->ends_at = $matchStartsAt->copy()->addHour();
        $matchBooking->status = 'confirmed';
        $matchBooking->qr_token ??= Str::random(32);
        $matchBooking->save();

        OpenMatch::firstOrCreate(
            ['booking_id' => $matchBooking->id],
            ['status' => 'open', 'target_pax' => 4]
        );

        $requestStartsAt = today()->addDays(20)->setTime(14, 0);

        $request = Booking::firstOrNew(
            ['member_id' => $secondMember->user_id, 'unit_id' => $units[0]->id]
        );

        $request->booking_as = 'student';
        $request->starts_at = $requestStartsAt;
        $request->ends_at = $requestStartsAt->copy()->setTime(18, 0);
        $request->status = 'pending';
        $request->purpose = 'Inter-faculty badminton friendly';
        $request->qr_token ??= Str::random(32);
        $request->save();

        PromoCode::updateOrCreate(
            ['code' => 'WELCOME10'],
            ['discount_type' => 'percent', 'discount_value' => 10, 'starts_at' => now(), 'ends_at' => now()->addMonths(3), 'max_uses' => 100]
        );

        PromoCode::updateOrCreate(
            ['code' => 'RM5OFF'],
            ['discount_type' => 'fixed', 'discount_value' => 5, 'starts_at' => now(), 'ends_at' => now()->addMonths(3), 'max_uses' => 100]
        );
    }
}
