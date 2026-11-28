<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Akun semua peran + data akademik (pengganti SIAKAD) + instansi.
 * Semua akun memakai password: password
 */
class PenggunaSeeder extends Seeder
{
    private function user(string $name, string $email, string $role): int
    {
        return DB::table('users')->insertGetId([
            'name' => $name,
            'email' => $email,
            'role' => $role,
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function run(): void
    {
        // ---- Pejabat & staff
        $this->user('Koordinator KP', 'koordinator.kp@kampus.ac.id', 'koordinator_kp');
        $this->user('Koordinator Prodi', 'koordinator.prodi@kampus.ac.id', 'koordinator_prodi');
        $this->user('Bagian Dekanat', 'dekanat@kampus.ac.id', 'dekanat');
        $this->user('Staff Administrasi', 'staff@kampus.ac.id', 'staff');

        // ---- Dosen
        $dosen = [
            ['Dr. Andi Pratama, M.Kom.', 'andi@kampus.ac.id', '198001012005011001'],
            ['Siti Rahmawati, M.T.', 'siti@kampus.ac.id', '198505152010122002'],
            ['Budi Santoso, M.Cs.', 'budi@kampus.ac.id', '199003202015041003'],
        ];
        $dosenId = [];
        foreach ($dosen as [$nama, $email, $nip]) {
            $uid = $this->user($nama, $email, 'dosen');
            $dosenId[$email] = DB::table('dosen')->insertGetId([
                'user_id' => $uid,
                'nip' => $nip,
                'prodi' => 'Teknik Informatika',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // ---- Mahasiswa (data akademik seolah-olah dari SIAKAD)
        // [nama, email, nim, semester, sks, ipk, status, dosen wali, catatan]
        $mahasiswa = [
            ['Intan Aulia', 'intan@student.kampus.ac.id', '230411100001', 7, 110, 3.65, 'aktif', 'andi@kampus.ac.id'],   // KP eksternal, sudah berjalan
            ['Vina Rofita', 'vina@student.kampus.ac.id', '230411100028', 7, 105, 3.40, 'aktif', 'andi@kampus.ac.id'],    // KP internal, sudah selesai
            ['Jordan Hutahean', 'jordan@student.kampus.ac.id', '230411100071', 7, 98, 3.10, 'aktif', 'siti@kampus.ac.id'], // baru mengajukan
            ['Rohman Maulana', 'rohman@student.kampus.ac.id', '230411100140', 7, 100, 3.25, 'aktif', 'siti@kampus.ac.id'], // belum mendaftar
            ['Dewi Lestari', 'dewi@student.kampus.ac.id', '230411100150', 5, 64, 2.60, 'aktif', 'budi@kampus.ac.id'],      // TIDAK memenuhi prasyarat (SKS & IPK)
            ['Fajar Nugroho', 'fajar@student.kampus.ac.id', '230411100160', 7, 102, 3.00, 'cuti', 'budi@kampus.ac.id'],    // TIDAK memenuhi prasyarat (cuti)
        ];
        foreach ($mahasiswa as [$nama, $email, $nim, $smt, $sks, $ipk, $status, $wali]) {
            $uid = $this->user($nama, $email, 'mahasiswa');
            DB::table('mahasiswa')->insert([
                'user_id' => $uid,
                'nim' => $nim,
                'prodi' => 'Teknik Informatika',
                'angkatan' => 2023,
                'semester' => $smt,
                'sks_lulus' => $sks,
                'ipk' => $ipk,
                'status_akademik' => $status,
                'dosen_wali_id' => $dosenId[$wali],
                'no_hp' => null,
                'keahlian' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // ---- Instansi mitra (masing-masing punya akun untuk buka kuota & beri nilai)
        $instansi = [
            ['Dinas Komunikasi dan Informatika Kabupaten Contoh', 'pemerintah', 'kominfo@instansi.test', 'Bapak Hendra', 'Kepala Bidang Aplikasi Informatika'],
            ['PT Solusi Digital Nusantara', 'swasta', 'hrd@solusidigital.test', 'Ibu Maya', 'HR Manager'],
            ['CV Kreatif Media Madura', 'umkm', 'admin@kreatifmedia.test', 'Bapak Rizal', 'Pemilik'],
        ];
        foreach ($instansi as [$nama, $kategori, $email, $cp, $jabatan]) {
            $uid = $this->user($nama, $email, 'instansi');
            DB::table('instansi')->insert([
                'user_id' => $uid,
                'nama' => $nama,
                'kategori' => $kategori,
                'alamat' => 'Jl. Contoh No. 1',
                'kota' => 'Bangkalan',
                'telepon' => '031-0000000',
                'email' => $email,
                'website' => null,
                'contact_person' => $cp,
                'jabatan_cp' => $jabatan,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}