<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FacilitySearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DemoSeeder::class);
    }

    private function asMember()
    {
        return $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->first());
    }

    public function test_search_returns_name_type_and_url_for_matches(): void
    {
        $facility = Facility::where('name', 'Badminton')->first();

        $results = $this->asMember()->getJson('/facilities/search?q=badmin')->assertOk()->json('results');

        $this->assertNotEmpty($results);
        $this->assertSame(['name', 'type', 'url'], array_keys($results[0]));
        $this->assertSame('Facility', $results[0]['type']);
        $this->assertSame(route('facility.detail', $facility), $results[0]['url']);
    }

    public function test_search_finds_courts_and_returns_at_most_eight(): void
    {
        $results = $this->asMember()->getJson('/facilities/search?q=court')->assertOk()->json('results');

        $this->assertNotEmpty($results);
        $this->assertLessThanOrEqual(8, count($results));
        $this->assertSame('Court', $results[0]['type']);
    }

    public function test_short_or_empty_search_returns_nothing_and_junk_is_escaped(): void
    {
        $this->asMember()->getJson('/facilities/search')->assertOk()->assertJson(['results' => []]);
        $this->asMember()->getJson('/facilities/search?q=%25')->assertOk()->assertJson(['results' => []]);
        $this->asMember()->getJson('/facilities/search?q=' . str_repeat('a', 101))->assertStatus(422);
    }

    public function test_search_needs_a_member_login_and_is_throttled(): void
    {
        $this->getJson('/facilities/search?q=badminton')->assertUnauthorized();

        $this->asMember();

        foreach (range(1, 60) as $i) {
            $this->getJson('/facilities/search?q=badminton')->assertOk();
        }

        $this->getJson('/facilities/search?q=badminton')->assertStatus(429);
    }

    public function test_header_search_is_a_combobox_for_members(): void
    {
        $this->asMember()->get('/home')
            ->assertOk()
            ->assertSee('data-search="' . route('facility.search') . '"', false)
            ->assertSee('role="combobox"', false)
            ->assertSee('aria-expanded="false"', false)
            ->assertSee('aria-controls="strip-search-list"', false)
            ->assertSee('role="listbox"', false);
    }
}
