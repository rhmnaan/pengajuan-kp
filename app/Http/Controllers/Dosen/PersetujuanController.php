<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\PengajuanKp;
use App\Models\Persetujuan;
use App\Support\Notifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PersetujuanController extends Controller
{
    private function dosen(Request $request): Dosen
    {
        return $request->user()->dosen()->firstOrFail();
    }

    public function index(Request $request): View
    {
        $dosen = $this->dosen($request);

        $menunggu = PengajuanKp::whereHas('mahasiswa', fn($q) => $q->where('dosen_wali_id', $dosen->id))
            ->whereIn('status', ['diajukan', 'revisi'])
            ->with('mahasiswa.user', 'kuota.instansi', 'kuota.dosen.user')
            ->latest()
            ->get();

        $riwayat = PengajuanKp::whereHas('mahasiswa', fn($q) => $q->where('dosen_wali_id', $dosen->id))
            ->whereNotIn('status', ['draft', 'diajukan', 'revisi'])
            ->with('mahasiswa.user', 'kuota.instansi', 'kuota.dosen.user')
            ->latest()
            ->get();

        return view('dosen.persetujuan-index', compact('menunggu', 'riwayat'));
    }

    public function show(Request $request, PengajuanKp $pengajuan): View
    {
        $dosen = $this->dosen($request);
        abort_unless((int) $pengajuan->mahasiswa->dosen_wali_id === (int) $dosen->id, 403);

        $pengajuan->load('mahasiswa.user', 'kuota.instansi', 'kuota.dosen.user', 'berkas', 'suratPengantar.instansi');

        return view('dosen.persetujuan-show', compact('pengajuan'));
    }

    public function setujui(Request $request, PengajuanKp $pengajuan): RedirectResponse
    {
        $dosen = $this->dosen($request);
        abort_unless((int) $pengajuan->mahasiswa->dosen_wali_id === (int) $dosen->id, 403);
        abort_unless(in_array($pengajuan->status, ['diajukan', 'revisi'], true), 422);

        $data = $request->validate(['catatan' => ['nullable', 'string', 'max:1000']]);

        DB::transaction(function () use ($pengajuan, $dosen, $data) {
            $pengajuan->update(['status' => 'disetujui_wali']);
            $pengajuan->persetujuan()->create([
                'user_id' => $dosen->user_id,
                'peran' => 'dosen_wali',
                'keputusan' => 'disetujui',
                'catatan' => $data['catatan'] ?? null,
                'diputuskan_at' => now(),
            ]);

            if ($pengajuan->jenis === 'eksternal') {
                $pengajuan->suratPengantar()->latest('id')->first()?->update([
                    'status' => 'ttd_dosen_wali',
                    'ttd_dosen_wali_at' => now(),
                ]);
            }

            $this->notifikasi($pengajuan->mahasiswa->user_id, 'Pengajuan disetujui dosen wali', 'Pengajuan KP Anda telah disetujui dan diteruskan.');

            $nama = $pengajuan->mahasiswa->user->name;
            if ($pengajuan->jenis === 'eksternal') {
                $surat = $pengajuan->suratPengantar()->latest('id')->first();
                Notifikasi::keRole('koordinator_prodi', 'Surat pengantar menunggu TTD',
                    "Surat KP {$nama} sudah di-TTE dosen wali.", $surat ? route('korprodi.surat.show', $surat) : null);
            } else {
                Notifikasi::kirim($pengajuan->kuota->dosen?->user_id, 'Konfirmasi mahasiswa KP internal',
                    "{$nama} memilih topik \"{$pengajuan->kuota->judul}\" dan sudah disetujui dosen wali.",
                    route('dosen.konfirmasi.show', $pengajuan));
            }
        });

        return redirect()->route('dosen.persetujuan.index')->with('success', 'Pengajuan disetujui.');
    }

    public function tolak(Request $request, PengajuanKp $pengajuan): RedirectResponse
    {
        $dosen = $this->dosen($request);
        abort_unless((int) $pengajuan->mahasiswa->dosen_wali_id === (int) $dosen->id, 403);
        abort_unless(in_array($pengajuan->status, ['diajukan', 'revisi'], true), 422);

        $data = $request->validate([
            'jenis_tolak' => ['required', 'in:isian,tempat'],
            'catatan' => ['required', 'string', 'max:1000'],
        ], [
            'jenis_tolak.required' => 'Pilih jenis penolakan.',
            'catatan.required' => 'Tulis catatan untuk mahasiswa.',
        ]);
        $gantiTempat = $data['jenis_tolak'] === 'tempat';

        DB::transaction(function () use ($pengajuan, $dosen, $data, $gantiTempat) {
            $pengajuan->update(['status' => 'revisi']);
            $pengajuan->persetujuan()->create([
                'user_id' => $dosen->user_id,
                'peran' => 'dosen_wali',
                'keputusan' => 'ditolak',
                'jenis_tolak' => $data['jenis_tolak'],
                'kuota_id' => $pengajuan->kuota_id,
                'catatan' => $data['catatan'],
                'diputuskan_at' => now(),
            ]);

            Notifikasi::kirim($pengajuan->mahasiswa->user_id,
                $gantiTempat ? 'Tempat KP tidak sesuai, pilih tempat lain' : 'Pengajuan perlu revisi',
                $data['catatan'], route('mahasiswa.pengajuan.show', $pengajuan));
        });

        return redirect()->route('dosen.persetujuan.index')->with('success', $gantiTempat
            ? 'Pengajuan dikembalikan. Mahasiswa wajib memilih tempat KP lain.'
            : 'Pengajuan dikembalikan untuk revisi.');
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
