<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facility_admin', function (Blueprint $table) {
            $table->foreignId('facility_id')->constrained('facilities')->cascadeOnDelete();
            $table->foreignId('admin_id')->constrained('admins', 'user_id')->cascadeOnDelete();
            $table->primary(['facility_id', 'admin_id']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('facility_admin');
    }
};
