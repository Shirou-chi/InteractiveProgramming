<?php

/** Author: Low Jwen Siong (M3 Booking & Queue) */

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminLiveListTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-07 10:00:00');
        $this->seed(DemoSeeder::class);
        $this->actingAs(User::where('email', 'admin@tarc.edu.my')->first());
    }

    public function test_check_in_today_json_follows_the_page(): void
    {
        for ($i = 0; $i < 7; $i++) {
            Booking::create([
                'member_id' => $this->demoMember()->user_id,
                'unit_id' => Unit::where('name', 'Court 1')->first()->id,
                'booking_as' => 'student',
                'starts_at' => today()->setTime(8 + $i, 0),
                'ends_at' => today()->setTime(9 + $i, 0),
                'status' => 'confirmed',
                'qr_token' => Str::random(32),
            ]);
        }

        $this->get('/admin/check-in')->assertOk()->assertSee('data-live-today="/admin/check-in/today"', false);

        $first = $this->getJson('/admin/check-in/today')->assertOk()->assertJson(['total' => 7, 'late' => 2]);
        $this->assertStringContainsString('1–5 of 7', $first->json('html'));
        $this->assertStringContainsString('Mark 2 no-shows', $first->json('html'));
        $this->assertStringContainsString('/admin/check-in?page=2', $first->json('html'));

        $second = $this->getJson('/admin/check-in/today?page=2')->assertOk()->assertJson(['total' => 7]);
        $this->assertStringContainsString('6–7 of 7', $second->json('html'));
    }

    public function test_pending_events_json_returns_the_list_and_count(): void
    {
        $event = Booking::whereNotNull('purpose')->where('status', 'pending')->whereNull('approved_by')->firstOrFail();
        $event->update(['purpose' => '<b>Club night</b>']);

        $this->get('/admin/events')->assertOk()->assertSee('data-live-pending="/admin/events/pending?booking=' . $event->id . '&amp;page=1"', false);

        $response = $this->getJson('/admin/events/pending?booking=' . $event->id)->assertOk()->assertJson(['count' => 1]);
        $this->assertStringContainsString('Pending · 1', $response->json('html'));
        $this->assertStringContainsString('&lt;b&gt;Club night&lt;/b&gt;', $response->json('html'));
        $this->assertStringContainsString('aria-current="true"', $response->json('html'));
    }

    public function test_pending_events_are_split_into_pages_of_eight(): void
    {
        $template = Booking::whereNotNull('purpose')->where('status', 'pending')->whereNull('approved_by')->firstOrFail();

        foreach (range(1, 9) as $day) {
            $template->replicate()->fill([
                'purpose' => 'Extra event ' . $day,
                'starts_at' => $template->starts_at->copy()->addDays($day),
                'ends_at' => $template->ends_at->copy()->addDays($day),
            ])->save();
        }

        $this->get('/admin/events')->assertOk()
            ->assertSee('Pending · 10')
            ->assertSee('1–8 of 10')
            ->assertDontSee('Extra event 9');

        $last = Booking::where('purpose', 'Extra event 9')->firstOrFail();
        $this->get('/admin/events?booking=' . $last->id)->assertOk()
            ->assertSee('9–10 of 10')
            ->assertSee('Extra event 9')
            ->assertSee('aria-current="true"', false);

        $page = $this->getJson('/admin/events/pending?page=2')->assertOk()->assertJson(['count' => 10]);
        $this->assertStringContainsString('9–10 of 10', $page->json('html'));
    }

    public function test_member_cannot_read_the_live_lists(): void
    {
        $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->first());

        $this->getJson('/admin/check-in/today')->assertForbidden();
        $this->getJson('/admin/events/pending')->assertForbidden();
    }
}
