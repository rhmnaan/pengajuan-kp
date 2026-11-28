<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penilaian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_id')->constrained('pengajuan_kp')->cascadeOnDelete();
            $table->foreignId('penilai_id')->constrained('users')->cascadeOnDelete();
            $table->enum('peran', ['pembimbing_lapangan', 'dosen_pembimbing']);
            $table->decimal('nilai_total', 5, 2)->default(0);
            $table->timestamps();
            $table->unique(['pengajuan_id', 'peran']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penilaian');
    }
};
