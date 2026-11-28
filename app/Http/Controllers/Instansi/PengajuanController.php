<?php

namespace App\Http\Controllers\Instansi;

use App\Http\Controllers\Controller;
use App\Models\Instansi;
use App\Models\SuratPengantar;
use App\Support\AlurKp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PengajuanController extends Controller
{
    private function instansi(Request $request): Instansi
    {
        return $request->user()->instansi()->firstOrFail();
    }

    public function index(Request $request): View
    {
        $instansi = $this->instansi($request);
        $balasan = in_array($request->query('balasan'), ['menunggu', 'diterima', 'ditolak'], true) ? $request->query('balasan') : null;
        $status = in_array($request->query('status'), ['draft', 'ttd_dosen_wali', 'ttd_korprodi', 'terbit', 'dikirim'], true) ? $request->query('status') : null;
        $cari = trim((string) $request->query('q'));

        $semua = SuratPengantar::where('instansi_id', $instansi->id)->get();

        $surat = SuratPengantar::where('instansi_id', $instansi->id)
            ->with(['pengajuan.mahasiswa.user', 'pengajuan.kuota', 'pengajuan.berkas'])
            ->when($balasan, fn($q) => $q->where('balasan', $balasan))
            ->when($status, fn($q) => $q->where('status', $status))
            ->when($cari !== '', fn($q) => $q->where(function ($w) use ($cari) {
                $w->where('nomor_surat', 'like', "%{$cari}%")
                    ->orWhereHas('pengajuan.mahasiswa.user', fn($u) => $u->where('name', 'like', "%{$cari}%"))
                    ->orWhereHas('pengajuan', fn($p) => $p->where('judul_usulan', 'like', "%{$cari}%"));
            }))
            ->orderByDesc('id')
            ->get();

        return view('instansi.pengajuan.index', [
            'instansi' => $instansi,
            'surat' => $surat,
            'semua' => $semua,
            'balasan' => $balasan,
            'status' => $status,
            'cari' => $cari,
        ]);
    }

    public function show(Request $request, SuratPengantar $surat): View
    {
        $instansi = $this->instansi($request);
        abort_unless((int) $surat->instansi_id === (int) $instansi->id, 403);

        $surat->load([
            'pengajuan.mahasiswa.user',
            'pengajuan.mahasiswa.dosenWali.user',
            'pengajuan.kuota',
            'pengajuan.berkas',
            'pengajuan.persetujuan.user',
        ]);

        return view('instansi.pengajuan.show', ['instansi' => $instansi, 'surat' => $surat]);
    }

    public function terima(Request $request, SuratPengantar $surat): RedirectResponse
    {
        $this->authorizeSurat($request, $surat);
        $data = $request->validate(['catatan' => ['nullable', 'string', 'max:1000']]);

        if ($error = AlurKp::terimaEksternal($surat, null, $data['catatan'] ?? null)) {
            return back()->with('error', $error);
        }

        return back()->with('success', 'Pengajuan ditandai diterima. Anda tercatat sebagai pembimbing lapangan.');
    }

    public function tolak(Request $request, SuratPengantar $surat): RedirectResponse
    {
        $this->authorizeSurat($request, $surat);
        $data = $request->validate(['catatan' => ['required', 'string', 'max:1000']], [
            'catatan.required' => 'Tulis alasan penolakan.',
        ]);

        if ($error = AlurKp::tolakEksternal($surat, null, $data['catatan'])) {
            return back()->with('error', $error);
        }

        return back()->with('success', 'Pengajuan ditandai ditolak.');
    }

    private function authorizeSurat(Request $request, SuratPengantar $surat): void
    {
        $instansi = $this->instansi($request);
        abort_unless((int) $surat->instansi_id === (int) $instansi->id, 403);
    }
}
