<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surat_pengantar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_id')->constrained('pengajuan_kp')->cascadeOnDelete();
            $table->foreignId('instansi_id')->constrained('instansi')->restrictOnDelete();
            $table->string('nomor_surat', 100)->nullable();
            $table->string('file_draft')->nullable();
            $table->string('file_resmi')->nullable();
            $table->enum('status', ['draft', 'ttd_dosen_wali', 'ttd_korprodi', 'terbit', 'dikirim'])->default('draft');
            $table->timestamp('ttd_dosen_wali_at')->nullable();
            $table->timestamp('ttd_korprodi_at')->nullable();
            $table->timestamp('terbit_at')->nullable();
            $table->enum('balasan', ['menunggu', 'diterima', 'ditolak'])->default('menunggu');
            $table->string('file_balasan')->nullable();
            $table->timestamp('balasan_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surat_pengantar');
    }
};
