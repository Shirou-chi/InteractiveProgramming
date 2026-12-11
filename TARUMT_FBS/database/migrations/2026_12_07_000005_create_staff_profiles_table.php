<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_profiles', function (Blueprint $table) {
            $table->foreignId('member_id')->primary()->constrained('members', 'user_id')->cascadeOnDelete();
            $table->string('staff_id', 32)->unique();
            $table->string('department', 150);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_profiles');
    }
};
