<?php

/** Author: TAR UMT FBS team (M1-M4) */

namespace Database\Seeders;

use App\Http\Controllers\EventPaymentController;
use App\Models\Admin;
use App\Models\AlumniProfile;
use App\Models\Booking;
use App\Models\Closure;
use App\Models\Facility;
use App\Models\Member;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\Penalty;
use App\Models\PromoCode;
use App\Models\PublicProfile;
use App\Models\Refund;
use App\Models\Rental;
use App\Models\StaffProfile;
use App\Models\StudentProfile;
use App\Models\Unit;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Services\BookingRules;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class BulkTestSeeder extends Seeder
{
    private const MAX_REFUNDS = 25;

    private const DEMO_EMAILS = ['demo@student.tarc.edu.my', 'demo2@student.tarc.edu.my', 'demo.alumni@example.com'];

    private const NAMES = [
        'Muhammad Aiman bin Hakim', 'Tan Wei Jie', 'Priya a/p Suresh', 'Nur Aisyah binti Rahman', 'Lim Xin Yi',
        'Arun Kumar a/l Rajan', 'Ahmad Danial bin Zulkifli', 'Wong Jia Hui', 'Kavitha a/p Murugan', 'Siti Nurhaliza binti Ismail',
        'Lee Chun Kit', 'Dinesh a/l Krishnan', 'Farah Amira binti Azman', 'Chong Mei Ling', 'Harish a/l Selvam',
        'Muhammad Hafiz bin Yusof', 'Ng Zhi Hao', 'Shalini a/p Ramasamy', 'Nurul Izzah binti Kamal', 'Goh Kah Yee',
        'Vijay a/l Chandran', 'Aiman Hakim bin Roslan', 'Teo Jun Wei', 'Deepa a/p Nair', 'Nur Sabrina binti Hashim',
        'Chan Wen Xuan', 'Thiru a/l Maniam', 'Mohd Irfan bin Abdullah', 'Yap Shi Min', 'Lavanya a/p Gopal',
        'Zulaikha binti Omar', 'Ooi Kai Xiang', 'Ganesh a/l Pillai', 'Amirul Hakimi bin Salleh', 'Low Pei San',
        'Meena a/p Ravi', 'Nurul Huda binti Samad', 'Chia Yong Sheng', 'Sanjay a/l Devan', 'Hazwan bin Mansor',
        'Koh Li Ting', 'Kumaresan a/l Arumugam', 'Nadia binti Fauzi', 'Ho Jun Jie', 'Anitha a/p Velu',
        'Syafiq bin Jaafar', 'Lau Mei Fen', 'Rajesh a/l Subramaniam', 'Aina Sofea binti Kassim', 'Soh Zhen Hong',
        'Nisha a/p Thangaraj', 'Razif bin Daud', 'Foo Yi Xuan', 'Prakash a/l Naidu', 'Husna binti Latif',
        'Yeoh Chee Keong', 'Revathi a/p Kandasamy', 'Danish Iskandar bin Noor', 'Phang Jia Wen', 'Sivakumar a/l Perumal',
    ];

    private const PROGRAMMES = ['Software Engineering', 'Information Technology', 'Business Administration', 'Accounting', 'Electrical and Electronic Engineering', 'Mass Communication'];

    private const DEPARTMENTS = ['Sports Office', 'Library', 'Faculty of Computing and Information Technology', 'Faculty of Accountancy, Finance and Business'];

    private const ORGANISATIONS = ['KL Badminton Club', 'Setapak Futsal Club', 'Wangsa Maju Residents Association', null, null];

    private const PURPOSES = [
        'Inter-faculty futsal tournament', 'Badminton club friendly match', 'Squash open day', 'Alumni networking sports day',
        'Tennis coaching clinic', 'Pickleball social night', 'Residents association badminton day', 'Basketball 3x3 charity game',
    ];

    private const REJECT_REASONS = ['The venue is reserved for a university event.', 'Please send the request at least two weeks ahead.', 'Add more detail about the event, then send a new request.'];

    private const REFUND_REASONS = ['The court was closed when I arrived.', 'I booked the wrong time by mistake.', 'I paid twice for the same booking.', 'I was ill and could not play.'];

    private const NOTIFICATIONS = [
        ['booking_reminder', 'Reminder: you have a booking tomorrow. Check in within 15 minutes of the start time.'],
        ['booking_reminder', 'Reminder: your booking starts in 2 hours. Bring your QR ticket.'],
        ['event_decision', 'Your event request is waiting for the Sports Office to review it.'],
        ['open_match', 'A player joined your open match.'],
        ['split_request', 'You were asked to pay your share of a booking.'],
        ['account', 'Your profile was updated.'],
    ];

    private Carbon $now;

    private $adminId;

    private $facilities;

    private $closures;

    private $promos;

    private array $facilitiesByRole = [];

    private array $otherLinkedUnitIds = [];

    private array $busy = [];

    private array $dayCount = [];

    private array $hourTaken = [];

    private array $promoUses = [];

    private array $made = [];

    private array $lateRentals = [];

    private int $refunds = 0;

    public function run(): void
    {
        if (User::where('email', 'bulk-01@example.test')->exists()) {
            $this->command?->info('Bulk test data is already here, so nothing was changed. Run php artisan fbs:clear-bulk-test first to start again.');

            return;
        }

        $tables = ['users', 'members', 'student_profiles', 'staff_profiles', 'alumni_profiles', 'public_profiles', 'bookings', 'payments', 'refunds', 'rentals', 'penalties', 'notifications'];
        $before = $this->countRows($tables);
        $demoBookings = [];

        DB::transaction(function () use (&$demoBookings) {
            $this->loadFacilities();

            if ($this->facilities->isEmpty()) {
                $this->command?->warn('No facilities found. Run TarumtFacilitySeeder first.');

                return;
            }

            $people = $this->makeMembers();
            $this->makeBookings($people, 400, -60, 21);
            $this->makeEvents($people);

            foreach (self::DEMO_EMAILS as $email) {
                $member = User::where('email', $email)->first()?->member;

                if ($member === null) {
                    $this->command?->warn('Skipped '.$email.': account not found.');

                    continue;
                }

                $demo = [['member' => $member, 'role' => BookingRules::roleOf($member), 'demo' => true]];
                $demoBookings[$email] = $this->makeBookings($demo, 30, -60, -1);
            }

            $this->makeRentals();
            $this->makeNotifications($people);
            $this->makePenalties();
        });

        $after = $this->countRows($tables);

        foreach ($tables as $table) {
            $this->command?->line(str_pad($table, 18).'+'.($after[$table] - $before[$table]).' (now '.$after[$table].')');
        }

        foreach ($demoBookings as $email => $count) {
            $this->command?->line($email.': +'.$count.' past bookings');
        }
    }

    private function countRows(array $tables): array
    {
        $counts = [];

        foreach ($tables as $table) {
            $counts[$table] = DB::table($table)->count();
        }

        return $counts;
    }

    private function loadFacilities(): void
    {
        $this->now = now();
        $this->adminId = Admin::whereNull('revoked_at')->value('user_id');

        $this->facilities = Facility::active()
            ->with(['units' => fn ($query) => $query->where('is_active', true), 'prices', 'equipment'])
            ->get()
            ->filter(fn ($facility) => $facility->units->isNotEmpty());

        foreach (['student', 'staff', 'alumni', 'public'] as $role) {
            $this->facilitiesByRole[$role] = $this->facilities->filter(fn ($facility) => in_array($role, $facility->bookableRoles()))->values();
        }

        foreach ($this->facilities as $facility) {
            $otherFacilityIds = array_diff(BookingRules::linkedFacilityIds($facility), [$facility->id]);
            $this->otherLinkedUnitIds[$facility->id] = Unit::whereIn('facility_id', $otherFacilityIds)->pluck('id')->all();
        }

        $from = today()->subDays(61);
        $to = today()->addDays(23);

        $existing = Booking::where('status', '!=', 'cancelled')->where('ends_at', '>', $from)->where('starts_at', '<', $to)->get();

        foreach ($existing as $booking) {
            $this->busy[$booking->unit_id][] = [$booking->starts_at->timestamp, $booking->ends_at->timestamp];
        }

        $this->closures = Closure::where('ends_at', '>', $from)->where('starts_at', '<', $to)->get();

        $this->promos = PromoCode::whereIn('code', ['WELCOME10', 'RM5OFF'])->get()
            ->filter(fn ($promo) => $promo->max_uses === null || $promo->max_uses - $promo->usesCount() > 3);
    }

    private function makeMembers(): array
    {
        $people = [];

        foreach (self::NAMES as $index => $name) {
            $number = $index + 1;
            $role = match (true) {
                $number <= 30 => 'student',
                $number <= 36 => 'staff',
                $number <= 48 => 'alumni',
                default => 'public',
            };
            $joinedAt = $this->now->copy()->subDays(random_int(90, 250));

            $user = $this->saveAt(new User([
                'name' => $name,
                'email' => 'bulk-'.str_pad($number, 2, '0', STR_PAD_LEFT).'@example.test',
                'password' => Hash::make(Str::random(32)),
                'status' => 'active',
                'email_verified_at' => $joinedAt,
            ]), $joinedAt);

            $member = $this->saveAt(new Member([
                'user_id' => $user->id,
                'member_no' => 'M'.str_pad((string) $user->id, 7, '0', STR_PAD_LEFT),
                'joined_at' => $joinedAt,
                'phone_number' => '01'.random_int(0, 9).'-'.random_int(1000000, 9999999),
                'email' => $user->email,
            ]), $joinedAt);

            $this->makeProfile($member, $role, $number, $joinedAt);
            $people[] = ['member' => $member, 'role' => $role, 'demo' => false];
        }

        return $people;
    }

    private function makeProfile(Member $member, string $role, int $number, Carbon $joinedAt): void
    {
        if ($role === 'student') {
            $profile = new StudentProfile([
                'member_id' => $member->user_id,
                'student_id' => sprintf('25WMR9%04d', $number),
                'programme' => Arr::random(self::PROGRAMMES),
            ]);
        } elseif ($role === 'staff') {
            $profile = new StaffProfile([
                'member_id' => $member->user_id,
                'staff_id' => sprintf('S9%04d', $number),
                'department' => Arr::random(self::DEPARTMENTS),
            ]);
        } elseif ($role === 'alumni') {
            $year = random_int(2012, 2024);
            $profile = new AlumniProfile([
                'member_id' => $member->user_id,
                'alumni_id' => sprintf('A%02d-9%04d', $year % 100, $number),
                'graduation_year' => $year,
                'former_programme' => Arr::random(self::PROGRAMMES),
                'verified_at' => $joinedAt,
                'verified_by' => $this->adminId,
            ]);
        } else {
            $profile = new PublicProfile([
                'member_id' => $member->user_id,
                'organisation' => Arr::random(self::ORGANISATIONS),
                'ic_number' => sprintf('%02d%02d%02d-%02d-%04d', random_int(70, 99), random_int(1, 12), random_int(1, 28), random_int(1, 14), random_int(1, 9999)),
            ]);
        }

        $this->saveAt($profile, $joinedAt);
    }

    private function makeBookings(array $people, int $howMany, int $firstDay, int $lastDay): int
    {
        $made = 0;

        for ($try = 0; $try < $howMany * 50 && $made < $howMany; $try++) {
            $person = Arr::random($people);
            $facility = $this->facilitiesByRole[$person['role']]->shuffle()->first();

            if ($facility === null) {
                continue;
            }

            $unit = $facility->units->random();
            $day = today()->addDays(random_int($firstDay, $lastDay));
            $hour = random_int((int) substr($facility->opens_at, 0, 2), (int) substr($facility->closes_at, 0, 2) - 1);
            $startsAt = $day->copy()->setTime($hour, 0);
            $endsAt = $startsAt->copy()->addHour();

            if ($endsAt->lte($this->now)) {
                $isPast = true;
            } elseif ($day->gt(today())) {
                $isPast = false;
            } else {
                continue;
            }

            $price = AvailabilityService::priceFor($facility, $person['role'], AvailabilityService::dayType($day->toDateString()));
            $dayKey = $person['member']->user_id.'|'.$day->toDateString();

            if ($price === null
                || ($this->dayCount[$dayKey] ?? 0) >= BookingRules::MAX_PER_DAY
                || isset($this->hourTaken[$dayKey.'|'.$hour])
                || ! $this->slotIsFree($facility, $unit, $startsAt, $endsAt)) {
                continue;
            }

            $this->makeBooking($person, $facility, $unit, $startsAt, $endsAt, $isPast, (float) $price);
            $this->dayCount[$dayKey] = ($this->dayCount[$dayKey] ?? 0) + 1;
            $this->hourTaken[$dayKey.'|'.$hour] = true;
            $made++;
        }

        return $made;
    }

    private function slotIsFree(Facility $facility, Unit $unit, Carbon $startsAt, Carbon $endsAt): bool
    {
        foreach ($this->closures as $closure) {
            $coversUnit = $closure->unit_id === null || $closure->unit_id == $unit->id;

            if ($closure->facility_id == $facility->id && $coversUnit && $closure->starts_at < $endsAt && $closure->ends_at > $startsAt) {
                return false;
            }
        }

        foreach (array_merge([$unit->id], $this->otherLinkedUnitIds[$facility->id]) as $unitId) {
            foreach ($this->busy[$unitId] ?? [] as [$busyStart, $busyEnd]) {
                if ($busyStart < $endsAt->timestamp && $busyEnd > $startsAt->timestamp) {
                    return false;
                }
            }
        }

        return true;
    }

    private function makeBooking(array $person, Facility $facility, Unit $unit, Carbon $startsAt, Carbon $endsAt, bool $isPast, float $price): void
    {
        $status = $this->pickStatus($isPast, $price > 0);
        $createdAt = $startsAt->copy()->subDays(random_int(1, 7));

        if ($createdAt->gt($this->now)) {
            $createdAt = $this->now->copy()->subHours(random_int(1, 48));
        }

        $booking = $this->saveAt(new Booking([
            'member_id' => $person['member']->user_id,
            'unit_id' => $unit->id,
            'booking_as' => $person['role'],
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'status' => $status,
            'qr_token' => 'bulk_'.Str::random(27),
            'checked_in_at' => $status === 'checked_in' ? $startsAt->copy()->addMinutes(random_int(0, 10)) : null,
        ]), $createdAt);

        $this->busy[$unit->id][] = [$startsAt->timestamp, $endsAt->timestamp];
        $this->made[] = ['booking' => $booking, 'facility' => $facility, 'demo' => $person['demo']];

        if ($price > 0) {
            $this->makeBookingPayment($booking, $price, $status);
        }
    }

    private function pickStatus(bool $isPast, bool $paidRole): string
    {
        $roll = random_int(1, 100);

        if ($isPast) {
            if ($roll <= 65) {
                return 'checked_in';
            }

            return $roll <= 80 ? 'no_show' : 'cancelled';
        }

        if ($paidRole) {
            if ($roll <= 60) {
                return 'confirmed';
            }

            return $roll <= 80 ? 'pending' : 'cancelled';
        }

        return $roll <= 85 ? 'confirmed' : 'cancelled';
    }

    private function makeBookingPayment(Booking $booking, float $price, string $status): void
    {
        if ($status === 'pending') {
            $this->makePayment($booking, $price, false);
        } elseif ($status === 'cancelled') {
            if ($this->refunds < self::MAX_REFUNDS && $this->chance(60)) {
                $payment = $this->makePayment($booking, $price, true);
                $this->makeRefund($payment, $this->chance(70) ? 'approved' : 'pending', 'Automatic: Booking cancelled by the member', true);
            } else {
                $this->makePayment($booking, $price, false);
            }
        } else {
            $payment = $this->makePayment($booking, $price, true);

            if ($this->refunds < self::MAX_REFUNDS && $this->chance(6)) {
                $this->makeRefund($payment, $this->chance(50) ? 'pending' : 'rejected', Arr::random(self::REFUND_REASONS), false);
            }
        }
    }

    private function makePayment(Booking $booking, float $subtotal, bool $paid): Payment
    {
        $promo = $paid ? $this->pickPromo($subtotal) : null;
        $discount = 0;

        if ($promo) {
            $discount = $promo->discount_type === 'percent' ? $subtotal * (float) $promo->discount_value / 100 : (float) $promo->discount_value;
            $discount = round(min($discount, $subtotal), 2);
        }

        $sst = round(($subtotal - $discount) * 0.06, 2);
        $fee = $subtotal - $discount > 0 ? 2.00 : 0;

        $payment = $this->saveAt(new Payment([
            'booking_id' => $booking->id,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'sst' => $sst,
            'fee' => $fee,
            'amount' => round($subtotal - $discount + $sst + $fee, 2),
            'status' => 'pending',
            'type' => 'booking',
            'promo_code_id' => $promo?->id,
            'due_at' => $booking->created_at->copy()->addMinutes(15),
        ]), $booking->created_at);

        $this->finishPayment($payment, $paid, $booking->created_at->copy()->addMinutes(5));

        return $payment;
    }

    private function pickPromo(float $subtotal): ?PromoCode
    {
        $promo = $this->promos->first(fn ($promo) => ($this->promoUses[$promo->id] ?? 0) < 3);

        if ($promo === null || $subtotal < 10 || ! $this->chance(10)) {
            return null;
        }

        $this->promoUses[$promo->id] = ($this->promoUses[$promo->id] ?? 0) + 1;

        return $promo;
    }

    private function finishPayment(Payment $payment, bool $paid, Carbon $when): void
    {
        $payment->reference = 'bulk_'.Str::random(20);
        $payment->updated_at = $when;

        if ($paid) {
            $method = Arr::random(['card', 'fpx', 'grabpay']);

            $payment->status = 'paid';
            $payment->method = $method;
            $payment->card_last4 = $method === 'card' ? '4242' : null;
            $payment->receipt_no = 'RCP-'.$when->format('Ymd').'-'.str_pad($payment->id, 5, '0', STR_PAD_LEFT);
            $payment->paid_at = $when;
        }

        $payment->save();
    }

    private function makeRefund(Payment $payment, string $status, string $reason, bool $automatic): void
    {
        $requestedAt = $payment->paid_at->copy()->addDay()->min($this->now);

        $this->saveAt(new Refund([
            'payment_id' => $payment->id,
            'amount' => $payment->amount,
            'reason' => $reason,
            'status' => $status,
            'reviewed_by' => $status === 'pending' || $automatic ? null : $this->adminId,
            'requested_at' => $requestedAt,
        ]), $requestedAt);

        if ($status === 'approved') {
            $payment->status = 'refunded';
            $payment->updated_at = $requestedAt;
            $payment->save();
        }

        $this->refunds++;
    }

    private function makeEvents(array $people): void
    {
        $kinds = array_merge(
            array_fill(0, 5, 'pending'),
            array_fill(0, 4, 'awaiting'),
            array_fill(0, 4, 'confirmed'),
            array_fill(0, 2, 'unpaid'),
            array_fill(0, 3, 'rejected'),
            array_fill(0, 2, 'past'),
        );

        foreach ($kinds as $kind) {
            if ($this->adminId === null && $kind !== 'rejected') {
                $kind = 'pending';
            }

            $this->makeEvent($people, $kind);
        }
    }

    private function makeEvent(array $people, string $kind): void
    {
        for ($try = 0; $try < 60; $try++) {
            $person = Arr::random($people);
            $facility = $this->facilitiesByRole[$person['role']]->where('booking_mode', 'unit')->shuffle()->first();

            if ($facility === null) {
                continue;
            }

            $day = today()->addDays($kind === 'past' ? random_int(-40, -3) : random_int(9, 21));
            $rate = (float) $facility->prices->where('day_type', AvailabilityService::dayType($day->toDateString()))->max('amount');
            $hours = random_int(2, 4);
            $opens = (int) substr($facility->opens_at, 0, 2);
            $closes = (int) substr($facility->closes_at, 0, 2);

            if ($rate <= 0 || $closes - $opens < $hours) {
                continue;
            }

            $unit = $facility->units->random();
            $startsAt = $day->copy()->setTime(random_int($opens, $closes - $hours), 0);
            $endsAt = $startsAt->copy()->addHours($hours);

            if (! $this->slotIsFree($facility, $unit, $startsAt, $endsAt)) {
                continue;
            }

            $this->saveEvent($person, $unit, $startsAt, $endsAt, $kind);

            return;
        }
    }

    private function saveEvent(array $person, Unit $unit, Carbon $startsAt, Carbon $endsAt, string $kind): void
    {
        $statuses = ['pending' => 'pending', 'awaiting' => 'pending', 'confirmed' => 'confirmed', 'unpaid' => 'cancelled', 'rejected' => 'cancelled', 'past' => 'checked_in'];
        $createdAt = $kind === 'past' ? $startsAt->copy()->subDays(20) : $this->now->copy()->subDays(random_int(2, 5));
        $approved = in_array($kind, ['awaiting', 'confirmed', 'unpaid', 'past']);

        $booking = new Booking([
            'member_id' => $person['member']->user_id,
            'approved_by' => $approved ? $this->adminId : null,
            'unit_id' => $unit->id,
            'booking_as' => $person['role'],
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'status' => $statuses[$kind],
            'qr_token' => 'bulk_'.Str::random(27),
            'checked_in_at' => $kind === 'past' ? $startsAt : null,
            'purpose' => Arr::random(self::PURPOSES),
        ]);

        if ($kind === 'unpaid') {
            $booking->reject_reason = 'Deposit not paid in time';
        } elseif ($kind === 'rejected') {
            $booking->reject_reason = Arr::random(self::REJECT_REASONS);
        }

        $this->saveAt($booking, $createdAt);
        $this->busy[$unit->id][] = [$startsAt->timestamp, $endsAt->timestamp];

        if (! $approved) {
            return;
        }

        $approvedAt = $createdAt->copy()->addDay();
        $balancePaid = $this->chance(50);

        app(EventPaymentController::class)->createParts($booking, $approvedAt);

        foreach ($booking->payments()->orderBy('id')->get() as $payment) {
            $paid = $kind === 'past' || ($kind === 'confirmed' && ($payment->type === 'deposit' || $balancePaid));

            if ($kind === 'unpaid') {
                $payment->due_at = $this->now->copy()->subDays(random_int(1, 5));
            } elseif ($kind === 'past') {
                $payment->due_at = $startsAt->copy()->subDays($payment->type === 'deposit' ? 14 : 7);
            }

            $payment->created_at = $approvedAt;
            $payment->last_reminded_at = $paid ? null : $payment->due_at;
            $this->finishPayment($payment, $paid, $approvedAt->copy()->addHours(3));
        }
    }

    private function makeRentals(): void
    {
        $rented = 0;

        foreach (Arr::shuffle($this->made) as $item) {
            $booking = $item['booking'];
            $facility = $item['facility'];

            if ($rented >= 40) {
                break;
            }

            if ($facility->equipment->isEmpty() || ! in_array($booking->status, ['checked_in', 'confirmed'])) {
                continue;
            }

            $equipment = $facility->equipment->random();
            $quantity = random_int(1, 2);

            if ($equipment->availableFor($booking) < $quantity) {
                continue;
            }

            $paidAt = $booking->created_at->copy()->addMinutes(10);
            $price = (float) $equipment->rental_price;
            $payment = null;

            if ($price > 0) {
                $payment = $this->saveAt(new Payment([
                    'booking_id' => $booking->id,
                    'subtotal' => $price * $quantity,
                    'discount' => 0,
                    'sst' => 0,
                    'fee' => 0,
                    'amount' => $price * $quantity,
                    'status' => 'pending',
                    'type' => 'equipment',
                    'due_at' => $paidAt,
                ]), $booking->created_at);

                $this->finishPayment($payment, true, $paidAt);
            }

            $rental = $this->saveAt(new Rental([
                'booking_id' => $booking->id,
                'equipment_id' => $equipment->id,
                'payment_id' => $payment?->id,
                'quantity' => $quantity,
                'unit_price' => $price,
                'return_status' => $booking->status === 'checked_in' ? $this->pickReturnStatus() : null,
            ]), $paidAt);

            if ($rental->return_status === 'late' && ! $item['demo']) {
                $this->lateRentals[] = ['rental' => $rental, 'booking' => $booking, 'equipment' => $equipment];
            }

            $rented++;
        }
    }

    private function pickReturnStatus(): string
    {
        $roll = random_int(1, 100);

        if ($roll <= 70) {
            return 'returned';
        }

        return $roll <= 90 ? 'late' : 'damaged';
    }

    private function makeNotifications(array $people): void
    {
        foreach ($people as $person) {
            $user = $person['member']->user_id;
            $this->saveNotification($user, 'account', 'Welcome to TAR UMT FBS. Your account is ready.', $this->now->copy()->subDays(random_int(60, 90)));

            for ($i = random_int(1, 5); $i > 0; $i--) {
                [$type, $message] = Arr::random(self::NOTIFICATIONS);
                $this->saveNotification($user, $type, $message, $this->now->copy()->subDays(random_int(1, 40))->subHours(random_int(0, 23)));
            }
        }
    }

    private function saveNotification(int $userId, string $type, string $message, Carbon $createdAt): void
    {
        $this->saveAt(new Notification([
            'user_id' => $userId,
            'type' => $type,
            'message' => $message,
            'read_at' => $this->chance(50) ? $createdAt->copy()->addHours(3) : null,
        ]), $createdAt);
    }

    private function makePenalties(): void
    {
        $bans = 0;

        foreach ($this->made as $item) {
            $booking = $item['booking'];

            if ($bans >= 4) {
                break;
            }

            if ($item['demo'] || $booking->status !== 'no_show' || $booking->starts_at->gt(today()->subDays(5))) {
                continue;
            }

            $this->saveAt(new Penalty([
                'member_id' => $booking->member_id,
                'booking_id' => $booking->id,
                'type' => 'ban',
                'amount' => 0,
                'reason' => 'bulk test no-show: '.$item['facility']->name.' on '.$booking->starts_at->format('d M Y'),
                'ends_at' => $booking->ends_at->copy()->addDays(3),
                'status' => $bans === 0 ? 'lifted' : 'active',
            ]), $booking->ends_at);

            $bans++;
        }

        foreach (array_slice($this->lateRentals, 0, 2) as $late) {
            $this->saveAt(new Penalty([
                'member_id' => $late['booking']->member_id,
                'rental_id' => $late['rental']->id,
                'type' => 'fine',
                'amount' => Rental::LATE_FEE,
                'reason' => 'bulk test late equipment return: '.$late['rental']->quantity.' x '.$late['equipment']->name,
                'status' => 'active',
            ]), $late['booking']->ends_at);
        }
    }

    private function saveAt($model, Carbon $time)
    {
        $model->created_at = $time;
        $model->updated_at = $time;
        $model->save();

        return $model;
    }

    private function chance(int $percent): bool
    {
        return random_int(1, 100) <= $percent;
    }
}
