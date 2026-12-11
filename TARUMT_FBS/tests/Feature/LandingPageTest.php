<?php

/** Author: TAR UMT FBS team (M1-M4) */

namespace Tests\Feature;

use App\Models\Facility;
use Database\Seeders\DemoSeeder;
use Database\Seeders\FacilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DemoSeeder::class);
        $this->seed(FacilitySeeder::class);
    }

    public function test_guest_sees_real_venues_and_facilities(): void
    {
        $total = Facility::count();
        $venues = Facility::distinct()->count('building');

        $this->get('/')
            ->assertOk()
            ->assertSee("KL Setapak · {$total} facilities in {$venues} venues", false)
            ->assertSee('Skyfield Arena')
            ->assertSee('Club House')
            ->assertSee('Swimming Pool')
            ->assertSee('Karaoke Room')
            ->assertSee('Basketball full court');
    }

    public function test_made_up_examples_are_gone(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee('Tarcian Run')
            ->assertDontSee('CoQ class')
            ->assertDontSee('Badminton Hall')
            ->assertDontSee('RM17.90');
    }

    public function test_links_point_to_real_pages_and_the_preview_has_no_buttons(): void
    {
        $facility = Facility::where('booking_mode', 'unit')->orderBy('id')->first();

        $html = $this->get('/')
            ->assertOk()
            ->assertSee("See today's times", false)
            ->assertSee(route('facility.browse'), false)
            ->assertSee(route('booking.grid', $facility), false)
            ->getContent();

        $preview = substr($html, strpos($html, 'example day'), strpos($html, "See today's times") - strpos($html, 'example day'));
        $this->assertStringNotContainsString('<button', $preview);
    }

    public function test_guest_is_sent_to_login_from_the_times_link(): void
    {
        $facility = Facility::where('booking_mode', 'unit')->orderBy('id')->first();

        $this->get(route('booking.grid', $facility))->assertRedirect(route('login'));
    }
}
