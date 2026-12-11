<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Equipment already handed out before collected_at existed: the booking was checked in and the invoice is paid.
        $rentals = DB::table('rentals')
            ->join('payments', 'payments.id', '=', 'rentals.payment_id')
            ->join('bookings', 'bookings.id', '=', 'rentals.booking_id')
            ->whereNull('rentals.collected_at')
            ->whereNull('rentals.return_status')
            ->whereIn('payments.status', ['paid', 'partially_refunded'])
            ->where('bookings.status', 'checked_in')
            ->get(['rentals.id', 'bookings.checked_in_at', 'bookings.updated_at']);

        foreach ($rentals as $rental) {
            DB::table('rentals')->where('id', $rental->id)->update([
                'collected_at' => $rental->checked_in_at ?? $rental->updated_at ?? now(),
            ]);
        }
    }

    public function down(): void
    {
        // Cannot tell backfilled rows from real handovers, so nothing to undo.
    }
};
