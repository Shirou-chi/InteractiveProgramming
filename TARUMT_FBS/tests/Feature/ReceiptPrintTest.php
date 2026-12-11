<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace Tests\Feature;

use App\Http\Controllers\PaymentHistoryController;
use App\Models\Member;
use App\Models\Payment;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReceiptPrintTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DemoSeeder::class);
        $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->firstOrFail());
    }

    private function paidPayment(): Payment
    {
        $booking = $this->demoMember()->bookings()->first();
        $booking->update(['starts_at' => '2026-12-10 14:00:00', 'ends_at' => '2026-12-10 15:00:00']);

        return Payment::create([
            'booking_id' => $booking->id,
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
    }

    private function otherMember(): Member
    {
        $user = User::create(['name' => 'Other Student', 'email' => 'other@student.tarc.edu.my', 'password' => 'password', 'status' => 'active']);

        return Member::create(['user_id' => $user->id, 'member_no' => 'M0002', 'joined_at' => now(), 'email' => $user->email]);
    }

    public function test_receipt_has_print_button_and_calendar_link(): void
    {
        $payment = $this->paidPayment();

        $this->get('/payments/' . $payment->id . '/receipt')
            ->assertOk()
            ->assertSee('target="_blank"', false)
            ->assertSee(e(route('payment.receipt', ['payment' => $payment, 'print' => 1])), false)
            ->assertDontSee('onclick="window.print()"', false)
            ->assertDontSee('window.addEventListener', false)
            ->assertSee('Google Calendar')
            ->assertSee(route('payment.calendar', $payment))
            ->assertDontSee('href="#"', false)
            ->assertSee('BK-' . str_pad($payment->booking_id, 5, '0', STR_PAD_LEFT))
            ->assertDontSee('Booking #' . $payment->booking_id);
    }

    public function test_receipt_has_a_hidden_frame_print_script(): void
    {
        $payment = $this->paidPayment();

        $this->get('/payments/' . $payment->id . '/receipt')
            ->assertOk()
            ->assertSee('data-print-frame', false)
            ->assertSee("document.createElement('iframe')", false);
    }

    public function test_print_flag_renders_only_the_receipt_without_the_app_layout(): void
    {
        $payment = $this->paidPayment();

        $this->get('/payments/' . $payment->id . '/receipt?print=1')
            ->assertOk()
            ->assertSee('RCP-20261207-00001')
            ->assertSee('RM17.90')
            ->assertSee('Print this page')
            ->assertDontSee('app-rail-col', false)
            ->assertDontSee('bottom-nav', false)
            ->assertDontSee('Add to calendar');
    }

    public function test_print_page_is_404_for_others(): void
    {
        $payment = $this->paidPayment();
        $payment->booking->update(['member_id' => $this->otherMember()->user_id]);

        $this->get('/payments/' . $payment->id . '/receipt?print=1')->assertNotFound();
    }

    public function test_google_calendar_url_uses_utc_dates(): void
    {
        $payment = $this->paidPayment();
        $payment->booking->unit->facility->update(['building' => 'Block A']);

        $url = PaymentHistoryController::googleCalendarUrl($payment->booking->fresh());

        $this->assertStringStartsWith('https://calendar.google.com/calendar/render?action=TEMPLATE', $url);
        $this->assertStringContainsString('dates=20261210T060000Z%2F20261210T070000Z', $url);
        $this->assertStringContainsString('text=Badminton+Court+1+booking', $url);
        $this->assertStringContainsString('location=Block+A', $url);
    }

    public function test_receipt_page_reads_as_a_receipt_not_a_payment_confirmation(): void
    {
        $payment = $this->paidPayment();

        $this->get('/payments/' . $payment->id . '/receipt')
            ->assertOk()
            ->assertSee('<title>Receipt RCP-20261207-00001', false)
            ->assertSee('<h1 class="mb-2">Receipt RCP-20261207-00001</h1>', false)
            ->assertSee('Print or save PDF')
            ->assertDontSee('is yours')
            ->assertDontSee('sent to')
            ->assertDontSee('sample SST');
    }

    public function test_receipt_shows_the_booking_qr_only_when_confirmed(): void
    {
        $payment = $this->paidPayment();
        $booking = $payment->booking;

        $booking->update(['status' => 'confirmed']);
        $this->get('/payments/' . $payment->id . '/receipt')
            ->assertOk()
            ->assertSee('data-qr="' . $booking->qr_token . '"', false)
            ->assertDontSee('bi-qr-code', false);

        $booking->update(['status' => 'pending']);
        $this->get('/payments/' . $payment->id . '/receipt')
            ->assertOk()
            ->assertDontSee('data-qr="' . $booking->qr_token . '"', false);
    }

    public function test_calendar_file_for_own_paid_payment(): void
    {
        $payment = $this->paidPayment();
        $payment->booking->unit->facility->update(['building' => "Block A, Level 2\r\nWing B"]);

        $response = $this->get('/payments/' . $payment->id . '/calendar.ics')->assertOk();

        $this->assertStringStartsWith('text/calendar', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('booking-' . $payment->booking_id . '.ics', $response->headers->get('Content-Disposition'));

        $body = $response->getContent();
        $this->assertStringContainsString("DTSTART:20261210T060000Z\r\n", $body);
        $this->assertStringContainsString("DTEND:20261210T070000Z\r\n", $body);
        $this->assertStringContainsString('SUMMARY:Badminton Court 1 booking', $body);
        $this->assertStringContainsString('LOCATION:Block A\, Level 2\nWing B', $body);
        $this->assertSame(substr_count($body, "\r\n"), substr_count($body, "\r"));
    }

    public function test_calendar_is_404_for_others_and_unpaid(): void
    {
        $unpaid = $this->paidPayment();
        $unpaid->update(['status' => 'pending', 'receipt_no' => null]);
        $this->get('/payments/' . $unpaid->id . '/calendar.ics')->assertNotFound();

        $other = $this->paidPayment();
        $other->update(['receipt_no' => 'RCP-OTHER-00001']);
        $other->booking->update(['member_id' => $this->otherMember()->user_id]);
        $this->get('/payments/' . $other->id . '/calendar.ics')->assertNotFound();
    }
}
