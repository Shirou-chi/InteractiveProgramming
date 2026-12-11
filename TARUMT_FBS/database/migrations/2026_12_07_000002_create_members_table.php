<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained('users');
            $table->string('member_no', 32)->unique();
            $table->dateTime('joined_at');
            $table->string('phone_number', 20)->nullable();
            $table->string('email', 254)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
