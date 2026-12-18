<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi untuk tabel tujuan belajar (goals).
     */
    public function up(): void
    {
        Schema::create('goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->text('motivation')->nullable();
            $table->string('start_level', 100)->nullable();
            $table->string('target_level', 100)->nullable();
            $table->date('start_date')->nullable();
            $table->date('target_date')->nullable();
            $table->string('priority', 20)->default('sedang');
            // Nilai status yang digunakan: aktif, ditunda, selesai, diarsipkan
            $table->string('status', 20)->default('aktif');
            $table->timestamps();
            $table->softDeletes();

            // Index untuk mempercepat filter daftar tujuan per pengguna
            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'target_date']);
            $table->index('deleted_at');
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('goals');
    }
};
