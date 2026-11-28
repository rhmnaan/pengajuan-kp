<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengajuan_kp', function (Blueprint $table) {
            $table->enum('precheck_status', ['lengkap', 'perlu_perbaikan'])->nullable()->after('status');
            $table->text('precheck_catatan')->nullable()->after('precheck_status');
        });

        Schema::table('nilai_akhir', function (Blueprint $table) {
            $table->text('verifikasi_catatan')->nullable()->after('status_verifikasi');
        });
    }

    public function down(): void
    {
        Schema::table('nilai_akhir', function (Blueprint $table) {
            $table->dropColumn('verifikasi_catatan');
        });

        Schema::table('pengajuan_kp', function (Blueprint $table) {
            $table->dropColumn(['precheck_status', 'precheck_catatan']);
        });
    }
};
