<?php

/** Author: TAR UMT FBS team (M1-M4) */

use App\Models\Admin;
use App\Models\AuditLog;
use App\Http\Controllers\CheckoutController;
use App\Models\Payment;
use App\Models\PaymentShare;
use App\Models\User;
use App\Services\BookingReminderService;
use App\Services\ClosureConflictProcessor;
use App\Services\EmailService;
use App\Services\NoShowProcessor;
use App\Services\OpenMatchSeats;
use App\Services\PenaltyService;
use App\Support\PasswordPolicy;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('admins:bootstrap-super {email}', function (string $email): int {
    $email = Str::lower(trim($email));

    if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
        $this->error('Enter a valid email address.');

        return 1;
    }

    if (Admin::query()->where('role', Admin::ROLE_SUPER_ADMIN)->whereNull('revoked_at')->exists()) {
        $this->error('An active super admin already exists.');

        return 1;
    }

    if (User::query()->where('email', $email)->exists()) {
        $this->error('This email already has an account. No existing account was changed.');

        return 1;
    }

    $name = trim((string) $this->ask('Super admin name'));
    if ($name === '' || mb_strlen($name) > 150) {
        $this->error('Enter a name of up to 150 characters.');

        return 1;
    }

    $password = (string) $this->secret('Password (8–25 characters, at least one uppercase letter)');
    $confirmation = (string) $this->secret('Confirm password');
    $validation = Validator::make([
        'password' => $password,
        'password_confirmation' => $confirmation,
    ], [
        'password' => ['required', 'confirmed', ...PasswordPolicy::rules()],
    ], PasswordPolicy::messages());

    if ($validation->fails()) {
        $this->error($validation->errors()->first('password'));

        return 1;
    }

    DB::transaction(function () use ($email, $name, $password): void {
        $user = User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        Admin::query()->create([
            'user_id' => $user->id,
            'role' => Admin::ROLE_SUPER_ADMIN,
            'granted_at' => now(),
        ]);

        AuditLog::query()->create([
            'user_id' => $user->id,
            'action' => 'Bootstrapped super admin',
            'target' => 'Admin #'.$user->id,
            'reason' => 'Initial administrator setup from local console',
        ]);
    });

    $this->info('Super admin created. Sign in at /admin/login.');

    return 0;
})->purpose('Create the first super admin with a password entered securely at the console');

