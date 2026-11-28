<?php

namespace App\Http\Controllers\Koordinator;

use App\Http\Controllers\Controller;
use App\Models\PengajuanKp;
use App\Support\Notifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PrecheckController extends Controller
{
    /** Daftar laporan akhir yang masuk, lengkap dengan hasil pre-check-nya. */
    public function index(Request $request): View
    {
        $filter = $request->query('filter', 'semua');
        if (! in_array($filter, ['semua', 'menunggu', 'lengkap', 'perlu_perbaikan'], true)) {
            $filter = 'semua';
        }

        $query = PengajuanKp::whereHas('berkas', fn ($q) => $q
            ->whereIn('jenis', ['laporan_akhir', 'laporan_revisi']))
            ->with(['mahasiswa.user', 'kuota.instansi', 'kuota.dosen.user', 'berkas'])
            ->when($filter === 'menunggu', fn ($q) => $q->whereNull('precheck_status'))
            ->when($filter === 'lengkap', fn ($q) => $q->where('precheck_status', 'lengkap'))
            ->when($filter === 'perlu_perbaikan', fn ($q) => $q->where('precheck_status', 'perlu_perbaikan'));

        $laporan = (clone $query)->latest()->get();
        $semua = PengajuanKp::whereHas('berkas', fn ($q) => $q
            ->whereIn('jenis', ['laporan_akhir', 'laporan_revisi']))
            ->select('precheck_status')->get();

        return view('koordinator.precheck.index', [
            'laporan' => $laporan,
            'filter' => $filter,
            'menunggu' => $semua->whereNull('precheck_status')->count(),
            'lengkap' => $semua->where('precheck_status', 'lengkap')->count(),
            'perluPerbaikan' => $semua->where('precheck_status', 'perlu_perbaikan')->count(),
        ]);
    }

    /** Tinjau laporan akhir sebelum mahasiswa melanjutkan ke seminar. */
    public function show(PengajuanKp $pengajuan): View
    {
        $pengajuan->load(['mahasiswa.user', 'kuota.instansi', 'kuota.dosen.user', 'berkas']);
        $laporan = $pengajuan->berkas
            ->whereIn('jenis', ['laporan_akhir', 'laporan_revisi'])
            ->sortByDesc('id');

        return view('koordinator.precheck.show', compact('pengajuan', 'laporan'));
    }

    public function lengkap(PengajuanKp $pengajuan): RedirectResponse
    {
        if ($redirect = $this->tolakJikaTidakBoleh($pengajuan)) {
            return $redirect;
        }

        $pengajuan->update(['precheck_status' => 'lengkap', 'precheck_catatan' => null]);
        Notifikasi::kirim($pengajuan->mahasiswa->user_id, 'Laporan akhir lengkap',
            'Laporan Anda lolos pre-check. Silakan lanjut presentasi/seminar KP.', route('mahasiswa.laporan'));

        return redirect()->route('koordinator.precheck.index')
            ->with('success', 'Laporan dinyatakan lengkap. Mahasiswa dapat melanjutkan ke seminar.');
    }

    public function perbaikan(Request $request, PengajuanKp $pengajuan): RedirectResponse
    {
        if ($redirect = $this->tolakJikaTidakBoleh($pengajuan)) {
            return $redirect;
        }

        $data = $request->validate([
            'catatan' => ['required', 'string', 'max:1000'],
        ], [
            'catatan.required' => 'Tuliskan bagian laporan yang harus diperbaiki.',
        ]);

        $pengajuan->update([
            'precheck_status' => 'perlu_perbaikan',
            'precheck_catatan' => $data['catatan'],
        ]);
        Notifikasi::kirim($pengajuan->mahasiswa->user_id, 'Laporan akhir perlu perbaikan', $data['catatan'], route('mahasiswa.laporan'));

        return redirect()->route('koordinator.precheck.index')
            ->with('success', 'Catatan perbaikan laporan terkirim ke mahasiswa.');
    }

    private function tolakJikaTidakBoleh(PengajuanKp $pengajuan): ?RedirectResponse
    {
        if (! in_array($pengajuan->status, ['berjalan', 'penyusunan_laporan'], true)) {
            return back()->with('error', 'Pengajuan ini tidak sedang dalam tahap pre-check laporan.');
        }
        if (! $pengajuan->berkas()->whereIn('jenis', ['laporan_akhir', 'laporan_revisi'])->exists()) {
            return back()->with('error', 'Mahasiswa belum mengunggah laporan akhir.');
        }
        if ($pengajuan->precheck_status === 'lengkap') {
            return back()->with('error', 'Laporan ini sudah dinyatakan lengkap.');
        }

        return null;
    }
}
