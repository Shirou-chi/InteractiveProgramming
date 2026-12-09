<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('damage_reports', function (Blueprint $table) {
            $table->foreignId('closure_id')->nullable()->unique()->constrained('closures')->nullOnDelete();
        });

        foreach (DB::table('damage_reports')->where('status', 'assigned')->get() as $report) {
            $unit = DB::table('units')->where('id', $report->unit_id)->first();
            if (! $unit) {
                continue;
            }

            $closureId = DB::table('closures')->insertGetId([
                'facility_id' => $unit->facility_id,
                'unit_id' => $unit->id,
                'reason' => 'Under repair',
                'starts_at' => now(),
                'ends_at' => now()->addYears(10),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('damage_reports')->where('id', $report->id)->update(['closure_id' => $closureId]);
        }
    }

    public function down(): void
    {
        Schema::table('damage_reports', function (Blueprint $table) {
            $table->dropConstrainedForeignId('closure_id');
        });
    }
};