Artisan::command('payments:remind', function () {
    $sent = 0;

    $parts = Payment::with('booking.unit.facility', 'booking.member.user')
        ->whereIn('type', ['deposit', 'balance'])
        ->where('status', 'pending')
        ->where('due_at', '>', now())
        ->whereHas('booking', function ($query) {
            $query->where('status', '!=', 'cancelled');
        })
        ->get();

    foreach ($parts as $payment) {
        if ($payment->type === 'balance' && $payment->booking->payments()->where('type', 'deposit')->where('status', '!=', 'paid')->exists()) {
            continue;
        }

        $dueTomorrow = $payment->due_at->lte(now()->addDay())
            && (! $payment->last_reminded_at || $payment->last_reminded_at->lt($payment->due_at->copy()->subDay()));
        $dueIn3Days = $payment->due_at->lte(now()->addDays(3)) && ! $payment->last_reminded_at;

        if ($dueTomorrow) {
            $subject = 'Payment due within 24 hours';
        } elseif ($dueIn3Days) {
            $subject = 'Payment due within 3 days';
        } else {
            continue;
        }

        $booking = $payment->booking;
        $email = $booking->member->user->email;

        $message = 'Your ' . $payment->type . ' of RM' . number_format($payment->amount, 2) . ' for ' . $booking->purpose . ' is due soon.' . "\n\n"
            . 'Booking: ' . $booking->unit->facility->name . ' ' . $booking->unit->name . ', ' . $booking->starts_at->format('D j M, H:i') . "\n"
            . 'Due: ' . $payment->due_at->format('D j M, H:i');

        if (EmailService::send($email, $subject, $message, 'Pay now', url('/events/payment?booking=' . $booking->id))) {
            $payment->update(['last_reminded_at' => now()]);
            $this->line($subject . ': ' . $payment->type . ' #' . $payment->id . ' to ' . $email);
            $sent++;
        }
    }

    $splits = Payment::with('booking.unit.facility', 'booking.member.user', 'shares.member.user')
        ->has('shares')
        ->where('status', 'pending')
        ->whereNull('last_reminded_at')
        ->where('due_at', '>', now())
        ->where('due_at', '<=', now()->addHours(12))
        ->whereHas('booking', function ($query) {
            $query->where('status', '!=', 'cancelled')->whereDoesntHave('openMatch');
        })
        ->get();

    foreach ($splits as $payment) {
        $booking = $payment->booking;
        $sentForThis = 0;

        foreach ($payment->shares as $share) {
            if ($share->status !== 'pending' || $share->member_id === $booking->member_id) {
                continue;
            }

            $email = $share->member->user->email;

            $message = $booking->member->user->name . ' is still waiting for your share.' . "\n\n"
                . 'Booking: ' . $booking->unit->facility->name . ' ' . $booking->unit->name . ', ' . $booking->starts_at->format('D j M, H:i') . "\n"
                . 'Your share: RM' . number_format($share->amount, 2) . "\n"
                . 'Pay by: ' . $payment->due_at->format('D j M, H:i');

            if (EmailService::send($email, 'Split payment due soon', $message, 'Pay my share', url('/split/status?payment=' . $payment->id))) {
                $this->line('Split payment due soon: payment #' . $payment->id . ' to ' . $email);
                $sent++;
                $sentForThis++;
            }
        }

        if ($sentForThis > 0) {
            $payment->update(['last_reminded_at' => now()]);
        }
    }

    $this->info('Sent ' . $sent . ' reminder email(s).');
})->purpose('Email members about payments that are due soon');

Schedule::command('payments:remind')->hourly();

Artisan::command('payments:sync-stripe', function () {
    if (! config('services.stripe.secret')) {
        $this->warn('Stripe secret key is not set, so nothing was checked.');

        return;
    }

    $stripe = new StripeClient(config('services.stripe.secret'));
    $checkout = app(CheckoutController::class);
    $done = 0;

    $payments = Payment::where('status', 'pending')->where('reference', 'like', 'cs_%')->doesntHave('shares')->get();
    $shares = PaymentShare::where('status', 'pending')->where('reference', 'like', 'cs_%')->get();
    $expired = PaymentShare::where('status', 'expired')->where('reference', 'like', 'cs_%')->where('updated_at', '>', now()->subDay())->get()
        ->concat(Payment::where('status', 'expired')->where('reference', 'like', 'cs_%')->doesntHave('shares')->where('updated_at', '>', now()->subDay())->get());

    foreach ($payments->concat($shares)->concat($expired) as $item) {
        try {
            $session = $stripe->checkout->sessions->retrieve($item->reference, ['expand' => ['payment_intent.latest_charge']]);

            if ($session->status !== 'complete' || $session->payment_status !== 'paid') {
                continue;
            }

            if ($item->status === 'expired') {
                $stripe->refunds->create(['payment_intent' => $session->payment_intent->id], ['idempotency_key' => 'refund-' . $session->id]);
                $item->update(['status' => 'refunded', 'reference' => $session->payment_intent->id]);
                $outcome = 'refunded late payment';
            } else {
                if ($item instanceof Payment) {
                    [$outcome] = $checkout->completePayment($item, $session);
                } else {
                    [$outcome] = $checkout->completeShare($item, $session);
                }

                if ($outcome === 'refund') {
                    $checkout->refundOldSession($session);
                }
            }

            $this->line(class_basename($item) . ' #' . $item->id . ': ' . $outcome);
            $done++;
        } catch (ApiErrorException $e) {
            Log::warning('Stripe sync failed for ' . class_basename($item) . ' ' . $item->id . ': ' . $e->getMessage());
        }
    }

    $this->info('Checked ' . $payments->count() . ' payment(s) and ' . $shares->count() . ' share(s), finished ' . $done . '.');
})->purpose('Record Stripe payments that were paid but never reached the success page');

