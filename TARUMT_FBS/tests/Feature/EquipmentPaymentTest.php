<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Equipment;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Tests\TestCase;

class EquipmentPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DemoSeeder::class);
        $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->firstOrFail());
        config(['services.stripe.key' => null, 'services.stripe.secret' => null]);

        Http::fake([
            '*/api/booking-details*' => Http::response(['status' => 200, 'status_message' => 'Booking Found', 'data' => ['status' => 'confirmed', 'players' => 2]]),
            '*/api/member/eligibility*' => Http::response(['status' => 200, 'status_message' => 'Member Found', 'data' => ['accountStatus' => 'active', 'banned' => false, 'banUntil' => null]]),
        ]);
    }

    protected function tearDown(): void
    {
        ApiRequestor::setHttpClient(null);

        parent::tearDown();
    }

    private function equipmentPayment(): Payment
    {
        $booking = $this->demoMember()->bookings()->first();
        $booking->update([
            'booking_as' => 'student',
            'status' => 'confirmed',
            'starts_at' => now()->addDays(3)->setTime(19, 0),
            'ends_at' => now()->addDays(3)->setTime(20, 0),
        ]);

        $racket = Equipment::create(['facility_id' => $booking->unit->facility_id, 'name' => 'Racket', 'stock' => 10, 'rental_price' => 3.50]);

        $payment = Payment::create([
            'booking_id' => $booking->id,
            'type' => 'equipment',
            'status' => 'pending',
            'subtotal' => 7.00,
            'discount' => 0,
            'sst' => 0,
            'fee' => 0,
            'amount' => 7.00,
            'due_at' => now()->addMinutes(15),
        ]);

        Rental::create([
            'booking_id' => $booking->id,
            'equipment_id' => $racket->id,
            'payment_id' => $payment->id,
            'quantity' => 2,
            'unit_price' => 3.50,
        ]);

        return $payment;
    }

    private function fakeStripe(Payment $payment)
    {
        config(['services.stripe.secret' => 'sk_test_fake']);

        $session = [
            'id' => 'cs_test_equipment',
            'object' => 'checkout.session',
            'url' => 'https://checkout.stripe.test/cs_test_equipment',
            'payment_status' => 'paid',
            'status' => 'complete',
            'amount_total' => 700,
            'metadata' => ['payment_id' => (string) $payment->id],
            'payment_intent' => [
                'id' => 'pi_test_equipment',
                'object' => 'payment_intent',
                'latest_charge' => [
                    'id' => 'ch_test_equipment',
                    'object' => 'charge',
                    'created' => now()->timestamp,
                    'payment_method_details' => ['type' => 'card', 'card' => ['last4' => '4242']],
                ],
            ],
        ];

        $client = new class($session) implements ClientInterface {
            public array $calls = [];

            public function __construct(private array $session)
            {
            }

            public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
            {
                $this->calls[] = [$method, $absUrl, $params];

                return [json_encode($this->session), 200, []];
            }
        };

        ApiRequestor::setHttpClient($client);

        return $client;
    }

    public function test_gateway_sends_an_equipment_payment_to_its_own_pay_page(): void
    {
        $payment = $this->equipmentPayment();

        $this->get('/checkout/gateway?payment=' . $payment->id)
            ->assertRedirect(route('payment.checkout', ['payment' => $payment->id]));

        $this->get('/checkout?payment=' . $payment->id)
            ->assertOk()
            ->assertSee('Pay for equipment rental')
            ->assertSee('2 × Racket')
            ->assertSee('RM7.00')
            ->assertSee('GrabPay')
            ->assertDontSee('Promo code')
            ->assertDontSee('Split the bill');
    }

    public function test_pay_charges_the_equipment_amount(): void
    {
        $payment = $this->equipmentPayment();
        $client = $this->fakeStripe($payment);

        $this->post('/checkout/gateway', ['payment_id' => $payment->id, 'method' => 'card'])
            ->assertRedirect('https://checkout.stripe.test/cs_test_equipment');

        $params = $client->calls[array_key_last($client->calls)][2];
        $facility = $payment->booking->unit->facility->name . ' ' . $payment->booking->unit->name;

        $this->assertSame(700, $params['line_items'][0]['price_data']['unit_amount']);
        $this->assertSame('TAR UMT · Equipment rental · ' . $facility . ' · ' . $payment->booking->starts_at->format('D j M H:i'), $params['line_items'][0]['price_data']['product_data']['name']);
        $this->assertSame('cs_test_equipment', $payment->fresh()->reference);
    }

    public function test_success_marks_the_equipment_payment_paid_and_leaves_the_booking_alone(): void
    {
        $payment = $this->equipmentPayment();
        $payment->update(['reference' => 'cs_test_equipment']);
        $this->fakeStripe($payment);

        $this->get('/checkout/success?session_id=cs_test_equipment')
            ->assertOk()
            ->assertSee('Equipment rental paid');

        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('confirmed', $payment->booking->fresh()->status);
    }

    public function test_sync_command_marks_the_equipment_payment_paid(): void
    {
        $payment = $this->equipmentPayment();
        $payment->update(['reference' => 'cs_test_equipment']);
        $this->fakeStripe($payment);

        $this->artisan('payments:sync-stripe')->assertSuccessful();

        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('confirmed', $payment->booking->fresh()->status);
    }

    public function test_a_paid_equipment_payment_opened_again_goes_to_its_receipt(): void
    {
        $payment = $this->equipmentPayment();
        $payment->update(['status' => 'paid', 'method' => 'card', 'card_last4' => '4242', 'receipt_no' => 'RCP-20261209-00001', 'paid_at' => now()]);
        $receipt = route('payment.receipt', ['payment' => $payment->id]);

        $this->get('/checkout?payment=' . $payment->id)->assertRedirect($receipt)->assertSessionHas('status', 'Already paid. You were not charged again.');
        $this->get('/checkout/gateway?payment=' . $payment->id)->assertRedirect($receipt);

        $this->get($receipt)->assertOk()->assertSee('Equipment rental');
    }

    public function test_history_pay_link_for_a_pending_equipment_payment_opens_the_equipment_page(): void
    {
        $payment = $this->equipmentPayment();

        $this->get('/payments')->assertOk()->assertSee(route('payment.gateway', ['payment' => $payment->id]));
        $this->followingRedirects()->get(route('payment.gateway', ['payment' => $payment->id]))->assertSee('Pay for equipment rental');
    }

    public function test_someone_elses_equipment_payment_returns_404(): void
    {
        $payment = $this->equipmentPayment();
        $user = User::create(['name' => 'Other Student', 'email' => 'other@student.tarc.edu.my', 'password' => 'password', 'status' => 'active']);
        $other = Member::create(['user_id' => $user->id, 'member_no' => 'M0002', 'joined_at' => now(), 'email' => $user->email]);
        $payment->booking->update(['member_id' => $other->user_id]);

        $this->get('/checkout?payment=' . $payment->id)->assertNotFound();
        $this->get('/checkout/gateway?payment=' . $payment->id)->assertNotFound();
        $this->post('/checkout/gateway', ['payment_id' => $payment->id, 'method' => 'card'])->assertNotFound();
    }
}
