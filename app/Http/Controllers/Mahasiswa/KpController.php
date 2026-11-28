<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Mahasiswa;
use App\Models\PengajuanKp;
use App\Models\TugasKp;
use App\Support\AlurKp;
use App\Support\Notifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Halaman mahasiswa setelah pengajuan: surat pengantar, tugas, logbook, laporan akhir, nilai. */
class KpController extends Controller
{
    private function mahasiswa(Request $request): Mahasiswa
    {
        return $request->user()->mahasiswa()->with('dosenWali.user')->firstOrFail();
    }

    private function milikSendiri(Request $request, PengajuanKp $pengajuan): Mahasiswa
    {
        $mhs = $this->mahasiswa($request);
        abort_unless((int) $pengajuan->mahasiswa_id === (int) $mhs->id, 403);

        return $mhs;
    }

    /** Pengajuan yang sudah diterima (KP berjalan / selesai), paling baru. */
    private function pengajuanKp(Mahasiswa $mhs): ?PengajuanKp
    {
        $p = $mhs->pengajuan()->whereIn('status', AlurKp::SETELAH_DITERIMA)->latest()->first();
        $p?->sinkronStatusWaktu();

        return $p;
    }

    // ===================== Surat pengantar =====================

    public function surat(Request $request, PengajuanKp $pengajuan): View
    {
        $this->milikSendiri($request, $pengajuan);
        abort_unless($pengajuan->jenis === 'eksternal', 404);

        $pengajuan->load('suratPengantar.instansi', 'kuota.instansi');
        $surat = $pengajuan->suratPengantar->sortByDesc('id')->first();
        $riwayat = $pengajuan->suratPengantar->sortByDesc('id')->skip(1);

        return view('mahasiswa.surat', compact('pengajuan', 'surat', 'riwayat'));
    }

    public function tandaiDikirim(Request $request, PengajuanKp $pengajuan): RedirectResponse
    {
        $this->milikSendiri($request, $pengajuan);
        $surat = $pengajuan->suratPengantar()->latest('id')->firstOrFail();

        if ($pengajuan->status !== 'surat_terbit' || $surat->status !== 'terbit') {
            return back()->with('error', 'Surat belum terbit atau sudah ditandai dikirim.');
        }

        DB::transaction(function () use ($pengajuan, $surat) {
            $surat->update(['status' => 'dikirim']);
            $pengajuan->update(['status' => 'dikirim_instansi']);

            Notifikasi::kirim($surat->instansi?->user_id, 'Surat pengantar KP masuk',
                "{$pengajuan->mahasiswa->user->name} mengirim surat pengantar nomor {$surat->nomor_surat}.",
                route('instansi.pengajuan.show', $surat));
        });

        return back()->with('success', 'Surat ditandai sudah dikirim. Unggah surat balasan setelah instansi menjawab.');
    }

    public function unggahBalasan(Request $request, PengajuanKp $pengajuan): RedirectResponse
    {
        $this->milikSendiri($request, $pengajuan);
        $surat = $pengajuan->suratPengantar()->latest('id')->firstOrFail();

        $data = $request->validate([
            'hasil' => ['required', Rule::in(['diterima', 'ditolak'])],
            'file_balasan' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'catatan' => [Rule::requiredIf($request->input('hasil') === 'ditolak'), 'nullable', 'string', 'max:1000'],
        ], [
            'file_balasan.required' => 'Unggah surat balasan dari instansi.',
            'catatan.required' => 'Tulis alasan penolakan dari instansi.',
        ]);

        if (! in_array($pengajuan->status, ['surat_terbit', 'dikirim_instansi'], true)) {
            return back()->with('error', 'Pengajuan ini tidak sedang menunggu balasan instansi.');
        }

        $path = $request->file('file_balasan')->store("surat/{$pengajuan->id}", 'public');

        $error = $data['hasil'] === 'diterima'
            ? AlurKp::terimaEksternal($surat, $path, $data['catatan'] ?? null)
            : AlurKp::tolakEksternal($surat, $path, $data['catatan']);

        if ($error) {
            Storage::disk('public')->delete($path);

            return back()->with('error', $error);
        }

        return $data['hasil'] === 'diterima'
            ? redirect()->route('mahasiswa.pengajuan.show', $pengajuan)->with('success', 'Selamat, Anda diterima! Pembimbing sudah ditetapkan.')
            : redirect()->route('mahasiswa.pengajuan.show', $pengajuan)->with('success', 'Surat penolakan tersimpan. Silakan pilih instansi lain.');
    }

