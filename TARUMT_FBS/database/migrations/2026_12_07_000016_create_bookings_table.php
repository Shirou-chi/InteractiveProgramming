<?php

/** Author: Low Jwen Siong (M3 Booking & Queue) */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members', 'user_id');
            $table->foreignId('approved_by')->nullable()->constrained('admins', 'user_id')->nullOnDelete();
            $table->foreignId('unit_id')->constrained('units');
            $table->string('booking_as', 16);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('status', 24);
            $table->string('qr_token', 64)->unique();
            $table->dateTime('checked_in_at')->nullable();
            $table->string('purpose', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
