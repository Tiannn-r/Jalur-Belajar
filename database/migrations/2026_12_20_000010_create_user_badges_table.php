<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_badges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // streak_3, streak_7, streak_14, streak_30, streak_60, streak_100, streak_200, streak_365
            $table->string('badge_code', 30);
            $table->unsignedSmallInteger('threshold_days');
            $table->timestamp('awarded_at');
            $table->timestamps();

            $table->unique(['user_id', 'badge_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_badges');
    }
};
