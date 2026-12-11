<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('reference', 255)->nullable()->change();
        });

        Schema::table('payment_shares', function (Blueprint $table) {
            $table->string('reference', 255)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('reference', 64)->nullable()->change();
        });

        Schema::table('payment_shares', function (Blueprint $table) {
            $table->string('reference', 64)->nullable()->change();
        });
    }
};
