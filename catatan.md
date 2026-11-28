# Catatan Sistem Pengajuan KP Terpadu

Dokumen ini menjelaskan alur sistem, peran pengguna, dan fungsi setiap halaman.
Acuan: BPMN to-be revisi 5 dan migration/seeder di folder `database/`.

---

## 0. Progres pembuatan halaman

Keterangan: ✅ sudah dibuat · 🟡 sebagian (ada fitur yang belum) · ⬜ belum dibuat. Status juga tercantum di kolom **Status** tiap tabel di bagian 3 dan 4.

**Umum**
- [x] Login & logout
- [x] Dashboard semua role (ringkasan pekerjaan menunggu + notifikasi terbaru)
- [x] Notifikasi (daftar, filter belum dibaca, tandai dibaca)
- [x] Profil (data akun & SIAKAD, ubah no. HP/keahlian, ganti password)

**Mahasiswa**
- [x] Beranda + cek prasyarat otomatis
- [x] Daftar kuota (pilih jenis, cari, sisa kuota)
- [x] Form pendaftaran (proposal muncul jika wajib, simpan draft)
- [x] Draft (lihat, lanjutkan, hapus draft yang belum dikirim)
- [x] Detail pengajuan (progress, riwayat, berkas, surat, edit & kirim ulang)
- [x] Surat pengantar (unduh PDF, tandai dikirim, unggah balasan)
- [x] Daftar lagi setelah ditolak (pengajuan baru, tempat yang menolak terkunci)
- [x] Riwayat pengajuan (timeline semua pengajuan, filter diproses/ditolak/diterima, tempat terkunci)
- [x] Tugas KP
- [x] Logbook
- [x] Laporan akhir
- [x] Nilai

**Dosen**
- [x] Persetujuan mahasiswa wali (setujui & TTE / tolak dengan catatan)
- [x] Kuota internal saya
- [x] Konfirmasi mahasiswa internal
- [x] Mahasiswa bimbingan, monev, tugas
- [x] Input nilai

**Instansi**
- [x] Profil instansi
- [x] Kuota KP
- [x] Pengajuan masuk
- [x] Mahasiswa KP (tugas, monev, nilai)

**Koordinator KP**
- [x] Periode KP
- [x] Monitoring kuota
- [x] Monitoring pengajuan
- [x] Pre-check laporan
- [x] Verifikasi nilai

**Koordinator Prodi**
- [x] Surat menunggu TTD
- [x] Riwayat surat

**Dekanat**
- [x] Surat siap terbit (nomor otomatis, TTE Dekan, terbitkan, PDF resmi)
- [x] Arsip surat

**Staff Administrasi**
- [x] Arsip berkas
- [x] Data master

**Fitur pendukung**
- [x] Generate PDF surat pengantar (dompdf; draft bertanda "DRAFT", resmi disimpan saat Dekanat menerbitkan)
- [x] Kirim notifikasi saat status berubah (`App\Support\Notifikasi`)
- [x] Status otomatis berdasarkan tanggal (`php artisan kp:perbarui-status`, terjadwal harian)

---

## 1. Alur sistem singkat