    // ===================== Tugas =====================

    public function tugas(Request $request): View
    {
        $pengajuan = $this->pengajuanKp($this->mahasiswa($request));
        $tugas = $pengajuan
            ? $pengajuan->tugas()->with('pemberi')->orderByRaw("case status when 'diberikan' then 0 when 'dikerjakan' then 1 else 2 end")->orderBy('tenggat')->get()
            : collect();

        return view('mahasiswa.tugas', compact('pengajuan', 'tugas'));
    }

    public function ubahStatusTugas(Request $request, TugasKp $tugas): RedirectResponse
    {
        $this->milikSendiri($request, $tugas->pengajuan);
        if (! in_array($tugas->pengajuan->status, PengajuanKp::STATUS_PELAKSANAAN, true)) {
            return back()->with('error', 'Masa KP sudah selesai, status tugas tidak dapat diubah.');
        }

        $data = $request->validate(['status' => ['required', Rule::in(array_keys(TugasKp::STATUS_LABEL))]]);
        $tugas->update($data);

        if ($data['status'] === 'selesai') {
            Notifikasi::kirim($tugas->diberikan_oleh, 'Tugas KP diselesaikan',
                "{$request->user()->name} menandai tugas \"{$tugas->judul}\" selesai.");
        }

        return back()->with('success', 'Status tugas diperbarui.');
    }

    // ===================== Logbook =====================

    public function logbook(Request $request): View
    {
        $pengajuan = $this->pengajuanKp($this->mahasiswa($request));
        $logbook = $pengajuan
            ? $pengajuan->logbook()->with('monev.user')->orderByDesc('minggu_ke')->get()
            : collect();
        // Umpan balik umum (tidak terkait entri tertentu)
        $monevUmum = $pengajuan
            ? $pengajuan->monev()->whereNull('logbook_id')->with('user')->latest()->get()
            : collect();
        $mingguBerikut = ($logbook->max('minggu_ke') ?? 0) + 1;

        return view('mahasiswa.logbook', compact('pengajuan', 'logbook', 'monevUmum', 'mingguBerikut'));
    }

    public function simpanLogbook(Request $request): RedirectResponse
    {
        $pengajuan = $this->pengajuanKp($this->mahasiswa($request));
        if (! $pengajuan || ! in_array($pengajuan->status, PengajuanKp::STATUS_PELAKSANAAN, true)) {
            return back()->with('error', 'Logbook hanya bisa diisi selama masa KP.');
        }

        $data = $request->validate([
            'minggu_ke' => ['required', 'integer', 'min:1', 'max:52',
                Rule::unique('logbook', 'minggu_ke')->where('pengajuan_id', $pengajuan->id)],
            'tanggal' => ['required', 'date'],
            'kegiatan' => ['required', 'string', 'max:3000'],
            'kendala' => ['nullable', 'string', 'max:2000'],
            'dokumentasi' => ['nullable', 'image', 'max:2048'],
        ], [
            'minggu_ke.unique' => 'Logbook minggu ini sudah diisi.',
            'dokumentasi.image' => 'Dokumentasi harus berupa gambar (JPG/PNG).',
        ]);

        if ($request->hasFile('dokumentasi')) {
            $data['dokumentasi'] = $request->file('dokumentasi')->store("logbook/{$pengajuan->id}", 'public');
        }

        $pengajuan->logbook()->create($data);

        Notifikasi::kirim([$pengajuan->dosenPembimbing?->user_id, $pengajuan->pembimbing_lapangan_id],
            'Logbook baru', "{$request->user()->name} mengisi logbook minggu ke-{$data['minggu_ke']}.");

        return back()->with('success', "Logbook minggu ke-{$data['minggu_ke']} tersimpan.");
    }

