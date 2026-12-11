<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Booking;
use App\Models\Member;
use App\Models\OpenMatch;
use App\Models\Price;
use App\Models\PromoCode;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_creates_the_demo_data(): void
    {
        $this->seed(DemoSeeder::class);

        $member = $this->demoMember();

        $this->assertNotNull($member);
        $this->assertNotNull($member->studentProfile);
        $this->assertCount(4, $member->bookings);
        $this->assertNotNull($this->demoAdmin());
        $this->assertSame(2, PromoCode::count());
    }

    public function test_demo_seeder_can_run_twice_without_duplicates(): void
    {
        $this->seed(DemoSeeder::class);
        $tokens = Booking::orderBy('id')->pluck('qr_token');
        $this->seed(DemoSeeder::class);

        $this->assertEquals($tokens, Booking::orderBy('id')->pluck('qr_token'));
        $this->assertSame(4, User::count());
        $this->assertSame(3, Member::count());
        $this->assertSame(1, Admin::count());
        $this->assertSame(5, Unit::count());
        $this->assertSame(12, Price::count());
        $this->assertSame(0, Price::whereIn('role', ['student', 'staff'])->where('amount', '>', 0)->count());
        $this->assertSame(2, Price::where('role', 'alumni')->where('amount', '>', 0)->count());
        $this->assertSame(7, Booking::count());
        $this->assertSame(1, OpenMatch::count());
        $this->assertSame(2, PromoCode::count());
    }

    public function test_demo_admin_is_a_super_admin_after_reseeding(): void
    {
        $this->seed(DemoSeeder::class);
        $admin = User::where('email', 'admin@tarc.edu.my')->first()->admin;
        $grantedAt = $admin->granted_at;
        $admin->update(['role' => Admin::ROLE_FACILITY_ADMIN, 'must_change_password' => true]);

        $this->seed(DemoSeeder::class);

        $admin->refresh();
        $this->assertSame(Admin::ROLE_SUPER_ADMIN, $admin->role);
        $this->assertFalse($admin->must_change_password);
        $this->assertEquals($grantedAt, $admin->granted_at);
        $this->assertSame(1, Admin::where('user_id', $admin->user_id)->count());
    }

    public function test_reseeding_keeps_a_confirmed_demo_alumni_booking(): void
    {
        $this->seed(DemoSeeder::class);
        $booking = Booking::where('booking_as', 'alumni')->firstOrFail();
        $booking->update(['status' => 'confirmed']);

        $this->seed(DemoSeeder::class);

        $this->assertSame(7, Booking::count());
        $this->assertSame('confirmed', $booking->fresh()->status);
    }

    public function test_reseeding_keeps_the_decided_event_request(): void
    {
        $this->seed(DemoSeeder::class);
        $request = Booking::where('purpose', 'Inter-faculty badminton friendly')->firstOrFail();
        $request->update(['status' => 'cancelled', 'reject_reason' => 'Hall is closed']);

        $this->seed(DemoSeeder::class);

        $this->assertSame(7, Booking::count());
        $this->assertSame('cancelled', $request->fresh()->status);
    }
}
