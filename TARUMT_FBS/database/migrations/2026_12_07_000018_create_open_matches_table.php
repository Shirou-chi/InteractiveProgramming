<?php

/** Author: Low Jwen Siong (M3 Booking & Queue) */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('open_matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained('bookings');
            $table->enum('status', ['open', 'closed'])->default('open');
            $table->unsignedInteger('target_pax');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('open_matches');
    }
};
