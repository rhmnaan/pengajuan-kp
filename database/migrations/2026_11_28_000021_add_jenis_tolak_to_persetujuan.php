<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jenis penolakan dosen wali:
 * - isian  : form perlu diperbaiki, tempat KP boleh tetap sama;
 * - tempat : tempat KP dinilai tidak sesuai, mahasiswa wajib memilih tempat lain.
 * kuota_id mencatat tempat yang ditolak (kuota pengajuan bisa berubah setelah revisi).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('persetujuan', function (Blueprint $table) {
            $table->enum('jenis_tolak', ['isian', 'tempat'])->nullable()->after('keputusan');
            $table->foreignId('kuota_id')->nullable()->after('jenis_tolak')->constrained('kuota_kp')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('persetujuan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('kuota_id');
            $table->dropColumn('jenis_tolak');
        });
    }
};
