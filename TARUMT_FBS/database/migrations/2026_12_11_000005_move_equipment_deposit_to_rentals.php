<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rentals', function (Blueprint $table) {
            $table->decimal('deposit', 10, 2)->default(0)->after('unit_price');
        });

        if (Schema::hasColumn('payments', 'deposit_amount')) {
            DB::table('payments')
                ->where('type', 'equipment')
                ->where('deposit_amount', '>', 0)
                ->orderBy('id')
                ->get(['id', 'deposit_amount'])
                ->each(function ($payment): void {
                    $anchor = DB::table('rentals')
                        ->where('payment_id', $payment->id)
                        ->orderBy('id')
                        ->first();

                    if ($anchor) {
                        DB::table('rentals')->where('id', $anchor->id)->update([
                            'deposit' => $payment->deposit_amount,
                        ]);
                    }
                });

            Schema::table('payments', function (Blueprint $table) {
                $table->dropColumn('deposit_amount');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('payments', 'deposit_amount')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->decimal('deposit_amount', 10, 2)->default(0)->after('subtotal');
            });
        }

        DB::table('rentals')
            ->where('deposit', '>', 0)
            ->orderBy('id')
            ->get(['payment_id', 'deposit'])
            ->each(function ($rental): void {
                if ($rental->payment_id) {
                    DB::table('payments')->where('id', $rental->payment_id)->update([
                        'deposit_amount' => $rental->deposit,
                    ]);
                }
            });

        Schema::table('rentals', function (Blueprint $table) {
            $table->dropColumn('deposit');
        });
    }
};