```
[Koordinator KP] buka periode
      ↓
[Instansi] input kuota eksternal   +   [Dosen] input kuota internal
      ↓
[Sistem] publikasikan kuota
      ↓
[Mahasiswa] login → cek prasyarat otomatis (aktif, IPK, SKS)
      ↓ (lolos)
[Mahasiswa] pilih jenis KP → pilih instansi / dosen dari kuota → isi form + unggah berkas
      ↓
[Sistem] cek kelengkapan → buat draft surat pengantar (khusus eksternal)
      ↓
[Dosen Wali] setujui pengajuan + TTE surat  ──(tolak)──► mahasiswa revisi form
      ↓
   Eksternal                                   Internal
[Koordinator Prodi] setujui + TTE           [Dosen pembuka kuota] konfirmasi
[Dekanat] terbitkan surat resmi                        │
[Mahasiswa] kirim ke instansi                          │
[Mahasiswa] unggah surat balasan              (tolak → selesai sbg ditolak)
   ├─ ditolak → pengajuan selesai → daftar lagi (pengajuan baru) ke tempat lain
   └─ diterima                                         │
      ↓────────────────────────────────────────────────┘
[Sistem] status "diterima", tetapkan pembimbing otomatis, kuota berkurang, kirim notifikasi
      ↓
[Pembimbing Lapangan] beri tugas → [Mahasiswa] kerjakan + isi logbook mingguan
[Dosen Wali] + [Pembimbing Lapangan] monev & umpan balik   (diulang sampai masa KP selesai)
      ↓
[Mahasiswa] unggah laporan akhir → [Koordinator KP] pre-check (tolak → perbaiki laporan)
      ↓
[Mahasiswa] presentasi/seminar
      ↓
[Pembimbing Lapangan] input nilai  +  [Dosen Wali] input nilai seminar
      ↓
[Sistem] rekap nilai otomatis
      ↓
[Koordinator KP] verifikasi & sahkan (tolak → mahasiswa perbaiki berkas)
      ↓
[Staff] arsipkan berkas → [Sistem] kirim nilai ke SIAKAD → [Mahasiswa] lihat nilai → SELESAI
```

### Status pengajuan (kolom `pengajuan_kp.status`)

| Status | Artinya | Diubah oleh |
|---|---|---|
| `draft` | Form belum dikirim | Mahasiswa |
| `diajukan` | Form dikirim, menunggu dosen wali | Mahasiswa (tombol Kirim) |
| `revisi` | Ditolak dosen wali, perlu diperbaiki | Dosen wali |
| `disetujui_wali` | Disetujui + TTE dosen wali | Dosen wali |
| `ttd_korprodi` | Disetujui + TTE Koordinator Prodi (eksternal) | Koordinator Prodi |
| `surat_terbit` | Surat resmi diterbitkan Dekanat | Dekanat |
| `dikirim_instansi` | Mahasiswa sudah mengirim surat ke instansi | Mahasiswa |
| `ditolak_instansi` | **Keputusan akhir.** Instansi menolak; pengajuan selesai, instansi terkunci untuk mahasiswa ini | Mahasiswa (unggah surat penolakan) / instansi |
| `ditolak_dosen` | **Keputusan akhir.** Dosen pembuka kuota menolak (KP internal); dosen itu terkunci untuk mahasiswa ini | Dosen pembuka kuota |
| `diterima` | Diterima instansi / dikonfirmasi dosen internal | Sistem |
| `berjalan` | KP sedang dilaksanakan | Sistem (saat tanggal mulai) |
| `penyusunan_laporan` | Masa KP selesai, laporan disusun | Sistem / mahasiswa |
| `dinilai` | Semua nilai masuk dan sudah direkap | Sistem |
| `terverifikasi` | Disahkan Koordinator KP | Koordinator KP |
| `selesai` | Berkas diarsip, nilai terkirim ke SIAKAD | Staff + sistem |

---

## 2. Peran pengguna (kolom `users.role`)

| Role | Siapa | Inti tugasnya |
|---|---|---|
| `mahasiswa` | Mahasiswa | Mendaftar KP, mengisi logbook, mengunggah laporan |
| `dosen` | Dosen | Bisa berperan sebagai **dosen wali** (= dosen pembimbing), **pembuka kuota internal**, dan **pembimbing lapangan** KP internal |
| `instansi` | Staf instansi mitra | Membuka kuota eksternal, membalas pengajuan, menjadi pembimbing lapangan |
| `koordinator_kp` | Koordinator KP | Membuka periode, pre-check laporan, verifikasi nilai |
| `koordinator_prodi` | Koordinator Prodi | Menyetujui + TTE surat pengantar |
| `dekanat` | Bagian dekanat | Menerbitkan surat pengantar resmi |
| `staff` | Staff administrasi | Mengarsipkan berkas, memantau data |

Aturan pembimbing (ditetapkan otomatis saat status `diterima`):

