<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('periode_kp', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->date('tanggal_buka');
            $table->date('tanggal_tutup');
            $table->enum('status', ['buka', 'tutup'])->default('buka');
            $table->foreignId('dibuka_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('periode_kp');
    }
};
