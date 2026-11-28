<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Waktu terakhir mahasiswa menekan "Simpan draft". Diisi juga saat pengajuan berstatus revisi
 * (statusnya tetap revisi), dan dikosongkan saat pengajuan dikirim.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengajuan_kp', function (Blueprint $table) {
            $table->timestamp('draft_disimpan_at')->nullable()->after('pernyataan_setuju');
        });
    }

    public function down(): void
    {
        Schema::table('pengajuan_kp', function (Blueprint $table) {
            $table->dropColumn('draft_disimpan_at');
        });
    }
};