| Jenis KP | Pembimbing Lapangan | Dosen Pembimbing |
|---|---|---|
| Eksternal | Akun instansi | Dosen wali |
| Internal, kuota dibuka dosen wali sendiri | Dosen wali (merangkap) | Dosen wali |
| Internal, kuota dibuka dosen lain | Dosen pembuka kuota | Dosen wali |

---

## 3. Halaman umum (semua role)

| Halaman | URL usulan | Fungsi | Status |
|---|---|---|---|
| Login | `/login` | Masuk dengan email dan password. Setelah login diarahkan ke dashboard sesuai role | ✅ Sudah |
| Dashboard | `/dashboard` | Ringkasan sesuai role: jumlah tugas yang menunggu, status pengajuan, notifikasi terbaru. *Catatan: mahasiswa diarahkan ke `/mahasiswa`; role lain melihat kartu ringkasan. semua kartu bisa diklik karena halamannya belum ada* | ✅ Sudah |
| Notifikasi | `/notifikasi` | Daftar notifikasi (pengajuan masuk, disetujui, ditolak, surat terbit, umpan balik baru). Filter belum dibaca, tandai dibaca satu/semua, badge jumlah di header | ✅ Sudah |
| Profil | `/profil` | Lihat data akun. Mahasiswa bisa mengubah no. HP dan keahlian. Semua role bisa ganti password | ✅ Sudah |
| Logout | – | Keluar dari sistem | ✅ Sudah |

---

## 4. Halaman per role

### 4.1 Mahasiswa

| Halaman | URL usulan | Fungsi | Yang bisa dilakukan | Status |
|---|---|---|---|---|
| Dashboard Mahasiswa | `/mahasiswa` | Status pengajuan saat ini dalam bentuk timeline/progress | Melihat posisi pengajuan dan langkah berikutnya | ✅ Sudah |
| Cek Prasyarat | otomatis saat buka "Daftar KP" | Membaca data SIAKAD: status aktif, IPK ≥ 2,75, SKS lulus ≥ 70 | Kalau tidak lolos: muncul pesan "KP Ditolak" beserta alasannya | ✅ Sudah |
| Daftar Kuota | `/mahasiswa/kuota` | Menampilkan kuota yang **sesuai jenis KP yang dipilih** | Pilih Eksternal → lihat kuota instansi. Pilih Internal → lihat kuota dosen. Ada filter, sisa kuota, dan detail posisi/topik | ✅ Sudah |
| Form Pendaftaran | `/mahasiswa/kuota/{kuota}/daftar` | Mengisi data KP + unggah berkas | Isi judul, tanggal, rencana kegiatan/alasan; unggah proposal (**hanya muncul jika kuota wajib proposal**) dan CV (opsional); centang pernyataan; **Simpan draft** (status `draft`, tidak dikirim ke dosen wali) atau **Kirim**. Isian draft/revisi/ganti instansi terisi ulang otomatis | ✅ Sudah |
| Detail Pengajuan | `/mahasiswa/pengajuan/{id}` | Riwayat persetujuan, catatan revisi, status surat | Melihat catatan dosen wali; jika status `revisi` → tombol **Edit & kirim ulang** (tempat sama) atau **Pilih tempat KP lain** | ✅ Sudah |
| Surat Pengantar | `/mahasiswa/pengajuan/{id}/surat` | Unduh surat resmi, tandai sudah dikirim, unggah balasan | Unduh PDF surat; tombol **Sudah dikirim**; unggah **surat balasan (diterima)** atau **surat penolakan** | ✅ Sudah |
| Daftar Lagi | `/mahasiswa/kuota` | Setelah ditolak instansi/dosen pembuka kuota | Mendaftar dengan **pengajuan baru** (eksternal atau internal). Tempat yang pernah menolak disembunyikan dan diblokir. Surat & alur TTD dibuat baru | ✅ Sudah |
| Draft | `/mahasiswa/draft` | Pengajuan yang disimpan tetapi belum dikirim | Melihat isian & berkas draft, **Lanjutkan & kirim**, atau **Hapus draft** (khusus draft baru). Revisi yang disimpan sebagai draft juga tampil (`pengajuan_kp.draft_disimpan_at`) | ✅ Sudah |
| Riwayat Pengajuan | `/mahasiswa/riwayat` | Semua pengajuan KP mahasiswa, terbaru di atas | Timeline tiap pengajuan (dibuat, keputusan dosen wali/Korprodi/dosen pembuka kuota + catatan, surat terbit, balasan instansi, laporan, nilai, arsip). Filter Semua/Diproses/Ditolak/Diterima. Penolakan disorot merah beserta alasan; panel tempat terkunci & status boleh daftar lagi. Alamat lama `/mahasiswa/penolakan` diarahkan ke filter Ditolak | ✅ Sudah |
| Tugas KP | `/mahasiswa/tugas` | Daftar tugas dari pembimbing lapangan | Melihat tugas, ubah status (dikerjakan/selesai) | ✅ Sudah |
| Logbook | `/mahasiswa/logbook` | Isi logbook mingguan | Tambah entri: minggu ke-, tanggal, kegiatan, kendala, foto dokumentasi; lihat umpan balik (monev) per entri. Satu entri per minggu | ✅ Sudah |
| Laporan Akhir | `/mahasiswa/laporan` | Unggah laporan akhir dan revisinya | Unggah PDF; lihat hasil pre-check; unggah ulang jika diminta perbaikan | ✅ Sudah |
| Nilai | `/mahasiswa/nilai` | Nilai akhir setelah disahkan | Melihat nilai angka, huruf, rincian per penilai, dan status kirim ke SIAKAD | ✅ Sudah |

