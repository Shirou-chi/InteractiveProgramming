<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            ->assertSee('15 minutes before to 15 minutes after your start time')
            ->assertSee('up to 2 hours before the start time')
            ->assertSee('>Skip</button>', false)
            ->assertSee('>Next</button>', false);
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
