<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Booking;
use App\Models\Category;
use App\Models\Member;
use App\Models\Payment;
use App\Models\PaymentShare;
use App\Models\Penalty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelRelationshipsTest extends TestCase
{
    use RefreshDatabase;

    public function test_models_are_linked_both_ways(): void
    {
        $user = User::factory()->create();
        $member = Member::create(['user_id' => $user->id, 'member_no' => 'M0001', 'joined_at' => now()]);
        $member->studentProfile()->create(['student_id' => '24WMR00001', 'programme' => 'Software Engineering']);

        $admin = Admin::create(['user_id' => User::factory()->create()->id, 'granted_at' => now()]);

        $category = Category::create(['name' => 'Sports']);
        $facility = $category->facilities()->create([
            'name' => 'Badminton Hall',
            'building' => 'Block K',
            'booking_mode' => 'unit',
            'opens_at' => '08:00',
            'closes_at' => '22:00',
        ]);
        $unit = $facility->units()->create(['name' => 'Court 1', 'floor' => 'G', 'min_pax' => 2, 'max_pax' => 4]);
        $facility->admins()->attach($admin);

        $booking = Booking::create([
            'member_id' => $member->user_id,
            'unit_id' => $unit->id,
            'booking_as' => 'student',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHour(),
            'status' => 'confirmed',
            'qr_token' => 'qr-token-0001',
        ]);

        $payment = Payment::create([
            'booking_id' => $booking->id,
            'amount' => 20,
            'status' => 'paid',
            'type' => 'full',
            'subtotal' => 18,
            'sst' => 1.5,
            'fee' => 0.5,
        ]);
        $share = PaymentShare::create(['payment_id' => $payment->id, 'member_id' => $member->user_id, 'amount' => 20, 'status' => 'paid']);

        $penalty = Penalty::create([
            'booking_id' => $booking->id,
            'member_id' => $member->user_id,
            'amount' => 10,
            'reason' => 'No show',
            'type' => 'fee',
            'status' => 'unpaid',
        ]);
        $penaltyPayment = Payment::create([
            'booking_id' => $booking->id,
            'penalty_id' => $penalty->id,
            'amount' => 10,
            'status' => 'paid',
            'type' => 'full',
            'subtotal' => 10,
            'sst' => 0,
            'fee' => 0,
        ]);

        $this->assertTrue($user->member->is($member));
        $this->assertTrue($member->user->is($user));
        $this->assertSame('Software Engineering', $member->studentProfile->programme);
        $this->assertTrue($member->studentProfile->member->is($member));

        $this->assertTrue($booking->member->user->is($user));
        $this->assertTrue($member->bookings->contains($booking));
        $this->assertTrue($unit->facility->is($facility));
        $this->assertTrue($booking->unit->is($unit));

        $this->assertTrue($facility->admins->contains($admin));
        $this->assertTrue($admin->facilities->contains($facility));

        $this->assertTrue($payment->shares->contains($share));
        $this->assertTrue($share->payment->is($payment));
        $this->assertTrue($share->member->is($member));

        $this->assertTrue($booking->penalty->is($penalty));
        $this->assertTrue($penalty->booking->is($booking));
        $this->assertTrue($penalty->payments->contains($penaltyPayment));
        $this->assertTrue($penaltyPayment->penalty->is($penalty));
        $this->assertCount(2, $booking->payments);
    }
}
