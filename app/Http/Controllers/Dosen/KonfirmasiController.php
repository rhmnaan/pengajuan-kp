<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\KuotaKp;
use App\Models\PengajuanKp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Konfirmasi mahasiswa KP internal oleh dosen pembuka kuota.
 * Pengajuan masuk ke sini setelah disetujui dosen wali (status "disetujui_wali").
 */
class KonfirmasiController extends Controller
{
    private function dosen(Request $request): Dosen
    {
        return $request->user()->dosen()->firstOrFail();
    }

    /** Pengajuan internal yang memilih kuota milik dosen ini. */
    private function query(Dosen $dosen)
    {
        return PengajuanKp::where('jenis', 'internal')
            ->whereHas('kuota', fn ($q) => $q->where('dosen_id', $dosen->id));
    }

    public function index(Request $request): View
    {
        $dosen = $this->dosen($request);

        $menunggu = $this->query($dosen)
            ->where('status', 'disetujui_wali')
            ->with('mahasiswa.user', 'mahasiswa.dosenWali.user', 'kuota')
            ->oldest()
            ->get();

        // Riwayat: pengajuan yang sudah diputuskan dosen ini sebagai pembuka kuota
        $riwayat = $this->query($dosen)
            ->whereHas('persetujuan', fn ($q) => $q->where('peran', 'dosen_internal')->where('user_id', $dosen->user_id))
            ->with(['mahasiswa.user', 'kuota', 'persetujuan' => fn ($q) => $q->where('peran', 'dosen_internal')->latest('diputuskan_at')])
            ->latest('updated_at')
            ->get();

        $kuotaSaya = KuotaKp::where('dosen_id', $dosen->id)->where('jenis', 'internal')->get();

        return view('dosen.konfirmasi.index', compact('menunggu', 'riwayat', 'kuotaSaya'));
    }

    public function show(Request $request, PengajuanKp $pengajuan): View
    {
        $dosen = $this->dosen($request);
        $this->authorizePengajuan($dosen, $pengajuan);

        $pengajuan->load('mahasiswa.user', 'mahasiswa.dosenWali.user', 'kuota', 'berkas', 'persetujuan.user');

        return view('dosen.konfirmasi.show', compact('pengajuan'));
    }

    public function terima(Request $request, PengajuanKp $pengajuan): RedirectResponse
    {
        $dosen = $this->dosen($request);
        $this->authorizePengajuan($dosen, $pengajuan);
        abort_unless($pengajuan->status === 'disetujui_wali', 422);

        $data = $request->validate(['catatan' => ['nullable', 'string', 'max:1000']]);

        $berhasil = DB::transaction(function () use ($pengajuan, $dosen, $data) {
            // Kunci baris kuota supaya kuota terakhir tidak diperebutkan
            $kuota = KuotaKp::whereKey($pengajuan->kuota_id)->lockForUpdate()->first();
            if ($kuota->sisa() < 1) {
                return false;
            }
            $kuota->increment('kuota_terisi');

            $mahasiswa = $pengajuan->mahasiswa;
            $pengajuan->update([
                'status' => 'diterima',
                // Aturan pembimbing KP internal: dosen pembimbing = dosen wali,
                // pembimbing lapangan = dosen pembuka kuota (bisa orang yang sama).
                'dosen_pembimbing_id' => $mahasiswa->dosen_wali_id,
                'pembimbing_lapangan_id' => $dosen->user_id,
            ]);

            $pengajuan->persetujuan()->create([
                'user_id' => $dosen->user_id,
                'peran' => 'dosen_internal',
                'keputusan' => 'disetujui',
                'catatan' => $data['catatan'] ?? null,
                'diputuskan_at' => now(),
            ]);

            $this->notifikasi($mahasiswa->user_id, 'Diterima KP internal', "Anda diterima pada topik \"{$kuota->judul}\".");
            $waliUserId = $mahasiswa->dosenWali?->user_id;
            if ($waliUserId && $waliUserId !== $dosen->user_id) {
                $this->notifikasi($waliUserId, 'Mahasiswa wali diterima KP internal', "{$mahasiswa->user->name} diterima pada topik \"{$kuota->judul}\".");
            }

            return true;
        });

        if (! $berhasil) {
            return back()->with('error', 'Kuota topik ini sudah penuh. Tambah jumlah kuota di menu KP Internal atau tolak pengajuan.');
        }

        return redirect()->route('dosen.konfirmasi.index')->with('success', 'Mahasiswa diterima. Anda tercatat sebagai pembimbing lapangan.');
    }

    public function tolak(Request $request, PengajuanKp $pengajuan): RedirectResponse
    {
        $dosen = $this->dosen($request);
        $this->authorizePengajuan($dosen, $pengajuan);
        abort_unless($pengajuan->status === 'disetujui_wali', 422);

        $data = $request->validate(['catatan' => ['required', 'string', 'max:1000']], [
            'catatan.required' => 'Tulis alasan penolakan.',
        ]);

        DB::transaction(function () use ($pengajuan, $dosen, $data) {
            // Keputusan akhir: pengajuan selesai sebagai "ditolak". Mahasiswa mendaftar lagi (pengajuan baru)
            // ke tempat lain; dosen ini tidak bisa dipilih lagi oleh mahasiswa tersebut.
            $pengajuan->update(['status' => 'ditolak_dosen']);
            $pengajuan->persetujuan()->create([
                'user_id' => $dosen->user_id,
                'peran' => 'dosen_internal',
                'keputusan' => 'ditolak',
                'catatan' => $data['catatan'],
                'diputuskan_at' => now(),
            ]);

            $this->notifikasi($pengajuan->mahasiswa->user_id, 'Pengajuan KP internal ditolak',
                "Alasan: {$data['catatan']}. Anda bisa mendaftar lagi ke tempat lain.");
        });

        return redirect()->route('dosen.konfirmasi.index')->with('success', 'Pengajuan ditolak. Mahasiswa dapat mendaftar ke tempat lain.');
    }

    private function authorizePengajuan(Dosen $dosen, PengajuanKp $pengajuan): void
    {
        abort_unless(
            $pengajuan->jenis === 'internal' && (int) $pengajuan->kuota->dosen_id === (int) $dosen->id,
            403
        );
    }

    private function notifikasi(int $userId, string $judul, string $pesan): void
    {
        DB::table('notifications')->insert([
            'id' => Str::uuid()->toString(),
            'type' => 'App\\Notifications\\StatusPengajuan',
            'notifiable_type' => 'App\\Models\\User',
            'notifiable_id' => $userId,
            'data' => json_encode(['judul' => $judul, 'pesan' => $pesan]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
