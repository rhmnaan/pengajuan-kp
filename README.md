# Sistem Pengajuan KP Terpadu

Aplikasi web untuk mengelola Kerja Praktik (KP) dari awal sampai akhir: pendaftaran, persetujuan berjenjang, surat pengantar, pelaksanaan (tugas, logbook, monev), laporan, sampai penilaian dan pengarsipan.

Dibangun dengan Laravel 12. Alur mengacu pada BPMN *to-be* revisi 5. Penjelasan lengkap tiap halaman, status, dan aturan bisnis ada di [catatan.md](catatan.md).

---

## Fitur

**Semua role:** login, dashboard ringkasan, notifikasi (badge belum dibaca), profil & ganti password.

| Role | Yang bisa dilakukan |
|---|---|
| **Mahasiswa** | Cek prasyarat otomatis (aktif, IPK ≥ 2,75, SKS ≥ 70) · pilih kuota eksternal/internal · isi form + unggah proposal/CV · simpan **draft** · edit & kirim ulang saat revisi · unduh surat pengantar (PDF), tandai dikirim, unggah balasan · tugas KP · logbook mingguan · laporan akhir · nilai · **riwayat** semua pengiriman (diproses/ditolak/diterima) |
| **Dosen** | Persetujuan mahasiswa wali (setujui & TTE, atau tolak: *perbaiki isian* / *tempat KP tidak sesuai*) · kuota internal · konfirmasi mahasiswa internal · bimbingan, monev, tugas · input nilai |
| **Instansi** | Profil instansi · kuota KP eksternal · pengajuan masuk (terima/tolak) · mahasiswa KP: tugas, monev, nilai lapangan |
| **Koordinator KP** | Periode KP · monitoring kuota & pengajuan · pre-check laporan · verifikasi & pengesahan nilai |
| **Koordinator Prodi** | Setujui & TTE surat pengantar · riwayat surat |
| **Dekanat** | Terbitkan surat (nomor otomatis `{urut}/UN46.3/KP/{tahun}`, TTE Dekan, PDF resmi) · arsip surat |
| **Staff** | Arsip berkas (daftar periksa kelengkapan, kirim nilai ke SIAKAD) · data master mahasiswa/dosen/instansi |

**Otomatis oleh sistem:** draft surat pengantar PDF, notifikasi setiap status berubah, penetapan pembimbing dan pengurangan kuota saat diterima, rekap nilai, serta perubahan status sesuai tanggal (`diterima → berjalan → penyusunan_laporan`).

---

## Alur singkat

```
Koordinator KP buka periode → Instansi/Dosen input kuota (hanya di masa periode)
→ Mahasiswa cek prasyarat → pilih kuota → isi form → Kirim
→ Dosen wali setujui + TTE  (tolak → revisi pengajuan yang sama)
   ├─ Eksternal: Korprodi TTE → Dekanat terbitkan → mahasiswa kirim ke instansi → balasan
   └─ Internal : dosen pembuka kuota konfirmasi
→ Diterima: pembimbing ditetapkan, kuota +1
→ Tugas, logbook, monev → laporan akhir → pre-check → seminar
→ Nilai lapangan + nilai dosen → rekap → Koordinator KP sahkan
→ Staff arsipkan → nilai terkirim ke SIAKAD → selesai
```

### Aturan penolakan

- **Ditolak tempat KP** (instansi `ditolak_instansi` / dosen pembuka kuota `ditolak_dosen`) adalah keputusan akhir. Mahasiswa mendaftar lagi dengan pengajuan baru, dan tempat yang menolak terkunci permanen.
- **Dikembalikan dosen wali** tidak membuat pengajuan baru. *Perbaiki isian* boleh di tempat yang sama. *Tempat KP tidak sesuai* mewajibkan memilih tempat lain (hanya untuk pengajuan itu).
- Mahasiswa hanya punya **satu pengajuan dalam proses**. Ia bisa mendaftar lagi setelah ada keputusan akhir.
- Setiap kali **Kirim** dicatat di tabel `pengiriman_pengajuan`, sehingga halaman Riwayat menampilkan satu kartu per pengiriman.

---

