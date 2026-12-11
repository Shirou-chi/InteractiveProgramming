<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')->constrained('facilities');
            $table->string('name', 150);
            $table->string('floor', 20);
            $table->unsignedInteger('min_pax');
            $table->unsignedInteger('max_pax');
            $table->boolean('is_active')->default(true);
            $table->unique(['facility_id', 'name']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('units');
    }
};
