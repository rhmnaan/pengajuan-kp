<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\PengajuanKp;
use App\Support\Notifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Mahasiswa bimbingan dosen: monev (umpan balik logbook), tugas (khusus pembimbing
 * lapangan KP internal), dan input nilai.
 *
 * Satu dosen bisa berperan sebagai:
 * - dosen pembimbing (= dosen wali)            → monev + nilai dosen pembimbing
 * - pembimbing lapangan KP internal (pembuka kuota) → tugas + monev + nilai lapangan
 */
class BimbinganController extends Controller
{
    private const STATUS_AKTIF = ['diterima', 'berjalan', 'penyusunan_laporan', 'dinilai', 'terverifikasi', 'selesai'];

    /** Status yang masih boleh diberi tugas / umpan balik / nilai. */
    private const STATUS_BISA_DIKELOLA = ['diterima', 'berjalan', 'penyusunan_laporan', 'dinilai'];

    /** Aspek & bobot penilaian sesuai panduan KP. */
    public const ASPEK = [
        'dosen_pembimbing' => [
            ['aspek' => 'Permasalahan dan solusi', 'bobot' => 30],
            ['aspek' => 'Laporan', 'bobot' => 30],
            ['aspek' => 'Ujian KP (seminar)', 'bobot' => 40],
        ],
        'pembimbing_lapangan' => [
            ['aspek' => 'Tugas', 'bobot' => 35],
            ['aspek' => 'Team work', 'bobot' => 25],
            ['aspek' => 'Kehadiran/sikap', 'bobot' => 20],
            ['aspek' => 'Laporan', 'bobot' => 20],
        ],
    ];

    private function dosen(Request $request): Dosen
    {
        return $request->user()->dosen()->firstOrFail();
    }

    private function query(Dosen $dosen)
    {
        return PengajuanKp::whereIn('status', self::STATUS_AKTIF)
            ->where(function ($q) use ($dosen) {
                $q->where('dosen_pembimbing_id', $dosen->id)
                    ->orWhere('pembimbing_lapangan_id', $dosen->user_id)
                    ->orWhere(fn ($w) => $w->whereNull('dosen_pembimbing_id')
                        ->whereHas('mahasiswa', fn ($m) => $m->where('dosen_wali_id', $dosen->id)));
            });
    }

    /** @return array{pembimbing: bool, lapangan: bool} */
    private function peran(Dosen $dosen, PengajuanKp $pengajuan): array
    {
        $pembimbing = (int) $pengajuan->dosen_pembimbing_id === (int) $dosen->id
            || ($pengajuan->dosen_pembimbing_id === null && (int) $pengajuan->mahasiswa->dosen_wali_id === (int) $dosen->id);
        $lapangan = $pengajuan->jenis === 'internal'
            && (int) $pengajuan->pembimbing_lapangan_id === (int) $dosen->user_id;

        return ['pembimbing' => $pembimbing, 'lapangan' => $lapangan];
    }

    private function authorizePengajuan(Dosen $dosen, PengajuanKp $pengajuan): array
    {
        abort_unless(in_array($pengajuan->status, self::STATUS_AKTIF, true), 404);
        $peran = $this->peran($dosen, $pengajuan);
        abort_unless($peran['pembimbing'] || $peran['lapangan'], 403);

        return $peran;
    }

    public function index(Request $request): View
    {
        $dosen = $this->dosen($request);
        $cari = trim((string) $request->query('q'));
        $status = in_array($request->query('status'), self::STATUS_AKTIF, true) ? $request->query('status') : null;

        $semua = $this->query($dosen)->get();

        $pengajuan = $this->query($dosen)
            ->with('mahasiswa.user', 'kuota.instansi', 'kuota.dosen.user')
            ->when($cari !== '', fn ($q) => $q->where(function ($w) use ($cari) {
                $w->where('judul_usulan', 'like', "%{$cari}%")
                    ->orWhereHas('mahasiswa.user', fn ($u) => $u->where('name', 'like', "%{$cari}%"))
                    ->orWhereHas('mahasiswa', fn ($m) => $m->where('nim', 'like', "%{$cari}%"));
            }))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByDesc('id')
            ->get();

        $ids = $semua->pluck('id');
        $jumlahLogbook = DB::table('logbook')->whereIn('pengajuan_id', $ids)
            ->selectRaw('pengajuan_id, count(*) as n')->groupBy('pengajuan_id')->pluck('n', 'pengajuan_id');
        $jumlahMonevSaya = DB::table('monev')->whereIn('pengajuan_id', $ids)->where('user_id', $dosen->user_id)
            ->selectRaw('pengajuan_id, count(*) as n')->groupBy('pengajuan_id')->pluck('n', 'pengajuan_id');
        $penilaianSaya = DB::table('penilaian')->whereIn('pengajuan_id', $ids)->where('penilai_id', $dosen->user_id)
            ->get()->groupBy('pengajuan_id');

        $peran = $semua->mapWithKeys(fn ($p) => [$p->id => $this->peran($dosen, $p)]);

        return view('dosen.bimbingan.index', [
            'pengajuan' => $pengajuan,
            'semua' => $semua,
            'peran' => $peran,
            'jumlahLogbook' => $jumlahLogbook,
            'jumlahMonevSaya' => $jumlahMonevSaya,
            'penilaianSaya' => $penilaianSaya,
            'cari' => $cari,
            'status' => $status,
            'statusList' => self::STATUS_AKTIF,
        ]);
    }

