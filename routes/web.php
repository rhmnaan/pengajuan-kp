<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Dekanat\SuratController as DekanatSuratController;
use App\Http\Controllers\Dosen\BimbinganController;
use App\Http\Controllers\Dosen\KonfirmasiController;
use App\Http\Controllers\Dosen\KuotaInternalController;
use App\Http\Controllers\Dosen\PersetujuanController;
use App\Http\Controllers\Instansi\KuotaController;
use App\Http\Controllers\Instansi\MahasiswaController;
use App\Http\Controllers\Instansi\PengajuanController as InstansiPengajuanController;
use App\Http\Controllers\Instansi\ProfilController;
use App\Http\Controllers\Koordinator\MonitoringController;
use App\Http\Controllers\Koordinator\PeriodeKpController;
use App\Http\Controllers\Koordinator\PrecheckController;
use App\Http\Controllers\Koordinator\VerifikasiController;
use App\Http\Controllers\KoordinatorProdi\SuratController;
use App\Http\Controllers\Mahasiswa\KpController;
use App\Http\Controllers\Mahasiswa\PengajuanController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\ProfilController as ProfilUmumController;
use App\Http\Controllers\Staff\ArsipController;
use App\Http\Controllers\Staff\MasterController;
use App\Http\Controllers\SuratPdfController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // ---------------- Umum (semua role) ----------------
    Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi.index');
    Route::post('/notifikasi/baca-semua', [NotifikasiController::class, 'bacaSemua'])->name('notifikasi.baca-semua');
    Route::post('/notifikasi/{id}/baca', [NotifikasiController::class, 'baca'])->name('notifikasi.baca');

    Route::get('/profil', [ProfilUmumController::class, 'index'])->name('profil');
    Route::put('/profil', [ProfilUmumController::class, 'update'])->name('profil.update');
    Route::put('/profil/password', [ProfilUmumController::class, 'password'])->name('profil.password');

    // PDF surat pengantar (hak akses dicek di controller)
    Route::get('/surat/{surat}/pdf', SuratPdfController::class)->name('surat.pdf');

    // ---------------- Mahasiswa ----------------
    Route::middleware('role:mahasiswa')->prefix('mahasiswa')->name('mahasiswa.')->group(function () {
        Route::get('/', [PengajuanController::class, 'dashboard'])->name('dashboard');
        Route::get('/kuota', [PengajuanController::class, 'kuota'])->name('kuota');
        Route::get('/kuota/{kuota}/daftar', [PengajuanController::class, 'create'])->name('pengajuan.create');
        Route::post('/kuota/{kuota}/daftar', [PengajuanController::class, 'store'])->name('pengajuan.store');
        Route::get('/pengajuan/{pengajuan}', [PengajuanController::class, 'show'])->name('pengajuan.show');

        Route::get('/pengajuan/{pengajuan}/revisi', [PengajuanController::class, 'revisi'])->name('pengajuan.revisi');
        Route::get('/riwayat', [PengajuanController::class, 'riwayat'])->name('riwayat');
        // Alamat lama (notifikasi lama) diarahkan ke riwayat dengan filter ditolak
        Route::redirect('/penolakan', '/mahasiswa/riwayat?filter=ditolak')->name('penolakan');
        Route::get('/draft', [PengajuanController::class, 'draft'])->name('draft');
        Route::delete('/draft', [PengajuanController::class, 'hapusDraft'])->name('draft.destroy');

        // Surat pengantar: unduh, tandai dikirim, unggah balasan
        Route::get('/pengajuan/{pengajuan}/surat', [KpController::class, 'surat'])->name('pengajuan.surat');
        Route::post('/pengajuan/{pengajuan}/surat/dikirim', [KpController::class, 'tandaiDikirim'])->name('pengajuan.surat.dikirim');
        Route::post('/pengajuan/{pengajuan}/surat/balasan', [KpController::class, 'unggahBalasan'])->name('pengajuan.surat.balasan');

        // Pelaksanaan KP
        Route::get('/tugas', [KpController::class, 'tugas'])->name('tugas');
        Route::patch('/tugas/{tugas}', [KpController::class, 'ubahStatusTugas'])->name('tugas.status');
        Route::get('/logbook', [KpController::class, 'logbook'])->name('logbook');
        Route::post('/logbook', [KpController::class, 'simpanLogbook'])->name('logbook.store');
        Route::get('/laporan', [KpController::class, 'laporan'])->name('laporan');
        Route::post('/laporan', [KpController::class, 'unggahLaporan'])->name('laporan.store');
        Route::get('/nilai', [KpController::class, 'nilai'])->name('nilai');
    });

    // ---------------- Dosen ----------------
    Route::middleware('role:dosen')->prefix('dosen')->name('dosen.')->group(function () {
        // Persetujuan mahasiswa wali
        Route::get('/persetujuan', [PersetujuanController::class, 'index'])->name('persetujuan.index');
        Route::get('/persetujuan/{pengajuan}', [PersetujuanController::class, 'show'])->name('persetujuan.show');
        Route::post('/persetujuan/{pengajuan}/setujui', [PersetujuanController::class, 'setujui'])->name('persetujuan.setujui');
        Route::post('/persetujuan/{pengajuan}/tolak', [PersetujuanController::class, 'tolak'])->name('persetujuan.tolak');

        // Kuota internal saya
        Route::get('/kuota', [KuotaInternalController::class, 'index'])->name('kuota.index');
        Route::post('/kuota', [KuotaInternalController::class, 'store'])->name('kuota.store');
        Route::put('/kuota/{id}', [KuotaInternalController::class, 'update'])->name('kuota.update');
        Route::patch('/kuota/{id}/status', [KuotaInternalController::class, 'updateStatus'])->name('kuota.status');

        // Konfirmasi mahasiswa internal (dosen pembuka kuota)
        Route::get('/konfirmasi', [KonfirmasiController::class, 'index'])->name('konfirmasi.index');
        Route::get('/konfirmasi/{pengajuan}', [KonfirmasiController::class, 'show'])->name('konfirmasi.show');
        Route::post('/konfirmasi/{pengajuan}/terima', [KonfirmasiController::class, 'terima'])->name('konfirmasi.terima');
        Route::post('/konfirmasi/{pengajuan}/tolak', [KonfirmasiController::class, 'tolak'])->name('konfirmasi.tolak');

        // Mahasiswa bimbingan: monev, tugas, input nilai
        Route::get('/bimbingan', [BimbinganController::class, 'index'])->name('bimbingan.index');
        Route::get('/bimbingan/{pengajuan}', [BimbinganController::class, 'show'])->name('bimbingan.show');
        Route::post('/bimbingan/{pengajuan}/monev', [BimbinganController::class, 'storeMonev'])->name('bimbingan.monev');
        Route::post('/bimbingan/{pengajuan}/tugas', [BimbinganController::class, 'storeTugas'])->name('bimbingan.tugas');
        Route::post('/bimbingan/{pengajuan}/nilai', [BimbinganController::class, 'storeNilai'])->name('bimbingan.nilai');
    });

    // ---------------- Instansi ----------------
    Route::middleware('role:instansi')->prefix('instansi')->name('instansi.')->group(function () {
        Route::get('/profil', [ProfilController::class, 'index'])->name('profil.index');
        Route::put('/profil', [ProfilController::class, 'update'])->name('profil.update');

        Route::get('/kuota', [KuotaController::class, 'index'])->name('kuota.index');
        Route::post('/kuota', [KuotaController::class, 'store'])->name('kuota.store');
        Route::put('/kuota/{kuota}', [KuotaController::class, 'update'])->name('kuota.update');
        Route::patch('/kuota/{kuota}/status', [KuotaController::class, 'updateStatus'])->name('kuota.status');

        Route::get('/pengajuan', [InstansiPengajuanController::class, 'index'])->name('pengajuan.index');
        Route::get('/pengajuan/{surat}', [InstansiPengajuanController::class, 'show'])->name('pengajuan.show');
        Route::post('/pengajuan/{surat}/terima', [InstansiPengajuanController::class, 'terima'])->name('pengajuan.terima');
        Route::post('/pengajuan/{surat}/tolak', [InstansiPengajuanController::class, 'tolak'])->name('pengajuan.tolak');
        Route::get('/mahasiswa', [MahasiswaController::class, 'index'])->name('mahasiswa.index');
        Route::get('/mahasiswa/{pengajuan}', [MahasiswaController::class, 'show'])->name('mahasiswa.show');
        Route::post('/mahasiswa/{pengajuan}/tugas', [MahasiswaController::class, 'storeTugas'])->name('mahasiswa.tugas');
        Route::post('/mahasiswa/{pengajuan}/monev', [MahasiswaController::class, 'storeMonev'])->name('mahasiswa.monev');
        Route::post('/mahasiswa/{pengajuan}/nilai', [MahasiswaController::class, 'storeNilai'])->name('mahasiswa.nilai');
    });

    // ---------------- Koordinator Prodi ----------------
    Route::middleware('role:koordinator_prodi')->prefix('korprodi')->name('korprodi.')->group(function () {
        Route::get('/surat', [SuratController::class, 'index'])->name('surat.index');
        Route::get('/riwayat', [SuratController::class, 'riwayat'])->name('riwayat');
        Route::get('/surat/{surat}', [SuratController::class, 'show'])->name('surat.show');
        Route::post('/surat/{surat}/setujui', [SuratController::class, 'setujui'])->name('surat.setujui');
    });

    // ---------------- Dekanat ----------------
    Route::middleware('role:dekanat')->prefix('dekanat')->name('dekanat.')->group(function () {
        Route::get('/surat', [DekanatSuratController::class, 'index'])->name('surat.index');
        Route::get('/arsip', [DekanatSuratController::class, 'arsip'])->name('arsip');
        Route::get('/surat/{surat}', [DekanatSuratController::class, 'show'])->name('surat.show');
        Route::post('/surat/{surat}/terbitkan', [DekanatSuratController::class, 'terbitkan'])->name('surat.terbitkan');
    });

    // ---------------- Staff Administrasi ----------------
    Route::middleware('role:staff')->prefix('staff')->name('staff.')->group(function () {
        Route::get('/arsip', [ArsipController::class, 'index'])->name('arsip.index');
        Route::get('/arsip/{pengajuan}', [ArsipController::class, 'show'])->name('arsip.show');
        Route::post('/arsip/{pengajuan}/arsipkan', [ArsipController::class, 'arsipkan'])->name('arsip.arsipkan');

        Route::get('/master', [MasterController::class, 'index'])->name('master.index');
        Route::get('/master/{tipe}/{id}/edit', [MasterController::class, 'edit'])->name('master.edit')->whereIn('tipe', ['mahasiswa', 'dosen', 'instansi'])->whereNumber('id');
        Route::put('/master/{tipe}/{id}', [MasterController::class, 'update'])->name('master.update')->whereIn('tipe', ['mahasiswa', 'dosen', 'instansi'])->whereNumber('id');
    });

    // ---------------- Koordinator KP ----------------
    Route::middleware('role:koordinator_kp')->prefix('koordinator')->name('koordinator.')->group(function () {
        // Periode KP
        Route::get('/periode', [PeriodeKpController::class, 'index'])->name('periode.index');
        Route::post('/periode', [PeriodeKpController::class, 'store'])->name('periode.store');
        Route::put('/periode/{periode}', [PeriodeKpController::class, 'update'])->name('periode.update');
        Route::patch('/periode/{periode}/status', [PeriodeKpController::class, 'updateStatus'])->name('periode.status');

        // Monitoring kuota & pengajuan
        Route::get('/kuota', [MonitoringController::class, 'kuota'])->name('kuota.index');
        Route::patch('/kuota/{kuota}/status', [MonitoringController::class, 'tutupKuota'])->name('kuota.status');
        Route::get('/pengajuan', [MonitoringController::class, 'pengajuan'])->name('pengajuan.index');
        Route::get('/pengajuan/{pengajuan}', [MonitoringController::class, 'pengajuanShow'])->name('pengajuan.show');

        // Pre-check laporan akhir
        Route::get('/precheck', [PrecheckController::class, 'index'])->name('precheck.index');
        Route::get('/precheck/{pengajuan}', [PrecheckController::class, 'show'])->name('precheck.show');
        Route::post('/precheck/{pengajuan}/lengkap', [PrecheckController::class, 'lengkap'])->name('precheck.lengkap');
        Route::post('/precheck/{pengajuan}/perbaikan', [PrecheckController::class, 'perbaikan'])->name('precheck.perbaikan');

        // Verifikasi nilai
        Route::get('/verifikasi', [VerifikasiController::class, 'index'])->name('verifikasi.index');
        Route::get('/verifikasi/{pengajuan}', [VerifikasiController::class, 'show'])->name('verifikasi.show');
        Route::post('/verifikasi/{pengajuan}/sahkan', [VerifikasiController::class, 'sahkan'])->name('verifikasi.sahkan');
        Route::post('/verifikasi/{pengajuan}/perbaikan', [VerifikasiController::class, 'perbaikan'])->name('verifikasi.perbaikan');
    });
});