### 4.2 Dosen

Satu akun dosen bisa menjalankan beberapa peran. Menu yang muncul menyesuaikan data yang dimiliki.

| Halaman | URL usulan | Fungsi | Yang bisa dilakukan | Status |
|---|---|---|---|---|
| Persetujuan Mahasiswa Wali | `/dosen/persetujuan` + `/dosen/persetujuan/{id}` | Daftar pengajuan mahasiswa walinya yang berstatus `diajukan` | Lihat form + berkas + draft surat; **Setujui & TTE** atau **Tolak** dengan catatan dan jenis: **Perbaiki isian** (tempat boleh sama) atau **Tempat KP tidak sesuai** (mahasiswa wajib pilih tempat lain) | ✅ Sudah |
| Kuota Internal Saya | `/dosen/kuota` | Mengelola kuota KP internal (hanya di masa periode) | Tambah/ubah topik: judul, deskripsi, skill, jumlah kuota, wajib proposal, mode, tanggal; publikasikan atau tutup | ✅ Sudah |
| Konfirmasi Mahasiswa Internal | `/dosen/konfirmasi` | Pengajuan internal yang memilih topiknya dan sudah disetujui dosen wali | **Terima** (kuota +1, pembimbing ditetapkan) atau **Tolak** dengan catatan (status `ditolak_dosen`, keputusan akhir; mahasiswa daftar lagi ke tempat lain) | ✅ Sudah |
| Mahasiswa Bimbingan | `/dosen/bimbingan` | Daftar mahasiswa yang dibimbing (sebagai dosen wali/pembimbing) | Buka detail per mahasiswa; filter status & cari | ✅ Sudah |
| Monev | `/dosen/bimbingan/{id}/monev` | Membaca logbook dan memberi umpan balik | Tulis umpan balik per minggu/logbook. *Catatan: digabung di halaman detail `/dosen/bimbingan/{id}`* | ✅ Sudah |
| Tugas (pembimbing lapangan internal) | `/dosen/bimbingan/{id}/tugas` | Hanya untuk KP internal yang dia buka | Beri tugas: judul, deskripsi, tenggat. *Catatan: digabung di halaman detail* | ✅ Sudah |
| Input Nilai | `/dosen/bimbingan/{id}/nilai` | Form nilai seragam | Dosen pembimbing: permasalahan & solusi 30%, laporan 30%, seminar 40%. Jika juga pembimbing lapangan internal: form nilai lapangan. Nilai akhir direkap otomatis saat kedua nilai masuk; terkunci setelah disahkan | ✅ Sudah |

