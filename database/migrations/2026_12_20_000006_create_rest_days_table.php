<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rest_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('rest_date');
            // active | cancelled | converted_to_lit
            $table->string('status', 25)->default('active');
            $table->timestamps();

            $table->unique(['user_id', 'rest_date']);
            $table->index(['user_id', 'status', 'rest_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rest_days');
    }
};
