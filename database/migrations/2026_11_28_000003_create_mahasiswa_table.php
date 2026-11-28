<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mahasiswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('nim', 20)->unique();
            $table->string('prodi', 100);
            $table->year('angkatan');
            $table->unsignedTinyInteger('semester');
            $table->unsignedSmallInteger('sks_lulus')->default(0);
            $table->decimal('ipk', 3, 2)->default(0);
            $table->enum('status_akademik', ['aktif', 'cuti', 'nonaktif'])->default('aktif');
            $table->foreignId('dosen_wali_id')->nullable()->constrained('dosen')->nullOnDelete();
            $table->string('no_hp', 20)->nullable();
            $table->text('keahlian')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mahasiswa');
    }
};
