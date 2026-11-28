<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat_pengantar', function (Blueprint $table) {
            $table->text('catatan_balasan')->nullable()->after('balasan');
        });
    }

    public function down(): void
    {
        Schema::table('surat_pengantar', function (Blueprint $table) {
            $table->dropColumn('catatan_balasan');
        });
    }
};
