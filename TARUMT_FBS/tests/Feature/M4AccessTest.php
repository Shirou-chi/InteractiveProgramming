<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Tests\TestCase;

class M4AccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DemoSeeder::class);
    }

    public function test_guest_is_sent_to_login_from_member_pages(): void
    {
        foreach (['/checkout', '/payments', '/split/status', '/events/payment'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_guest_cannot_approve_a_refund(): void
    {
        $payment = Payment::create([
            'booking_id' => $this->demoMember()->bookings()->first()->id,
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
        $refund = Refund::create([
            'payment_id' => $payment->id,
            'amount' => $payment->amount,
            'reason' => 'Court was flooded',
            'status' => 'pending',
            'requested_at' => now(),
        ]);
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
        } finally {
            ApiRequestor::setHttpClient(null);
        }

        $this->assertCount(0, $client->calls);
        $this->assertSame('pending', $refund->fresh()->status);
        $this->assertSame('paid', $payment->fresh()->status);
    }

    public function test_member_cannot_open_admin_reports(): void
    {
        $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->firstOrFail());

        $this->get('/admin/reports')->assertForbidden();
    }

    public function test_demo_member_can_open_payment_history(): void
    {
        $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->firstOrFail());

        $this->get('/payments')->assertOk();
    }
}