    public function show(Request $request, PengajuanKp $pengajuan): View
    {
        $dosen = $this->dosen($request);
        $peran = $this->authorizePengajuan($dosen, $pengajuan);

        $pengajuan->load(['mahasiswa.user', 'mahasiswa.dosenWali.user', 'kuota.instansi', 'kuota.dosen.user', 'pembimbingLapangan', 'dosenPembimbing.user', 'berkas']);

        $tugas = DB::table('tugas_kp')->where('pengajuan_id', $pengajuan->id)->orderByDesc('id')->get();
        $logbook = DB::table('logbook')->where('pengajuan_id', $pengajuan->id)->orderBy('minggu_ke')->get();
        $monev = DB::table('monev')
            ->leftJoin('users', 'users.id', '=', 'monev.user_id')
            ->where('monev.pengajuan_id', $pengajuan->id)
            ->select('monev.*', 'users.name as nama_penilai')
            ->orderByDesc('monev.id')
            ->get();
        $monevPerLogbook = $monev->whereNotNull('logbook_id')->groupBy('logbook_id');
        $penilaian = DB::table('penilaian')->where('pengajuan_id', $pengajuan->id)->get()->keyBy('peran');
        $detail = DB::table('penilaian_detail')
            ->whereIn('penilaian_id', $penilaian->pluck('id'))
            ->orderBy('id')
            ->get()
            ->groupBy('penilaian_id');
        $nilaiAkhir = DB::table('nilai_akhir')->where('pengajuan_id', $pengajuan->id)->first();

        return view('dosen.bimbingan.show', [
            'pengajuan' => $pengajuan,
            'peran' => $peran,
            'bisaDikelola' => in_array($pengajuan->status, self::STATUS_BISA_DIKELOLA, true),
            'nilaiTerkunci' => $nilaiAkhir?->status_verifikasi === 'disahkan',
            'tugas' => $tugas,
            'logbook' => $logbook,
            'monev' => $monev,
            'monevPerLogbook' => $monevPerLogbook,
            'penilaian' => $penilaian,
            'detail' => $detail,
            'nilaiAkhir' => $nilaiAkhir,
            'aspek' => self::ASPEK,
        ]);
    }

