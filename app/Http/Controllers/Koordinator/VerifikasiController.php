<?php

namespace App\Http\Controllers\Koordinator;

use App\Http\Controllers\Controller;
use App\Models\PengajuanKp;
use App\Support\Notifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VerifikasiController extends Controller
{
    /** Daftar nilai yang sudah direkap dan menunggu pengesahan. */
    public function index(Request $request): View
    {
        $filter = $request->query('filter', 'semua');
        if (! in_array($filter, ['semua', 'menunggu', 'perlu_perbaikan', 'disahkan'], true)) {
            $filter = 'semua';
        }

        $query = DB::table('nilai_akhir as n')
            ->join('pengajuan_kp as p', 'p.id', '=', 'n.pengajuan_id')
            ->join('mahasiswa as m', 'm.id', '=', 'p.mahasiswa_id')
            ->join('users as u', 'u.id', '=', 'm.user_id')
            ->select(
                'n.*',
                'u.name as nama_mahasiswa',
                'm.nim',
                'p.judul_usulan',
                'p.jenis as jenis',
                'p.status as status_pengajuan'
            )
            ->when($filter !== 'semua', fn ($q) => $q->where('n.status_verifikasi', $filter));

        $nilai = (clone $query)->orderByDesc('n.id')->get();
        $semua = DB::table('nilai_akhir')->select('status_verifikasi')->get();

        return view('koordinator.verifikasi.index', [
            'nilai' => $nilai,
            'filter' => $filter,
            'menunggu' => $semua->where('status_verifikasi', 'menunggu')->count(),
            'perluPerbaikan' => $semua->where('status_verifikasi', 'perlu_perbaikan')->count(),
            'disahkan' => $semua->where('status_verifikasi', 'disahkan')->count(),
        ]);
    }

    /** Rincian nilai per penilai + bobot aspek sebelum disahkan. */
    public function show(PengajuanKp $pengajuan): View
    {
        $nilaiAkhir = $this->nilai($pengajuan)->firstOrFail();
        $pengajuan->load([
            'mahasiswa.user', 'kuota.instansi', 'kuota.dosen.user', 'berkas',
        ]);

        $penilaian = DB::table('penilaian as p')
            ->join('users as u', 'u.id', '=', 'p.penilai_id')
            ->where('p.pengajuan_id', $pengajuan->id)
            ->select('p.*', 'u.name as penilai')
            ->orderBy('p.peran')
            ->get();

        $detail = DB::table('penilaian_detail')
            ->whereIn('penilaian_id', $penilaian->pluck('id'))
            ->orderBy('aspek')
            ->get()
            ->groupBy('penilaian_id');

        return view('koordinator.verifikasi.show', compact(
            'pengajuan', 'nilaiAkhir', 'penilaian', 'detail'
        ));
    }

    /** Sahkan nilai: status nilai_akhir dan status pengajuan ikut berubah. */
    public function sahkan(PengajuanKp $pengajuan): RedirectResponse
    {
        $nilai = $this->nilai($pengajuan)->firstOrFail();
        if ($nilai->status_verifikasi === 'disahkan') {
            return back()->with('error', 'Nilai ini sudah disahkan.');
        }

        DB::transaction(function () use ($pengajuan) {
            DB::table('nilai_akhir')->where('pengajuan_id', $pengajuan->id)->update([
                'status_verifikasi' => 'disahkan',
                'verifikasi_catatan' => null,
                'diverifikasi_oleh' => auth()->id(),
                'diverifikasi_at' => now(),
                'updated_at' => now(),
            ]);

            if (! in_array($pengajuan->status, ['terverifikasi', 'selesai'], true)) {
                $pengajuan->update(['status' => 'terverifikasi']);
            }
        });

        Notifikasi::kirim($pengajuan->mahasiswa->user_id, 'Nilai KP disahkan', 'Nilai KP Anda sudah disahkan Koordinator KP.', route('mahasiswa.nilai'));
        Notifikasi::keRole('staff', 'Berkas KP siap diarsip',
            "Nilai {$pengajuan->mahasiswa->user->name} sudah disahkan. Periksa kelengkapan dan arsipkan.", route('staff.arsip.show', $pengajuan));

        return redirect()->route('koordinator.verifikasi.index')
            ->with('success', 'Nilai berhasil disahkan.');
    }

    public function perbaikan(Request $request, PengajuanKp $pengajuan): RedirectResponse
    {
        $this->nilai($pengajuan)->firstOrFail();

        $data = $request->validate([
            'catatan' => ['required', 'string', 'max:1000'],
        ], [
            'catatan.required' => 'Tuliskan berkas nilai yang harus diperbaiki.',
        ]);

        DB::table('nilai_akhir')->where('pengajuan_id', $pengajuan->id)->update([
            'status_verifikasi' => 'perlu_perbaikan',
            'verifikasi_catatan' => $data['catatan'],
            'diverifikasi_oleh' => auth()->id(),
            'diverifikasi_at' => now(),
            'updated_at' => now(),
        ]);

        Notifikasi::kirim(DB::table('penilaian')->where('pengajuan_id', $pengajuan->id)->pluck('penilai_id'),
            'Berkas nilai perlu perbaikan', "Nilai KP {$pengajuan->mahasiswa->user->name}: {$data['catatan']}");

        return redirect()->route('koordinator.verifikasi.index')
            ->with('success', 'Catatan perbaikan berkas nilai tersimpan.');
    }

    private function nilai(PengajuanKp $pengajuan)
    {
        return DB::table('nilai_akhir')->where('pengajuan_id', $pengajuan->id);
    }
}
