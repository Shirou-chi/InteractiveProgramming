<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_shares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained('payments')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('members', 'user_id');
            $table->decimal('amount', 10, 2);
            $table->string('status', 24);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_shares');
    }
};
