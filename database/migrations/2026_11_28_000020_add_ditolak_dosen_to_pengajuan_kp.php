<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Status baru "ditolak_dosen": pengajuan KP internal ditolak dosen pembuka kuota.
 * Sama seperti "ditolak_instansi", ini keputusan akhir: pengajuan selesai dan mahasiswa mendaftar ulang
 * dengan pengajuan baru ke tempat lain.
 */
return new class extends Migration
{
    private const STATUS = [
        'draft', 'diajukan', 'revisi', 'disetujui_wali', 'ttd_korprodi', 'surat_terbit',
        'dikirim_instansi', 'ditolak_instansi', 'diterima', 'berjalan',
        'penyusunan_laporan', 'dinilai', 'terverifikasi', 'selesai',
    ];

    public function up(): void
    {
        Schema::table('pengajuan_kp', function (Blueprint $table) {
            $table->enum('status', [...self::STATUS, 'ditolak_dosen'])->default('draft')->change();
        });
    }

    public function down(): void
    {
        Schema::table('pengajuan_kp', function (Blueprint $table) {
            $table->enum('status', self::STATUS)->default('draft')->change();
        });
    }
};