### 4.3 Instansi

| Halaman | URL usulan | Fungsi | Yang bisa dilakukan | Status |
|---|---|---|---|---|
| Profil Instansi | `/instansi/profil` | Data instansi | Ubah alamat, kontak, contact person | ✅ Sudah |
| Kuota KP | `/instansi/kuota` | Mengelola posisi KP eksternal (hanya di masa periode) | Tambah/ubah posisi: judul, deskripsi, skill, jumlah kuota, **wajib proposal (Ya/Tidak)**, mode, tanggal | ✅ Sudah |
| Pengajuan Masuk | `/instansi/pengajuan` | Mahasiswa yang mengirim surat pengantar | Lihat surat + proposal + CV; (opsional) tandai diterima/ditolak di sistem, tapi surat balasan resmi tetap diunggah mahasiswa | ✅ Sudah |
| Mahasiswa KP | `/instansi/mahasiswa` | Mahasiswa yang sedang KP di instansi | Beri tugas, beri umpan balik (monev), input nilai lapangan: tugas 35%, team work 25%, kehadiran/sikap 20%, laporan 20% | ✅ Sudah |

### 4.4 Koordinator KP

| Halaman | URL usulan | Fungsi | Yang bisa dilakukan | Status |
|---|---|---|---|---|
| Periode KP | `/koordinator/periode` | Membuka/menutup periode pendaftaran | Tambah periode, atur tanggal buka–tutup, tutup periode | ✅ Sudah |
| Monitoring Kuota | `/koordinator/kuota` | Semua kuota instansi dan dosen | Melihat sisa kuota; menutup kuota bermasalah | ✅ Sudah |
| Monitoring Pengajuan | `/koordinator/pengajuan` | Semua pengajuan + statusnya | Filter per status/jenis/periode; lihat detail | ✅ Sudah |
| Pre-check Laporan | `/koordinator/precheck` | Laporan akhir yang baru diunggah | **Lengkap** (lanjut seminar) atau **Perlu perbaikan** + catatan | ✅ Sudah |
| Verifikasi Nilai | `/koordinator/verifikasi` | Nilai yang sudah direkap | Lihat rincian nilai per penilai; **Sahkan** atau **Perlu perbaikan berkas** | ✅ Sudah |

### 4.5 Koordinator Prodi

| Halaman | URL usulan | Fungsi | Yang bisa dilakukan | Status |
|---|---|---|---|---|
| Surat Menunggu TTD | `/korprodi/surat` | Surat eksternal yang sudah di-TTE dosen wali | Lihat draft surat + data pengajuan; **Setujui & TTE** | ✅ Sudah |
| Riwayat Surat | `/korprodi/riwayat` | Surat yang sudah ditandatangani | Melihat dan mengunduh | ✅ Sudah |

### 4.6 Dekanat

| Halaman | URL usulan | Fungsi | Yang bisa dilakukan | Status |
|---|---|---|---|---|
| Surat Siap Terbit | `/dekanat/surat` + `/dekanat/surat/{id}` | Surat yang sudah di-TTE Korprodi | Isi **nomor surat** (diusulkan otomatis, harus unik), centang TTE Dekan, **Terbitkan** → status surat `terbit`, pengajuan `surat_terbit`, notifikasi ke mahasiswa. *Catatan: file PDF resmi belum dibuat (menunggu fitur generate PDF)* | ✅ Sudah |
| Arsip Surat | `/dekanat/arsip` | Semua surat yang sudah terbit | Cari berdasarkan nomor, nama/NIM mahasiswa, atau instansi; filter terbit/dikirim | ✅ Sudah |

### 4.7 Staff Administrasi