Schedule::command('payments:sync-stripe')->everyFiveMinutes();

Artisan::command('fbs:expire-orphan-payments {--dry-run}', function (): void {
    $payments = Payment::where('status', 'pending')
        ->whereHas('booking', fn ($query) => $query->where('status', 'cancelled'))
        ->whereDoesntHave('shares', fn ($query) => $query->where('status', 'paid'));

    $shares = PaymentShare::where('status', 'pending')
        ->whereHas('payment', function ($query) {
            $query->whereHas('booking', fn ($query) => $query->where('status', 'cancelled'))
                ->whereDoesntHave('shares', fn ($query) => $query->where('status', 'paid'));
        });

    $paymentCount = $payments->count();
    $shareCount = $shares->count();

    if (! $this->option('dry-run')) {
        // MySQL can't update payment_shares while a subquery reads it, so collect the ids first.
        $paymentIds = $payments->pluck('id');
        $shareIds = $shares->pluck('id');

        DB::transaction(function () use ($paymentIds, $shareIds) {
            foreach (Payment::whereIn('id', $paymentIds)->get() as $payment) {
                $payment->rentalItems()->whereNull('return_status')->update(['return_status' => 'expired']);
            }

            PaymentShare::whereIn('id', $shareIds)->where('status', 'pending')->update(['status' => 'expired']);
            Payment::whereIn('id', $paymentIds)->where('status', 'pending')->update(['status' => 'expired']);
        });
    }

    $this->info(($this->option('dry-run') ? 'Would expire ' : 'Expired ') . $paymentCount . ' pending payment(s) and ' . $shareCount . ' pending share(s) of cancelled bookings.');
})->purpose('Expire pending payments and shares that belong to cancelled bookings (use --dry-run to only count them)');

Artisan::command('bookings:remind', function (): void {
    $count = BookingReminderService::run();

    $this->info('Created '.$count.' upcoming booking reminder(s).');
})->purpose('Remind members during the hour before a confirmed booking begins');

Schedule::command('bookings:remind')->everyMinute();

Artisan::command('bookings:process-no-shows', function (): void {
    $result = NoShowProcessor::run();

    $this->info('Marked '.$result['marked'].' no-show(s) and created '.$result['banned'].' booking ban(s).');
})->purpose('Mark missed check-ins and create booking bans');

Schedule::command('bookings:process-no-shows')->everyMinute();

Artisan::command('penalties:expire-bans', function (): void {
    $count = PenaltyService::expireBans();

    $this->info('Ended '.$count.' expired booking ban(s) and closed their pending appeals.');
})->purpose('End booking bans and close pending appeals when the ban period is over');

Schedule::command('penalties:expire-bans')->everyMinute();

Artisan::command('closures:process-conflicts', function (): void {
    $result = app(ClosureConflictProcessor::class)->processDueClosures();

    $this->info('Cancelled ' . $result['cancelled'] . ' booking(s), started ' . $result['refunds'] . ' refund(s), and encountered ' . $result['refund_failures'] . ' refund failure(s).');
})->purpose('Cancel bookings affected by facility closures 10 minutes before they start');

Schedule::command('closures:process-conflicts')->everyMinute();

Artisan::command('payments:open-matches', function (): void {
    $result = OpenMatchSeats::processDeadlines();

    $this->info('Cancelled ' . $result['cancelled'] . ' open match(es) and asked ' . $result['asked'] . ' host(s) to pay for empty seats.');
})->purpose('Free unpaid seats, then cancel or finish open matches that passed their deadline');

Schedule::command('payments:open-matches')->everyFiveMinutes()->withoutOverlapping();

