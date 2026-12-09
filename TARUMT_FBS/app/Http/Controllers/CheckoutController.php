<?php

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

    public function show(Request $request)
    {
        $request->validate(['promo' => ['nullable', 'string', 'max:32']]);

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

        return view('payment.checkout', compact('booking', 'breakdown', 'promo', 'code', 'promoError', 'service'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'booking_id' => ['required', 'integer'],
            'promo_code' => ['nullable', 'string', 'max:32'],
        ]);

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

        $split = $booking->payments()->where('status', 'pending')->has('shares')->first();

        if ($split) {
            return redirect()->route('payment.split-status', ['payment' => $split->id]);
        }

        $breakdown = $this->breakdown($booking, $promo);

        if ($breakdown['amount'] <= 0) {
            return $this->freeBooking($booking->id);
        }

        $old = $booking->payments()->where('type', 'booking')->where('status', 'pending')->first();
        $stop = $this->expireSession($old?->reference);

        if ($stop) {
            return $stop;
        }

        $payment = DB::transaction(function () use ($booking, $breakdown, $promo) {
            if ($promo && $this->promoUsedUp(PromoCode::lockForUpdate()->find($promo->id), $booking->id)) {
                return null;
            }

            return Payment::updateOrCreate(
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
        });

        if (! $payment) {
            return redirect()->route('payment.checkout', ['booking' => $booking->id, 'promo' => $data['promo_code']]);
        }

        return redirect()->route('payment.gateway', ['payment' => $payment->id]);
    }

    public function gateway(Request $request)
    {
        $payment = $this->findPayment($request->integer('payment'));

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

        return view('payment.gateway', compact('payment'));
    }

    public function pay(Request $request)
    {
        $data = $request->validate([
            'payment_id' => ['required', 'integer'],
            'method' => ['required', 'in:card,fpx,grabpay'],
        ]);

        $payment = $this->findPayment($data['payment_id']);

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

        $notAllowed = $this->eligibilityError();

        if ($notAllowed) {
            return redirect()->route('payment.gateway', ['payment' => $payment->id])->withErrors(['member' => $notAllowed]);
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

            return redirect()->route('payment.gateway', ['payment' => $payment->id])
                ->withErrors(['stripe' => self::PAYMENT_START_FAILED_MESSAGE]);
        }

        $stop = $this->expireSession($payment->reference);

        if ($stop) {
            return $stop;
        }

        $context = new PaymentContext($this->strategyFor($data['method']));

        try {
            $description = $payment->type === 'equipment'
                ? 'Equipment rental for booking #' . $payment->booking_id
                : 'Booking #' . $payment->booking_id;
            $session = $context->executePayment((float) $payment->amount, $description, ['payment_id' => $payment->id]);
        } catch (ApiErrorException $e) {
            Log::warning('Stripe could not start payment ' . $payment->id . ': ' . $e->getMessage());

            return redirect()->route('payment.gateway', ['payment' => $payment->id])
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

        if ($payment->reference !== $session->id && $payment->reference !== $session->payment_intent->id) {
            return $this->refundOldSession($session);
        }

        if ($session->amount_total !== (int) round($payment->amount * 100)) {
            abort(404);
        }

        if ($payment->type === 'equipment' && $payment->status === 'expired') {
            return $this->refundOldSession($session);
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
            return $this->refundOldSession($session);
        }

        if ($payment->booking->status === 'cancelled') {
            if ($justPaid) {
                RefundService::refundBooking($payment->booking, 'Booking was cancelled while you were paying');

                return redirect()->route('payment.history')->with('warning', self::CANCELLED_WHILE_PAYING_MESSAGE);
            }

            return redirect()->route('payment.history')->with('warning', self::CANCELLED_MESSAGE);
        }

        if ($payment->status !== 'paid') {
            return redirect()->route('payment.history')->with('error', 'This payment is ' . $payment->status . ', so the booking was not confirmed.');
        }

        if ($payment->type === 'equipment') {
            $slotTaken = null;
            $hasEquipment = false;
            $payment->load('rentalItems.equipment', 'booking.member.user');
        } else {
            $slotTaken = $this->confirmBooking($payment->booking);
            $payment->load('booking.unit.facility.equipment', 'booking.member.user', 'promoCode');
            $hasEquipment = $payment->booking->unit->facility->equipment->isNotEmpty();
        }

        return view('payment.success', compact('payment', 'slotTaken', 'hasEquipment'));
    }

    private function shareSuccess($session)
    {
        $share = PaymentShare::with('payment.booking')
            ->where('member_id', Member::current()?->user_id)
            ->find((int) $session->metadata->share_id);

        if (! $share || $session->payment_status !== 'paid') {
            abort(404);
        }

        if ($share->reference !== $session->id && $share->reference !== $session->payment_intent->id) {
            return $this->refundOldSession($session);
        }

        if ($session->amount_total !== (int) round($share->amount * 100)) {
            abort(404);
        }

        $justPaid = DB::transaction(function () use ($share, $session) {
            $fresh = PaymentShare::lockForUpdate()->find($share->id);

            if ($fresh->status !== 'pending') {
                return false;
            }

            $fresh->update(['status' => 'paid', 'reference' => $session->payment_intent->id]);

            return true;
        });

        $share->refresh();

        if ($share->status === 'expired') {
            return $this->refundOldSession($session);
        }

        if ($share->payment->booking->status === 'cancelled') {
            if ($justPaid) {
                RefundService::refundBooking($share->payment->booking, 'Booking was cancelled while you were paying');

                return redirect()->route('payment.history')->with('warning', self::CANCELLED_WHILE_PAYING_MESSAGE);
            }

            return redirect()->route('payment.history')->with('warning', self::CANCELLED_MESSAGE);
        }

        if ($share->status !== 'paid') {
            return redirect()->route('payment.split-status', ['payment' => $share->payment_id])
                ->withErrors(['stripe' => 'This share was closed. Please contact the booker.']);
        }

        $payment = $share->payment;
        $slotTaken = $this->markSplitPaid($payment);

        if ($slotTaken) {
            return redirect()->route('payment.history')->with('error', $slotTaken);
        }

        return redirect()->route('payment.split-status', ['payment' => $payment->id])
            ->with('status', 'Your share is paid.');
    }

    protected function markSplitPaid(Payment $payment)
    {
        if ($payment->status === 'pending' && ! $payment->shares()->where('status', 'pending')->exists()) {
            $payment->update([
                'status' => 'paid',
                'method' => 'split',
                'receipt_no' => 'RCP-' . date('Ymd') . '-' . str_pad($payment->id, 5, '0', STR_PAD_LEFT),
                'paid_at' => now(),
            ]);
        }

        if ($payment->status === 'paid') {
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

    protected function refundOldSession($session)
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

        $used = $promo->payments()
            ->where('booking_id', '!=', $bookingId)
            ->where(function ($query) {
                $query->where('status', 'paid')
                    ->orWhere(function ($query) {
                        $query->where('status', 'pending')->where('due_at', '>', now());
                    });
            })
            ->count();

        return $used >= $promo->max_uses;
    }

    protected function breakdown(Booking $booking, $promo)
    {
        $dayType = $booking->starts_at->isWeekend() ? 'weekend' : 'weekday';
        $hours = $booking->starts_at->diffInHours($booking->ends_at);

        $prices = Price::where('facility_id', $booking->unit->facility_id)
            ->where('day_type', $dayType);

        if ($booking->purpose) {
            $price = $prices->orderByDesc('amount')->firstOrFail();
        } else {
            $price = $prices->where('role', $booking->booking_as)->firstOrFail();
        }

        $subtotal = round((float) $price->amount * $hours, 2);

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
