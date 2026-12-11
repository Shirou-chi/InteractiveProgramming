<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings');
            $table->decimal('amount', 10, 2);
            $table->string('status', 24);
            $table->foreignId('penalty_id')->nullable()->constrained('penalties')->nullOnDelete();
            $table->foreignId('promo_code_id')->nullable()->constrained('promo_codes')->nullOnDelete();
            $table->string('type', 16);
            $table->string('method', 24)->nullable();
            $table->string('reference', 64)->nullable();
            $table->string('receipt_no', 32)->nullable()->unique();
            $table->decimal('subtotal', 10, 2);
            $table->decimal('sst', 10, 2);
            $table->decimal('fee', 10, 2);
            $table->decimal('discount', 10, 2)->default(0);
            $table->dateTime('due_at')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
