<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\PromoCode;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PromoCodeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DemoSeeder::class);
        $this->actingAs(User::where('email', 'admin@tarc.edu.my')->firstOrFail());
    }

    private function validData(array $changes = []): array
    {
        return array_merge([
            'code' => 'RAYA20',
            'discount_type' => 'percent',
            'discount_value' => 20,
            'starts_at' => '2027-04-01 00:00:00',
            'ends_at' => '2027-04-14 00:00:00',
            'max_uses' => 50,
        ], $changes);
    }

    public function test_list_shows_seeded_codes(): void
    {
        $this->get('/admin/promo-codes')
            ->assertOk()
            ->assertSee('WELCOME10')
            ->assertSee('RM5OFF');
    }

    public function test_store_creates_a_valid_code(): void
    {
        $this->post('/admin/promo-codes', $this->validData())
            ->assertRedirect('/admin/promo-codes')
            ->assertSessionHas('status');

        $this->assertDatabaseHas('promo_codes', ['code' => 'RAYA20', 'max_uses' => 50]);
    }

    public function test_store_rejects_a_duplicate_code(): void
    {
        $this->post('/admin/promo-codes', $this->validData(['code' => 'WELCOME10']))
            ->assertSessionHasErrors('code');

        $this->assertSame(2, PromoCode::count());
    }

    public function test_store_rejects_a_percent_over_100(): void
    {
        $this->post('/admin/promo-codes', $this->validData(['discount_value' => 150]))
            ->assertSessionHasErrors('discount_value');

        $this->assertSame(2, PromoCode::count());
    }

    public function test_store_rejects_an_end_date_before_the_start_date(): void
    {
        $this->post('/admin/promo-codes', $this->validData(['ends_at' => '2027-03-01 00:00:00']))
            ->assertSessionHasErrors('ends_at');

        $this->assertSame(2, PromoCode::count());
    }

    public function test_store_rejects_a_lowercase_code(): void
    {
        $this->post('/admin/promo-codes', $this->validData(['code' => 'raya20']))
            ->assertSessionHasErrors(['code' => 'Use capital letters and numbers only, like SPRING10.']);
    }

    public function test_errors_are_plain_and_linked_to_their_inputs(): void
    {
        $this->from('/admin/promo-codes')
            ->followingRedirects()
            ->post('/admin/promo-codes', $this->validData(['discount_value' => 150, 'ends_at' => '2027-03-01 00:00:00']))
            ->assertSee("A percent discount can't be more than 100.")
            ->assertSee('The end must be after the start.')
            ->assertSee('aria-invalid="true" aria-describedby="value-error"', false)
            ->assertSee('aria-invalid="true" aria-describedby="ends-error"', false)
            ->assertDontSee('aria-describedby="new-code-error"', false);
    }

    public function test_update_changes_the_code_and_keeps_its_own_code_valid(): void
    {
        $promo = PromoCode::where('code', 'WELCOME10')->first();

        $this->put('/admin/promo-codes/' . $promo->id, $this->validData(['code' => 'WELCOME10', 'discount_value' => 25]))
            ->assertRedirect('/admin/promo-codes?page=1')
            ->assertSessionHasNoErrors();

        $this->assertSame('25.00', $promo->fresh()->discount_value);
    }

    public function test_deactivate_closes_the_window_so_the_code_stops_working(): void
    {
        $promo = PromoCode::where('code', 'WELCOME10')->first();

        $this->post('/admin/promo-codes/' . $promo->id . '/deactivate')
            ->assertRedirect('/admin/promo-codes?page=1');

        $this->assertSame('Deactivated', $promo->fresh()->status());
        $this->assertTrue($promo->fresh()->starts_at->gte($promo->fresh()->ends_at));
    }

    public function test_reactivate_brings_a_deactivated_code_back_with_its_end_date(): void
    {
        $promo = PromoCode::where('code', 'WELCOME10')->first();
        $endsAt = $promo->ends_at;

        $this->post('/admin/promo-codes/' . $promo->id . '/deactivate');
        $this->get('/admin/promo-codes')->assertSee('Reactivate');

        $this->post('/admin/promo-codes/' . $promo->id . '/reactivate', ['page' => 2])
            ->assertRedirect('/admin/promo-codes?page=2')
            ->assertSessionHas('status');

        $this->assertSame('Active', $promo->fresh()->status());
        $this->assertTrue($endsAt->equalTo($promo->fresh()->ends_at));
    }

    public function test_reactivate_sends_an_ended_code_to_the_edit_form(): void
    {
        $promo = PromoCode::where('code', 'WELCOME10')->first();
        $this->post('/admin/promo-codes/' . $promo->id . '/deactivate');
        $this->travelTo($promo->ends_at->copy()->addDay());

        $this->post('/admin/promo-codes/' . $promo->id . '/reactivate')
            ->assertRedirect('/admin/promo-codes?page=1&edit=' . $promo->id)
            ->assertSessionHasErrors('code');
    }

    public function test_status_comes_from_the_dates_and_uses(): void
    {
        $promo = PromoCode::where('code', 'WELCOME10')->first();
        $promo->update(['starts_at' => now()->subDay(), 'ends_at' => now()->addDay(), 'max_uses' => 1]);
        $this->assertSame('Active', $promo->status());

        $promo->update(['starts_at' => now()->addDay(), 'ends_at' => now()->addDays(2)]);
        $this->assertSame('Scheduled', $promo->status());

        $promo->update(['starts_at' => now()->subWeek(), 'ends_at' => now()->subDay()]);
        $this->assertSame('Expired', $promo->status());

        $promo->update(['starts_at' => now()->subDay(), 'ends_at' => now()->addDay()]);
        $booking = $this->demoMember()->bookings()->first();
        Payment::create(['booking_id' => $booking->id, 'promo_code_id' => $promo->id, 'type' => 'booking', 'status' => 'paid', 'subtotal' => 10, 'discount' => 1, 'sst' => 0.54, 'fee' => 2, 'amount' => 11.54, 'paid_at' => now()]);
        $this->assertSame('Used up', $promo->fresh()->status());

        $this->get('/admin/promo-codes')->assertSee('Used up');
    }

    public function test_deactivate_a_scheduled_code_keeps_start_before_end(): void
    {
        $promo = PromoCode::where('code', 'WELCOME10')->first();
        $promo->update(['starts_at' => now()->addMonth(), 'ends_at' => now()->addMonths(2)]);

        $this->post('/admin/promo-codes/' . $promo->id . '/deactivate');

        $promo = $promo->fresh();
        $this->assertTrue($promo->starts_at->lte($promo->ends_at));
    }

    public function test_deactivate_asks_a_specific_question(): void
    {
        $this->get('/admin/promo-codes')
            ->assertSee('data-confirm-title="Deactivate WELCOME10?" data-confirm="Members can\'t use it from now."', false);
    }

    public function test_a_deactivated_code_is_labelled_deactivated_not_expired(): void
    {
        $promo = PromoCode::where('code', 'WELCOME10')->first();

        $this->post('/admin/promo-codes/' . $promo->id . '/deactivate');
        $this->travel(5)->minutes();

        $this->get('/admin/promo-codes')
            ->assertSee('Deactivated')
            ->assertDontSee('Expired')
            ->assertDontSee('Deactivate WELCOME10?');

        PromoCode::where('code', 'RM5OFF')->first()->update(['starts_at' => now()->subWeek(), 'ends_at' => now()->subDay()]);

        $this->get('/admin/promo-codes')->assertSee('Expired');
    }

    public function test_edit_link_jumps_to_the_form_and_marks_the_row(): void
    {
        $promo = PromoCode::where('code', 'WELCOME10')->first();

        $response = $this->get('/admin/promo-codes?edit=' . $promo->id)
            ->assertSee('edit=' . $promo->id . '#new-title', false)
            ->assertSee('inputmode="decimal"', false)
            ->assertSee('inputmode="numeric"', false);

        $this->assertMatchesRegularExpression('/<tr class="position-relative table-active"\s+aria-current="true"\s*>/', $response->getContent());
    }

    public function test_edit_mode_has_a_new_code_link_that_keeps_the_filters(): void
    {
        $promo = PromoCode::where('code', 'WELCOME10')->first();

        $this->get('/admin/promo-codes?edit=' . $promo->id . '&sort=code')
            ->assertOk()
            ->assertSee('Edit code')
            ->assertSee('bi-plus-lg', false)
            ->assertSee('href="' . route('payment.admin.promo-codes', ['sort' => 'code']) . '"', false)
            ->assertSee('stretched-link', false);

        $this->get('/admin/promo-codes')->assertDontSee('bi-plus-lg', false);
    }

    public function test_edit_with_a_bad_id_still_loads_the_page(): void
    {
        $this->get('/admin/promo-codes?edit[]=1')->assertOk();
    }

    public function test_list_shows_ten_per_page_and_counts_every_live_code(): void
    {
        for ($i = 1; $i <= 9; $i++) {
            PromoCode::create([
                'code' => 'PAGE' . $i,
                'discount_type' => 'percent',
                'discount_value' => 5,
                'starts_at' => now()->subWeek(),
                'ends_at' => $i <= 4 ? now()->subDay() : now()->addWeek(),
            ]);
        }

        $this->get('/admin/promo-codes')
            ->assertOk()
            ->assertViewHas('codes', fn ($codes) => $codes->count() === 10 && $codes->total() === 11)
            ->assertSee('7 codes live.')
            ->assertSee('1–10 of 11')
            ->assertSee('PAGE9')
            ->assertDontSee('WELCOME10');

        $this->get('/admin/promo-codes?page=2')
            ->assertOk()
            ->assertViewHas('codes', fn ($codes) => $codes->count() === 1)
            ->assertSee('7 codes live.')
            ->assertSee('11–11 of 11')
            ->assertSee('WELCOME10');
    }

    public function test_update_and_deactivate_keep_the_page(): void
    {
        $code = PromoCode::where('code', 'WELCOME10')->firstOrFail();

        $this->put('/admin/promo-codes/' . $code->id, $this->validData(['code' => 'WELCOME10', 'page' => 2]))
            ->assertRedirect('/admin/promo-codes?page=2');

        $this->post('/admin/promo-codes/' . $code->id . '/deactivate', ['page' => 2])
            ->assertRedirect('/admin/promo-codes?page=2');

        $this->post('/admin/promo-codes/' . $code->id . '/deactivate', ['page' => '-5'])
            ->assertRedirect('/admin/promo-codes?page=1');
    }
}
