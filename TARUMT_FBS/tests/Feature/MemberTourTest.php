<?php

/** Author: TAR UMT FBS team (M1-M4) */

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Member;
use App\Models\Payment;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MemberTourTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DemoSeeder::class);
    }

    public function test_member_home_has_the_tour_and_shows_it_automatically(): void
    {
        $member = User::where('email', 'demo@student.tarc.edu.my')->firstOrFail();

        $this->actingAs($member)->get(route('home'))
            ->assertOk()
            ->assertSee('id="member-tour"', false)
            ->assertSee('role="dialog"', false)
            ->assertSee('aria-labelledby="member-tour-title-1"', false)
            ->assertSee('data-tour-auto', false)
            ->assertSee('Step 1 of 4')
            ->assertSee('Book a court')
            ->assertSee('from your start time until 15 minutes after')
            ->assertSee('up to 2 hours before the start time')
            ->assertSee('>Skip</button>', false)
            ->assertSee('>Next</button>', false);
    }

    public function test_home_does_not_pop_the_tour_over_a_payment_the_member_owes(): void
    {
        $friend = User::where('email', 'demo@student.tarc.edu.my')->firstOrFail();
        $owner = User::create(['name' => 'Court Owner', 'email' => 'owner@student.tarc.edu.my', 'password' => 'password', 'status' => 'active']);
        $ownerMember = Member::create(['user_id' => $owner->id, 'member_no' => 'M9001', 'joined_at' => now(), 'email' => $owner->email]);
        $booking = Booking::create([
            'member_id' => $ownerMember->user_id,
            'unit_id' => Booking::first()->unit_id,
            'booking_as' => 'alumni',
            'starts_at' => today()->addDay()->setTime(9, 0),
            'ends_at' => today()->addDay()->setTime(10, 0),
            'status' => 'pending',
            'qr_token' => Str::random(32),
        ]);
        $payment = Payment::create(['booking_id' => $booking->id, 'type' => 'booking', 'status' => 'pending', 'subtotal' => 10, 'discount' => 0, 'sst' => 0.6, 'fee' => 2, 'amount' => 12.6, 'due_at' => now()->addMinutes(10)]);
        $payment->shares()->create(['member_id' => $friend->id, 'amount' => 6.3, 'status' => 'pending']);

        $this->actingAs($friend)->get(route('home'))
            ->assertOk()
            ->assertSee('Pay your share')
            ->assertDontSee('data-tour-auto', false);
    }

    public function test_member_bottom_nav_has_a_payments_tab(): void
    {
        $member = User::where('email', 'demo@student.tarc.edu.my')->firstOrFail();

        $html = $this->actingAs($member)->get(route('booking.my-bookings'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/bottom-nav d-md-none.*?' . preg_quote(route('payment.history'), '/') . '/s', $html);
    }

    public function test_bottom_nav_has_no_refunds_tab_and_keeps_payments_active_on_refunds(): void
    {
        $member = User::where('email', 'demo@student.tarc.edu.my')->firstOrFail();

        $html = $this->actingAs($member)->get(route('payment.refunds'))->assertOk()->getContent();
        preg_match('/bottom-nav d-md-none.*?<\/nav>/s', $html, $nav);

        $this->assertStringNotContainsString(route('payment.refunds'), $nav[0]);
        $this->assertMatchesRegularExpression('/href="' . preg_quote(route('payment.history'), '/') . '" class="rail-link active"/', $nav[0]);
    }

    public function test_other_member_pages_do_not_load_the_tour(): void
    {
        $member = User::where('email', 'demo@student.tarc.edu.my')->firstOrFail();

        $this->actingAs($member)->get(route('booking.my-bookings'))
            ->assertOk()
            ->assertDontSee('member-tour', false);
    }

    public function test_profile_has_the_show_tour_again_button(): void
    {
        $member = User::where('email', 'demo@student.tarc.edu.my')->firstOrFail();

        $this->actingAs($member)->get(route('member.profile'))
            ->assertOk()
            ->assertSee('data-bs-target="#member-tour"', false)
            ->assertSee('Show the tour again')
            ->assertSee('id="member-tour"', false)
            ->assertDontSee('data-tour-auto', false);
    }

    public function test_admin_and_guests_do_not_get_the_tour(): void
    {
        $admin = User::where('email', 'admin@tarc.edu.my')->firstOrFail();

        $this->actingAs($admin)->get(route('admin-home'))
            ->assertOk()
            ->assertDontSee('member-tour', false);

        auth()->logout();

        foreach (['landing', 'login', 'facility.browse'] as $page) {
            $this->get(route($page))
                ->assertOk()
                ->assertDontSee('member-tour', false);
        }
    }
}
