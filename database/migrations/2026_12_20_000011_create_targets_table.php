<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('goal_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('title', 255)->nullable();
            // daily | weekly | monthly | yearly
            $table->string('period_type', 20);
            // minutes | tasks
            $table->string('metric_type', 20);
            $table->unsignedInteger('target_value');
            $table->boolean('is_recurring')->default(true);
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['user_id', 'is_active', 'period_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('targets');
    }
};
