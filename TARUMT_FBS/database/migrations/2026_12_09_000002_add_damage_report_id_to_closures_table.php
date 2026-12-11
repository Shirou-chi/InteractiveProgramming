<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('closures', function (Blueprint $table) {
            $table->foreignId('damage_report_id')
                ->nullable()
                ->after('unit_id')
                ->constrained('damage_reports')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('closures', function (Blueprint $table) {
            $table->dropConstrainedForeignId('damage_report_id');
        });
    }
};
