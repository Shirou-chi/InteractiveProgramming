<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('damage_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_id')->constrained('units');
            $table->foreignId('reported_by')->constrained('members', 'user_id');
            $table->foreignId('assigned_to')->nullable()->constrained('admins', 'user_id')->nullOnDelete();
            $table->string('description', 255);
            $table->string('status', 24);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('damage_reports');
    }
};
