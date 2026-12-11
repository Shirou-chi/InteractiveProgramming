<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penalties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->nullable()->unique()->constrained('bookings')->nullOnDelete();
            $table->foreignId('rental_id')->nullable()->unique()->constrained('rentals')->nullOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('reason', 255);
            $table->foreignId('member_id')->constrained('members', 'user_id');
            $table->string('type', 24);
            $table->dateTime('ends_at')->nullable();
            $table->string('status', 24);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penalties');
    }
};
