<?php

namespace App\Http\Controllers;

use App\Models\KuotaKp;
use App\Models\PengajuanKp;
use App\Models\PeriodeKp;
use App\Models\SuratPengantar;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Dashboard umum: ringkasan pekerjaan yang menunggu sesuai role + notifikasi terbaru.
 * Mahasiswa diarahkan ke beranda mahasiswa yang sudah berisi progres pengajuan.
 */
class DashboardController extends Controller
{
    /** Status pengajuan yang dianggap masih berjalan (belum ditolak/selesai). */
    private const STATUS_PROSES = [
        'diajukan', 'revisi', 'disetujui_wali', 'ttd_korprodi', 'surat_terbit',
        'dikirim_instansi', 'diterima', 'berjalan',
        'penyusunan_laporan', 'dinilai', 'terverifikasi',
    ];

    private const STATUS_KP_AKTIF = ['diterima', 'berjalan', 'penyusunan_laporan', 'dinilai'];

    private const STATUS_BIMBINGAN = ['diterima', 'berjalan', 'penyusunan_laporan', 'dinilai', 'terverifikasi', 'selesai'];

    public function __invoke(Request $request): RedirectResponse|View
    {
        $user = $request->user();

        if ($user->role === 'mahasiswa') {
            return redirect()->route('mahasiswa.dashboard');
        }

        if ($user->role === 'dosen') {
            return view('dosen.dashboard', $this->dataDosen($user));
        }

        // Setiap kartu: [judul, angka, keterangan, nama route (null = halaman belum ada)]
        $kartu = match ($user->role) {
            'instansi' => $this->kartuInstansi($user),
            'koordinator_prodi' => $this->kartuKorprodi(),
            'koordinator_kp' => $this->kartuKoordinator(),
            'dekanat' => $this->kartuDekanat(),
            'staff' => $this->kartuStaff(),
            default => [],
        };

        $notifikasi = $user->notifications()->latest()->limit(5)->get();
        $belumDibaca = $user->unreadNotifications()->count();
        $periode = PeriodeKp::berjalan();

        return view('dashboard', compact('kartu', 'notifikasi', 'belumDibaca', 'periode'));
    }

    /** Dashboard khusus dosen: ringkasan peran, tugas yang menunggu, kuota, dan bimbingan. */
    private function dataDosen(User $user): array
    {
        $dosen = $user->dosen()->firstOrFail();

        $wali = PengajuanKp::whereHas('mahasiswa', fn ($q) => $q->where('dosen_wali_id', $dosen->id))
            ->whereIn('status', ['diajukan', 'revisi']);

        $internal = PengajuanKp::where('jenis', 'internal')
            ->where('status', 'disetujui_wali')
            ->whereHas('kuota', fn ($q) => $q->where('dosen_id', $dosen->id));

        $bimbinganQuery = PengajuanKp::whereIn('status', self::STATUS_BIMBINGAN)
            ->where(fn ($q) => $q->where('dosen_pembimbing_id', $dosen->id)
                ->orWhere('pembimbing_lapangan_id', $user->id)
                ->orWhere(fn ($w) => $w->whereNull('dosen_pembimbing_id')
                    ->whereHas('mahasiswa', fn ($m) => $m->where('dosen_wali_id', $dosen->id))));

        $persetujuan = (clone $wali)->count();
        $konfirmasi = (clone $internal)->count();
        $bimbingan = (clone $bimbinganQuery)->count();
        $kuota = KuotaKp::where('dosen_id', $dosen->id)->latest()->get();

        $prioritas = match (true) {
            $persetujuan > 0 => ['Persetujuan mahasiswa wali', $persetujuan,
                'Ada pengajuan atau hasil revisi dari mahasiswa binaan yang perlu Anda putuskan.', 'dosen.persetujuan.index'],
            $konfirmasi > 0 => ['Konfirmasi KP internal', $konfirmasi,
                'Mahasiswa sudah disetujui wali dan menunggu keputusan Anda sebagai pembuka topik.', 'dosen.konfirmasi.index'],
            $bimbingan > 0 => ['Mahasiswa bimbingan aktif', $bimbingan,
                'Pantau logbook, beri umpan balik, dan isi nilai sesuai tahap KP.', 'dosen.bimbingan.index'],
            default => ['Semua tugas sudah tertangani', 0,
                'Belum ada pengajuan atau bimbingan yang menunggu tindakan Anda.', 'dosen.kuota.index'],
        };

        return [
            'dosen' => $dosen,
            'persetujuan' => $persetujuan,
            'konfirmasi' => $konfirmasi,
            'bimbingan' => $bimbingan,
            'waliCount' => $dosen->mahasiswaWali()->count(),
            'kuota' => $kuota,
            'persetujuanList' => (clone $wali)->with('mahasiswa.user', 'kuota')->latest()->limit(4)->get(),
            'konfirmasiList' => (clone $internal)->with('mahasiswa.user', 'kuota')->oldest()->limit(4)->get(),
            'bimbinganList' => (clone $bimbinganQuery)->with('mahasiswa.user', 'kuota')->latest()->limit(5)->get(),
            'prioritas' => $prioritas,
            'notifikasi' => $user->notifications()->latest()->limit(5)->get(),
            'belumDibaca' => $user->unreadNotifications()->count(),
            'periode' => PeriodeKp::berjalan(),
        ];
    }

