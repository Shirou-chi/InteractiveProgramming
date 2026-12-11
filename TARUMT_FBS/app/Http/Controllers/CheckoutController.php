<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Member;
use App\Models\Payment;
use App\Models\PaymentShare;
use App\Models\Price;
use App\Models\PromoCode;
use App\Observers\NotificationCenter;
use App\Services\BookingRules;
use App\Services\BookingServiceClient;
use App\Services\EligibilityClient;
use App\Services\EmailService;
use App\Services\AvailabilityService;
use App\Services\OpenMatchSeats;
use App\Services\RefundService;
use App\States\BookingContext;
use App\Strategies\PaymentContext;
use App\Strategies\StripeCardPayment;
use App\Strategies\StripeFpxPayment;
use App\Strategies\StripeGrabPayPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;

class CheckoutController extends Controller
{
    const CANCELLED_MESSAGE = 'This booking was cancelled. Any refund for it is shown below.';

    const CANCELLED_WHILE_PAYING_MESSAGE = 'This booking was cancelled while you were paying, so your payment is being refunded.';

    const OLD_SESSION_REFUNDED_MESSAGE = 'You paid on a payment page that was already closed, so that payment is being refunded.';

    const SESSION_CHECK_FAILED_MESSAGE = "We couldn't check your earlier payment session, please try again.";

    const PAYMENT_START_FAILED_MESSAGE = "We couldn't start the payment. Please try again in a few minutes.";

    const PROMO_TOO_SMALL = "This promo would make the total below RM2.00, which we can't charge online.";

    public function show(Request $request)
    {
        $request->validate(['promo' => ['nullable', 'string', 'max:32']]);

        if ($request->filled('payment')) {
            return $this->showPart($request->integer('payment'));
        }

        if ($request->filled('booking')) {
            $booking = $this->findBooking($request->integer('booking'));
        } else {
            $booking = Member::current()?->bookings()->where('status', '!=', 'cancelled')
                ->where(function ($query) {
                    $query->whereNotIn('booking_as', ['student', 'staff'])->orWhereNotNull('purpose');
                })
                ->whereDoesntHave('payments', function ($query) {
                    $query->where('status', 'paid');
                })
                ->whereDoesntHave('payments', function ($query) {
                    $query->where('status', 'pending')->has('shares');
                })
                ->orderBy('starts_at')
                ->first();

            if (! $booking) {
                return view('payment.checkout', ['booking' => null]);
            }
        }

        if ($booking->purpose) {
            return redirect()->route('payment.event-deposit', ['booking' => $booking->id]);
        }

        if ($this->isPaid($booking)) {
            return redirect()->route('payment.checkout')->with('status', 'That booking is already paid.');
        }

        $split = $this->splitRedirect($booking);

        if ($split) {
            return $split;
        }

        $service = BookingServiceClient::details($booking->id);
        $refused = $this->refusal($service);

        if ($refused) {
            return view('payment.checkout', compact('booking', 'refused'));
        }

        $code = $request->input('promo');
        $promo = null;
        $promoError = null;

        if ($code) {
            $promo = $this->findPromo($code, $booking->id);

            if (! $promo) {
                $promoError = $code . " isn't a valid promo code right now. Your price hasn't changed.";
            }
        }

        $breakdown = $this->breakdown($booking, $promo);

        if ($promo && $this->belowStripeMinimum($breakdown)) {
            $promo = null;
            $promoError = self::PROMO_TOO_SMALL;
            $breakdown = $this->breakdown($booking, null);
        }

        $splitPlayers = $booking->bookingParticipants()->count() + 1;
        $splitEach = intdiv((int) round($breakdown['amount'] * 100), $splitPlayers) / 100;
        $players = max($service['players'] ?? 1, $booking->openMatch?->target_pax ?? 0);
        $seat = null;

        if (OpenMatchSeats::applies($booking, $breakdown['amount'])) {
            $seat = [
                'mine' => OpenMatchSeats::hostSen($breakdown['amount'], $booking->openMatch->target_pax) / 100,
                'players' => $booking->openMatch->target_pax,
                'min' => $booking->unit->min_pax,
            ];
        }

        return view('payment.checkout', compact('booking', 'breakdown', 'promo', 'code', 'promoError', 'service', 'players', 'splitPlayers', 'splitEach', 'seat'));
    }

