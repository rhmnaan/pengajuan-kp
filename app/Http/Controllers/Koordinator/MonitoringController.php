<?php

namespace App\Http\Controllers\Koordinator;

use App\Http\Controllers\Controller;
use App\Models\KuotaKp;
use App\Models\PengajuanKp;
use App\Models\PeriodeKp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MonitoringController extends Controller
{
    /** Monitoring seluruh kuota instansi dan dosen. */
    public function kuota(Request $request): View
    {
        $jenis = $this->filter($request, 'jenis', ['eksternal', 'internal']);
        $status = $this->filter($request, 'status', ['draft', 'dipublikasikan', 'ditutup']);
        $periodeId = (int) $request->query('periode_id') ?: null;
        $cari = trim((string) $request->query('q'));

        $query = KuotaKp::with(['periode', 'instansi', 'dosen.user'])
            ->when($jenis, fn ($q) => $q->where('jenis', $jenis))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($periodeId, fn ($q) => $q->where('periode_id', $periodeId))
            ->when($cari !== '', fn ($q) => $q->where(function ($w) use ($cari) {
                $w->where('judul', 'like', "%{$cari}%")
                    ->orWhere('skill_dibutuhkan', 'like', "%{$cari}%")
                    ->orWhereHas('instansi', fn ($i) => $i->where('nama', 'like', "%{$cari}%"))
                    ->orWhereHas('dosen.user', fn ($u) => $u->where('name', 'like', "%{$cari}%"));
            }));

        $kuota = (clone $query)->orderByDesc('id')->get();
        $semua = KuotaKp::select('jenis', 'jumlah_kuota', 'kuota_terisi', 'status')->get();
        $periodes = PeriodeKp::orderByDesc('tanggal_buka')->get();

        return view('koordinator.kuota.index', compact(
            'kuota', 'periodes', 'jenis', 'status', 'periodeId', 'cari', 'semua'
        ));
    }

    /** Menutup kuota yang bermasalah. */
    public function tutupKuota(KuotaKp $kuota): RedirectResponse
    {
        if ($kuota->status !== 'ditutup') {
            $kuota->update(['status' => 'ditutup']);
        }

        return back()->with('success', 'Kuota "' . $kuota->judul . '" ditutup.');
    }

    /** Monitoring seluruh pengajuan + filter status/jenis/periode. */
    public function pengajuan(Request $request): View
    {
        $status = $this->filter($request, 'status', array_keys(PengajuanKp::STATUS_LABEL));
        $jenis = $this->filter($request, 'jenis', ['eksternal', 'internal']);
        $periodeId = (int) $request->query('periode_id') ?: null;
        $cari = trim((string) $request->query('q'));

        $pengajuan = PengajuanKp::with([
            'mahasiswa.user', 'kuota.periode', 'kuota.instansi', 'kuota.dosen.user',
        ])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($jenis, fn ($q) => $q->where('jenis', $jenis))
            ->when($periodeId, fn ($q) => $q->whereHas('kuota', fn ($k) => $k->where('periode_id', $periodeId)))
            ->when($cari !== '', fn ($q) => $q->where(function ($w) use ($cari) {
                $w->where('judul_usulan', 'like', "%{$cari}%")
                    ->orWhereHas('mahasiswa', fn ($m) => $m->where('nim', 'like', "%{$cari}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$cari}%")));
            }))
            ->latest()
            ->get();

        $counts = PengajuanKp::select('status')->get()->countBy('status');
        $periodes = PeriodeKp::orderByDesc('tanggal_buka')->get();

        return view('koordinator.pengajuan.index', compact(
            'pengajuan', 'counts', 'periodes', 'status', 'jenis', 'periodeId', 'cari'
        ));
    }

    /** Detail satu pengajuan: progress, data, berkas, riwayat, dan nilai. */
    public function pengajuanShow(PengajuanKp $pengajuan): View
    {
        $pengajuan->load([
            'mahasiswa.user', 'kuota.periode', 'kuota.instansi', 'kuota.dosen.user',
            'berkas', 'persetujuan.user', 'suratPengantar.instansi',
            'dosenPembimbing.user', 'pembimbingLapangan',
        ]);

        $nilaiAkhir = DB::table('nilai_akhir')->where('pengajuan_id', $pengajuan->id)->first();

        return view('koordinator.pengajuan.show', compact('pengajuan', 'nilaiAkhir'));
    }

    private function filter(Request $request, string $key, array $allowed): ?string
    {
        $value = $request->query($key);

        return is_string($value) && in_array($value, $allowed, true) ? $value : null;
    }
}