    private function kartuInstansi(User $user): array
    {
        $instansi = $user->instansi()->firstOrFail();

        $masuk = SuratPengantar::where('instansi_id', $instansi->id)
            ->whereIn('status', ['terbit', 'dikirim'])
            ->where('balasan', 'menunggu')
            ->count();

        $mahasiswa = PengajuanKp::whereIn('status', self::STATUS_KP_AKTIF)
            ->whereHas('kuota', fn ($q) => $q->where('instansi_id', $instansi->id))
            ->count();

        $kuota = KuotaKp::where('instansi_id', $instansi->id)->where('status', 'dipublikasikan')->get();

        return [
            ['Pengajuan menunggu balasan', $masuk, 'Surat pengantar yang belum Anda tanggapi', 'instansi.pengajuan.index'],
            ['Mahasiswa KP aktif', $mahasiswa, 'Perlu tugas, umpan balik, dan nilai', 'instansi.mahasiswa.index'],
            ['Posisi KP dibuka', $kuota->count(), 'Sisa '.$kuota->sum(fn ($k) => $k->sisa()).' kursi', 'instansi.kuota.index'],
        ];
    }

    private function kartuKorprodi(): array
    {
        return [
            ['Surat menunggu TTD', SuratPengantar::where('status', 'ttd_dosen_wali')->count(), 'Sudah di-TTE dosen wali', 'korprodi.surat.index'],
            ['Draft surat', SuratPengantar::where('status', 'draft')->count(), 'Masih menunggu dosen wali', 'korprodi.surat.index'],
            ['Sudah ditandatangani', SuratPengantar::whereIn('status', ['ttd_korprodi', 'terbit', 'dikirim'])->count(), 'Total riwayat surat', 'korprodi.riwayat'],
        ];
    }

    private function kartuKoordinator(): array
    {
        $precheck = PengajuanKp::whereIn('status', ['berjalan', 'penyusunan_laporan'])
            ->whereNull('precheck_status')
            ->whereHas('berkas', fn ($q) => $q->whereIn('jenis', ['laporan_akhir', 'laporan_revisi']))
            ->count();

        return [
            ['Laporan menunggu pre-check', $precheck, 'Laporan akhir yang baru diunggah', 'koordinator.precheck.index'],
            ['Nilai menunggu verifikasi', DB::table('nilai_akhir')->where('status_verifikasi', 'menunggu')->count(), 'Sudah direkap, perlu disahkan', 'koordinator.verifikasi.index'],
            ['Pengajuan berjalan', PengajuanKp::whereIn('status', self::STATUS_PROSES)->count(), 'Semua jenis KP', 'koordinator.pengajuan.index'],
            ['Kuota tersedia', KuotaKp::tersedia()->count(), 'Kuota dipublikasikan dan masih ada sisa', 'koordinator.kuota.index'],
        ];
    }

    private function kartuDekanat(): array
    {
        return [
            ['Surat siap terbit', SuratPengantar::where('status', 'ttd_korprodi')->count(), 'Sudah di-TTE Koordinator Prodi, perlu nomor & TTE Dekan', 'dekanat.surat.index'],
            ['Surat terbit', SuratPengantar::whereIn('status', ['terbit', 'dikirim'])->count(), 'Total arsip surat', 'dekanat.arsip'],
        ];
    }

    private function kartuStaff(): array
    {
        return [
            ['Berkas siap diarsip', PengajuanKp::where('status', 'terverifikasi')->count(), 'Nilai sudah disahkan Koordinator KP', 'staff.arsip.index'],
            ['KP selesai', PengajuanKp::where('status', 'selesai')->count(), 'Sudah diarsip dan terkirim ke SIAKAD', 'staff.arsip.index'],
            ['Data master', \App\Models\Mahasiswa::count(), 'Mahasiswa terdaftar (simulasi SIAKAD)', 'staff.master.index'],
        ];
    }
}
