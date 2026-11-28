<?php

namespace App\Http\Controllers\KoordinatorProdi;

use App\Http\Controllers\Controller;
use App\Models\SuratPengantar;
use App\Support\Notifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SuratController extends Controller
{
    private const RIWAYAT = ['ttd_korprodi', 'terbit', 'dikirim'];

    public function index(): View
    {
        $relations = ['pengajuan.mahasiswa.user', 'pengajuan.kuota.instansi', 'pengajuan.berkas'];

        $menunggu = SuratPengantar::where('status', 'ttd_dosen_wali')
            ->with($relations)
            ->latest()
            ->get();
        $draft = SuratPengantar::where('status', 'draft')
            ->with($relations)
            ->latest()
            ->get();
        $riwayat = SuratPengantar::whereIn('status', self::RIWAYAT)->count();

        return view('korprodi.surat.index', compact('menunggu', 'draft', 'riwayat'));
    }

    public function riwayat(Request $request): View
    {
        $cari = trim((string) $request->query('q'));
        $status = in_array($request->query('status'), self::RIWAYAT, true) ? $request->query('status') : null;

        $surat = SuratPengantar::whereIn('status', self::RIWAYAT)
            ->with(['pengajuan.mahasiswa.user', 'pengajuan.kuota.instansi'])
            ->when($cari !== '', fn($q) => $q->where(function ($w) use ($cari) {
                $w->where('nomor_surat', 'like', "%{$cari}%")
                    ->orWhereHas('pengajuan.mahasiswa.user', fn($u) => $u->where('name', 'like', "%{$cari}%"))
                    ->orWhereHas('pengajuan.kuota.instansi', fn($i) => $i->where('nama', 'like', "%{$cari}%"));
            }))
            ->when($status, fn($q) => $q->where('status', $status))
            ->latest()
            ->get();

        return view('korprodi.surat.riwayat', ['surat' => $surat, 'cari' => $cari, 'status' => $status]);
    }

    public function show(SuratPengantar $surat): View
    {
        $surat->load([
            'pengajuan.mahasiswa.user',
            'pengajuan.mahasiswa.dosenWali.user',
            'pengajuan.kuota.instansi',
            'pengajuan.berkas',
            'pengajuan.persetujuan.user',
            'instansi',
        ]);

        return view('korprodi.surat.show', ['surat' => $surat]);
    }

    public function setujui(Request $request, SuratPengantar $surat): RedirectResponse
    {
        abort_unless($surat->status === 'ttd_dosen_wali', 422, 'Surat belum ditandatangani dosen wali.');

        DB::transaction(function () use ($surat, $request) {
            $surat->update([
                'status' => 'ttd_korprodi',
                'ttd_korprodi_at' => now(),
            ]);

            $pengajuan = $surat->pengajuan;
            if (in_array($pengajuan->status, ['disetujui_wali', 'ttd_dosen_wali', 'ttd_korprodi'], true)) {
                $pengajuan->update(['status' => 'ttd_korprodi']);
            }

            $pengajuan->persetujuan()->create([
                'user_id' => $request->user()->id,
                'peran' => 'koordinator_prodi',
                'keputusan' => 'disetujui',
                'catatan' => null,
                'diputuskan_at' => now(),
            ]);

            $this->notifikasi($pengajuan->mahasiswa->user_id, 'Surat ditandatangani Koordinator Prodi', 'Surat pengantar Anda diteruskan ke Dekanat untuk penerbitan.');
            Notifikasi::keRole('dekanat', 'Surat siap terbit',
                "Surat KP {$pengajuan->mahasiswa->user->name} menunggu nomor dan TTE Dekan.", route('dekanat.surat.show', $surat));
        });

        return redirect()->route('korprodi.surat.index')->with('success', 'Surat berhasil ditandatangani dan diteruskan ke Dekanat.');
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
