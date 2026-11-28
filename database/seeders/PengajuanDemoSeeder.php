<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Tiga pengajuan contoh di tahap berbeda, untuk demo:
 * 1. Jordan  - baru diajukan, menunggu persetujuan dosen wali
 * 2. Intan   - KP eksternal, surat sudah diterima instansi, KP sedang berjalan
 * 3. Vina    - KP internal, sudah dinilai dan disahkan (selesai)
 */
class PengajuanDemoSeeder extends Seeder
{
    private function uid(string $email): int
    {
        return DB::table('users')->where('email', $email)->value('id');
    }

    private function mhs(string $email): object
    {
        return DB::table('mahasiswa')
            ->join('users', 'users.id', '=', 'mahasiswa.user_id')
            ->where('users.email', $email)
            ->select('mahasiswa.*')->first();
    }

    private function kuota(string $judul): object
    {
        return DB::table('kuota_kp')->where('judul', $judul)->first();
    }

    private function tambahTerisi(int $kuotaId): void
    {
        DB::table('kuota_kp')->where('id', $kuotaId)->increment('kuota_terisi');
    }

    /** Catat satu pengiriman untuk pengajuan demo (lihat tabel pengiriman_pengajuan). */
    private function pengiriman(int $pengajuanId): void
    {
        $p = DB::table('pengajuan_kp')->find($pengajuanId);
        DB::table('pengiriman_pengajuan')->insert([
            'pengajuan_id' => $p->id, 'kuota_id' => $p->kuota_id, 'judul_usulan' => $p->judul_usulan,
            'tanggal_mulai' => $p->tanggal_mulai, 'tanggal_selesai' => $p->tanggal_selesai,
            'diajukan_at' => $p->created_at, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function run(): void
    {
        $now = now();

        // ================= 1. Jordan: diajukan, menunggu dosen wali =================
        $jordan = $this->mhs('jordan@student.kampus.ac.id');
        $kHrd = $this->kuota('Frontend Developer Intern');
        $p1 = DB::table('pengajuan_kp')->insertGetId([
            'mahasiswa_id' => $jordan->id, 'kuota_id' => $kHrd->id, 'jenis' => 'eksternal',
            'judul_usulan' => 'Pengembangan Antarmuka Dashboard Internal',
            'rencana_kegiatan' => 'Membuat komponen antarmuka dan halaman dashboard.',
            'alasan_memilih' => null,
            'tanggal_mulai' => $kHrd->tanggal_mulai, 'tanggal_selesai' => $kHrd->tanggal_selesai,
            'pernyataan_setuju' => true, 'dosen_pembimbing_id' => null, 'pembimbing_lapangan_id' => null,
            'status' => 'diajukan', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->pengiriman($p1);
        DB::table('berkas')->insert([
            'pengajuan_id' => $p1, 'jenis' => 'cv', 'nama_file' => 'CV_Jordan.pdf',
            'path' => 'berkas/demo/CV_Jordan.pdf', 'ukuran' => 240,
            'uploaded_by' => $this->uid('jordan@student.kampus.ac.id'), 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('surat_pengantar')->insert([
            'pengajuan_id' => $p1, 'instansi_id' => $kHrd->instansi_id, 'nomor_surat' => null,
            'file_draft' => 'surat/demo/draft_pengantar_jordan.pdf', 'file_resmi' => null,
            'status' => 'draft', 'balasan' => 'menunggu', 'created_at' => $now, 'updated_at' => $now,
        ]);

        // ================= 2. Intan: eksternal, diterima, sedang berjalan =================
        $intan = $this->mhs('intan@student.kampus.ac.id');
        $kKominfo = $this->kuota('Pengembang Aplikasi Layanan Publik');
        $instansiUser = DB::table('instansi')->where('id', $kKominfo->instansi_id)->value('user_id');
        $p2 = DB::table('pengajuan_kp')->insertGetId([
            'mahasiswa_id' => $intan->id, 'kuota_id' => $kKominfo->id, 'jenis' => 'eksternal',
            'judul_usulan' => 'Pengembangan Modul Pengaduan Masyarakat',
            'rencana_kegiatan' => 'Analisis kebutuhan, pengembangan modul, dan pengujian.',
            'alasan_memilih' => null,
            'tanggal_mulai' => $kKominfo->tanggal_mulai, 'tanggal_selesai' => $kKominfo->tanggal_selesai,
            'pernyataan_setuju' => true,
            'dosen_pembimbing_id' => $intan->dosen_wali_id,
            'pembimbing_lapangan_id' => $instansiUser,
            'status' => 'berjalan', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->pengiriman($p2);
        $this->tambahTerisi($kKominfo->id);
        DB::table('persetujuan')->insert([
            ['pengajuan_id' => $p2, 'user_id' => $this->uid('andi@kampus.ac.id'), 'peran' => 'dosen_wali',
             'keputusan' => 'disetujui', 'catatan' => null, 'diputuskan_at' => $now, 'created_at' => $now, 'updated_at' => $now],
            ['pengajuan_id' => $p2, 'user_id' => $this->uid('koordinator.prodi@kampus.ac.id'), 'peran' => 'koordinator_prodi',
             'keputusan' => 'disetujui', 'catatan' => null, 'diputuskan_at' => $now, 'created_at' => $now, 'updated_at' => $now],
            ['pengajuan_id' => $p2, 'user_id' => $this->uid('dekanat@kampus.ac.id'), 'peran' => 'dekanat',
             'keputusan' => 'disetujui', 'catatan' => null, 'diputuskan_at' => $now, 'created_at' => $now, 'updated_at' => $now],
        ]);
        DB::table('surat_pengantar')->insert([
            'pengajuan_id' => $p2, 'instansi_id' => $kKominfo->instansi_id, 'nomor_surat' => '123/UN46.3/KP/2026',
            'file_draft' => 'surat/demo/draft_pengantar_intan.pdf', 'file_resmi' => 'surat/demo/pengantar_intan.pdf',
            'status' => 'dikirim', 'ttd_dosen_wali_at' => $now, 'ttd_korprodi_at' => $now, 'terbit_at' => $now,
            'balasan' => 'diterima', 'file_balasan' => 'surat/demo/balasan_intan.pdf', 'balasan_at' => $now,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('berkas')->insert([
            'pengajuan_id' => $p2, 'jenis' => 'proposal', 'nama_file' => 'Proposal_KP_Intan.pdf',
            'path' => 'berkas/demo/Proposal_KP_Intan.pdf', 'ukuran' => 820,
            'uploaded_by' => $this->uid('intan@student.kampus.ac.id'), 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('tugas_kp')->insert([
            'pengajuan_id' => $p2, 'diberikan_oleh' => $instansiUser, 'judul' => 'Analisis kebutuhan modul pengaduan',
            'deskripsi' => 'Wawancara pengguna dan susun daftar kebutuhan.', 'tenggat' => '2027-01-15',
            'status' => 'selesai', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $log1 = DB::table('logbook')->insertGetId([
            'pengajuan_id' => $p2, 'minggu_ke' => 1, 'tanggal' => '2027-01-08',
            'kegiatan' => 'Orientasi instansi dan analisis kebutuhan modul pengaduan.',
            'kendala' => null, 'dokumentasi' => null, 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('monev')->insert([
            ['pengajuan_id' => $p2, 'logbook_id' => $log1, 'user_id' => $this->uid('andi@kampus.ac.id'),
             'peran' => 'dosen_wali', 'umpan_balik' => 'Lengkapi dokumen kebutuhan dengan use case diagram.',
             'created_at' => $now, 'updated_at' => $now],
            ['pengajuan_id' => $p2, 'logbook_id' => $log1, 'user_id' => $instansiUser,
             'peran' => 'pembimbing_lapangan', 'umpan_balik' => 'Analisis sudah baik, lanjut ke perancangan basis data.',
             'created_at' => $now, 'updated_at' => $now],
        ]);

        // ================= 3. Vina: internal, sudah dinilai & disahkan =================
        $vina = $this->mhs('vina@student.kampus.ac.id');
        $kAndi = $this->kuota('Sistem Informasi Pengajuan KP Terpadu');
        $dosenPembukaUser = DB::table('dosen')->where('id', $kAndi->dosen_id)->value('user_id');
        $p3 = DB::table('pengajuan_kp')->insertGetId([
            'mahasiswa_id' => $vina->id, 'kuota_id' => $kAndi->id, 'jenis' => 'internal',
            'judul_usulan' => 'Perancangan Modul Penilaian KP',
            'rencana_kegiatan' => null,
            'alasan_memilih' => 'Tertarik pada pengembangan sistem informasi akademik.',
            'tanggal_mulai' => $kAndi->tanggal_mulai, 'tanggal_selesai' => $kAndi->tanggal_selesai,
            'pernyataan_setuju' => true,
            // Dosen pembuka kuota = dosen wali Vina, jadi satu orang merangkap dua peran
            'dosen_pembimbing_id' => $vina->dosen_wali_id,
            'pembimbing_lapangan_id' => $dosenPembukaUser,
            'status' => 'selesai', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->pengiriman($p3);
        $this->tambahTerisi($kAndi->id);
        DB::table('persetujuan')->insert([
            ['pengajuan_id' => $p3, 'user_id' => $this->uid('andi@kampus.ac.id'), 'peran' => 'dosen_wali',
             'keputusan' => 'disetujui', 'catatan' => null, 'diputuskan_at' => $now, 'created_at' => $now, 'updated_at' => $now],
            ['pengajuan_id' => $p3, 'user_id' => $dosenPembukaUser, 'peran' => 'dosen_internal',
             'keputusan' => 'disetujui', 'catatan' => null, 'diputuskan_at' => $now, 'created_at' => $now, 'updated_at' => $now],
        ]);
        DB::table('berkas')->insert([
            'pengajuan_id' => $p3, 'jenis' => 'laporan_akhir', 'nama_file' => 'Laporan_KP_Vina.pdf',
            'path' => 'berkas/demo/Laporan_KP_Vina.pdf', 'ukuran' => 2048,
            'uploaded_by' => $this->uid('vina@student.kampus.ac.id'), 'created_at' => $now, 'updated_at' => $now,
        ]);

        // Penilaian dengan bobot sesuai panduan KP
        $aspekLapangan = [
            ['Kemampuan menyelesaikan tugas', 35, 88],
            ['Team work', 25, 85],
            ['Kehadiran, kedisiplinan, sikap', 20, 90],
            ['Laporan', 20, 86],
        ];
        $aspekDosen = [
            ['Permasalahan dan solusi', 30, 85],
            ['Laporan', 30, 84],
            ['Ujian KP (seminar)', 40, 88],
        ];
        $totalNilai = [];
        foreach ([['pembimbing_lapangan', $dosenPembukaUser, $aspekLapangan],
                  ['dosen_pembimbing', $this->uid('andi@kampus.ac.id'), $aspekDosen]] as [$peran, $penilai, $aspek]) {
            $total = collect($aspek)->sum(fn ($a) => $a[1] * $a[2] / 100);
            $totalNilai[] = $total;
            $pid = DB::table('penilaian')->insertGetId([
                'pengajuan_id' => $p3, 'penilai_id' => $penilai, 'peran' => $peran,
                'nilai_total' => $total, 'created_at' => $now, 'updated_at' => $now,
            ]);
            foreach ($aspek as [$nama, $bobot, $nilai]) {
                DB::table('penilaian_detail')->insert([
                    'penilaian_id' => $pid, 'aspek' => $nama, 'bobot' => $bobot, 'nilai' => $nilai,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
        $akhir = round(array_sum($totalNilai) / count($totalNilai), 2);
        DB::table('nilai_akhir')->insert([
            'pengajuan_id' => $p3, 'nilai_angka' => $akhir,
            'nilai_huruf' => $akhir >= 80 ? 'A' : ($akhir >= 75 ? 'AB' : ($akhir >= 70 ? 'B' : 'BC')),
            'status_verifikasi' => 'disahkan', 'diverifikasi_oleh' => $this->uid('koordinator.kp@kampus.ac.id'),
            'diverifikasi_at' => $now, 'dikirim_siakad_at' => $now, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }
}
