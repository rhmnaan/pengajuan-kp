<?php

namespace App\Http\Controllers\Dekanat;

use App\Http\Controllers\Controller;
use App\Models\SuratPengantar;
use App\Support\SuratPdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Dekanat: memberi nomor surat, membubuhkan TTE Dekan, dan menerbitkan surat pengantar resmi.
 * Surat masuk ke sini setelah di-TTE Koordinator Prodi (status "ttd_korprodi").
 */
class SuratController extends Controller
{
    private const ARSIP = ['terbit', 'dikirim'];

    /** Format nomor surat, {n} diganti nomor urut. */
    private const FORMAT_NOMOR = '{n}/UN46.3/KP/{tahun}';

    public function index(): View
    {
        $menunggu = SuratPengantar::where('status', 'ttd_korprodi')
            ->with(['pengajuan.mahasiswa.user', 'instansi'])
            ->oldest('ttd_korprodi_at')
            ->get();

        $terbit = SuratPengantar::whereIn('status', self::ARSIP);

        return view('dekanat.surat.index', [
            'menunggu' => $menunggu,
            'totalTerbit' => (clone $terbit)->count(),
            'terbitBulanIni' => (clone $terbit)->where('terbit_at', '>=', now()->startOfMonth())->count(),
        ]);
    }

    public function show(SuratPengantar $surat): View
    {
        abort_unless(in_array($surat->status, ['ttd_korprodi', ...self::ARSIP], true), 404);

        $surat->load([
            'pengajuan.mahasiswa.user',
            'pengajuan.mahasiswa.dosenWali.user',
            'pengajuan.kuota',
            'pengajuan.berkas',
            'pengajuan.persetujuan.user',
            'instansi',
        ]);

        return view('dekanat.surat.show', [
            'surat' => $surat,
            'usulanNomor' => $surat->nomor_surat ?: $this->usulanNomor(),
        ]);
    }

    public function terbitkan(Request $request, SuratPengantar $surat): RedirectResponse
    {
        if ($surat->status !== 'ttd_korprodi') {
            return back()->with('error', 'Surat ini belum di-TTE Koordinator Prodi atau sudah diterbitkan.');
        }

        $data = $request->validate([
            'nomor_surat' => ['required', 'string', 'max:100', Rule::unique('surat_pengantar', 'nomor_surat')->ignore($surat->id)],
            'tte' => ['accepted'],
        ], [
            'nomor_surat.required' => 'Isi nomor surat.',
            'nomor_surat.unique' => 'Nomor surat ini sudah dipakai surat lain.',
            'tte.accepted' => 'Centang persetujuan TTE Dekan.',
        ]);

        DB::transaction(function () use ($surat, $data, $request) {
            $surat->update([
                'nomor_surat' => $data['nomor_surat'],
                'status' => 'terbit',
                'terbit_at' => now(),
            ]);

            $pengajuan = $surat->pengajuan;
            if ($pengajuan->status === 'ttd_korprodi') {
                $pengajuan->update(['status' => 'surat_terbit']);
            }

            $pengajuan->persetujuan()->create([
                'user_id' => $request->user()->id,
                'peran' => 'dekanat',
                'keputusan' => 'disetujui',
                'catatan' => 'Nomor surat '.$data['nomor_surat'],
                'diputuskan_at' => now(),
            ]);

            $this->notifikasi(
                $pengajuan->mahasiswa->user_id,
                'Surat pengantar terbit',
                "Surat nomor {$data['nomor_surat']} untuk {$surat->instansi->nama} sudah terbit. Unduh lalu kirim ke instansi."
            );
        });

        // PDF resmi (dengan nomor dan tiga TTE) disimpan sebagai file_resmi
        SuratPdf::simpanResmi($surat->fresh());

        return redirect()->route('dekanat.surat.index')
            ->with('success', "Surat {$data['nomor_surat']} berhasil diterbitkan dan PDF resmi dibuat.");
    }

    public function arsip(Request $request): View
    {
        $cari = trim((string) $request->query('q'));
        $status = in_array($request->query('status'), self::ARSIP, true) ? $request->query('status') : null;

        $surat = SuratPengantar::whereIn('status', self::ARSIP)
            ->with(['pengajuan.mahasiswa.user', 'instansi'])
            ->when($cari !== '', fn ($q) => $q->where(function ($w) use ($cari) {
                $w->where('nomor_surat', 'like', "%{$cari}%")
                    ->orWhereHas('pengajuan.mahasiswa.user', fn ($u) => $u->where('name', 'like', "%{$cari}%"))
                    ->orWhereHas('pengajuan.mahasiswa', fn ($m) => $m->where('nim', 'like', "%{$cari}%"))
                    ->orWhereHas('instansi', fn ($i) => $i->where('nama', 'like', "%{$cari}%"));
            }))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest('terbit_at')
            ->get();

        return view('dekanat.surat.arsip', compact('surat', 'cari', 'status'));
    }

    /** Nomor urut berikutnya pada tahun berjalan, mis. "124/UN46.3/KP/2026". */
    private function usulanNomor(): string
    {
        $tahun = now()->year;
        $terakhir = SuratPengantar::where('nomor_surat', 'like', "%/{$tahun}")
            ->pluck('nomor_surat')
            ->map(fn ($n) => (int) Str::before($n, '/'))
            ->max() ?? 0;

        return str_replace(['{n}', '{tahun}'], [$terakhir + 1, $tahun], self::FORMAT_NOMOR);
    }

    private function notifikasi(int $userId, string $judul, string $pesan): void
    {
        DB::table('notifications')->insert([
            'id' => Str::uuid()->toString(),
            'type' => 'App\\Notifications\\StatusSurat',
            'notifiable_type' => 'App\\Models\\User',
            'notifiable_id' => $userId,
            'data' => json_encode(['judul' => $judul, 'pesan' => $pesan]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