    public function storeMonev(Request $request, PengajuanKp $pengajuan): RedirectResponse
    {
        $dosen = $this->dosen($request);
        $peran = $this->authorizePengajuan($dosen, $pengajuan);
        abort_unless(in_array($pengajuan->status, self::STATUS_BISA_DIKELOLA, true), 422);

        $boleh = array_keys(array_filter([
            'dosen_wali' => $peran['pembimbing'],
            'pembimbing_lapangan' => $peran['lapangan'],
        ]));

        $data = $request->validate([
            'peran' => ['required', 'in:' . implode(',', $boleh)],
            'logbook_id' => ['nullable', 'exists:logbook,id,pengajuan_id,' . $pengajuan->id],
            'umpan_balik' => ['required', 'string', 'max:2000'],
        ]);

        DB::table('monev')->insert([
            'pengajuan_id' => $pengajuan->id,
            'logbook_id' => $data['logbook_id'] ?? null,
            'user_id' => $dosen->user_id,
            'peran' => $data['peran'],
            'umpan_balik' => $data['umpan_balik'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $judul = $data['peran'] === 'dosen_wali' ? 'Umpan balik dosen pembimbing' : 'Umpan balik pembimbing lapangan';
        $this->notifikasi($pengajuan->mahasiswa->user_id, $judul, $data['umpan_balik']);

        return back()->with('success', 'Umpan balik berhasil disimpan.');
    }

    public function storeTugas(Request $request, PengajuanKp $pengajuan): RedirectResponse
    {
        $dosen = $this->dosen($request);
        $peran = $this->authorizePengajuan($dosen, $pengajuan);
        abort_unless($peran['lapangan'], 403, 'Tugas hanya dapat diberikan oleh pembimbing lapangan KP internal.');
        abort_unless(in_array($pengajuan->status, self::STATUS_BISA_DIKELOLA, true), 422);

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'tenggat' => ['nullable', 'date'],
        ]);

        DB::table('tugas_kp')->insert([
            'pengajuan_id' => $pengajuan->id,
            'diberikan_oleh' => $dosen->user_id,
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

    public function storeNilai(Request $request, PengajuanKp $pengajuan): RedirectResponse
    {
        $dosen = $this->dosen($request);
        $peranSaya = $this->authorizePengajuan($dosen, $pengajuan);
        abort_unless(in_array($pengajuan->status, self::STATUS_BISA_DIKELOLA, true), 422);

        $boleh = array_keys(array_filter([
            'dosen_pembimbing' => $peranSaya['pembimbing'],
            'pembimbing_lapangan' => $peranSaya['lapangan'],
        ]));
        $request->validate(['peran' => ['required', 'in:' . implode(',', $boleh)]]);
        $peran = $request->input('peran');
        $aspek = self::ASPEK[$peran];

        if (DB::table('nilai_akhir')->where('pengajuan_id', $pengajuan->id)->where('status_verifikasi', 'disahkan')->exists()) {
            return back()->with('error', 'Nilai sudah disahkan Koordinator KP dan tidak dapat diubah.');
        }

        $rules = [];
        $attr = [];
        foreach ($aspek as $i => $a) {
            $rules["nilai.$i"] = ['required', 'numeric', 'min:0', 'max:100'];
            $attr["nilai.$i"] = 'nilai ' . strtolower($a['aspek']);
        }
        $data = $request->validate($rules, [], $attr);

        $total = 0;
        foreach ($aspek as $i => $a) {
            $total += (float) $data['nilai'][$i] * $a['bobot'] / 100;
        }
        $total = round($total, 2);

        DB::transaction(function () use ($pengajuan, $dosen, $peran, $aspek, $data, $total) {
            DB::table('penilaian')->updateOrInsert(
                ['pengajuan_id' => $pengajuan->id, 'peran' => $peran],
                ['penilai_id' => $dosen->user_id, 'nilai_total' => $total, 'created_at' => now(), 'updated_at' => now()]
            );
            $penilaianId = DB::table('penilaian')
                ->where('pengajuan_id', $pengajuan->id)->where('peran', $peran)->value('id');

            DB::table('penilaian_detail')->where('penilaian_id', $penilaianId)->delete();
            foreach ($aspek as $i => $a) {
                DB::table('penilaian_detail')->insert([
                    'penilaian_id' => $penilaianId,
                    'aspek' => $a['aspek'],
                    'bobot' => $a['bobot'],
                    'nilai' => (float) $data['nilai'][$i],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $this->rekapNilai($pengajuan);
        });

        $label = $peran === 'dosen_pembimbing' ? 'Nilai dosen pembimbing' : 'Nilai pembimbing lapangan';

        return back()->with('success', "{$label} berhasil disimpan (total {$total}).");
    }

    /**
     * Rekap otomatis: jika nilai pembimbing lapangan dan dosen pembimbing sudah masuk,
     * nilai akhir = rata-rata keduanya dan status pengajuan menjadi "dinilai".
     */
    private function rekapNilai(PengajuanKp $pengajuan): void
    {
        $penilaian = DB::table('penilaian')->where('pengajuan_id', $pengajuan->id)->get();
        if ($penilaian->pluck('peran')->unique()->count() < 2) {
            return;
        }

        $rata = round((float) $penilaian->avg('nilai_total'), 2);
        $huruf = $rata >= 80 ? 'A' : ($rata >= 75 ? 'AB' : ($rata >= 70 ? 'B' : 'BC'));

        DB::table('nilai_akhir')->updateOrInsert(
            ['pengajuan_id' => $pengajuan->id],
            [
                'nilai_angka' => $rata,
                'nilai_huruf' => $huruf,
                'status_verifikasi' => 'menunggu',
                'diverifikasi_oleh' => null,
                'diverifikasi_at' => null,
                'verifikasi_catatan' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        if (in_array($pengajuan->status, ['diterima', 'berjalan', 'penyusunan_laporan'], true)) {
            $pengajuan->update(['status' => 'dinilai']);
        }

        Notifikasi::keRole('koordinator_kp', 'Nilai KP menunggu verifikasi',
            "Nilai {$pengajuan->mahasiswa->user->name} sudah direkap ({$rata}, {$huruf}).", route('koordinator.verifikasi.show', $pengajuan));
    }

    private function notifikasi(int $userId, string $judul, string $pesan): void
    {
        DB::table('notifications')->insert([
            'id' => Str::uuid()->toString(),
            'type' => 'App\\Notifications\\AktivitasBimbingan',
            'notifiable_type' => 'App\\Models\\User',
            'notifiable_id' => $userId,
            'data' => json_encode(['judul' => $judul, 'pesan' => $pesan]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
