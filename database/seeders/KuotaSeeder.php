<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Proses "Pembukaan Kuota KP": koordinator membuka periode,
 * instansi & dosen menginput kuota, sistem mempublikasikan.
 */
class KuotaSeeder extends Seeder
{
    public function run(): void
    {
        $koordinator = DB::table('users')->where('email', 'koordinator.kp@kampus.ac.id')->value('id');

        $periodeId = DB::table('periode_kp')->insertGetId([
            'nama' => 'Genap 2026/2027',
            'tanggal_buka' => '2026-11-01',
            'tanggal_tutup' => '2027-01-31',
            'status' => 'buka',
            'dibuka_oleh' => $koordinator,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $instansi = fn (string $email) => DB::table('instansi')->where('email', $email)->value('id');
        $dosen = fn (string $email) => DB::table('dosen')
            ->join('users', 'users.id', '=', 'dosen.user_id')
            ->where('users.email', $email)->value('dosen.id');

        $kuota = [
            // ---- Eksternal (dibuka instansi)
            [
                'jenis' => 'eksternal', 'instansi_id' => $instansi('kominfo@instansi.test'), 'dosen_id' => null,
                'judul' => 'Pengembang Aplikasi Layanan Publik',
                'deskripsi' => 'Membantu pengembangan dan pemeliharaan aplikasi layanan publik daerah.',
                'skill_dibutuhkan' => 'PHP, Laravel, MySQL',
                'jumlah_kuota' => 3, 'wajib_proposal' => true, 'mode' => 'luring',
                'tanggal_mulai' => '2027-01-04', 'tanggal_selesai' => '2027-02-26',
            ],
            [
                'jenis' => 'eksternal', 'instansi_id' => $instansi('hrd@solusidigital.test'), 'dosen_id' => null,
                'judul' => 'Frontend Developer Intern',
                'deskripsi' => 'Membangun antarmuka web untuk produk internal perusahaan.',
                'skill_dibutuhkan' => 'HTML, CSS, JavaScript, React',
                'jumlah_kuota' => 2, 'wajib_proposal' => false, 'mode' => 'hybrid',
                'tanggal_mulai' => '2027-01-04', 'tanggal_selesai' => '2027-02-26',
            ],
            [
                'jenis' => 'eksternal', 'instansi_id' => $instansi('admin@kreatifmedia.test'), 'dosen_id' => null,
                'judul' => 'Admin Sistem & Desain Konten',
                'deskripsi' => 'Mengelola website usaha dan membuat konten digital.',
                'skill_dibutuhkan' => 'WordPress, desain grafis',
                'jumlah_kuota' => 1, 'wajib_proposal' => false, 'mode' => 'luring',
                'tanggal_mulai' => '2027-01-04', 'tanggal_selesai' => '2027-02-05',
            ],
            // ---- Internal (dibuka dosen)
            [
                'jenis' => 'internal', 'instansi_id' => null, 'dosen_id' => $dosen('andi@kampus.ac.id'),
                'judul' => 'Sistem Informasi Pengajuan KP Terpadu',
                'deskripsi' => 'Mengembangkan sistem pengajuan KP berbasis web untuk prodi.',
                'skill_dibutuhkan' => 'Laravel, BPMN, MySQL',
                'jumlah_kuota' => 2, 'wajib_proposal' => true, 'mode' => 'hybrid',
                'tanggal_mulai' => '2027-01-04', 'tanggal_selesai' => '2027-02-26',
            ],
            [
                'jenis' => 'internal', 'instansi_id' => null, 'dosen_id' => $dosen('budi@kampus.ac.id'),
                'judul' => 'Dashboard Monitoring Akademik',
                'deskripsi' => 'Membuat dashboard visualisasi data akademik mahasiswa.',
                'skill_dibutuhkan' => 'Python, SQL, visualisasi data',
                'jumlah_kuota' => 2, 'wajib_proposal' => false, 'mode' => 'daring',
                'tanggal_mulai' => '2027-01-04', 'tanggal_selesai' => '2027-02-26',
            ],
        ];

        foreach ($kuota as $k) {
            DB::table('kuota_kp')->insert($k + [
                'periode_id' => $periodeId,
                'kuota_terisi' => 0,
                'status' => 'dipublikasikan',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