Artisan::command('fbs:clear-bulk-test', function (): void {
    $deleted = DB::transaction(function (): array {
        $userIds = DB::table('users')->where('email', 'like', 'bulk-%@example.test')->pluck('id')->all();

        $bookingIds = DB::table('bookings')
            ->where('qr_token', 'like', 'bulk_%')
            ->orWhereIn('member_id', $userIds)
            ->pluck('id')->all();

        $paymentIds = DB::table('payments')
            ->where('reference', 'like', 'bulk_%')
            ->orWhereIn('booking_id', $bookingIds)
            ->pluck('id')->all();

        $promoIds = DB::table('promo_codes')->where('code', 'like', 'BULK-%')->pluck('id')->all();

        $equipmentIds = DB::table('equipment')->where('name', 'like', '% (bulk)')->pluck('id')->all();

        $damageReportIds = DB::table('damage_reports')->whereIn('reported_by', $userIds)->pluck('id')->all();

        $penaltyIds = DB::table('penalties')
            ->where('reason', 'like', 'bulk test%')
            ->orWhereIn('member_id', $userIds)
            ->orWhereIn('booking_id', $bookingIds)
            ->pluck('id')->all();

        return [
            'notifications' => DB::table('notifications')->whereIn('user_id', $userIds)->delete(),
            'notification_preferences' => DB::table('notification_preferences')->whereIn('user_id', $userIds)->delete(),
            'audit_logs' => DB::table('audit_logs')->whereIn('user_id', $userIds)->delete(),
            'refunds' => DB::table('refunds')->whereIn('payment_id', $paymentIds)->delete(),
            'penalty_appeals' => DB::table('penalty_appeals')->whereIn('penalty_id', $penaltyIds)->delete(),
            'penalties' => DB::table('penalties')->whereIn('id', $penaltyIds)->delete(),
            'rentals' => DB::table('rentals')->whereIn('booking_id', $bookingIds)->orWhereIn('equipment_id', $equipmentIds)->delete(),
            'payment_shares' => DB::table('payment_shares')->whereIn('payment_id', $paymentIds)->orWhereIn('member_id', $userIds)->delete(),
            'payments' => DB::table('payments')->whereIn('id', $paymentIds)->delete(),
            'open_matches' => DB::table('open_matches')->whereIn('booking_id', $bookingIds)->delete(),
            'booking_participants' => DB::table('booking_participants')->whereIn('booking_id', $bookingIds)->orWhereIn('member_id', $userIds)->delete(),
            'closures' => DB::table('closures')->whereIn('damage_report_id', $damageReportIds)->delete(),
            'damage_reports' => DB::table('damage_reports')->whereIn('id', $damageReportIds)->delete(),
            'bookings' => DB::table('bookings')->whereIn('id', $bookingIds)->delete(),
            'equipment' => DB::table('equipment')->whereIn('id', $equipmentIds)->delete(),
            'promo_codes' => DB::table('promo_codes')->whereIn('id', $promoIds)->delete(),
            'student_profiles' => DB::table('student_profiles')->whereIn('member_id', $userIds)->delete(),
            'staff_profiles' => DB::table('staff_profiles')->whereIn('member_id', $userIds)->delete(),
            'alumni_profiles' => DB::table('alumni_profiles')->whereIn('member_id', $userIds)->delete(),
            'public_profiles' => DB::table('public_profiles')->whereIn('member_id', $userIds)->delete(),
            'members' => DB::table('members')->whereIn('user_id', $userIds)->delete(),
            'users' => DB::table('users')->whereIn('id', $userIds)->delete(),
        ];
    });

    if (array_sum($deleted) === 0) {
        $this->info('No bulk test data found. Nothing was deleted.');

        return;
    }

    $this->table(['Table', 'Rows deleted'], collect($deleted)->map(fn ($count, $table) => [$table, $count])->values()->all());
})->purpose('Delete the rows added by BulkTestSeeder and BulkTestSeederExtra (bulk-NN@example.test members, their bookings, and the extra test data)');