    private function showPart($id)
    {
        $payment = $this->findPayment($id);

        if ($payment->status === 'paid') {
            return $this->alreadyPaid($payment);
        }

        if ($payment->status !== 'pending') {
            abort(404);
        }

        if ($payment->shares()->exists()) {
            return redirect()->route('payment.split-status', ['payment' => $payment->id]);
        }

        if (! in_array($payment->type, ['deposit', 'balance', 'equipment'])) {
            return redirect()->to($this->payUrl($payment));
        }

        $blocked = $this->blocked($payment);

        if ($blocked) {
            return $blocked;
        }

        $booking = $payment->booking;

        $breakdown = [
            'day_type' => $booking->starts_at->isWeekend() ? 'weekend' : 'weekday',
            'hours' => $booking->totalHours(),
            'subtotal' => (float) $payment->subtotal,
            'discount' => (float) $payment->discount,
            'sst' => (float) $payment->sst,
            'fee' => (float) $payment->fee,
            'amount' => (float) $payment->amount,
        ];

        return view('payment.checkout', ['booking' => $booking, 'part' => $payment, 'breakdown' => $breakdown, 'promo' => null, 'service' => null]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'booking_id' => ['required', 'integer'],
            'promo_code' => ['nullable', 'string', 'max:32'],
        ]);

        $payment = $this->preparePayment($data);

        if (! $payment instanceof Payment) {
            return $payment;
        }

        if ($request->boolean('split')) {
            return redirect()->route('payment.split-pick', ['payment' => $payment->id]);
        }

