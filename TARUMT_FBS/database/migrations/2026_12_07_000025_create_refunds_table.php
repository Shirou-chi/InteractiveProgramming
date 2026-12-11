<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained('payments');
            $table->foreignId('payment_share_id')->nullable()->constrained('payment_shares')->nullOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('reason', 255);
            $table->string('status', 24);
            $table->foreignId('reviewed_by')->nullable()->constrained('admins', 'user_id')->nullOnDelete();
            $table->dateTime('requested_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refunds');
    }
};
