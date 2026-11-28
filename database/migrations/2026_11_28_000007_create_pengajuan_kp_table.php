<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_kp', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->cascadeOnDelete();
            $table->foreignId('kuota_id')->constrained('kuota_kp')->restrictOnDelete();
            $table->enum('jenis', ['eksternal', 'internal']);
            $table->string('judul_usulan');
            $table->text('rencana_kegiatan')->nullable();
            $table->text('alasan_memilih')->nullable();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->boolean('pernyataan_setuju')->default(false);
            $table->foreignId('dosen_pembimbing_id')->nullable()->constrained('dosen')->nullOnDelete();
            $table->foreignId('pembimbing_lapangan_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', [
                'draft', 'diajukan', 'revisi', 'disetujui_wali', 'ttd_korprodi', 'surat_terbit',
                'dikirim_instansi', 'ditolak_instansi', 'diterima', 'berjalan',
                'penyusunan_laporan', 'dinilai', 'terverifikasi', 'selesai',
            ])->default('draft');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_kp');
    }
};