        return redirect()->to($this->payUrl($payment));
    }

    private function splitRedirect(Booking $booking)
    {
        $split = $booking->payments()->where('status', 'pending')->has('shares')->first();

        if ($split && (! $booking->openMatch || $booking->isHeldOpenMatch())) {
            return redirect()->route('payment.split-status', ['payment' => $split->id]);
        }

        return null;
    }

    private function preparePayment($data)
    {
        $booking = $this->findBooking($data['booking_id']);

        if ($booking->purpose) {
            return redirect()->route('payment.event-deposit', ['booking' => $booking->id]);
        }

        if ($this->isPaid($booking)) {
            return redirect()->route('payment.checkout')->with('status', 'That booking is already paid.');
        }

        if ($this->refusal(BookingServiceClient::details($booking->id))) {
            return redirect()->route('payment.checkout', ['booking' => $booking->id]);
        }

        $promo = null;

        if (! empty($data['promo_code'])) {
            $promo = $this->findPromo($data['promo_code'], $booking->id);

            if (! $promo) {
                return redirect()->route('payment.checkout', ['booking' => $booking->id, 'promo' => $data['promo_code']]);
            }
        }

        $split = $this->splitRedirect($booking);

        if ($split) {
            return $split;
        }

        $breakdown = $this->breakdown($booking, $promo);

        if ($breakdown['subtotal'] <= 0) {
            return $this->freeBooking($booking->id);
        }

        if ($promo && $this->belowStripeMinimum($breakdown)) {
            return redirect()->route('payment.checkout', ['booking' => $booking->id])->with('error', self::PROMO_TOO_SMALL);
        }

        $seatMode = OpenMatchSeats::applies($booking, $breakdown['amount']);

        if ($seatMode && Booking::heldOpenMatch()->where('member_id', $booking->member_id)->where('id', '!=', $booking->id)->count() >= BookingRules::MAX_UNPAID_HOLDS) {
            return redirect()->route('payment.checkout', ['booking' => $booking->id])
                ->with('error', 'You already have ' . BookingRules::MAX_UNPAID_HOLDS . ' open matches waiting for players. Wait for one to fill up or cancel one first.');
        }

        $old = $booking->payments()->where('type', 'booking')->where('status', 'pending')->first();
        $stop = $this->expireSession($old?->reference);

        if ($stop) {
            return $stop;
        }

        if ($old && ! $seatMode) {
            $oldSeat = $old->shares()->where('member_id', $booking->member_id)->where('status', 'pending')->first();
            $stop = $this->expireSession($oldSeat?->reference);

            if ($stop) {
                return $stop;
            }
        }

        $payment = DB::transaction(function () use ($booking, $breakdown, $promo, $seatMode) {
            if ($promo && $this->promoUsedUp(PromoCode::lockForUpdate()->find($promo->id), $booking->id)) {
                return null;
            }

            $payment = Payment::updateOrCreate(
                ['booking_id' => $booking->id, 'type' => 'booking', 'status' => 'pending'],
                [
                    'subtotal' => $breakdown['subtotal'],
                    'discount' => $breakdown['discount'],
                    'sst' => $breakdown['sst'],
                    'fee' => $breakdown['fee'],
                    'amount' => $breakdown['amount'],
                    'promo_code_id' => $promo?->id,
                    'due_at' => now()->addMinutes(15),
                ]
            );

            if ($seatMode) {
                $payment->shares()->updateOrCreate(
                    ['member_id' => $booking->member_id, 'status' => 'pending'],
                    ['amount' => OpenMatchSeats::hostSen($breakdown['amount'], $booking->openMatch->target_pax) / 100]
                );
            } else {
                $payment->shares()->where('member_id', $booking->member_id)->where('status', 'pending')->delete();
            }

            if ($breakdown['amount'] <= 0) {
                $payment->update([
                    'status' => 'paid',
                    'method' => 'promo',
                    'reference' => null,
                    'receipt_no' => 'RCP-' . date('Ymd') . '-' . str_pad($payment->id, 5, '0', STR_PAD_LEFT),
                    'paid_at' => now(),
                ]);
            }

            return $payment;
        });

        if (! $payment) {
            return redirect()->route('payment.checkout', ['booking' => $booking->id, 'promo' => $data['promo_code']]);
        }

        if ($payment->status === 'paid') {
            $slotTaken = $this->confirmBooking($booking);

            if ($slotTaken) {
                return redirect()->route('payment.history')->with('error', $slotTaken);
            }

            return redirect()->route('payment.receipt', ['payment' => $payment->id])->with('status', 'Paid in full by promo code');
        }

        return $payment;
    }

    public function gateway(Request $request)
    {
        $payment = $this->findPayment($request->integer('payment'));

        if ($payment->status === 'paid') {
            return $this->alreadyPaid($payment);
        }

        if ($payment->status !== 'pending') {
            abort(404);
        }

        if ($payment->shares()->exists()) {
            return redirect()->route('payment.split-status', ['payment' => $payment->id]);
        }

        $blocked = $this->blocked($payment);

        if ($blocked) {
            return $blocked;
        }

        return redirect()->to($this->payUrl($payment));
    }

    public function pay(Request $request)
    {
        $data = $request->validate([
            'payment_id' => ['nullable', 'integer', 'required_without:booking_id'],
            'booking_id' => ['nullable', 'integer'],
            'promo_code' => ['nullable', 'string', 'max:32'],
            'method' => ['nullable', 'in:card,fpx,grabpay'],
        ]);

        if (empty($data['payment_id'])) {
            $payment = $this->preparePayment($data);

            if (! $payment instanceof Payment) {
                return $payment;
            }
        } else {
            $payment = $this->findPayment($data['payment_id']);
        }

        if ($payment->status === 'paid') {
            return $this->alreadyPaid($payment);
        }

        if ($payment->status !== 'pending') {
            abort(404);
        }

        $mySeat = $payment->booking->openMatch ? $payment->shares()->where('member_id', $payment->booking->member_id)->where('status', 'pending')->first() : null;

        if ($mySeat && ! OpenMatchSeats::applies($payment->booking, $payment->amount) && $payment->shares()->where('status', 'paid')->doesntExist()) {
            $stop = $this->expireSession($mySeat->reference);

            if ($stop) {
                return $stop;
            }

            $mySeat->delete();
            $mySeat = null;
        }

        if ($mySeat) {
            return app(SplitPaymentController::class)->payShare($request, $mySeat->id);
        }

        if ($payment->shares()->exists()) {
            return redirect()->route('payment.split-status', ['payment' => $payment->id]);
        }

        $blocked = $this->blocked($payment);

        if ($blocked) {
            return $blocked;
        }

        if (empty($data['method'])) {
            return redirect()->to($this->payUrl($payment))->withErrors(['method' => 'Pick how you want to pay.']);
        }

        $notAllowed = $this->eligibilityError();

        if ($notAllowed) {
            return redirect()->to($this->payUrl($payment))->withErrors(['member' => $notAllowed]);
        }

        if ($payment->promo_code_id) {
            $promoUsedUp = DB::transaction(function () use ($payment) {
                return $this->promoUsedUp(PromoCode::lockForUpdate()->find($payment->promo_code_id), $payment->booking_id);
            });

            if ($promoUsedUp) {
                return redirect()->route('payment.checkout', ['booking' => $payment->booking_id])
                    ->with('error', 'That promo code has no uses left. Please check out again.');
            }
        }

        if (! config('services.stripe.secret')) {
            Log::warning('Stripe secret key is not set, so payment ' . $payment->id . ' could not start.');

            return redirect()->to($this->payUrl($payment))
                ->withErrors(['stripe' => self::PAYMENT_START_FAILED_MESSAGE]);
        }

        $stop = $this->expireSession($payment->reference);

        if ($stop) {
            return $stop;
        }

        $context = new PaymentContext($this->strategyFor($data['method']));

        try {
            $session = $context->executePayment((float) $payment->amount, $this->lineItemName($payment), ['payment_id' => $payment->id]);
        } catch (ApiErrorException $e) {
            Log::warning('Stripe could not start payment ' . $payment->id . ': ' . $e->getMessage());

            return redirect()->to($this->payUrl($payment))
                ->withErrors(['stripe' => self::PAYMENT_START_FAILED_MESSAGE]);
        }

        $saved = DB::transaction(function () use ($payment, $session, $data) {
            $fresh = Payment::lockForUpdate()->find($payment->id);

            if ($fresh->status !== 'pending' || $fresh->shares()->exists()) {
                return false;
            }

            if ($fresh->type === 'equipment') {
                $deadline = $fresh->due_at ?: $fresh->created_at?->copy()->addMinutes(AvailabilityService::PENDING_HOLD_MINUTES);

                if ($deadline && $deadline->lte(now())) {
                    return false;
                }
            }

            $fresh->update(['method' => $data['method'], 'reference' => $session->id]);

            return true;
        });

        if (! $saved) {
            $this->expireSession($session->id);

            return redirect()->route('payment.history')
                ->with('warning', 'This payment changed while you were starting to pay. Please check it again.');
        }

        return redirect()->away($session->url);
    }

    public function cancelled(Request $request)
    {
        if ($request->filled('share_id')) {
            $share = PaymentShare::where('member_id', Member::current()?->user_id)->find($request->integer('share_id'));

            if (! $share) {
                abort(404);
            }

            return redirect()->route('payment.split-status', ['payment' => $share->payment_id])
                ->with('warning', 'Payment cancelled. You have not been charged.');
        }

        $payment = $this->findPayment($request->integer('payment_id'));

        if ($payment->status === 'paid') {
            return $this->alreadyPaid($payment);
        }

        if ($payment->status !== 'pending') {
            abort(404);
        }

        if ($payment->shares()->exists()) {
            return redirect()->route('payment.split-status', ['payment' => $payment->id]);
        }

        $payUrl = $this->payUrl($payment);

        return view('payment.cancelled', compact('payment', 'payUrl'));
    }

    public function success(Request $request)
    {
        if (! $request->filled('session_id') || ! config('services.stripe.secret')) {
            abort(404);
        }

        $stripe = new StripeClient(config('services.stripe.secret'));

        try {
            $session = $stripe->checkout->sessions->retrieve($request->input('session_id'), [
                'expand' => ['payment_intent.latest_charge'],
            ]);
        } catch (ApiErrorException $e) {
            abort(404);
        }

        if (isset($session->metadata->share_id)) {
            return $this->shareSuccess($session);
        }

        $payment = Payment::with('booking.unit.facility')
            ->whereHas('booking', function ($query) {
                $query->where('member_id', Member::current()?->user_id);
            })
            ->find((int) $session->metadata->payment_id);

        if (! $payment || $session->payment_status !== 'paid') {
            abort(404);
        }

        [$outcome, $slotTaken] = $this->completePayment($payment, $session);

        if ($outcome === 'refund') {
            return $this->refundOldSession($session);
        }

        if ($outcome === 'mismatch') {
            abort(404);
        }

        if ($outcome === 'cancelled_refunded') {
            return redirect()->route('payment.history')->with('warning', self::CANCELLED_WHILE_PAYING_MESSAGE);
        }

        if ($outcome === 'cancelled') {
            return redirect()->route('payment.history')->with('warning', self::CANCELLED_MESSAGE);
        }

        if ($outcome === 'closed') {
            return redirect()->route('payment.history')->with('error', 'This payment is ' . $payment->status . ', so the booking was not confirmed.');
        }

        $payment->load('booking.unit.facility', 'booking.member.user', 'promoCode', 'rentalItems.equipment');

        return view('payment.success', compact('payment', 'slotTaken'));
    }

    public function completePayment(Payment $payment, $session)
    {
        if ($payment->reference !== $session->id && $payment->reference !== $session->payment_intent->id) {
            return ['refund', null];
        }

        if ($session->amount_total !== (int) round($payment->amount * 100)) {
            return ['mismatch', null];
        }

        if ($payment->type === 'equipment' && $payment->status === 'expired') {
            return ['refund', null];
        }

        $deadline = $payment->due_at ?: $payment->created_at?->copy()->addMinutes(AvailabilityService::PENDING_HOLD_MINUTES);
        $chargeCreatedAt = $session->payment_intent->latest_charge->created ?? null;
        $paidAfterHold = $payment->type === 'equipment'
            && $deadline
            && $chargeCreatedAt
            && $chargeCreatedAt > $deadline->timestamp;

        $justPaid = DB::transaction(function () use ($payment, $session, $paidAfterHold) {
            $fresh = Payment::lockForUpdate()->find($payment->id);

            if ($fresh->type === 'equipment' && ($fresh->status === 'expired' || $paidAfterHold)) {
                if ($fresh->status === 'pending') {
                    $fresh->update(['status' => 'expired']);
                }

                $fresh->rentalItems()->whereNull('return_status')->update([
                    'return_status' => 'expired',
                    'updated_at' => now(),
                ]);

                return false;
            }

            if ($fresh->status !== 'pending') {
                return false;
            }

            $charge = $session->payment_intent->latest_charge;
            $method = $charge->payment_method_details->type;
            $cardLast4 = null;

            if ($method === 'card') {
                $cardLast4 = $charge->payment_method_details->card->last4;
            }

            $fresh->update([
                'status' => 'paid',
                'method' => $method,
                'card_last4' => $cardLast4,
                'reference' => $session->payment_intent->id,
                'receipt_no' => 'RCP-' . date('Ymd') . '-' . str_pad($fresh->id, 5, '0', STR_PAD_LEFT),
                'paid_at' => now(),
            ]);

            return true;
        });

        $payment->refresh();

        if ($payment->type === 'equipment' && $payment->status === 'expired') {
            return ['refund', null];
        }

        if ($payment->booking->status === 'cancelled') {
            if ($justPaid) {
                RefundService::refundBooking($payment->booking, 'Booking was cancelled while you were paying');

                return ['cancelled_refunded', null];
            }

            return ['cancelled', null];
        }

        if ($payment->status !== 'paid') {
            return ['closed', null];
        }

        if ($payment->type === 'equipment') {
            return ['paid', null];
        }

        return ['paid', $this->confirmBooking($payment->booking)];
    }

    private function shareSuccess($session)
    {
        $share = PaymentShare::with('payment.booking')
            ->where('member_id', Member::current()?->user_id)
            ->find((int) $session->metadata->share_id);

        if (! $share || $session->payment_status !== 'paid') {
            abort(404);
        }

        [$outcome, $slotTaken] = $this->completeShare($share, $session);

        if ($outcome === 'refund') {
            return $this->refundOldSession($session);
        }

        if ($outcome === 'mismatch') {
            abort(404);
        }

        if ($outcome === 'cancelled_refunded') {
            return redirect()->route('payment.history')->with('warning', self::CANCELLED_WHILE_PAYING_MESSAGE);
        }

        if ($outcome === 'cancelled') {
            return redirect()->route('payment.history')->with('warning', self::CANCELLED_MESSAGE);
        }

        if ($outcome === 'closed') {
            return redirect()->route('payment.split-status', ['payment' => $share->payment_id])
                ->withErrors(['stripe' => 'This share was closed. Please contact the booker.']);
        }

        if ($slotTaken) {
            return redirect()->route('payment.history')->with('error', $slotTaken);
        }

        return redirect()->route('payment.split-status', ['payment' => $share->payment_id])
            ->with('status', 'Your share is paid.');
    }

    public function completeShare(PaymentShare $share, $session)
    {
        if ($share->reference !== $session->id && $share->reference !== $session->payment_intent->id) {
            return ['refund', null];
        }

        if ($session->amount_total !== (int) round($share->amount * 100)) {
            return ['mismatch', null];
        }

        $justPaid = DB::transaction(function () use ($share, $session) {
            $fresh = PaymentShare::lockForUpdate()->find($share->id);

            if ($fresh->status !== 'pending') {
                return false;
            }

            $fresh->update(['status' => 'paid', 'paid_at' => now(), 'reference' => $session->payment_intent->id]);

            return true;
        });

        $share->refresh();

        if ($share->status === 'expired') {
            return ['refund', null];
        }

        if ($share->payment->booking->status === 'cancelled') {
            if ($justPaid) {
                RefundService::refundBooking($share->payment->booking, 'Booking was cancelled while you were paying');

                return ['cancelled_refunded', null];
            }

            return ['cancelled', null];
        }

        if ($share->status !== 'paid') {
            return ['closed', null];
        }

        if ($justPaid && $this->isFirstHostSeat($share)) {
            $problem = $this->holdOpenMatch($share->payment->booking);

            if ($problem) {
                return ['paid', $problem];
            }
        }

        return ['paid', $this->markSplitPaid($share->payment)];
    }

    private function isFirstHostSeat(PaymentShare $share)
    {
        $booking = $share->payment->booking;

        return $booking->openMatch
            && $share->member_id === $booking->member_id
            && $share->payment->shares()->where('member_id', $booking->member_id)->where('status', 'paid')->where('id', '!=', $share->id)->doesntExist();
    }

    private function holdOpenMatch(Booking $booking)
    {
        BookingRules::hallFacilities();

        $problem = DB::transaction(function () use ($booking) {
            $fresh = Booking::lockForUpdate()->find($booking->id);

            if (! $fresh || $fresh->status !== 'pending') {
                return null;
            }

            $member = Member::lockForUpdate()->find($fresh->member_id);
            BookingRules::lockUnits($booking->unit);

            if (BookingRules::clashFor($member, $fresh->starts_at, $fresh->ends_at, $fresh->id) || BookingRules::dayLimitReached($member, $fresh->starts_at, $fresh->id)) {
                $problem = 'You already have a booking at that time or 3 bookings that day, so this booking is not confirmed. Your payment is being refunded.';
            } elseif (! BookingRules::hasRoom($fresh->unit, $fresh->starts_at, $fresh->ends_at, $fresh->id)) {
                $problem = 'Sorry, this time slot was taken while you were paying, so your booking is not confirmed. Your payment is being refunded.';
            } elseif (Booking::heldOpenMatch()->where('member_id', $fresh->member_id)->where('id', '!=', $fresh->id)->count() >= BookingRules::MAX_UNPAID_HOLDS) {
                $problem = 'You already have ' . BookingRules::MAX_UNPAID_HOLDS . ' open matches waiting for players, so this booking is not confirmed. Your payment is being refunded.';
            } else {
                Payment::where('booking_id', $fresh->id)->where('type', 'booking')->where('status', 'pending')
                    ->update(['due_at' => $fresh->starts_at->copy()->subHours(OpenMatchSeats::DEADLINE_HOURS)]);

                return null;
            }

            (new BookingContext($fresh))->cancel();

            return $problem;
        });

        if ($problem) {
            RefundService::refundBooking($booking, 'The open match could not be held');
        }

        return $problem;
    }

    protected function markSplitPaid(Payment $payment)
    {
        DB::transaction(function () use ($payment) {
            $fresh = Payment::lockForUpdate()->find($payment->id);
            $seatsOpen = $payment->booking->openMatch && (int) round($fresh->shares()->where('status', 'paid')->sum('amount') * 100) < (int) round($fresh->amount * 100);

            if ($fresh->status === 'pending' && ! $seatsOpen && ! $fresh->shares()->where('status', 'pending')->exists()) {
                $fresh->update([
                    'status' => 'paid',
                    'method' => 'split',
                    'receipt_no' => 'RCP-' . date('Ymd') . '-' . str_pad($fresh->id, 5, '0', STR_PAD_LEFT),
                    'paid_at' => now(),
                ]);
            }
        });

        $payment->refresh();

        if ($payment->status === 'paid') {
            $payment->booking->openMatch?->update(['status' => 'closed']);

            return $this->confirmBooking($payment->booking);
        }

        return null;
    }

    protected function confirmBooking(Booking $booking)
    {
        BookingRules::hallFacilities();
        $result = DB::transaction(function () use ($booking) {
            $fresh = Booking::lockForUpdate()->find($booking->id);

            if (! $fresh || $fresh->status !== 'pending') {
                return null;
            }

            if ($fresh->purpose && ! $fresh->approved_by) {
                return null;
            }

            if (! $fresh->purpose) {
                $member = Member::lockForUpdate()->find($fresh->member_id);
                BookingRules::lockUnits($booking->unit);

                if ($member && (BookingRules::clashFor($member, $fresh->starts_at, $fresh->ends_at, $fresh->id) || BookingRules::dayLimitReached($member, $fresh->starts_at, $fresh->id))) {
                    (new BookingContext($fresh))->cancel();

                    return 'day';
                }
            }

            if (! $fresh->purpose && $fresh->starts_at->isPast()) {
                (new BookingContext($fresh))->cancel();

                return 'late';
            }

            if (! $fresh->purpose && ! BookingRules::hasRoom($fresh->unit, $fresh->starts_at, $fresh->ends_at, $fresh->id)) {
                (new BookingContext($fresh))->cancel();

                return 'taken';
            }

            (new BookingContext($fresh))->confirm();

            return 'confirmed';
        });

        if ($result === 'day') {
            RefundService::refundBooking($booking, 'Member had a clashing booking or reached the daily limit');

            return 'You already have a booking at that time or 3 bookings that day, so this booking is not confirmed. Your payment is being refunded.';
        }

        if ($result === 'late') {
            RefundService::refundBooking($booking, 'The booking time passed before the payment finished');

            return 'The booking time passed before the payment finished, so your booking is not confirmed. Your payment is being refunded.';
        }

        if ($result === 'taken') {
            RefundService::refundBooking($booking, 'Slot was taken while you were paying');

            return 'Sorry, this time slot was taken while you were paying, so your booking is not confirmed. Your payment is being refunded.';
        }

        if ($result === 'confirmed') {
            $this->tellConfirmed($booking);
        }

        return null;
    }

    private function tellConfirmed(Booking $booking)
    {
        if ($booking->purpose) {
            NotificationCenter::send(
                $booking->member->user,
                'event_decision',
                $booking->purpose . ' on ' . $booking->starts_at->format('D j M Y, H:i') . '-' . $booking->ends_at->format('H:i') . ' is confirmed. We received your deposit.',
                route('booking.event-status')
            );
        } else {
            NotificationCenter::send(
                $booking->member->user,
                'booking_reminder',
                'Your booking at ' . $booking->unit->facility->name . ' ' . $booking->unit->name . ' on ' . $booking->starts_at->format('D j M, H:i') . ' is confirmed.',
                route('booking.show-ticket', ['booking' => $booking->id]),
                EmailService::bookingConfirmedOptions($booking)
            );
        }
    }

    protected function payUrl(Payment $payment)
    {
        if (in_array($payment->type, ['deposit', 'balance', 'equipment'])) {
            return route('payment.checkout', ['payment' => $payment->id]);
        }

        return route('payment.checkout', ['booking' => $payment->booking_id, 'promo' => $payment->promoCode?->code]);
    }

    protected function alreadyPaid(Payment $payment)
    {
        return redirect()->route('payment.receipt', ['payment' => $payment->id])
            ->with('status', 'Already paid. You were not charged again.');
    }

    protected function lineItemName(Payment $payment)
    {
        $booking = $payment->loadMissing('booking.unit.facility')->booking;
        $place = $booking->unit->facility->name . ' ' . $booking->unit->name;
        $time = $booking->starts_at->format('D j M H:i');

        if ($payment->type === 'equipment') {
            return 'TAR UMT · Equipment rental · ' . $place . ' · ' . $time;
        }

        $name = 'TAR UMT · ' . $place . ' · ' . $time;

        if (in_array($payment->type, ['deposit', 'balance'])) {
            $name = $name . ' · ' . ucfirst($payment->type);
        }

        return $name;
    }

    private function blocked(Payment $payment)
    {
        if ((float) $payment->amount <= 0) {
            return $this->freeBooking($payment->booking_id);
        }

        if ($payment->type === 'equipment') {
            if ($payment->booking->status !== 'confirmed' || $payment->booking->starts_at->isPast() || $payment->rentalItems()->whereNull('return_status')->doesntExist()) {
                return redirect()->route('booking.my-bookings')
                    ->with('warning', 'This equipment invoice is no longer available for payment.');
            }

            $deadline = $payment->due_at ?: $payment->created_at?->copy()->addMinutes(AvailabilityService::PENDING_HOLD_MINUTES);

            if ($deadline && $deadline->lte(now())) {
                if ($payment->reference && str_starts_with($payment->reference, 'cs_')) {
                    $stop = $this->expireSession($payment->reference);

                    if ($stop) {
                        return $stop;
                    }
                }

                DB::transaction(function () use ($payment) {
                    $fresh = Payment::lockForUpdate()->find($payment->id);

                    if ($fresh && $fresh->status === 'pending') {
                        $fresh->update(['status' => 'expired']);
                        $fresh->rentalItems()->whereNull('return_status')->update([
                            'return_status' => 'expired',
                            'updated_at' => now(),
                        ]);
                    }
                });

                return redirect()->route('facility.equipment', ['booking' => $payment->booking_id])
                    ->with('warning', 'The 15-minute equipment hold expired. The unpaid stock has been released. Add the items again if stock is still available.');
            }

            return null;
        }

        if (! in_array($payment->type, ['deposit', 'balance'])) {
            if ($payment->due_at && $payment->due_at->isPast()) {
                return redirect()->route('payment.checkout', ['booking' => $payment->booking_id])
                    ->with('warning', 'Payment time ran out. Please check out again.');
            }

            return null;
        }

        $back = redirect()->route('payment.event-deposit', ['booking' => $payment->booking_id]);

        if ($payment->type === 'balance' && $payment->booking->payments()->where('type', 'deposit')->where('status', '!=', 'paid')->exists()) {
            return $back->with('warning', 'Please pay the deposit first.');
        }

        if ($payment->due_at->isPast()) {
            return $back->with('error', 'This part is overdue. Please contact the sports office.');
        }

        return null;
    }

    private function belowStripeMinimum($breakdown)
    {
        return $breakdown['amount'] > 0 && $breakdown['amount'] < 2;
    }

    protected function freeBooking($bookingId)
    {
        return redirect()->route('payment.checkout', ['booking' => $bookingId])
            ->with('status', 'Free booking for students and staff, no payment needed');
    }

    protected function eligibilityError()
    {
        $member = EligibilityClient::check(Member::current()->user_id);

        if (! $member) {
            return 'Member service unavailable, please try again.';
        }

        if (! empty($member['banned']) || ($member['accountStatus'] ?? '') !== 'active') {
            $message = "Your account can't make payments right now.";

            if (! empty($member['banUntil'])) {
                $message = $message . ' Banned until ' . $member['banUntil'] . '.';
            }

            return $message;
        }

        return null;
    }

    public function strategyFor($method)
    {
        if ($method === 'card') {
            return new StripeCardPayment();
        } elseif ($method === 'fpx') {
            return new StripeFpxPayment();
        } else {
            return new StripeGrabPayPayment();
        }
    }

    protected function findPayment($id)
    {
        $payment = Payment::with('booking.unit.facility', 'rentalItems.equipment')
            ->whereHas('booking', function ($query) {
                $query->where('member_id', Member::current()?->user_id)
                    ->where('status', '!=', 'cancelled');
            })
            ->find($id);

        if (! $payment) {
            abort(404);
        }

        return $payment;
    }

    protected function expireSession($reference)
    {
        if (! $reference || ! config('services.stripe.secret')) {
            return null;
        }

        $stripe = new StripeClient(config('services.stripe.secret'));

        try {
            $session = $stripe->checkout->sessions->retrieve($reference);

            if ($session->status === 'complete' && $session->payment_status === 'paid') {
                return redirect()->route('payment.success', ['session_id' => $session->id]);
            }

            if ($session->status === 'open') {
                $stripe->checkout->sessions->expire($reference);
            }
        } catch (ApiErrorException $e) {
            return back()->withErrors(['stripe' => self::SESSION_CHECK_FAILED_MESSAGE]);
        }

        return null;
    }

    public function refundOldSession($session)
    {
        $stripe = new StripeClient(config('services.stripe.secret'));

        try {
            $stripe->refunds->create(
                ['payment_intent' => $session->payment_intent->id],
                ['idempotency_key' => 'refund-' . $session->id]
            );
        } catch (ApiErrorException $e) {
            return redirect()->route('payment.history')
                ->with('error', 'You paid on a payment page that was already closed, but the refund failed. Please contact the sports office.');
        }

        return redirect()->route('payment.history')->with('warning', self::OLD_SESSION_REFUNDED_MESSAGE);
    }

    private function findBooking($id)
    {
        $booking = Member::current()?->bookings()->where('status', '!=', 'cancelled')->with('unit.facility')->find($id);

        if (! $booking) {
            abort(404);
        }

        return $booking;
    }

    private function refusal($service)
    {
        if (($service['status'] ?? '') === 'no_show') {
            return "The booking service says this booking was marked as a no-show, so it can't be paid.";
        }

        if (($service['status'] ?? '') === 'cancelled') {
            return "The booking service says this booking was cancelled, so it can't be paid.";
        }

        return null;
    }

    private function isPaid(Booking $booking)
    {
        return $booking->payments()->where('status', 'paid')->exists();
    }

    private function findPromo($code, $bookingId)
    {
        $promo = PromoCode::where('code', strtoupper($code))
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>', now())
            ->first();

        if ($promo && $this->promoUsedUp($promo, $bookingId)) {
            return null;
        }

        return $promo;
    }

    private function promoUsedUp($promo, $bookingId)
    {
        if (! $promo) {
            return true;
        }

        if ($promo->max_uses === null) {
            return false;
        }

        $used = $promo->usesCount($bookingId);

        return $used >= $promo->max_uses;
    }

    protected function breakdown(Booking $booking, $promo)
    {
        $dayType = $booking->starts_at->isWeekend() ? 'weekend' : 'weekday';
        $hours = $booking->totalHours();

        if ($booking->purpose) {
            $subtotal = 0;

            foreach ($booking->windows() as [$from, $to]) {
                $rate = BookingRules::eventRate($booking->unit->facility, $from->isWeekend() ? 'weekend' : 'weekday', $booking->booking_as);
                $subtotal += $rate * $from->diffInHours($to);
            }

            $subtotal = round($subtotal, 2);
        } else {
            $price = Price::where('facility_id', $booking->unit->facility_id)
                ->where('day_type', $dayType)
                ->where('role', $booking->booking_as)
                ->firstOrFail();

            $subtotal = round((float) $price->amount * $hours, 2);
        }

        $discount = 0;

        if ($promo) {
            if ($promo->discount_type === 'percent') {
                $discount = $subtotal * (float) $promo->discount_value / 100;
            } else {
                $discount = (float) $promo->discount_value;
            }

            $discount = round(min($discount, $subtotal), 2);
        }

        $sst = round(($subtotal - $discount) * 0.06, 2);
        $fee = 0;

        if ($subtotal - $discount > 0) {
            $fee = 2.00;
        }

        $amount = round($subtotal - $discount + $sst + $fee, 2);

        return [
            'day_type' => $dayType,
            'hours' => $hours,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'sst' => $sst,
            'fee' => $fee,
            'amount' => $amount,
        ];
    }
}