| Halaman | URL usulan | Fungsi | Yang bisa dilakukan | Status |
|---|---|---|---|---|
| Arsip Berkas | `/staff/arsip` | Pengajuan yang nilainya sudah disahkan | Cek kelengkapan berkas (daftar periksa); **Arsipkan** → status `selesai` dan nilai dikirim ke SIAKAD (simulasi: `dikirim_siakad_at`) | ✅ Sudah |
| Data Master | `/staff/master` | Data mahasiswa, dosen, instansi (simulasi SIAKAD) | Melihat, mencari, dan memperbarui data mahasiswa, dosen, instansi | ✅ Sudah |

---

## 5. Aturan bisnis yang dikerjakan sistem otomatis

1. **Prasyarat**: status `aktif`, IPK ≥ 2,75, SKS lulus ≥ 70. Kalau gagal, mahasiswa tidak bisa membuka form.
2. **Kuota tampil sesuai jenis**: eksternal hanya kuota `instansi_id`, internal hanya kuota `dosen_id`, dan hanya yang berstatus `dipublikasikan` dengan `kuota_terisi < jumlah_kuota`.
3. **Validasi kuota**: dicek ulang saat form dikirim, supaya tidak rebutan kuota terakhir.
4. **Proposal wajib** hanya jika `kuota_kp.wajib_proposal = true`.
5. **KRS & transkrip** tidak diunggah; datanya diambil dari tabel `mahasiswa` (simulasi SIAKAD).
6. **Draft surat pengantar** dibuat otomatis (PDF) dari data form, khusus KP eksternal.
7. **Ditolak instansi**: membuat baris baru di `surat_pengantar` untuk instansi baru, dengan status `draft`. Alur TTD dosen wali → Korprodi → Dekanat diulang.
8. **Saat diterima**: `kuota_terisi` +1, pembimbing ditetapkan sesuai tabel aturan pembimbing, notifikasi dikirim ke mahasiswa, dosen wali, dan pembimbing lapangan.
9. **Rekap nilai**: nilai tiap penilai = Σ(bobot × nilai)/100; nilai akhir = rata-rata nilai pembimbing lapangan dan dosen pembimbing. Huruf: ≥ 80 A, ≥ 75 AB, ≥ 70 B, lainnya BC.
10. **Notifikasi** dikirim setiap kali status berubah, ke pihak yang harus bertindak berikutnya.
11. **Pre-check laporan**: hasil dan catatan disimpan pada `pengajuan_kp.precheck_status` dan `precheck_catatan`.
12. **Verifikasi nilai**: perubahan status, catatan, dan waktu pengesahan disimpan pada `nilai_akhir`; saat disahkan, status pengajuan menjadi `terverifikasi`.
13. **Balasan instansi**: penandaan diterima/ditolak disimpan pada `surat_pengantar` (`balasan`, `catatan_balasan`, `balasan_at`); surat balasan resmi tetap diunggah mahasiswa.
14. **Nilai lapangan**: aspek dan bobot (tugas 35%, team work 25%, kehadiran/sikap 20%, laporan 20%) disimpan pada `penilaian` dan `penilaian_detail`.
15. **TTE Koordinator Prodi**: surat berstatus `ttd_korprodi` dengan `ttd_korprodi_at`, status pengajuan menjadi `ttd_korprodi`, lalu diteruskan ke Dekanat.
16. **Penerbitan Dekanat**: `surat_pengantar.nomor_surat` diisi (format `{urut}/UN46.3/KP/{tahun}`, unik), status `terbit` + `terbit_at`; pengajuan menjadi `surat_terbit`; dicatat di `persetujuan` dengan peran `dekanat`.

17. **Status otomatis**: `diterima` → `berjalan` saat tanggal mulai tiba; `berjalan` → `penyusunan_laporan` setelah tanggal selesai (`PengajuanKp::sinkronStatusWaktu()`, juga dijalankan harian lewat `kp:perbarui-status`). Unggah laporan akhir juga mengubah status menjadi `penyusunan_laporan`.
18. **Diterima instansi** (oleh instansi maupun unggahan balasan mahasiswa) memakai satu logika `App\Support\AlurKp`: kuota +1 hanya sekali, pembimbing ditetapkan, hanya surat terakhir yang bisa dibalas.
19. **Rekap nilai** hanya dibuat setelah nilai pembimbing lapangan **dan** dosen pembimbing masuk; nilai yang sudah disahkan tidak bisa diubah.