    // ===================== Laporan akhir =====================

    public function laporan(Request $request): View
    {
        $pengajuan = $this->pengajuanKp($this->mahasiswa($request));
        $laporan = $pengajuan
            ? $pengajuan->berkas()->whereIn('jenis', ['laporan_akhir', 'laporan_revisi'])->orderByDesc('id')->get()
            : collect();

        return view('mahasiswa.laporan', compact('pengajuan', 'laporan'));
    }

    public function unggahLaporan(Request $request): RedirectResponse
    {
        $pengajuan = $this->pengajuanKp($this->mahasiswa($request));
        if (! $pengajuan || ! in_array($pengajuan->status, ['berjalan', 'penyusunan_laporan'], true)) {
            return back()->with('error', 'Laporan akhir hanya bisa diunggah saat KP berjalan atau masa penyusunan laporan.');
        }
        if ($pengajuan->precheck_status === 'lengkap') {
            return back()->with('error', 'Laporan sudah dinyatakan lengkap oleh Koordinator KP.');
        }

        $request->validate(['laporan' => ['required', 'file', 'mimes:pdf', 'max:10240']], [
            'laporan.required' => 'Pilih file laporan (PDF).',
            'laporan.mimes' => 'Laporan harus berformat PDF.',
            'laporan.max' => 'Ukuran laporan maksimal 10 MB.',
        ]);

        $revisi = $pengajuan->berkas()->whereIn('jenis', ['laporan_akhir', 'laporan_revisi'])->exists();
        $file = $request->file('laporan');

        DB::transaction(function () use ($pengajuan, $file, $revisi, $request) {
            $pengajuan->berkas()->create([
                'jenis' => $revisi ? 'laporan_revisi' : 'laporan_akhir',
                'nama_file' => $file->getClientOriginalName(),
                'path' => $file->store("berkas/{$pengajuan->id}", 'public'),
                'ukuran' => (int) ceil($file->getSize() / 1024),
                'uploaded_by' => $request->user()->id,
            ]);
            // Unggahan baru = menunggu pre-check lagi
            $pengajuan->update(['status' => 'penyusunan_laporan', 'precheck_status' => null, 'precheck_catatan' => null]);
        });

        Notifikasi::keRole('koordinator_kp', $revisi ? 'Revisi laporan akhir masuk' : 'Laporan akhir masuk',
            "{$request->user()->name} mengunggah ".($revisi ? 'revisi ' : '').'laporan akhir. Menunggu pre-check.',
            route('koordinator.precheck.show', $pengajuan));

        return back()->with('success', 'Laporan terunggah dan menunggu pre-check Koordinator KP.');
    }

    // ===================== Nilai =====================

    public function nilai(Request $request): View
    {
        $pengajuan = $this->pengajuanKp($this->mahasiswa($request));
        $nilai = $pengajuan ? DB::table('nilai_akhir')->where('pengajuan_id', $pengajuan->id)->first() : null;
        $disahkan = $nilai?->status_verifikasi === 'disahkan';

        // Rincian hanya ditampilkan setelah disahkan Koordinator KP
        $penilaian = collect();
        $detail = collect();
        if ($disahkan) {
            $penilaian = DB::table('penilaian as p')->join('users as u', 'u.id', '=', 'p.penilai_id')
                ->where('p.pengajuan_id', $pengajuan->id)->select('p.*', 'u.name as penilai')->orderBy('p.peran')->get();
            $detail = DB::table('penilaian_detail')->whereIn('penilaian_id', $penilaian->pluck('id'))->get()->groupBy('penilaian_id');
        }

        return view('mahasiswa.nilai', compact('pengajuan', 'nilai', 'disahkan', 'penilaian', 'detail'));
    }
}
