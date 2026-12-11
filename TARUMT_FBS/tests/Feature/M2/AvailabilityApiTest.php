<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

namespace Tests\Feature\M2;

use App\Models\Booking;
use App\Models\Closure;
use App\Models\DamageReport;
use App\Models\Facility;
use App\Models\User;
use App\Services\PenaltyService;
use Database\Seeders\DemoSeeder;
use Database\Seeders\FacilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class AvailabilityApiTest extends TestCase
{
    use RefreshDatabase;

    private Facility $tennis;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DemoSeeder::class);
        $this->seed(FacilitySeeder::class);
        $this->tennis = Facility::where('name', 'Tennis')->first();
        $this->member = User::where('email', 'demo@student.tarc.edu.my')->firstOrFail();
    }

    private function api(array $fields = [])
    {
        $query = array_merge([
            'requestID' => 'M3-test-1',
            'timeStamp' => '2027-01-04 09:00:00',
            'facilityID' => $this->tennis->id,
            'date' => '2027-01-04',
            'role' => 'student',
        ], $fields);

        return $this->withHeaders(['X-Module-Key' => 'test-module-key'])->getJson('/api/facility/availability?' . http_build_query($query));
    }

    private function slot($response, string $unit, string $time): array
    {
        return collect($response->json('data.slots'))
            ->where('unit', $unit)
            ->firstWhere('startsAt', $time);
    }

    private function book(string $unit, string $startsAt, string $endsAt, string $status = 'confirmed', ?Facility $facility = null): Booking
    {
        $facility ??= $this->tennis;

        return Booking::create([
            'member_id' => $this->member->id,
            'unit_id' => $facility->units()->where('name', $unit)->value('id'),
            'booking_as' => 'student',
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'status' => $status,
            'qr_token' => Str::random(32),
        ]);
    }

    private function fakeMember(array $data): void
    {
        Http::fake([
            '*/api/member/eligibility*' => Http::response(['status' => 200, 'status_message' => 'Member Found', 'data' => $data]),
        ]);
    }

    public function test_missing_or_bad_fields_give_400(): void
    {
        $cases = [
            ['requestID' => null],
            ['timeStamp' => null],
            ['facilityID' => null],
            ['date' => null],
            ['role' => null],
            ['facilityID' => '1 OR 1=1'],
            ['facilityID' => 'abc'],
            ['date' => '2026-13-40'],
            ['date' => '04/01/2027'],
            ['role' => 'admin'],
        ];

        foreach ($cases as $fields) {
            $this->api($fields)
                ->assertStatus(400)
                ->assertJson(['status' => 400, 'status_message' => 'Invalid Request', 'data' => null]);
        }
    }

    public function test_unknown_facility_is_not_found(): void
    {
        $this->api(['facilityID' => 999999])
            ->assertOk()
            ->assertJson(['status' => 200, 'status_message' => 'Facility Not Found', 'requestID' => 'M3-test-1', 'data' => null]);
    }

    public function test_role_not_allowed(): void
    {
        $snooker = Facility::where('name', 'Snooker')->first();
        $field = Facility::where('name', 'Football Field')->first();

        $this->api(['facilityID' => $snooker->id, 'role' => 'alumni'])
            ->assertOk()
            ->assertJson(['status_message' => 'Role Not Allowed', 'data' => null]);

        $this->api(['facilityID' => $field->id, 'role' => 'student'])
            ->assertJson(['status_message' => 'Role Not Allowed', 'data' => null]);
    }

    public function test_student_is_free_and_alumni_pays_the_price_in_the_db(): void
    {
        $response = $this->api()
            ->assertOk()
            ->assertJsonStructure(['status', 'status_message', 'requestID', 'timeStamp', 'data' => ['slots' => [['unitID', 'unit', 'startsAt', 'endsAt', 'available', 'spotsLeft', 'reason']], 'closures']])
            ->assertJson([
                'status' => 200,
                'status_message' => 'Availability Found',
                'data' => [
                    'facilityID' => $this->tennis->id,
                    'facility' => 'Tennis',
                    'bookingMode' => 'unit',
                    'date' => '2027-01-04',
                    'dayType' => 'weekday',
                    'role' => 'student',
                    'price' => '0.00',
                    'slotMinutes' => 60,
                    'closures' => [],
                ],
            ]);

        $this->assertCount(3 * 14, $response->json('data.slots'));
        $this->assertSame(['unitID' => $this->tennis->units()->where('name', 'Court 1')->value('id'), 'unit' => 'Court 1', 'startsAt' => '2027-01-04 08:00:00', 'endsAt' => '2027-01-04 09:00:00', 'available' => true, 'spotsLeft' => null, 'reason' => null], $response->json('data.slots.0'));

        $this->api(['role' => 'alumni'])->assertJsonPath('data.price', '20.00');
        $this->api(['role' => 'public'])->assertJsonPath('data.price', '30.00');
    }

    public function test_weekend_date_uses_the_weekend_price(): void
    {
        $badminton = Facility::where('name', 'Badminton')->first();

        $this->api(['facilityID' => $badminton->id, 'role' => 'alumni', 'date' => '2027-01-09'])
            ->assertJsonPath('data.dayType', 'weekend')
            ->assertJsonPath('data.price', '18.00');

        $this->api(['facilityID' => $badminton->id, 'role' => 'alumni', 'date' => '2027-01-08'])
            ->assertJsonPath('data.dayType', 'weekday')
            ->assertJsonPath('data.price', '15.00');
    }

    public function test_closure_marks_overlapping_slots_with_its_reason(): void
    {
        $court1 = $this->tennis->units()->where('name', 'Court 1')->first();
        Closure::create(['facility_id' => $this->tennis->id, 'unit_id' => null, 'reason' => 'Court resurfacing', 'starts_at' => '2027-01-04 10:00:00', 'ends_at' => '2027-01-04 12:00:00']);
        Closure::create(['facility_id' => $this->tennis->id, 'unit_id' => $court1->id, 'reason' => 'Net repair', 'starts_at' => '2027-01-04 15:30:00', 'ends_at' => '2027-01-04 16:00:00']);
        $this->book('Court 1', '2027-01-04 10:00:00', '2027-01-04 11:00:00');

        $response = $this->api();

        $this->assertSame(['Court resurfacing', false], [$this->slot($response, 'Court 1', '2027-01-04 10:00:00')['reason'], $this->slot($response, 'Court 1', '2027-01-04 10:00:00')['available']]);
        $this->assertSame('Court resurfacing', $this->slot($response, 'Court 3', '2027-01-04 11:00:00')['reason']);
        $this->assertTrue($this->slot($response, 'Court 2', '2027-01-04 12:00:00')['available']);
        $this->assertSame('Net repair', $this->slot($response, 'Court 1', '2027-01-04 15:00:00')['reason']);
        $this->assertTrue($this->slot($response, 'Court 2', '2027-01-04 15:00:00')['available']);

        $response->assertJsonPath('data.closures', [
            ['unit' => null, 'reason' => 'Court resurfacing', 'startsAt' => '2027-01-04 10:00:00', 'endsAt' => '2027-01-04 12:00:00'],
            ['unit' => 'Court 1', 'reason' => 'Net repair', 'startsAt' => '2027-01-04 15:30:00', 'endsAt' => '2027-01-04 16:00:00'],
        ]);
    }

    public function test_unresolved_damage_report_marks_unit_under_repair(): void
    {
        $units = $this->tennis->units()->orderBy('id')->get();
        DamageReport::create(['unit_id' => $units[0]->id, 'reported_by' => $this->member->id, 'description' => 'Net torn', 'status' => 'open']);
        DamageReport::create(['unit_id' => $units[1]->id, 'reported_by' => $this->member->id, 'description' => 'Light fixed', 'status' => 'resolved']);

        $response = $this->api();

        $this->assertSame('Under repair', $this->slot($response, 'Court 1', '2027-01-04 08:00:00')['reason']);
        $this->assertFalse($this->slot($response, 'Court 1', '2027-01-04 21:00:00')['available']);
        $this->assertTrue($this->slot($response, 'Court 2', '2027-01-04 08:00:00')['available']);
    }

    public function test_unit_booking_makes_slot_booked_but_cancelled_and_expired_holds_do_not(): void
    {
        $this->book('Court 2', '2027-01-04 18:00:00', '2027-01-04 19:00:00');
        $this->book('Court 3', '2027-01-04 18:00:00', '2027-01-04 19:00:00', 'cancelled');
        $oldHold = $this->book('Court 3', '2027-01-04 19:00:00', '2027-01-04 20:00:00', 'pending');
        Booking::where('id', $oldHold->id)->update(['created_at' => now()->subHour()]);
        $this->book('Court 3', '2027-01-04 20:00:00', '2027-01-04 21:00:00', 'pending');
        $this->book('Court 1', '2027-01-04 18:00:00', '2027-01-04 19:00:00', 'rejected');
        $this->book('Court 1', '2027-01-04 19:00:00', '2027-01-04 20:00:00', 'no_show');

        $response = $this->api();

        $this->assertSame('Booked', $this->slot($response, 'Court 2', '2027-01-04 18:00:00')['reason']);
        $this->assertFalse($this->slot($response, 'Court 2', '2027-01-04 18:00:00')['available']);
        $this->assertTrue($this->slot($response, 'Court 3', '2027-01-04 18:00:00')['available']);
        $this->assertTrue($this->slot($response, 'Court 3', '2027-01-04 19:00:00')['available']);
        $this->assertSame('Booked', $this->slot($response, 'Court 3', '2027-01-04 20:00:00')['reason']);
        $this->assertTrue($this->slot($response, 'Court 1', '2027-01-04 18:00:00')['available']);
        $this->assertTrue($this->slot($response, 'Court 1', '2027-01-04 19:00:00')['available']);
    }

    public function test_slots_that_already_started_are_past(): void
    {
        $this->travelTo(Carbon::parse('2027-01-04 12:30:00'));

        $response = $this->api();

        $this->assertSame([false, 'Past'], [$this->slot($response, 'Court 1', '2027-01-04 08:00:00')['available'], $this->slot($response, 'Court 1', '2027-01-04 08:00:00')['reason']]);
        $this->assertSame('Past', $this->slot($response, 'Court 2', '2027-01-04 12:00:00')['reason']);
        $this->assertTrue($this->slot($response, 'Court 2', '2027-01-04 13:00:00')['available']);
        $this->assertTrue($this->api(['date' => '2027-01-05'])->json('data.slots.0.available'));
    }

    public function test_shared_facility_counts_spots_left(): void
    {
        $pool = Facility::where('name', 'Swimming Pool')->first();
        $pool->units()->update(['max_pax' => 3]);
        $this->book('Pool 1', '2027-01-04 07:00:00', '2027-01-04 08:00:00', 'confirmed', $pool);
        for ($i = 0; $i < 3; $i++) {
            $this->book('Pool 1', '2027-01-04 09:00:00', '2027-01-04 10:00:00', 'confirmed', $pool);
        }

        $response = $this->api(['facilityID' => $pool->id, 'role' => 'public'])
            ->assertJsonPath('data.bookingMode', 'shared')
            ->assertJsonPath('data.slotMinutes', 60)
            ->assertJsonPath('data.price', '8.00');

        $this->assertSame(2, $this->slot($response, 'Pool 1', '2027-01-04 07:00:00')['spotsLeft']);
        $this->assertSame([false, 0, 'Booked'], array_values(array_intersect_key($this->slot($response, 'Pool 1', '2027-01-04 09:00:00'), array_flip(['available', 'spotsLeft', 'reason']))));
        $this->assertSame(3, $this->slot($response, 'Pool 1', '2027-01-04 11:00:00')['spotsLeft']);
    }

    public function test_inactive_units_are_left_out(): void
    {
        $this->tennis->units()->where('name', 'Court 3')->update(['is_active' => false]);

        $units = collect($this->api()->json('data.slots'))->pluck('unit')->unique()->values()->all();

        $this->assertSame(['Court 1', 'Court 2'], $units);
    }

    public function test_detail_page_shows_your_price(): void
    {
        $this->fakeMember(['userID' => 1, 'role' => 'alumni', 'accountStatus' => 'active', 'banned' => false, 'banUntil' => null]);

        $this->actingAs($this->member)->get('/facilities/' . $this->tennis->id)
            ->assertOk()
            ->assertSee('Your price: RM20.00 per hour')
            ->assertSee(route('booking.grid', $this->tennis))
            ->assertDontSee("We can't load your price right now.", false);
    }

    public function test_detail_page_reads_m1_eligibility_response(): void
    {
        $ban = PenaltyService::create($this->member->member, 'ban', 'No-show at Tennis Court 1', 0, 3);
        $real = $this->withHeaders(['X-Module-Key' => 'test-module-key'])->getJson('/api/member/eligibility?requestID=M2-1&timeStamp=2027-01-04 09:00:00&userID=' . $this->member->id)
            ->assertJsonPath('data.role', 'student')
            ->assertJsonPath('data.banned', true)
            ->json();
        Http::fake(['*/api/member/eligibility*' => Http::response($real)]);

        $this->actingAs($this->member)->get('/facilities/' . $this->tennis->id)
            ->assertOk()
            ->assertSee('Your price: Free')
            ->assertSee('You are banned from booking')
            ->assertSee('until ' . $ban->ends_at->format('j M Y, H:i') . '.');

        Http::assertSent(fn ($request) => str_contains($request->url(), '/api/member/eligibility?') && $request['userID'] == $this->member->id);
    }

    public function test_detail_page_shows_free_for_students(): void
    {
        $this->fakeMember(['userID' => 1, 'role' => 'student', 'accountStatus' => 'active', 'banned' => false, 'banUntil' => null]);

        $this->actingAs($this->member)->get('/facilities/' . $this->tennis->id)->assertSee('Your price: Free');
    }

    public function test_detail_page_shows_ban_notice_and_disables_booking_links(): void
    {
        $this->fakeMember(['userID' => 1, 'role' => 'student', 'accountStatus' => 'active', 'banned' => true, 'banUntil' => '2099-01-03 10:00:00']);

        $this->actingAs($this->member)->get('/facilities/' . $this->tennis->id)
            ->assertOk()
            ->assertSee('You are banned from booking')
            ->assertSee('until 3 Jan 2099, 10:00.')
            ->assertSee('btn btn-primary disabled', false)
            ->assertDontSee('href="' . route('booking.grid', $this->tennis) . '"', false)
            ->assertDontSee('href="' . route('booking.event-request') . '"', false);
    }

    public function test_detail_page_falls_back_when_member_service_is_down(): void
    {
        Http::fake(function () {
            throw new ConnectionException('Connection refused');
        });

        $this->actingAs($this->member)->get('/facilities/' . $this->tennis->id)
            ->assertOk()
            ->assertSee("We can't load your price right now.", false)
            ->assertSee('id="all-prices" class="collapse show"', false)
            ->assertSee('RM20.00')
            ->assertSee('RM30.00')
            ->assertSee(route('booking.grid', $this->tennis))
            ->assertDontSee('Your price:');
    }

    public function test_guest_sees_all_prices_and_a_login_link_on_the_detail_page(): void
    {
        Http::fake();

        $this->get('/facilities/' . $this->tennis->id)
            ->assertOk()
            ->assertSee('to see your own price')
            ->assertSee('href="' . route('login') . '"', false)
            ->assertSee('id="all-prices" class="collapse show"', false)
            ->assertSee('RM20.00')
            ->assertSee('RM30.00')
            ->assertDontSee('Your price:')
            ->assertDontSee("We can't load your price right now.", false);

        Http::assertNothingSent();
    }

    public function test_detail_page_date_picker_shows_closure_reason(): void
    {
        Http::fake();
        $day = today()->addDays(2);
        Closure::create(['facility_id' => $this->tennis->id, 'unit_id' => null, 'reason' => 'Inter-faculty tournament', 'starts_at' => $day->copy()->setTime(8, 0), 'ends_at' => $day->copy()->setTime(10, 0)]);

        $this->get('/facilities/' . $this->tennis->id . '?date=' . $day->toDateString())
            ->assertOk()
            ->assertSee('Times on ' . $day->format('D j M'))
            ->assertSee('<noscript><button type="submit" class="btn btn-secondary">Show</button></noscript>', false)
            ->assertSee('title="Inter-faculty tournament">Taken<span class="visually-hidden"> at 08:00: Inter-faculty tournament</span>', false);

    }

    public function test_detail_page_falls_back_to_today_for_a_bad_date(): void
    {
        Http::fake();

        foreach ([today()->addDays(8)->toDateString(), today()->subDay()->toDateString(), '2026-13-40', 'abc'] as $date) {
            $this->get('/facilities/' . $this->tennis->id . '?date=' . $date)
                ->assertOk()
                ->assertSessionHasNoErrors()
                ->assertSee("Today's times")
                ->assertSee('value="' . today()->toDateString() . '"', false);
        }
    }

    public function test_staff_is_not_allowed_without_a_staff_price(): void
    {
        $this->tennis->prices()->where('role', 'staff')->delete();

        $this->api(['role' => 'staff'])
            ->assertOk()
            ->assertJson(['status_message' => 'Role Not Allowed', 'data' => null]);

        $this->api(['role' => 'student'])->assertJson(['status_message' => 'Availability Found', 'data' => ['price' => '0.00']]);
    }

    public function test_availability_api_allows_sixty_requests_a_minute(): void
    {
        foreach (range(1, 60) as $i) {
            $this->api(['facilityID' => 999999])->assertOk()->assertJson(['status_message' => 'Facility Not Found']);
        }

        $this->api(['facilityID' => 999999])->assertStatus(429);
    }
}
