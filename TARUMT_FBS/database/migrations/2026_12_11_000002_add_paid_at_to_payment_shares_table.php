<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_shares', function (Blueprint $table) {
            $table->dateTime('paid_at')->nullable()->after('status');
        });

        DB::table('payment_shares')
            ->whereIn('status', ['paid', 'refunded'])
            ->update(['paid_at' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('payment_shares', function (Blueprint $table) {
            $table->dropColumn('paid_at');
        });
    }
};
