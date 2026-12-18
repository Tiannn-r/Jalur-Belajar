<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi untuk tabel sumber belajar per topik (resources).
     */
    public function up(): void
    {
        Schema::create('resources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('topic_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            // Jenis sumber: link, video, buku, kursus, artikel, lainnya
            $table->string('type', 30)->default('link');
            // Panjang 2048 karakter agar muat URL panjang; validasi http/https dilakukan di validasi form
            $table->string('url', 2048)->nullable();
            $table->boolean('is_done')->default(false);
            $table->timestamps();

            $table->index(['topic_id', 'is_done']);
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('resources');
    }
};
