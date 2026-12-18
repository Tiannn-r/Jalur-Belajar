<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi untuk tabel topik belajar (topics).
     */
    public function up(): void
    {
        Schema::create('topics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stage_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            // Mendukung angka desimal untuk estimasi jam belajar, misal 1.50 jam
            $table->decimal('estimated_hours', 5, 2)->nullable();
            $table->date('due_date')->nullable();
            $table->string('difficulty', 20)->nullable();
            // Nilai status yang digunakan: belum mulai, sedang, selesai
            $table->string('status', 20)->default('belum mulai');
            $table->unsignedInteger('position')->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Index untuk urutan topik, filter status, dan tenggat waktu
            $table->index(['stage_id', 'position']);
            $table->index(['stage_id', 'status']);
            $table->index('due_date');
            $table->index('deleted_at');
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('topics');
    }
};
