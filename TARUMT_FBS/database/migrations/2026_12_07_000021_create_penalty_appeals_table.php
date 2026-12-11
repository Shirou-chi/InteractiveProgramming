<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penalty_appeals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penalty_id')->constrained('penalties');
            $table->text('explanation');
            $table->string('status', 24);
            $table->foreignId('reviewed_by')->nullable()->constrained('admins', 'user_id')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penalty_appeals');
    }
};
