<?php

/** Author: TAR UMT FBS team (M1-M4) */

namespace Database\Seeders;

use App\Http\Controllers\EventPaymentController;
use App\Models\Admin;
use App\Models\Booking;
use App\Models\BookingParticipant;
use App\Models\Closure;
use App\Models\DamageReport;
use App\Models\Equipment;
use App\Models\Facility;
use App\Models\Member;
use App\Models\OpenMatch;
use App\Models\Payment;
use App\Models\PaymentShare;
use App\Models\Penalty;
use App\Models\PenaltyAppeal;
use App\Models\PromoCode;
use App\Models\Refund;
use App\Models\Rental;
use App\Models\Unit;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Services\BookingRules;
use App\Services\OpenMatchSeats;
use App\Services\PenaltyService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BulkTestSeederExtra extends Seeder
{
    private const DEMO_EMAILS = ['demo@student.tarc.edu.my', 'demo2@student.tarc.edu.my', 'demo.alumni@example.com'];

    private const EQUIPMENT_MARK = ' (bulk)';

    private const EQUIPMENT = [
        ['Badminton', 'Sports Complex', 'Badminton racket', 20, 4],
        ['Badminton', 'Sports Complex', 'Shuttlecock tube', 40, 6],
        ['Badminton', 'Sports Complex', 'Portable net set', 4, 8],
        ['Squash', 'Sports Complex', 'Squash racket', 12, 4],
        ['Squash', 'Sports Complex', 'Squash ball', 30, 3],
        ['Squash', 'Club House', 'Squash racket', 8, 4],
        ['Squash', 'Club House', 'Protective goggles', 10, 2],
        ['Tennis', 'Sports Complex', 'Tennis racket', 12, 5],
        ['Tennis', 'Sports Complex', 'Tennis ball can', 20, 6],
        ['Pickleball', 'Sports Complex', 'Pickleball paddle', 16, 4],
        ['Pickleball', 'Sports Complex', 'Pickleball ball', 30, 2],
        ['Pickleball', 'Skyfield Arena', 'Pickleball paddle', 16, 4],
        ['Pickleball', 'Skyfield Arena', 'Portable net set', 3, 8],
        ['Futsal', 'Skyfield Arena', 'Futsal ball', 8, 5],
        ['Futsal', 'Skyfield Arena', 'Training bibs set', 10, 3],
        ['Futsal', 'Skyfield Arena', 'Cone set', 10, 2],
        ['Football', 'Skyfield Arena', 'Football', 10, 5],
        ['Football', 'Skyfield Arena', 'Cone set', 8, 2],
        ['Basketball 3x3', 'Outdoor Facilities', 'Basketball', 10, 4],
        ['Basketball 3x3', 'Outdoor Facilities', 'Ball pump', 4, 1],
        ['Basketball', 'Outdoor Facilities', 'Basketball', 12, 4],
        ['Basketball', 'Outdoor Facilities', 'Portable scoreboard', 2, 10],
        ['Martial Art Foyer', 'Club House', 'Yoga mat', 25, 2],
        ['Martial Art Foyer', 'Club House', 'Punching pad pair', 10, 5],
        ['Gymnasium', 'Club House', 'Yoga mat', 20, 2],
        ['Gymnasium', 'Club House', 'Resistance band', 30, 1.5],
        ['Gymnasium', 'Sports Complex', 'Yoga mat', 15, 2],
        ['Snooker', 'Club House', 'Snooker cue', 8, 3],
        ['Snooker', 'Club House', 'Table tennis bat set', 10, 2.5],
        ['Karaoke Room', 'Club House', 'Wireless microphone', 4, 10],
    ];

    private const PURPOSES = [
        'Inter-faculty futsal tournament', 'Badminton club friendly match', 'Squash open day', 'Alumni networking sports day',
        'Tennis coaching clinic', 'Pickleball social night', 'Residents association badminton day', 'Basketball 3x3 charity game',
        'Freshmen orientation games', 'Staff wellness sports morning', 'Karaoke night for the debate society', 'Snooker league round',
    ];

    private const REJECT_REASONS = ['The venue is reserved for a university event.', 'Please send the request at least two weeks ahead.', 'Add more detail about the event, then send a new request.'];

    private const DAMAGE = [
        'The net is torn near the middle.', 'The floor is slippery near the entrance.', 'A light above the court keeps flickering.',
        'The scoreboard does not turn on.', 'The door lock is broken.', 'Water drips from the ceiling after rain.',
        'The wall padding is coming off.', 'A bench is cracked and unsafe to sit on.', 'The air conditioner is leaking.',
        'The line markings are worn out.',
    ];

    private Carbon $now;

    private $adminId;

    private $facilities;

    private $closures;

    private array $people = [];

    private array $demoPeople = [];

    private array $facilitiesByRole = [];

    private array $otherLinkedUnitIds = [];

    private array $busy = [];

    private array $dayCount = [];

    private array $memberBusy = [];

    private array $demoMade = [];

    public function run(): void
    {
        if (PromoCode::where('code', 'BULK-01')->exists()) {
            $this->command?->info('Extra bulk test data is already here, so nothing was changed. Run php artisan fbs:clear-bulk-test first to start again.');

            return;
        }

        if (! User::where('email', 'bulk-01@example.test')->exists()) {
            $this->command?->warn('Run BulkTestSeeder first (php artisan db:seed --class=BulkTestSeeder), then run this seeder.');

            return;
        }

        $tables = ['promo_codes', 'penalties', 'penalty_appeals', 'damage_reports', 'closures', 'equipment', 'rentals', 'bookings', 'payments', 'payment_shares', 'refunds', 'open_matches', 'booking_participants'];
        $before = $this->countRows($tables);

        DB::transaction(function () {
            $this->loadData();

            if ($this->facilities->isEmpty()) {
                $this->command?->warn('No facilities found. Run TarumtFacilitySeeder first.');

                return;
            }

            $this->makeEquipment();
            $this->makeOpenMatches();
            $this->makeRentals();
            $this->makeEvents();
            $this->makePenaltiesAndAppeals();
            $this->makeDamageReports();
            $this->makePromoCodes();
        });

        $after = $this->countRows($tables);

        foreach ($tables as $table) {
            $this->command?->line(str_pad($table, 22).'+'.($after[$table] - $before[$table]).' (now '.$after[$table].')');
        }

        foreach ($this->demoMade as $email => $counts) {
            $this->command?->line($email.': +'.($counts['events'] ?? 0).' event requests, +'.($counts['matches'] ?? 0).' open matches, +'.($counts['rentals'] ?? 0).' rentals');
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

    private function loadData(): void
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

        $from = today()->subDays(70);

        $existing = Booking::where('status', '!=', 'cancelled')->where('ends_at', '>', $from)->with('bookingParticipants')->get();

        foreach ($existing as $booking) {
            $this->busy[$booking->unit_id][] = [$booking->starts_at->timestamp, $booking->ends_at->timestamp];

            if ($booking->purpose === null && $booking->starts_at->gte(today())) {
                $this->holdMember($booking->member_id, $booking->starts_at, $booking->ends_at);

                foreach ($booking->bookingParticipants as $player) {
                    $this->holdMember($player->member_id, $booking->starts_at, $booking->ends_at);
                }
            }
        }

        $this->closures = Closure::where('ends_at', '>', $from)->get();

        $bulkUserIds = User::where('email', 'like', 'bulk-%@example.test')->pluck('id');

        foreach (Member::whereIn('user_id', $bulkUserIds)->get() as $member) {
            $this->people[] = ['member' => $member, 'role' => BookingRules::roleOf($member), 'demo' => false, 'email' => null];
        }

        foreach (self::DEMO_EMAILS as $email) {
            $member = User::where('email', $email)->first()?->member;

            if ($member === null) {
                $this->command?->warn('Skipped '.$email.': account not found.');

                continue;
            }

            $this->demoPeople[] = ['member' => $member, 'role' => BookingRules::roleOf($member), 'demo' => true, 'email' => $email];
            $this->demoMade[$email] = ['events' => 0, 'matches' => 0, 'rentals' => 0];
        }
    }

    private function makeEquipment(): void
    {
        foreach (self::EQUIPMENT as [$facilityName, $building, $item, $stock, $price]) {
            $facility = $this->facilities->first(fn ($facility) => $facility->name === $facilityName && $facility->building === $building);

            if ($facility === null) {
                continue;
            }

            $this->saveAt(new Equipment([
                'facility_id' => $facility->id,
                'name' => $item.self::EQUIPMENT_MARK,
                'stock' => $stock,
                'rental_price' => $price,
            ]), $this->now->copy()->subDays(random_int(20, 60)));
        }

        $this->facilities->load('equipment');
    }

    private function makeOpenMatches(): void
    {
        $kinds = array_merge(
            array_fill(0, 16, 'open'),
            array_fill(0, 10, 'full'),
            array_fill(0, 6, 'held'),
            array_fill(0, 8, 'cancelled'),
        );

        $payers = array_values(array_filter($this->people, fn ($person) => in_array($person['role'], ['alumni', 'public'])));

        foreach ($kinds as $kind) {
            $pool = $kind === 'held' ? $payers : $this->people;

            for ($try = 0; $try < 20 && $pool !== []; $try++) {
                if ($this->makeMatch(Arr::random($pool), $kind)) {
                    break;
                }
            }
        }

        foreach ($this->demoPeople as $person) {
            foreach (['open', 'open', 'full'] as $kind) {
                for ($try = 0; $try < 20; $try++) {
                    if ($this->makeMatch($person, $kind)) {
                        $this->demoMade[$person['email']]['matches']++;

                        break;
                    }
                }
            }
        }
    }

    private function matchFacilities(string $role)
    {
        return $this->facilitiesByRole[$role]
            ->where('booking_mode', 'unit')
            ->filter(fn ($facility) => $facility->units->where('min_pax', '<=', 6)->isNotEmpty());
    }

    private function findSlot(array $person, bool $mustPay): ?array
    {
        $facilities = $this->matchFacilities($person['role']);

        if ($facilities->isEmpty()) {
            return null;
        }

        for ($try = 0; $try < 80; $try++) {
            $facility = $facilities->random();
            $unit = $facility->units->where('min_pax', '<=', 6)->random();
            $day = today()->addDays(random_int(9, 21));
            $hour = random_int((int) substr($facility->opens_at, 0, 2), (int) substr($facility->closes_at, 0, 2) - 1);
            $startsAt = $day->copy()->setTime($hour, 0);
            $endsAt = $startsAt->copy()->addHour();
            $price = AvailabilityService::priceFor($facility, $person['role'], AvailabilityService::dayType($day->toDateString()));

            if ($price === null
                || ($mustPay && (float) $price <= 0)
                || ! $this->memberIsFree($person['member']->user_id, $startsAt, $endsAt)
                || ! $this->slotIsFree($facility, $unit, $startsAt, $endsAt)) {
                continue;
            }

            return [$facility, $unit, $startsAt, $endsAt, (float) $price];
        }

        return null;
    }

    private function makeMatch(array $person, string $kind): bool
    {
        $slot = $this->findSlot($person, $kind === 'held');

        if ($slot === null) {
            return false;
        }

        [$facility, $unit, $startsAt, $endsAt, $price] = $slot;

        $status = ['open' => 'confirmed', 'full' => 'confirmed', 'held' => 'pending', 'cancelled' => 'cancelled'][$kind];
        $createdAt = $this->now->copy()->subHours(random_int(2, 120));

        $booking = $this->saveAt(new Booking([
            'member_id' => $person['member']->user_id,
            'unit_id' => $unit->id,
            'booking_as' => $person['role'],
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'status' => $status,
            'qr_token' => 'bulk_'.Str::random(27),
        ]), $createdAt);

        $target = random_int(max($unit->min_pax, 2), min($unit->max_pax, 6));
        $wanted = match ($kind) {
            'open' => random_int(0, $target - 2),
            'full' => $target - 1,
            'held' => random_int(1, max(1, $target - 2)),
            default => 0,
        };

        $joined = [];

        if ($kind !== 'cancelled') {
            $this->busy[$unit->id][] = [$startsAt->timestamp, $endsAt->timestamp];
            $this->holdMember($person['member']->user_id, $startsAt, $endsAt);
            $joined = $this->addJoiners($booking, $facility, $person, $wanted);
        }

        if ($price > 0) {
            $this->makeMatchPayment($booking, $price, $kind, $target, $joined);
        }

        $this->saveAt(new OpenMatch([
            'booking_id' => $booking->id,
            'status' => 1 + count($joined) >= $target ? 'closed' : 'open',
            'target_pax' => $target,
        ]), $createdAt->copy()->addMinutes(random_int(5, 60)));

        return true;
    }

    private function addJoiners(Booking $booking, Facility $facility, array $host, int $wanted): array
    {
        $joined = [];
        $hostIsStudentOrStaff = in_array($host['role'], ['student', 'staff']);

        foreach (Arr::shuffle($this->people) as $person) {
            if (count($joined) >= $wanted) {
                break;
            }

            $memberId = $person['member']->user_id;
            $joinerIsStudentOrStaff = in_array($person['role'], ['student', 'staff']);

            if ($memberId == $host['member']->user_id
                || ! in_array($person['role'], $facility->bookableRoles())
                || (! $joinerIsStudentOrStaff && $hostIsStudentOrStaff)
                || ! $this->memberIsFree($memberId, $booking->starts_at, $booking->ends_at)) {
                continue;
            }

            $this->saveAt(new BookingParticipant(['booking_id' => $booking->id, 'member_id' => $memberId]), $booking->created_at->copy()->addHours(random_int(1, 20))->min($this->now));
            $this->holdMember($memberId, $booking->starts_at, $booking->ends_at);
            $joined[] = $person['member'];
        }

        return $joined;
    }

    private function makeMatchPayment(Booking $booking, float $price, string $kind, int $target, array $joined): void
    {
        if ($kind === 'held') {
            $payment = $this->makePayment($booking, $price, false, $booking->starts_at->copy()->subHours(OpenMatchSeats::DEADLINE_HOURS));
            $totalSen = (int) round($payment->amount * 100);
            $seatSen = intdiv($totalSen, $target);
            $paidAt = $booking->created_at->copy()->addMinutes(5);

            $this->makeShare($payment, $booking->member_id, $totalSen - $seatSen * ($target - 1), $paidAt);

            foreach ($joined as $member) {
                $this->makeShare($payment, $member->user_id, $seatSen, $paidAt->copy()->addMinutes(random_int(5, 60)));
            }

            return;
        }

        $payment = $this->makePayment($booking, $price, true);

        if ($kind === 'cancelled') {
            $requestedAt = $payment->paid_at->copy()->addDay()->min($this->now);

            $this->saveAt(new Refund([
                'payment_id' => $payment->id,
                'amount' => $payment->amount,
                'reason' => 'Automatic: Open match cancelled',
                'status' => 'approved',
                'reviewed_by' => null,
                'requested_at' => $requestedAt,
            ]), $requestedAt);

            $payment->status = 'refunded';
            $payment->updated_at = $requestedAt;
            $payment->save();
        }
    }

    private function makeShare(Payment $payment, int $memberId, int $amountSen, Carbon $paidAt): void
    {
        $this->saveAt(new PaymentShare([
            'payment_id' => $payment->id,
            'member_id' => $memberId,
            'amount' => $amountSen / 100,
            'status' => 'paid',
            'paid_at' => $paidAt,
            'reference' => 'bulk_'.Str::random(20),
        ]), $paidAt);
    }

    private function makeRentals(): void
    {
        $bulkIds = array_map(fn ($person) => $person['member']->user_id, $this->people);
        $this->rentBookings($bulkIds, 80, null);

        foreach ($this->demoPeople as $person) {
            $this->rentBookings([$person['member']->user_id], 4, $person['email']);
        }
    }

    private function rentBookings(array $memberIds, int $limit, ?string $demoEmail): void
    {
        $bookings = Booking::where('qr_token', 'like', 'bulk_%')
            ->whereNull('purpose')
            ->whereIn('status', ['checked_in', 'confirmed'])
            ->whereIn('member_id', $memberIds)
            ->with('unit.facility.equipment')
            ->get()
            ->shuffle();

        $rented = 0;

        foreach ($bookings as $booking) {
            $equipment = $booking->unit->facility->equipment->filter(fn ($item) => str_ends_with($item->name, self::EQUIPMENT_MARK))->shuffle()->first();
            $quantity = random_int(1, 3);

            if ($rented >= $limit) {
                break;
            }

            if ($equipment === null || $equipment->availableFor($booking) < $quantity) {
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

            $this->saveAt(new Rental([
                'booking_id' => $booking->id,
                'equipment_id' => $equipment->id,
                'payment_id' => $payment?->id,
                'quantity' => $quantity,
                'unit_price' => $price,
                'return_status' => $booking->status === 'checked_in' ? $this->pickReturnStatus($demoEmail !== null) : null,
            ]), $paidAt);

            $rented++;

            if ($demoEmail !== null) {
                $this->demoMade[$demoEmail]['rentals']++;
            }
        }
    }

    private function pickReturnStatus(bool $isDemo): string
    {
        $roll = random_int(1, 100);

        if ($isDemo || $roll <= 70) {
            return 'returned';
        }

        return $roll <= 90 ? 'late' : 'damaged';
    }

    private function makeEvents(): void
    {
        $kinds = array_merge(
            array_fill(0, 10, 'pending'),
            array_fill(0, 6, 'awaiting'),
            array_fill(0, 8, 'confirmed'),
            array_fill(0, 6, 'rejected'),
            array_fill(0, 6, 'cancelled'),
            array_fill(0, 4, 'past'),
        );

        shuffle($kinds);

        foreach ($kinds as $kind) {
            $this->makeEvent(Arr::random($this->people), $this->safeKind($kind));
        }

        foreach ($this->demoPeople as $person) {
            foreach (['pending', 'pending', 'awaiting', 'confirmed', 'confirmed', 'rejected', 'cancelled', 'past'] as $kind) {
                if ($this->makeEvent($person, $this->safeKind($kind))) {
                    $this->demoMade[$person['email']]['events']++;
                }
            }
        }
    }

    private function safeKind(string $kind): string
    {
        if ($this->adminId === null && ! in_array($kind, ['pending', 'rejected', 'cancelled'])) {
            return 'pending';
        }

        return $kind;
    }

    private function makeEvent(array $person, string $kind): bool
    {
        [$firstDay, $lastDay] = match ($kind) {
            'past' => [-40, -3],
            'awaiting', 'confirmed' => [16, 30],
            default => [9, 30],
        };

        for ($try = 0; $try < 60; $try++) {
            $facility = $this->facilitiesByRole[$person['role']]->where('booking_mode', 'unit')->shuffle()->first();

            if ($facility === null) {
                return false;
            }

            $day = today()->addDays(random_int($firstDay, $lastDay));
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

            if ($this->chance(30)) {
                $endsAt->addDays(random_int(1, 3));
            }

            if (! $this->slotIsFree($facility, $unit, $startsAt, $endsAt)) {
                continue;
            }

            $this->saveEvent($person, $unit, $startsAt, $endsAt, $kind);

            return true;
        }

        return false;
    }

    private function saveEvent(array $person, $unit, Carbon $startsAt, Carbon $endsAt, string $kind): void
    {
        $statuses = ['pending' => 'pending', 'awaiting' => 'pending', 'confirmed' => 'confirmed', 'rejected' => 'cancelled', 'cancelled' => 'cancelled', 'past' => 'checked_in'];
        $createdAt = $kind === 'past' ? $startsAt->copy()->subDays(20) : $this->now->copy()->subDays(random_int(2, 5));
        $approved = in_array($kind, ['awaiting', 'confirmed', 'past']);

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

        if ($kind === 'rejected') {
            $booking->reject_reason = Arr::random(self::REJECT_REASONS);
        }

        $this->saveAt($booking, $createdAt);

        if ($statuses[$kind] !== 'cancelled') {
            $this->busy[$unit->id][] = [$startsAt->timestamp, $endsAt->timestamp];
        }

        if (! $approved) {
            return;
        }

        $approvedAt = $createdAt->copy()->addDay();
        $balancePaid = $this->chance(50);

        app(EventPaymentController::class)->createParts($booking, $approvedAt);

        foreach ($booking->payments()->orderBy('id')->get() as $payment) {
            $paid = $kind === 'past' || ($kind === 'confirmed' && ($payment->type === 'deposit' || $balancePaid));

            if ($kind === 'past') {
                $payment->due_at = $startsAt->copy()->subDays($payment->type === 'deposit' ? 14 : 7);
            } elseif ($payment->type === 'deposit') {
                $payment->due_at = $this->now->copy()->addDays(random_int(8, 13));
            } else {
                $payment->due_at = $startsAt->copy()->subDays(7);
            }

            $payment->created_at = $approvedAt;
            $payment->last_reminded_at = $paid ? null : $payment->due_at;
            $this->finishPayment($payment, $paid, $approvedAt->copy()->addHours(3));
        }
    }

    private function makePenaltiesAndAppeals(): void
    {
        $bulkIds = array_map(fn ($person) => $person['member']->user_id, $this->people);

        $rentals = Rental::with('booking', 'equipment')
            ->whereIn('return_status', ['late', 'damaged'])
            ->whereDoesntHave('penalty')
            ->whereHas('booking', fn ($query) => $query->whereIn('member_id', $bulkIds))
            ->get()
            ->shuffle()
            ->values();

        $noShows = Booking::with('unit.facility')
            ->where('status', 'no_show')
            ->where('qr_token', 'like', 'bulk_%')
            ->whereIn('member_id', $bulkIds)
            ->whereDoesntHave('penalty')
            ->get()
            ->shuffle()
            ->values();

        $plan = array_merge(
            array_fill(0, 12, ['fine', 'pending']),
            array_fill(0, 12, ['ban', 'pending']),
            array_fill(0, 4, ['fine', 'approved']),
            array_fill(0, 4, ['ban', 'approved']),
            array_fill(0, 4, ['fine', 'rejected']),
            array_fill(0, 4, ['ban', 'rejected']),
        );

        foreach ($plan as $index => [$type, $decision]) {
            $penalty = $type === 'fine'
                ? $this->makeFine($rentals->shift(), $bulkIds)
                : $this->makeBan($noShows->shift(), $bulkIds, $index);

            $penalty->status = ['pending' => 'appealed', 'approved' => 'lifted', 'rejected' => 'active'][$decision];
            $penalty->updated_at = $penalty->created_at;
            $penalty->save();

            $appealedAt = $penalty->created_at->copy()->addHours(random_int(1, 12))->min($this->now);

            $appeal = new PenaltyAppeal([
                'penalty_id' => $penalty->id,
                'explanation' => Arr::random(PenaltyService::APPEAL_REASONS[$type]),
                'status' => $decision,
                'reviewed_by' => $decision === 'pending' ? null : $this->adminId,
            ]);
            $appeal->created_at = $appealedAt;
            $appeal->updated_at = $decision === 'pending' ? $appealedAt : $appealedAt->copy()->addDays(random_int(1, 3))->min($this->now);
            $appeal->save();
        }
    }

    private function makeFine(?Rental $rental, array $bulkIds): Penalty
    {
        if ($rental !== null) {
            return $this->saveAt(new Penalty([
                'member_id' => $rental->booking->member_id,
                'rental_id' => $rental->id,
                'type' => 'fine',
                'amount' => $rental->penaltyAmount(),
                'reason' => 'bulk test '.$rental->return_status.' equipment return: '.$rental->quantity.' x '.$rental->equipment->name,
                'status' => 'active',
            ]), $rental->booking->ends_at);
        }

        return $this->saveAt(new Penalty([
            'member_id' => Arr::random($bulkIds),
            'type' => 'fine',
            'amount' => Arr::random([10, 15, 20, 30, 50]),
            'reason' => 'bulk test fine: equipment not returned to the counter',
            'status' => 'active',
        ]), $this->now->copy()->subDays(random_int(1, 25)));
    }

    private function makeBan(?Booking $booking, array $bulkIds, int $index): Penalty
    {
        $hours = [12, 24, 48][$index % 3];

        if ($booking !== null) {
            return $this->saveAt(new Penalty([
                'member_id' => $booking->member_id,
                'booking_id' => $booking->id,
                'type' => 'ban',
                'amount' => 0,
                'reason' => 'bulk test no-show: '.$booking->unit->facility->name.' on '.$booking->starts_at->format('d M Y'),
                'ends_at' => $booking->ends_at->copy()->addHours($hours),
                'status' => 'active',
            ]), $booking->ends_at);
        }

        $createdAt = $this->now->copy()->subDays(random_int(1, 25));

        return $this->saveAt(new Penalty([
            'member_id' => Arr::random($bulkIds),
            'type' => 'ban',
            'amount' => 0,
            'reason' => 'bulk test no-show: '.$this->facilities->random()->name.' on '.$createdAt->format('d M Y'),
            'ends_at' => $createdAt->copy()->addHours($hours),
            'status' => 'active',
        ]), $createdAt);
    }

    private function makeDamageReports(): void
    {
        $units = $this->facilities->flatMap(fn ($facility) => $facility->units)->values();
        $statuses = array_merge(
            array_fill(0, 12, DamageReport::OPEN),
            array_fill(0, 10, DamageReport::ASSIGNED),
            array_fill(0, 12, DamageReport::RESOLVED),
            array_fill(0, 6, DamageReport::DISMISSED),
        );

        shuffle($statuses);

        foreach ($statuses as $status) {
            $unit = $units->random();
            $createdAt = $this->now->copy()->subDays(random_int(2, 60))->subHours(random_int(0, 23));
            $hasAdmin = in_array($status, [DamageReport::ASSIGNED, DamageReport::RESOLVED]);

            $report = $this->saveAt(new DamageReport([
                'unit_id' => $unit->id,
                'reported_by' => Arr::random($this->people)['member']->user_id,
                'assigned_to' => $hasAdmin ? $this->adminId : null,
                'description' => Arr::random(self::DAMAGE),
                'status' => $status,
            ]), $createdAt);

            if ($status !== DamageReport::OPEN) {
                $report->updated_at = $createdAt->copy()->addDays(random_int(1, 5))->min($this->now);
                $report->save();
            }

            if ($status === DamageReport::ASSIGNED) {
                $this->makeRepairClosure($report, $unit);
            }
        }
    }

    private function makeRepairClosure(DamageReport $report, $unit): void
    {
        $facility = $this->facilities->firstWhere('id', $unit->facility_id);

        for ($try = 0; $try < 30; $try++) {
            $startsAt = today()->addDays(random_int(40, 60))->setTime(9, 0);
            $endsAt = $startsAt->copy()->addDays(random_int(0, 2))->setTime(21, 0);

            if (! $this->slotIsFree($facility, $unit, $startsAt, $endsAt)) {
                continue;
            }

            $closure = $this->saveAt(new Closure([
                'facility_id' => $unit->facility_id,
                'unit_id' => $unit->id,
                'damage_report_id' => $report->id,
                'reason' => mb_substr('Maintenance for damage report '.$report->code().': '.$report->description, 0, 255),
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
            ]), $report->updated_at);

            $this->closures->push($closure);

            return;
        }
    }

    private function makePromoCodes(): void
    {
        $kinds = array_merge(
            array_fill(0, 18, 'active'),
            array_fill(0, 10, 'expired'),
            array_fill(0, 8, 'used up'),
            array_fill(0, 4, 'scheduled'),
        );

        shuffle($kinds);

        $payments = Payment::where('type', 'booking')
            ->where('status', 'paid')
            ->whereNull('promo_code_id')
            ->where('reference', 'like', 'bulk_%')
            ->where('subtotal', '>=', 10)
            ->get()
            ->shuffle()
            ->values();

        foreach ($kinds as $index => $kind) {
            $isPercent = $index % 2 === 0;
            $uses = match ($kind) {
                'used up' => random_int(1, 3),
                'active' => random_int(0, 3),
                'expired' => random_int(0, 2),
                default => 0,
            };

            $startsAt = $this->now->copy()->subDays(random_int(10, 60));
            $endsAt = $this->now->copy()->addDays(random_int(10, 120));

            if ($kind === 'expired') {
                $endsAt = $this->now->copy()->subDays(random_int(3, 40));
                $startsAt = $endsAt->copy()->subDays(random_int(30, 90));
            } elseif ($kind === 'scheduled') {
                $startsAt = $this->now->copy()->addDays(random_int(5, 30));
                $endsAt = $startsAt->copy()->addDays(60);
            }

            $promo = $this->saveAt(new PromoCode([
                'code' => 'BULK-'.str_pad($index + 1, 2, '0', STR_PAD_LEFT),
                'discount_type' => $isPercent ? 'percent' : 'fixed',
                'discount_value' => $isPercent ? Arr::random([5, 10, 15, 20, 25, 30]) : Arr::random([2, 3, 5, 8, 10]),
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'max_uses' => null,
            ]), $startsAt->copy()->subDays(random_int(1, 10)));

            $used = 0;

            while ($used < $uses && $payments->isNotEmpty()) {
                $this->applyPromo($payments->shift(), $promo);
                $used++;
            }

            if ($kind === 'used up') {
                $promo->max_uses = $used;
            } elseif ($this->chance(50)) {
                $promo->max_uses = $used + random_int(20, 150);
            }

            $promo->save();
        }
    }

    private function applyPromo(Payment $payment, PromoCode $promo): void
    {
        $subtotal = (float) $payment->subtotal;
        $discount = $promo->discount_type === 'percent' ? $subtotal * (float) $promo->discount_value / 100 : (float) $promo->discount_value;
        $discount = round(min($discount, $subtotal), 2);
        $sst = round(($subtotal - $discount) * 0.06, 2);
        $fee = $subtotal - $discount > 0 ? 2.00 : 0;

        $payment->timestamps = false;
        $payment->fill([
            'promo_code_id' => $promo->id,
            'discount' => $discount,
            'sst' => $sst,
            'fee' => $fee,
            'amount' => round($subtotal - $discount + $sst + $fee, 2),
        ])->save();
    }

    private function memberIsFree(int $memberId, Carbon $startsAt, Carbon $endsAt): bool
    {
        if (($this->dayCount[$memberId.'|'.$startsAt->toDateString()] ?? 0) >= BookingRules::MAX_PER_DAY) {
            return false;
        }

        foreach ($this->memberBusy[$memberId] ?? [] as [$busyStart, $busyEnd]) {
            if ($busyStart < $endsAt->timestamp && $busyEnd > $startsAt->timestamp) {
                return false;
            }
        }

        return true;
    }

    private function holdMember(int $memberId, Carbon $startsAt, Carbon $endsAt): void
    {
        $key = $memberId.'|'.$startsAt->toDateString();

        $this->dayCount[$key] = ($this->dayCount[$key] ?? 0) + 1;
        $this->memberBusy[$memberId][] = [$startsAt->timestamp, $endsAt->timestamp];
    }

    private function slotIsFree(Facility $facility, $unit, Carbon $startsAt, Carbon $endsAt): bool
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

    private function makePayment(Booking $booking, float $subtotal, bool $paid, ?Carbon $dueAt = null): Payment
    {
        $sst = round($subtotal * 0.06, 2);
        $fee = $subtotal > 0 ? 2.00 : 0;
        $dueAt ??= $booking->created_at->copy()->addMinutes(15);

        $payment = $this->saveAt(new Payment([
            'booking_id' => $booking->id,
            'subtotal' => $subtotal,
            'discount' => 0,
            'sst' => $sst,
            'fee' => $fee,
            'amount' => round($subtotal + $sst + $fee, 2),
            'status' => 'pending',
            'type' => 'booking',
            'due_at' => $dueAt,
            'last_reminded_at' => $paid ? null : $dueAt,
        ]), $booking->created_at);

        $this->finishPayment($payment, $paid, $booking->created_at->copy()->addMinutes(5));

        return $payment;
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
