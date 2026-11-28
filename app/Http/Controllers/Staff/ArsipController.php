<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\PengajuanKp;
use App\Support\Notifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Staff administrasi: cek kelengkapan berkas pengajuan yang nilainya sudah disahkan,
 * lalu arsipkan (status "selesai") dan kirim nilai ke SIAKAD (simulasi: dicatat waktunya).
 */
class ArsipController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->query('tab') === 'arsip' ? 'arsip' : 'siap';
        $cari = trim((string) $request->query('q'));

        $pengajuan = PengajuanKp::where('status', $tab === 'arsip' ? 'selesai' : 'terverifikasi')
            ->with('mahasiswa.user', 'kuota.instansi', 'kuota.dosen.user', 'berkas', 'suratPengantar')
            ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('judul_usulan', 'like', "%{$cari}%")
                ->orWhereHas('mahasiswa', fn ($m) => $m->where('nim', 'like', "%{$cari}%"))
                ->orWhereHas('mahasiswa.user', fn ($u) => $u->where('name', 'like', "%{$cari}%"))))
            ->latest('updated_at')
            ->get();

        $nilai = DB::table('nilai_akhir')->whereIn('pengajuan_id', $pengajuan->pluck('id'))->get()->keyBy('pengajuan_id');
        $kelengkapan = $pengajuan->mapWithKeys(fn ($p) => [$p->id => $this->kelengkapan($p)]);

        return view('staff.arsip.index', [
            'pengajuan' => $pengajuan,
            'nilai' => $nilai,
            'kelengkapan' => $kelengkapan,
            'tab' => $tab,
            'cari' => $cari,
            'jumlahSiap' => PengajuanKp::where('status', 'terverifikasi')->count(),
            'jumlahArsip' => PengajuanKp::where('status', 'selesai')->count(),
        ]);
    }

    public function show(PengajuanKp $pengajuan): View
    {
        abort_unless(in_array($pengajuan->status, ['terverifikasi', 'selesai'], true), 404);

        $pengajuan->load('mahasiswa.user', 'mahasiswa.dosenWali.user', 'kuota.instansi', 'kuota.dosen.user',
            'berkas', 'suratPengantar.instansi', 'dosenPembimbing.user', 'pembimbingLapangan');

        return view('staff.arsip.show', [
            'pengajuan' => $pengajuan,
            'nilai' => DB::table('nilai_akhir')->where('pengajuan_id', $pengajuan->id)->first(),
            'kelengkapan' => $this->kelengkapan($pengajuan),
            'logbook' => $pengajuan->logbook()->count(),
        ]);
    }

    public function arsipkan(Request $request, PengajuanKp $pengajuan): RedirectResponse
    {
        if ($pengajuan->status !== 'terverifikasi') {
            return back()->with('error', 'Hanya pengajuan dengan nilai yang sudah disahkan yang bisa diarsipkan.');
        }

        $kurang = collect($this->kelengkapan($pengajuan))->where('wajib', true)->where('ada', false);
        if ($kurang->isNotEmpty()) {
            return back()->with('error', 'Berkas belum lengkap: '.$kurang->pluck('label')->join(', ').'.');
        }

        DB::transaction(function () use ($pengajuan) {
            $pengajuan->update(['status' => 'selesai']);
            // Simulasi pengiriman nilai ke SIAKAD: dicatat waktu kirimnya
            DB::table('nilai_akhir')->where('pengajuan_id', $pengajuan->id)
                ->update(['dikirim_siakad_at' => now(), 'updated_at' => now()]);
        });

        Notifikasi::kirim($pengajuan->mahasiswa->user_id, 'KP selesai',
            'Berkas KP Anda sudah diarsip dan nilai terkirim ke SIAKAD.', route('mahasiswa.nilai'));

        return redirect()->route('staff.arsip.index')
            ->with('success', "Berkas {$pengajuan->mahasiswa->user->name} diarsipkan. Nilai terkirim ke SIAKAD.");
    }

    /**
     * Daftar periksa berkas. `wajib` = harus ada sebelum diarsip.
     *
     * @return list<array{label: string, ada: bool, wajib: bool, ket: string}>
     */
    private function kelengkapan(PengajuanKp $p): array
    {
        $p->loadMissing('kuota', 'berkas', 'suratPengantar');
        $berkas = $p->berkas;
        $penilaian = DB::table('penilaian')->where('pengajuan_id', $p->id)->pluck('peran');
        $nilai = DB::table('nilai_akhir')->where('pengajuan_id', $p->id)->value('status_verifikasi');

        $daftar = [];
        if ($p->kuota->wajib_proposal) {
            $daftar[] = ['label' => 'Proposal KP', 'ada' => $berkas->contains('jenis', 'proposal'), 'wajib' => true, 'ket' => 'Diminta pembuka kuota'];
        }
        if ($p->jenis === 'eksternal') {
            $surat = $p->suratPengantar->sortByDesc('id')->first();
            $daftar[] = ['label' => 'Surat balasan instansi (diterima)', 'ada' => $surat?->balasan === 'diterima', 'wajib' => true,
                'ket' => $surat?->file_balasan ? 'Berkas balasan terunggah' : 'Ditandai diterima di sistem'];
        }
        $daftar[] = ['label' => 'Laporan akhir', 'ada' => $berkas->whereIn('jenis', ['laporan_akhir', 'laporan_revisi'])->isNotEmpty(), 'wajib' => true, 'ket' => 'PDF dari mahasiswa'];
        $daftar[] = ['label' => 'Pre-check laporan lengkap', 'ada' => $p->precheck_status === 'lengkap', 'wajib' => false, 'ket' => 'Oleh Koordinator KP'];
        $daftar[] = ['label' => 'Nilai pembimbing lapangan', 'ada' => $penilaian->contains('pembimbing_lapangan'), 'wajib' => true, 'ket' => 'Form nilai lapangan'];
        $daftar[] = ['label' => 'Nilai dosen pembimbing', 'ada' => $penilaian->contains('dosen_pembimbing'), 'wajib' => true, 'ket' => 'Form nilai seminar'];
        $daftar[] = ['label' => 'Nilai disahkan Koordinator KP', 'ada' => $nilai === 'disahkan', 'wajib' => true, 'ket' => 'Verifikasi nilai'];

        return $daftar;
    }
}
