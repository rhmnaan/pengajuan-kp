<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Setiap kali mahasiswa menekan "Kirim" tercatat satu pengiriman: kapan diajukan, ke tempat mana,
 * dengan judul & periode apa. Dipakai untuk menampilkan "Diajukan" di riwayat dan memisahkan
 * pengiriman yang dikembalikan dosen wali dari pengiriman berikutnya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengiriman_pengajuan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_id')->constrained('pengajuan_kp')->cascadeOnDelete();
            $table->foreignId('kuota_id')->nullable()->constrained('kuota_kp')->nullOnDelete();
            $table->string('judul_usulan')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->timestamp('diajukan_at');
            $table->timestamps();
        });

        // Data lama: catat pengiriman pertama dari waktu pengajuan dibuat.
        // Jika sudah pernah dikembalikan dosen wali, tempat pengiriman pertama diambil dari penolakan pertama
        // dan judul/periode lamanya tidak diketahui (dikosongkan).
        foreach (DB::table('pengajuan_kp')->where('status', '!=', 'draft')->get() as $p) {
            $tolakPertama = DB::table('persetujuan')->where('pengajuan_id', $p->id)
                ->where('peran', 'dosen_wali')->where('keputusan', 'ditolak')->orderBy('id')->first();
            DB::table('pengiriman_pengajuan')->insert([
                'pengajuan_id' => $p->id,
                'kuota_id' => $tolakPertama ? ($tolakPertama->kuota_id ?? null) : $p->kuota_id,
                'judul_usulan' => $tolakPertama ? null : $p->judul_usulan,
                'tanggal_mulai' => $tolakPertama ? null : $p->tanggal_mulai,
                'tanggal_selesai' => $tolakPertama ? null : $p->tanggal_selesai,
                'diajukan_at' => $p->created_at ?? now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pengiriman_pengajuan');
    }
};
