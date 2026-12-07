<?php

namespace Tests\Feature;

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
            ->assertSessionHasErrors('code');
    }

    public function test_update_changes_the_code_and_keeps_its_own_code_valid(): void
    {
        $promo = PromoCode::where('code', 'WELCOME10')->first();

        $this->put('/admin/promo-codes/' . $promo->id, $this->validData(['code' => 'WELCOME10', 'discount_value' => 25]))
            ->assertRedirect('/admin/promo-codes')
            ->assertSessionHasNoErrors();

        $this->assertSame('25.00', $promo->fresh()->discount_value);
    }

    public function test_deactivate_sets_the_end_date_to_now(): void
    {
        $promo = PromoCode::where('code', 'WELCOME10')->first();

        $this->post('/admin/promo-codes/' . $promo->id . '/deactivate')
            ->assertRedirect('/admin/promo-codes');

        $this->assertTrue($promo->fresh()->ends_at->lte(now()));
    }

    public function test_deactivate_a_scheduled_code_keeps_start_before_end(): void
    {
        $promo = PromoCode::where('code', 'WELCOME10')->first();
        $promo->update(['starts_at' => now()->addMonth(), 'ends_at' => now()->addMonths(2)]);

        $this->post('/admin/promo-codes/' . $promo->id . '/deactivate');

        $promo = $promo->fresh();
        $this->assertTrue($promo->starts_at->lte($promo->ends_at));
    }

    public function test_edit_with_a_bad_id_still_loads_the_page(): void
    {
        $this->get('/admin/promo-codes?edit[]=1')->assertOk();
    }
}