20. **Penolakan oleh tempat KP adalah keputusan akhir.** Ditolak instansi (`ditolak_instansi`) atau dosen pembuka kuota (`ditolak_dosen`) membuat pengajuan selesai. Mahasiswa mendaftar lagi dengan pengajuan baru; instansi/dosen yang menolak **tidak bisa dipilih lagi** (`Mahasiswa::tempatDitolak()`). Revisi dari dosen wali bukan penolakan tempat: pengajuan yang sama diperbaiki dan tempat tidak terkunci.
21. **Satu pengajuan dalam proses.** Mahasiswa hanya bisa mendaftar lagi jika pengajuan sebelumnya sudah ada keputusan akhir ditolak. Selama masih diproses (diajukan, menunggu TTD, menunggu balasan, dst.) tidak bisa mendaftar; draft/revisi tetap bisa dilanjutkan. Jika sudah diterima, tidak perlu mendaftar lagi.
22. **Masa periode.** Kuota hanya bisa ditambah, diubah, dan dipublikasikan oleh instansi/dosen selama periode berstatus `buka` **dan** hari ini di antara `tanggal_buka`–`tanggal_tutup` (`PeriodeKp::berjalan()`). Di luar masa itu tombol/form dinonaktifkan; kuota tetap bisa ditutup. Kuota baru otomatis masuk ke periode yang berjalan. Mahasiswa juga hanya bisa mendaftar di masa periode.
23. **Jenis penolakan dosen wali** (`persetujuan.jenis_tolak`): `isian` = revisi biasa; `tempat` = tempat KP tidak sesuai, mahasiswa wajib memilih tempat lain. Tempat itu (dicatat di `persetujuan.kuota_id`) diblokir **hanya untuk pengajuan tersebut**, bukan permanen, karena yang menolak dosen wali, bukan tempatnya. Status tetap `revisi` dan pengajuan yang sama diperbarui.

---

## 6. Halaman → tabel yang dipakai

| Halaman | Tabel utama |
|---|---|
| Cek prasyarat, profil mahasiswa | `mahasiswa`, `users` |
| Periode & kuota | `periode_kp`, `kuota_kp`, `instansi`, `dosen` |
| Form pendaftaran, detail pengajuan | `pengajuan_kp`, `berkas` |
| Persetujuan dosen wali, Korprodi, Dekanat, konfirmasi internal | `persetujuan`, `surat_pengantar`, `pengajuan_kp` |
| Surat pengantar & balasan | `surat_pengantar` |
| Tugas, logbook, monev | `tugas_kp`, `logbook`, `monev` |
| Laporan & arsip | `berkas` |
| Input nilai, rekap, verifikasi | `penilaian`, `penilaian_detail`, `nilai_akhir` |
| Notifikasi | `notifications` |

---

## 7. Akun demo (dari seeder, password: `password`)

| Peran | Email |
|---|---|
| Koordinator KP | koordinator.kp@kampus.ac.id |
| Koordinator Prodi | koordinator.prodi@kampus.ac.id |
| Dekanat | dekanat@kampus.ac.id |
| Staff | staff@kampus.ac.id |
| Dosen | andi@kampus.ac.id, siti@kampus.ac.id, budi@kampus.ac.id |
| Instansi | kominfo@instansi.test, hrd@solusidigital.test, admin@kreatifmedia.test |
| Mahasiswa | intan@, vina@, jordan@, rohman@, dewi@, fajar@student.kampus.ac.id |

Skenario demo:
- **Rohman**: daftar dari awal.
- **Dewi / Fajar**: contoh gagal prasyarat.
- **Jordan**: menunggu persetujuan Bu Siti.
- **Intan**: KP eksternal sedang berjalan.
- **Vina**: KP internal selesai (Pak Andi merangkap dosen wali dan pembimbing lapangan).
