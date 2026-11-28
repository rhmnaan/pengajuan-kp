<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monev', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_id')->constrained('pengajuan_kp')->cascadeOnDelete();
            $table->foreignId('logbook_id')->nullable()->constrained('logbook')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('peran', ['dosen_wali', 'pembimbing_lapangan']);
            $table->text('umpan_balik');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monev');
    }
};
