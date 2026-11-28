<?php

namespace App\Http\Controllers\Instansi;

use App\Http\Controllers\Controller;
use App\Models\Instansi;
use App\Models\PengajuanKp;
use App\Support\Notifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MahasiswaController extends Controller
{
    private const STATUS_AKTIF = ['diterima', 'berjalan', 'penyusunan_laporan', 'dinilai', 'terverifikasi', 'selesai'];

    private const ASPEK = [
        ['aspek' => 'Tugas', 'bobot' => 35],
        ['aspek' => 'Team work', 'bobot' => 25],
        ['aspek' => 'Kehadiran/sikap', 'bobot' => 20],
        ['aspek' => 'Laporan', 'bobot' => 20],
    ];

    private function instansi(Request $request): Instansi
    {
        return $request->user()->instansi()->firstOrFail();
    }

    public function index(Request $request): View
    {
        $instansi = $this->instansi($request);
        $cari = trim((string) $request->query('q'));
        $status = in_array($request->query('status'), self::STATUS_AKTIF, true) ? $request->query('status') : null;

        $semua = $this->queryPengajuan($instansi)->get();

        $pengajuan = $this->queryPengajuan($instansi)
            ->with('mahasiswa.user', 'kuota')
            ->when($cari !== '', fn($q) => $q->where(function ($w) use ($cari) {
                $w->where('judul_usulan', 'like', "%{$cari}%")
                    ->orWhereHas('mahasiswa.user', fn($u) => $u->where('name', 'like', "%{$cari}%"));
            }))
            ->when($status, fn($q) => $q->where('status', $status))
            ->orderByDesc('id')
            ->get();

        return view('instansi.mahasiswa.index', [
            'instansi' => $instansi,
            'pengajuan' => $pengajuan,
            'semua' => $semua,
            'status' => $status,
            'cari' => $cari,
            'statusList' => self::STATUS_AKTIF,
        ]);
    }

    public function show(Request $request, PengajuanKp $pengajuan): View
    {
        $instansi = $this->instansi($request);
        $this->authorizePengajuan($instansi, $pengajuan);

        $pengajuan->load(['mahasiswa.user', 'mahasiswa.dosenWali.user', 'kuota', 'berkas', 'suratPengantar']);

        $tugas = DB::table('tugas_kp')->where('pengajuan_id', $pengajuan->id)->orderByDesc('id')->get();
        $logbook = DB::table('logbook')->where('pengajuan_id', $pengajuan->id)->orderBy('minggu_ke')->get();
        $monev = DB::table('monev')->where('pengajuan_id', $pengajuan->id)->orderByDesc('id')->get();
        $penilaian = DB::table('penilaian')->where('pengajuan_id', $pengajuan->id)->get();
        $detail = DB::table('penilaian_detail')
            ->whereIn('penilaian_id', $penilaian->pluck('id'))
            ->get()
            ->groupBy('penilaian_id');
        $nilaiSaya = $penilaian->firstWhere('penilai_id', $request->user()->id);

        return view('instansi.mahasiswa.show', [
            'instansi' => $instansi,
            'pengajuan' => $pengajuan,
            'tugas' => $tugas,
            'logbook' => $logbook,
            'monev' => $monev,
            'penilaian' => $penilaian,
            'detail' => $detail,
            'nilaiSaya' => $nilaiSaya,
            'aspek' => self::ASPEK,
        ]);
    }

    public function storeTugas(Request $request, PengajuanKp $pengajuan): RedirectResponse
    {
        $instansi = $this->instansi($request);
        $this->authorizePengajuan($instansi, $pengajuan);

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'tenggat' => ['nullable', 'date'],
        ]);

        DB::table('tugas_kp')->insert([
            'pengajuan_id' => $pengajuan->id,
            'diberikan_oleh' => $request->user()->id,
            'judul' => $data['judul'],
            'deskripsi' => $data['deskripsi'] ?? null,
            'tenggat' => $data['tenggat'] ?? null,
            'status' => 'diberikan',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->notifikasi($pengajuan->mahasiswa->user_id, 'Tugas KP baru', $data['judul']);

        return back()->with('success', 'Tugas berhasil diberikan.');
    }

    public function storeMonev(Request $request, PengajuanKp $pengajuan): RedirectResponse
    {
        $instansi = $this->instansi($request);
        $this->authorizePengajuan($instansi, $pengajuan);

        $data = $request->validate([
            'logbook_id' => ['nullable', 'exists:logbook,id,pengajuan_id,' . $pengajuan->id],
            'umpan_balik' => ['required', 'string', 'max:2000'],
        ]);

        DB::table('monev')->insert([
            'pengajuan_id' => $pengajuan->id,
            'logbook_id' => $data['logbook_id'] ?? null,
            'user_id' => $request->user()->id,
            'peran' => 'pembimbing_lapangan',
            'umpan_balik' => $data['umpan_balik'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->notifikasi($pengajuan->mahasiswa->user_id, 'Umpan balik pembimbing lapangan', $data['umpan_balik']);

        return back()->with('success', 'Umpan balik berhasil disimpan.');
    }

    public function storeNilai(Request $request, PengajuanKp $pengajuan): RedirectResponse
    {
        $instansi = $this->instansi($request);
        $this->authorizePengajuan($instansi, $pengajuan);

        $rules = [];
        foreach (self::ASPEK as $index => $aspek) {
            $rules['nilai.' . $index] = ['required', 'numeric', 'min:0', 'max:100'];
        }
        $data = $request->validate($rules);

        if (DB::table('nilai_akhir')->where('pengajuan_id', $pengajuan->id)->where('status_verifikasi', 'disahkan')->exists()) {
            return back()->with('error', 'Nilai sudah disahkan Koordinator KP dan tidak dapat diubah.');
        }

        $total = 0;
        foreach (self::ASPEK as $index => $aspek) {
            $total += (float) $data['nilai'][$index] * $aspek['bobot'] / 100;
        }
        $total = round($total, 2);

        DB::transaction(function () use ($pengajuan, $request, $data, $total) {
            DB::table('penilaian')->updateOrInsert(
                ['pengajuan_id' => $pengajuan->id, 'peran' => 'pembimbing_lapangan'],
                [
                    'penilai_id' => $request->user()->id,
                    'nilai_total' => $total,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
            $penilaianId = DB::table('penilaian')
                ->where('pengajuan_id', $pengajuan->id)
                ->where('peran', 'pembimbing_lapangan')
                ->value('id');

            DB::table('penilaian_detail')->where('penilaian_id', $penilaianId)->delete();
            foreach (self::ASPEK as $index => $aspek) {
                DB::table('penilaian_detail')->insert([
                    'penilaian_id' => $penilaianId,
                    'aspek' => $aspek['aspek'],
                    'bobot' => $aspek['bobot'],
                    'nilai' => (float) $data['nilai'][$index],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Nilai akhir direkap hanya jika nilai lapangan dan nilai dosen pembimbing sudah masuk
            if (DB::table('penilaian')->where('pengajuan_id', $pengajuan->id)->distinct()->count('peran') < 2) {
                return;
            }

            $rata = round((float) DB::table('penilaian')->where('pengajuan_id', $pengajuan->id)->avg('nilai_total'), 2);
            $huruf = $rata >= 80 ? 'A' : ($rata >= 75 ? 'AB' : ($rata >= 70 ? 'B' : 'BC'));
            $akhir = DB::table('nilai_akhir')->where('pengajuan_id', $pengajuan->id)->first();

            if ($akhir && $akhir->status_verifikasi === 'disahkan') {
                return;
            }
            if ($akhir) {
                DB::table('nilai_akhir')->where('id', $akhir->id)->update([
                    'nilai_angka' => $rata,
                    'nilai_huruf' => $huruf,
                    'status_verifikasi' => 'menunggu',
                    'diverifikasi_oleh' => null,
                    'diverifikasi_at' => null,
                    'verifikasi_catatan' => null,
                    'updated_at' => now(),
                ]);
            } else {
                DB::table('nilai_akhir')->insert([
                    'pengajuan_id' => $pengajuan->id,
                    'nilai_angka' => $rata,
                    'nilai_huruf' => $huruf,
                    'status_verifikasi' => 'menunggu',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            if (in_array($pengajuan->status, ['berjalan', 'penyusunan_laporan', 'dinilai'], true)) {
                $pengajuan->update(['status' => 'dinilai']);
            }

            Notifikasi::keRole('koordinator_kp', 'Nilai KP menunggu verifikasi',
                "Nilai {$pengajuan->mahasiswa->user->name} sudah direkap ({$rata}, {$huruf}).", route('koordinator.verifikasi.show', $pengajuan));
        });

        return back()->with('success', 'Nilai lapangan berhasil disimpan.');
    }

    private function queryPengajuan(Instansi $instansi)
    {
        return PengajuanKp::whereHas('kuota', fn($q) => $q->where('instansi_id', $instansi->id))
            ->whereIn('status', self::STATUS_AKTIF);
    }

    private function authorizePengajuan(Instansi $instansi, PengajuanKp $pengajuan): void
    {
        abort_unless((int) $pengajuan->kuota->instansi_id === (int) $instansi->id, 403);
    }

    private function notifikasi(int $userId, string $judul, string $pesan): void
    {
        DB::table('notifications')->insert([
            'id' => Str::uuid()->toString(),
            'type' => 'App\\Notifications\\AktivitasInstansi',
            'notifiable_type' => 'App\\Models\\User',
            'notifiable_id' => $userId,
            'data' => json_encode(['judul' => $judul, 'pesan' => $pesan]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
