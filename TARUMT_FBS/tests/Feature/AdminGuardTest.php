<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Payment;
use App\Models\PromoCode;
use App\Models\Refund;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Tests\TestCase;

class AdminGuardTest extends TestCase
{
    use RefreshDatabase;

    private array $pages = [
        '/admin/reports',
        '/admin/promo-codes',
        '/admin/refunds',
        '/admin/reports/export.csv?type=revenue&from=2026-11-01&to=2026-12-07',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DemoSeeder::class);
    }

    private function pendingRefund(): Refund
    {
        $payment = Payment::create([
            'booking_id' => Member::current()->bookings()->first()->id,
            'type' => 'booking',
            'status' => 'paid',
            'subtotal' => 15.00,
            'discount' => 0,
            'sst' => 0.90,
            'fee' => 2.00,
            'amount' => 17.90,
            'method' => 'card',
            'card_last4' => '4242',
            'reference' => 'pi_test_123',
            'receipt_no' => 'RCP-20261207-00001',
            'paid_at' => now(),
        ]);

        return Refund::create([
            'payment_id' => $payment->id,
            'amount' => $payment->amount,
            'reason' => 'Court was flooded',
            'status' => 'pending',
            'requested_at' => now(),
        ]);
    }

    private function promoCode(): PromoCode
    {
        return PromoCode::create([
            'code' => 'GUARD10',
            'discount_type' => 'percent',
            'discount_value' => 10,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth()->startOfSecond(),
        ]);
    }

    private function assertPromoCodeUntouched(PromoCode $promo): void
    {
        $fresh = $promo->fresh();

        $this->assertSame('GUARD10', $fresh->code);
        $this->assertSame('10.00', $fresh->discount_value);
        $this->assertTrue($promo->ends_at->equalTo($fresh->ends_at));
    }

    private function promoUpdatePayload(PromoCode $promo): array
    {
        return [
            'code' => 'HACKED50',
            'discount_type' => 'percent',
            'discount_value' => 50,
            'starts_at' => $promo->starts_at->toDateTimeString(),
            'ends_at' => now()->addYear()->toDateTimeString(),
        ];
    }

    public function test_guest_cannot_update_or_deactivate_a_promo_code(): void
    {
        $promo = $this->promoCode();

        $this->put('/admin/promo-codes/' . $promo->id, $this->promoUpdatePayload($promo))->assertRedirect(route('admin-login'));
        $this->post('/admin/promo-codes/' . $promo->id . '/deactivate')->assertRedirect(route('admin-login'));

        $this->assertPromoCodeUntouched($promo);
    }

    public function test_member_cannot_update_or_deactivate_a_promo_code(): void
    {
        $promo = $this->promoCode();
        $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->first());

        $this->put('/admin/promo-codes/' . $promo->id, $this->promoUpdatePayload($promo))->assertRedirect(route('admin-login'));
        $this->post('/admin/promo-codes/' . $promo->id . '/deactivate')->assertRedirect(route('admin-login'));

        $this->assertPromoCodeUntouched($promo);
    }

    public function test_guest_cannot_approve_a_refund(): void
    {
        $refund = $this->pendingRefund();
        config(['services.stripe.secret' => 'sk_test_fake']);

        $client = new class implements ClientInterface {
            public $calls = [];

            public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
            {
                $this->calls[] = [$method, $absUrl, $params];

                return [json_encode(['id' => 're_test_1', 'object' => 'refund', 'status' => 'succeeded']), 200, []];
            }
        };

        ApiRequestor::setHttpClient($client);

        try {
            $this->post('/admin/refunds/' . $refund->id . '/approve')->assertRedirect(route('admin-login'));
            $this->post('/admin/refunds/' . $refund->id . '/reject')->assertRedirect(route('admin-login'));
        } finally {
            ApiRequestor::setHttpClient(null);
        }

        $this->assertCount(0, $client->calls);
        $this->assertSame('pending', $refund->fresh()->status);
        $this->assertNull($refund->fresh()->reviewed_by);
    }

    public function test_guest_is_sent_to_the_admin_login(): void
    {
        foreach ($this->pages as $page) {
            $this->get($page)->assertRedirect(route('admin-login'));
        }

        $this->post('/admin/promo-codes', [])->assertRedirect(route('admin-login'));
    }

    public function test_member_cannot_open_admin_pages(): void
    {
        $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->first());

        foreach ($this->pages as $page) {
            $this->get($page)->assertRedirect(route('admin-login'));
        }
    }

    public function test_admin_can_open_admin_pages(): void
    {
        $this->actingAs(User::where('email', 'admin@tarc.edu.my')->first());

        foreach ($this->pages as $page) {
            $this->get($page)->assertOk();
        }
    }
}
