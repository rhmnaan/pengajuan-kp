<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kuota_kp', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_id')->constrained('periode_kp')->cascadeOnDelete();
            $table->enum('jenis', ['eksternal', 'internal']);
            $table->foreignId('instansi_id')->nullable()->constrained('instansi')->cascadeOnDelete();
            $table->foreignId('dosen_id')->nullable()->constrained('dosen')->cascadeOnDelete();
            $table->string('judul');
            $table->text('deskripsi')->nullable();
            $table->text('skill_dibutuhkan')->nullable();
            $table->unsignedSmallInteger('jumlah_kuota');
            $table->unsignedSmallInteger('kuota_terisi')->default(0);
            $table->boolean('wajib_proposal')->default(false);
            $table->enum('mode', ['luring', 'daring', 'hybrid'])->default('luring');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->enum('status', ['draft', 'dipublikasikan', 'ditutup'])->default('draft');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kuota_kp');
    }
};
