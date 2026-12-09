<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Payment;
use App\Models\PaymentShare;
use App\Observers\NotificationCenter;
use App\Strategies\PaymentContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;

class SplitPaymentController extends CheckoutController
{
    public function create(Request $request)
    {
        $payment = $this->findPayment($request->integer('payment'));

        if ($payment->status !== 'pending' || $payment->type !== 'booking') {
            abort(404);
        }

        if ((float) $payment->amount <= 0) {
            return $this->freeBooking($payment->booking_id);
        }

        if ($payment->shares()->exists()) {
            return redirect()->route('payment.split-status', ['payment' => $payment->id]);
        }

        $slots = $payment->booking->unit->max_pax - 1;
        $deadline = $this->deadline($payment);

        return view('payment.split-pick', compact('payment', 'slots', 'deadline'));
    }

    public function split(Request $request)
    {
        $request->validate(['payment_id' => ['required', 'integer']]);

        $payment = $this->findPayment($request->integer('payment_id'));

        if ($payment->status !== 'pending' || $payment->type !== 'booking') {
            abort(404);
        }

        if ((float) $payment->amount <= 0) {
            return $this->freeBooking($payment->booking_id);
        }

        if ($payment->shares()->exists()) {
            return redirect()->route('payment.split-status', ['payment' => $payment->id])
                ->with('warning', 'This bill is already split.');
        }

        $slots = $payment->booking->unit->max_pax - 1;
        $names = [];

        for ($i = 0; $i < $slots; $i++) {
            $names['emails.' . $i] = 'Player ' . ($i + 2) . ' email';
        }

        $data = $request->validate([
            'emails' => ['required', 'array', 'max:' . $slots],
            'emails.*' => ['nullable', 'email', 'distinct:ignore_case'],
        ], [
            'emails.required' => 'Add at least one player.',
            'emails.array' => 'Add at least one player.',
            'emails.max' => 'You can add up to :max players.',
            'emails.*.email' => ':attribute must be a valid email address.',
            'emails.*.distinct' => ':attribute is the same as another player.',
        ], $names);

        $emails = array_values(array_filter($data['emails']));
        $booker = $payment->booking->member_id;

        if (! $emails) {
            return back()->withInput()->withErrors(['emails' => 'Add at least one player.']);
        }

        $players = Member::whereHas('user', function ($query) use ($emails) {
            $query->whereIn('email', $emails);
        })->where('user_id', '!=', $booker)->get();

        $known = $players->map(fn ($player) => strtolower($player->user->email))->all();

        foreach ($data['emails'] as $i => $email) {
            if (! $email) {
                continue;
            }

            if (strtolower($email) === strtolower($payment->booking->member->user->email)) {
                return back()->withInput()->withErrors(['emails.' . $i => 'You are already in the split. Remove your own email.']);
            }

            if (! in_array(strtolower($email), $known)) {
                return back()->withInput()->withErrors(['emails.' . $i => 'No member found for ' . $email . '.']);
            }
        }

        $deadline = $this->deadline($payment);

        if ($deadline->isPast()) {
            return back()->withInput()->withErrors(['emails' => 'The game starts too soon to split the bill. Please pay the full amount.']);
        }

        $totalSen = (int) round($payment->amount * 100);
        $eachSen = intdiv($totalSen, count($emails) + 1);

        if ($eachSen < 200) {
            return back()->withInput()->withErrors(['emails' => 'Each share must be at least RM2.00.']);
        }

        $stop = $this->expireSession($payment->reference);

        if ($stop) {
            return $stop;
        }

        $refused = DB::transaction(function () use ($payment, $booker, $players, $emails, $totalSen, $eachSen, $deadline) {
            $fresh = Payment::lockForUpdate()->find($payment->id);

            if ($fresh->status !== 'pending' || $fresh->shares()->exists()) {
                return 'This bill is already split.';
            }

            if ($fresh->reference !== $payment->reference) {
                return 'This payment changed while you were splitting it. Please check it again.';
            }

            $fresh->shares()->create(['member_id' => $booker, 'amount' => ($totalSen - $eachSen * count($emails)) / 100, 'status' => 'pending']);

            foreach ($players as $player) {
                $fresh->shares()->create(['member_id' => $player->user_id, 'amount' => $eachSen / 100, 'status' => 'pending']);
            }

            $fresh->update(['due_at' => $deadline]);

            return null;
        });

        if ($refused) {
            return redirect()->route('payment.history')->with('warning', $refused);
        }

        $payment->refresh();

        foreach ($players as $player) {
            try {
                $this->notifyShareRequest($payment, $player, $eachSen / 100);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return redirect()->route('payment.split-status', ['payment' => $payment->id])
            ->with('status', 'Bill split. Your friends can find their requests in Notifications and on Home.');
    }

    public function status(Request $request)
    {
        $memberId = Member::current()?->user_id;

        $payment = Payment::with('booking.unit.facility', 'booking.member.user', 'shares.member.user')
            ->whereHas('booking', function ($query) {
                $query->where('status', '!=', 'cancelled');
            })
            ->whereHas('shares', function ($query) use ($memberId) {
                $query->where('member_id', $memberId);
            })
            ->find($request->integer('payment'));

        if (! $payment) {
            abort(404);
        }

        $isBooker = $payment->booking->member_id === $memberId;
        $deadlinePassed = $payment->due_at && $payment->due_at->isPast();
        $myShare = $payment->shares->where('member_id', $memberId)->firstWhere('status', 'pending');

        if ($payment->status !== 'pending' || ($deadlinePassed && ! $isBooker)) {
            $myShare = null;
        }

        $othersUnpaid = $payment->shares->where('member_id', '!=', $payment->booking->member_id)->where('status', 'pending')->isNotEmpty();
        $methods = ['card' => 'Card', 'fpx' => 'FPX online banking', 'grabpay' => 'GrabPay'];

        return view('payment.split-status', compact('payment', 'memberId', 'isBooker', 'deadlinePassed', 'myShare', 'othersUnpaid', 'methods'));
    }

    public function payShare(Request $request, $share)
    {
        $share = PaymentShare::with('payment.booking')
            ->where('member_id', Member::current()?->user_id)
            ->where('status', 'pending')
            ->find($share);

        if (! $share || $share->payment->status !== 'pending' || $share->payment->booking->status === 'cancelled') {
            abort(404);
        }

        $data = $request->validate(['method' => ['required', 'in:card,fpx,grabpay']]);
        $payment = $share->payment;

        if ($payment->due_at && $payment->due_at->isPast() && $share->member_id !== $payment->booking->member_id) {
            return redirect()->route('payment.split-status', ['payment' => $payment->id])
                ->with('warning', 'The deadline has passed, so the booker pays the rest.');
        }

        $notAllowed = $this->eligibilityError();

        if ($notAllowed) {
            return redirect()->route('payment.split-status', ['payment' => $payment->id])->withErrors(['member' => $notAllowed]);
        }

        if (! config('services.stripe.secret')) {
            Log::warning('Stripe secret key is not set, so share ' . $share->id . ' could not start.');

            return redirect()->route('payment.split-status', ['payment' => $payment->id])
                ->withErrors(['stripe' => self::PAYMENT_START_FAILED_MESSAGE]);
        }

        $stop = $this->expireSession($share->reference);

        if ($stop) {
            return $stop;
        }

        $context = new PaymentContext($this->strategyFor($data['method']));

        try {
            $session = $context->executePayment((float) $share->amount, $this->lineItemName($payment) . ' · Share', ['share_id' => $share->id]);
        } catch (ApiErrorException $e) {
            Log::warning('Stripe could not start share ' . $share->id . ': ' . $e->getMessage());

            return redirect()->route('payment.split-status', ['payment' => $payment->id])
                ->withErrors(['stripe' => self::PAYMENT_START_FAILED_MESSAGE]);
        }

        $share->update(['reference' => $session->id]);

        return redirect()->away($session->url);
    }

    public function payRest(Request $request)
    {
        $payment = $this->findPayment($request->integer('payment'));

        if ($payment->status !== 'pending') {
            abort(404);
        }

        if (! $payment->due_at || $payment->due_at->isFuture()) {
            return redirect()->route('payment.split-status', ['payment' => $payment->id])
                ->with('warning', 'You can pay the rest after the deadline.');
        }

        $booker = $payment->booking->member_id;
        $shares = $payment->shares()->where('status', 'pending')->get();
        $unpaid = $shares->where('member_id', '!=', $booker);

        if ($unpaid->isEmpty()) {
            return redirect()->route('payment.split-status', ['payment' => $payment->id])
                ->with('status', 'Everyone else has paid.');
        }

        $paidIntents = [];

        foreach ($shares as $share) {
            if (! $share->reference) {
                continue;
            }

            $session = $this->closeSession($share->reference);

            if (! $session) {
                return redirect()->route('payment.split-status', ['payment' => $payment->id])
                    ->withErrors(['stripe' => 'Could not check a payment with Stripe. Please try again.']);
            }

            if ($session->status === 'complete' && $session->payment_status === 'paid') {
                $paidIntents[$share->id] = $session->payment_intent;
            }
        }

        $rest = 0;

        foreach ($unpaid as $share) {
            if (isset($paidIntents[$share->id])) {
                $share->update(['status' => 'paid', 'reference' => $paidIntents[$share->id]]);
            } else {
                $share->update(['status' => 'expired']);
                $rest = $rest + $share->amount;
            }
        }

        $bookerShare = $shares->firstWhere('member_id', $booker);

        if ($bookerShare && isset($paidIntents[$bookerShare->id])) {
            $bookerShare->update(['status' => 'paid', 'reference' => $paidIntents[$bookerShare->id]]);
            $bookerShare = null;
        }

        if ($rest > 0 && $bookerShare) {
            $bookerShare->update(['amount' => $bookerShare->amount + $rest]);
        } elseif ($rest > 0) {
            $payment->shares()->create(['member_id' => $booker, 'amount' => $rest, 'status' => 'pending']);
        }

        $slotTaken = $this->markSplitPaid($payment);

        if ($slotTaken) {
            return redirect()->route('payment.history')->with('error', $slotTaken);
        }

        if ($rest > 0) {
            return redirect()->route('payment.split-status', ['payment' => $payment->id])
                ->with('status', 'You now pay the rest of the bill.');
        }

        return redirect()->route('payment.split-status', ['payment' => $payment->id])
            ->with('status', 'Everyone else has paid.');
    }

    private function closeSession($reference)
    {
        if (! config('services.stripe.secret')) {
            return null;
        }

        $stripe = new StripeClient(config('services.stripe.secret'));

        try {
            $session = $stripe->checkout->sessions->retrieve($reference);

            if ($session->status === 'open') {
                $session = $stripe->checkout->sessions->expire($reference);
            }
        } catch (ApiErrorException $e) {
            return null;
        }

        return $session;
    }

    private function notifyShareRequest(Payment $payment, Member $player, $amount)
    {
        $booking = $payment->booking;

        $message = $booking->member->user->name . ' asked you to pay your share of a booking.' . "\n\n"
            . 'Booking: ' . $booking->unit->facility->name . ' ' . $booking->unit->name . ', ' . $booking->starts_at->format('D j M, H:i') . '-' . $booking->ends_at->format('H:i') . "\n"
            . 'Your share: RM' . number_format($amount, 2) . "\n"
            . 'Pay by: ' . $payment->due_at->format('D j M, H:i');

        NotificationCenter::send(
            $player->user,
            'split_request',
            $message,
            route('payment.split-status', ['payment' => $payment->id]),
            ['heading' => 'Split payment request', 'buttonText' => 'Pay my share', 'badge' => 'Action needed', 'badgeTone' => 'warning'],
        );
    }

    private function deadline(Payment $payment)
    {
        return $payment->booking->starts_at->copy()->subHours(2)->min(now()->addDay());
    }
}