## Teknologi

- PHP 8.2, Laravel 12
- Blade + Tailwind CSS (CDN)
- MySQL (atau SQLite)
- [barryvdh/laravel-dompdf](https://github.com/barryvdh/laravel-dompdf) untuk PDF surat pengantar
- Notifikasi database Laravel (tabel `notifications`)

---

## Instalasi

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Atur koneksi database di `.env`, misalnya:

```env
APP_NAME="Sistem Pengajuan KP"
DB_CONNECTION=mysql
DB_DATABASE=pengajuan_kp
DB_USERNAME=root
DB_PASSWORD=
```

Lalu buat tabel, isi data demo, dan tautkan folder penyimpanan berkas:

```bash
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Buka http://localhost:8000.

> Database yang sudah ada cukup diperbarui dengan `php artisan migrate`. `php artisan migrate:fresh --seed` **menghapus semua data** lalu mengisi ulang data demo.

### Status otomatis berdasarkan tanggal

```bash
php artisan kp:perbarui-status   # jalankan manual
php artisan schedule:work        # atau biarkan scheduler berjalan (setiap hari 00:05)
```

---

## Akun demo

Semua akun memakai password **`password`**.

| Peran | Email |
|---|---|
| Koordinator KP | koordinator.kp@kampus.ac.id |
| Koordinator Prodi | koordinator.prodi@kampus.ac.id |
| Dekanat | dekanat@kampus.ac.id |
| Staff | staff@kampus.ac.id |
| Dosen | andi@kampus.ac.id, siti@kampus.ac.id, budi@kampus.ac.id |
| Instansi | kominfo@instansi.test, hrd@solusidigital.test, admin@kreatifmedia.test |
| Mahasiswa | intan@, vina@, jordan@, rohman@, dewi@, fajar@ + `student.kampus.ac.id` |

Skenario yang sudah disiapkan seeder:

| Mahasiswa | Keadaan |
|---|---|
| Rohman | Belum mendaftar, bisa mencoba dari awal |
| Dewi, Fajar | Tidak lolos prasyarat |
| Jordan | Menunggu persetujuan dosen wali (Bu Siti) |
| Intan | KP eksternal sedang berjalan |
| Vina | KP internal selesai (Pak Andi merangkap dosen wali dan pembimbing lapangan) |

---

## Struktur penting

```
app/
├─ Http/Controllers/
│  ├─ Mahasiswa/        PengajuanController (daftar, draft, riwayat), KpController (surat, tugas, logbook, laporan, nilai)
│  ├─ Dosen/            Persetujuan, KuotaInternal, Konfirmasi, Bimbingan
│  ├─ Instansi/         Profil, Kuota, Pengajuan, Mahasiswa
│  ├─ Koordinator/      PeriodeKp, Monitoring, Precheck, Verifikasi
│  ├─ KoordinatorProdi/ Surat
│  ├─ Dekanat/          Surat (terbit & arsip)
│  ├─ Staff/            Arsip, Master
│  └─ Dashboard, Notifikasi, Profil, SuratPdf
├─ Models/              PengajuanKp, KuotaKp, PeriodeKp, Persetujuan, SuratPengantar,
│                       PengirimanPengajuan, TugasKp, Logbook, Monev, ...
└─ Support/
   ├─ AlurKp.php           logika diterima/ditolak instansi (kuota, pembimbing, notifikasi)
   ├─ Notifikasi.php       kirim notifikasi ke user / role
   ├─ RiwayatPengajuan.php timeline & kartu per pengiriman
   └─ SuratPdf.php         buat PDF surat pengantar
database/
├─ migrations/          26 migration (users, kuota, pengajuan, persetujuan, surat, nilai, ...)
└─ seeders/             PenggunaSeeder, KuotaSeeder, PengajuanDemoSeeder
resources/views/        Blade per role (mahasiswa/, dosen/, instansi/, koordinator/, korprodi/, dekanat/, staff/)
routes/web.php          route per role dengan middleware role:xxx
routes/console.php      perintah kp:perbarui-status + jadwal harian
catatan.md              dokumentasi lengkap halaman, status, dan aturan bisnis
```
