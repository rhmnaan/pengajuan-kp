<?php
namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\KuotaKp;
use App\Models\Mahasiswa;
use App\Models\PengajuanKp;
use App\Models\PeriodeKp;
use App\Support\AlurKp;
use App\Support\RiwayatPengajuan;
use App\Support\Notifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PengajuanController extends Controller
{
    private function mahasiswa(Request $request): Mahasiswa
    {
        return $request->user()->mahasiswa()->with('dosenWali.user')->firstOrFail();
    }

    /** Dashboard: status pengajuan aktif + hasil cek prasyarat otomatis. */
    public function dashboard(Request $request): View
    {
        $mhs = $this->mahasiswa($request);
        $pengajuan = $mhs->pengajuanAktif() ?? $mhs->pengajuan()->latest('id')->first();
        $pengajuan?->sinkronStatusWaktu();

        return view('mahasiswa.dashboard', [
            'mhs'            => $mhs,
            'gagalPrasyarat' => $mhs->cekPrasyarat(),
            'pengajuan'      => $pengajuan?->load('kuota.instansi', 'kuota.dosen.user'),
        ]);
    }

    /** Daftar kuota sesuai jenis KP yang dipilih (eksternal / internal). */
    public function kuota(Request $request): View | RedirectResponse
    {
        $mhs = $this->mahasiswa($request);
        if ($redirect = $this->tolakJikaTidakBoleh($mhs)) {
            return $redirect;
        }

        $jenis = in_array($request->query('jenis'), ['eksternal', 'internal'], true) ? $request->query('jenis') : null;
        $cari  = trim((string) $request->query('q'));
        $ditolak = $mhs->tempatTerblokir($this->pengajuanBisaDiubah($mhs));
        $periode = PeriodeKp::berjalan();
        $disembunyikan = 0;

        $kuota = collect();
        if ($jenis) {
            $kuota = KuotaKp::tersedia()
                ->where('jenis', $jenis)
                ->with(['instansi', 'dosen.user'])
                ->when($cari !== '', fn($q) => $q->where(fn($w) => $w
                        ->where('judul', 'like', "%{$cari}%")
                        ->orWhere('skill_dibutuhkan', 'like', "%{$cari}%")
                        ->orWhereHas('instansi', fn($i) => $i->where('nama', 'like', "%{$cari}%"))
                        ->orWhereHas('dosen.user', fn($u) => $u->where('name', 'like', "%{$cari}%"))))
                ->orderBy('judul')
                ->get();

            // Tempat yang pernah menolak mahasiswa ini tidak ditampilkan
            $semua = $kuota->count();
            $kuota = $kuota->reject(fn ($k) => $mhs->pernahDitolakDi($k, $ditolak))->values();
            $disembunyikan = $semua - $kuota->count();
        }

        return view('mahasiswa.kuota', compact('jenis', 'kuota', 'cari', 'periode', 'disembunyikan'));
    }

    /** Pintu masuk revisi: hanya untuk pengajuan sendiri yang berstatus "revisi". */
    public function revisi(Request $request, PengajuanKp $pengajuan): RedirectResponse
    {
        abort_unless((int) $pengajuan->mahasiswa_id === (int) $this->mahasiswa($request)->id, 403);

        if ($pengajuan->status !== 'revisi') {
            return redirect()->route('mahasiswa.pengajuan.show', $pengajuan)
                ->with('error', 'Pengajuan ini tidak sedang dalam status revisi.');
        }

        if ($pengajuan->wajibGantiTempat()) {
            return redirect()->route('mahasiswa.kuota', ['jenis' => $pengajuan->jenis])
                ->with('error', 'Dosen wali menilai '.$pengajuan->kuota->pembuka().' tidak sesuai. Pilih tempat KP lain.');
        }

        // Edit di tempat yang sama jika kuotanya masih tersedia; kalau tidak, pilih tempat lain
        $kuota = $pengajuan->kuota;
        if ($kuota->status === 'dipublikasikan' && $kuota->sisa() > 0 && $request->query('pilih') !== 'lain') {
            return redirect()->route('mahasiswa.pengajuan.create', $kuota);
        }

        return redirect()->route('mahasiswa.kuota', ['jenis' => $pengajuan->jenis])
            ->with('success', 'Pilih tempat KP baru untuk mengajukan ulang.');
    }

    /** Form pendaftaran untuk kuota yang dipilih (juga untuk melanjutkan draft dan revisi). */
    public function create(Request $request, KuotaKp $kuota): View | RedirectResponse
    {
        $mhs = $this->mahasiswa($request);
        if ($redirect = $this->tolakJikaTidakBoleh($mhs)) {
            return $redirect;
        }
        if ($redirect = $this->tolakKuota($mhs, $kuota)) {
            return $redirect;
        }

        $kuota->load('instansi', 'dosen.user');
        $pengajuanLama = $this->pengajuanBisaDiubah($mhs)?->load('berkas');

        return view('mahasiswa.form', compact('mhs', 'kuota', 'pengajuanLama'));
    }

    /**
     * Simpan pengajuan. Tombol "Simpan draft" menyimpan tanpa mengirim; tombol "Kirim" memvalidasi penuh,
     * cek kuota ulang, simpan berkas, dan menyiapkan draft surat pengantar (eksternal).
     * Pengajuan berstatus draft/revisi diperbarui (riwayat persetujuan tetap utuh);
     * setelah ditolak tempat KP, pendaftaran berikutnya membuat pengajuan baru.
     */
    public function store(Request $request, KuotaKp $kuota): RedirectResponse
    {
        $mhs = $this->mahasiswa($request);
        if ($redirect = $this->tolakJikaTidakBoleh($mhs)) {
            return $redirect;
        }
        if ($redirect = $this->tolakKuota($mhs, $kuota)) {
            return $redirect;
        }

        $draft     = $request->input('aksi') === 'draft';
        $eksternal = $kuota->jenis === 'eksternal';
        $lama      = $this->pengajuanBisaDiubah($mhs);
        // Proposal lama hanya berlaku untuk tempat yang sama; ganti tempat = unggah proposal baru
        $adaProposal = $lama && (int) $lama->kuota_id === (int) $kuota->id
            && $lama->berkas()->where('jenis', 'proposal')->exists();
        $wajib     = fn (bool $syarat = true) => $draft ? 'nullable' : Rule::requiredIf($syarat);

        $data = $request->validate([
            'no_hp'            => [$wajib(), 'nullable', 'string', 'max:20'],
            'keahlian'         => ['nullable', 'string', 'max:500'],
            'judul_usulan'     => ['required', 'string', 'max:255'],
            'rencana_kegiatan' => [$wajib($eksternal), 'nullable', 'string', 'max:2000'],
            'alasan_memilih'   => [$wajib(! $eksternal), 'nullable', 'string', 'max:2000'],
            'tanggal_mulai'    => ['required', 'date'],
            'tanggal_selesai'  => ['required', 'date', 'after:tanggal_mulai'],
            'proposal'         => [$wajib($kuota->wajib_proposal && ! $adaProposal), 'nullable', 'file', 'mimes:pdf', 'max:5120'],
            'cv'               => ['nullable', 'file', 'mimes:pdf', 'max:2048'],
            'pernyataan'       => $draft ? ['nullable'] : ['accepted'],
        ], [
            'judul_usulan.required' => 'Isi judul usulan (juga diperlukan untuk menyimpan draft).',
            'pernyataan.accepted'   => 'Centang pernyataan sebelum mengirim.',
            'proposal.required'     => 'Instansi/dosen ini mewajibkan proposal.',
            'tanggal_selesai.after' => 'Tanggal selesai harus setelah tanggal mulai.',
        ]);

        $hasil = DB::transaction(function () use ($request, $mhs, $kuota, $data, $eksternal, $draft, $lama) {
            if (! $draft) {
                // Cek ulang kuota (mencegah rebutan kuota terakhir)
                $kuotaTerkunci = KuotaKp::whereKey($kuota->id)->lockForUpdate()->first();
                if ($kuotaTerkunci->sisa() < 1) {
                    return null;
                }
            }

            $mhs->update(array_filter([
                'no_hp' => $data['no_hp'] ?? null,
                'keahlian' => $data['keahlian'] ?? null,
            ], fn ($v) => $v !== null));

            $payload = [
                'kuota_id'          => $kuota->id,
                'jenis'             => $kuota->jenis,
                'judul_usulan'      => $data['judul_usulan'],
                'rencana_kegiatan'  => $eksternal ? ($data['rencana_kegiatan'] ?? null) : null,
                'alasan_memilih'    => $eksternal ? null : ($data['alasan_memilih'] ?? null),
                'tanggal_mulai'     => $data['tanggal_mulai'],
                'tanggal_selesai'   => $data['tanggal_selesai'],
                'pernyataan_setuju' => ! $draft,
                // Penanda draft: diisi saat "Simpan draft", dikosongkan saat dikirim
                'draft_disimpan_at' => $draft ? now() : null,
                // Draft yang disimpan ulang dari status revisi tetap berstatus revisi
                'status'            => $draft ? ($lama?->status ?? 'draft') : 'diajukan',
            ];

            if ($lama) {
                // Pindah tempat: proposal untuk tempat lama tidak berlaku lagi
                if ((int) $lama->kuota_id !== (int) $kuota->id) {
                    $lama->berkas()->where('jenis', 'proposal')->get()->each(function ($b) {
                        Storage::disk('public')->delete($b->path);
                        $b->delete();
                    });
                }
                $lama->update($payload);
                $pengajuan = $lama;
            } else {
                $pengajuan = PengajuanKp::create($payload + ['mahasiswa_id' => $mhs->id]);
            }

            foreach (['proposal', 'cv'] as $jenis) {
                if ($request->hasFile($jenis)) {
                    // Ganti berkas lama dengan jenis yang sama
                    $pengajuan->berkas()->where('jenis', $jenis)->get()->each(function ($b) {
                        Storage::disk('public')->delete($b->path);
                        $b->delete();
                    });

                    $file = $request->file($jenis);
                    $pengajuan->berkas()->create([
                        'jenis'     => $jenis,
                        'nama_file' => $file->getClientOriginalName(),
                        'path'      => $file->store("berkas/{$pengajuan->id}", 'public'),
                        'ukuran'      => (int) ceil($file->getSize() / 1024),
                        'uploaded_by' => $request->user()->id,
                    ]);
                }
            }

            if (! $draft) {
                // Catat pengiriman ini (untuk "Diajukan" di riwayat)
                $pengajuan->pengiriman()->create([
                    'kuota_id' => $kuota->id,
                    'judul_usulan' => $pengajuan->judul_usulan,
                    'tanggal_mulai' => $pengajuan->tanggal_mulai,
                    'tanggal_selesai' => $pengajuan->tanggal_selesai,
                    'diajukan_at' => now(),
                ]);
                $this->siapkanSurat($pengajuan, $kuota);
                Notifikasi::kirim($mhs->dosenWali?->user_id, 'Pengajuan KP menunggu persetujuan',
                    "{$mhs->user->name} mengajukan KP {$kuota->jenis} di {$kuota->pembuka()}.",
                    route('dosen.persetujuan.show', $pengajuan));
            }

            return $pengajuan;
        });

        if (! $hasil) {
            return redirect()->route('mahasiswa.kuota', ['jenis' => $kuota->jenis])
                ->with('error', 'Kuota ini baru saja penuh. Silakan pilih yang lain.');
        }

        return $draft
            ? redirect()->route('mahasiswa.pengajuan.create', $kuota)->with('success', 'Draft tersimpan. Anda bisa melanjutkannya kapan saja dari menu Draft.')
            : redirect()->route('mahasiswa.pengajuan.show', $hasil)->with('success', 'Pengajuan terkirim. Dosen wali Anda akan menerima notifikasi.');
    }

    /**
     * Riwayat pengajuan: semua pengajuan KP mahasiswa (terbaru di atas) beserta timeline-nya.
     * Penolakan disorot, lengkap dengan alasan dan tempat yang terkunci.
     */
    public function riwayat(Request $request): View
    {
        $mhs = $this->mahasiswa($request);
        $filter = in_array($request->query('filter'), ['diproses', 'ditolak', 'diterima'], true) ? $request->query('filter') : 'semua';

        $semua = $mhs->pengajuan()
            ->with('kuota.instansi', 'kuota.dosen.user', 'suratPengantar.instansi', 'berkas', 'pengiriman.kuota.instansi', 'pengiriman.kuota.dosen.user',
                'persetujuan.user', 'persetujuan.kuota.instansi', 'persetujuan.kuota.dosen.user')
            ->latest('id')->get();

        // Satu kartu per pengiriman (terbaru di atas). Pengiriman yang dikembalikan dosen wali = kartu "ditolak" sendiri.
        $kartu = $semua->flatMap(fn ($p) => collect(RiwayatPengajuan::putaran($p))->reverse()
            ->map(fn ($r) => $r + ['pengajuan' => $p]))->values();

        $jumlah = $kartu->countBy('kelompok');
        $pengajuan = $kartu->when($filter !== 'semua', fn ($c) => $c->where('kelompok', $filter))->values();

        $ditolak = $mhs->tempatDitolak();
        $tempatTerkunci = collect()
            ->merge(\App\Models\Instansi::whereIn('id', $ditolak['instansi'])->pluck('nama')->map(fn ($n) => [$n, 'Instansi']))
            ->merge(\App\Models\Dosen::with('user')->whereIn('id', $ditolak['dosen'])->get()->map(fn ($d) => [$d->user->name, 'Dosen (KP internal)']));

        return view('mahasiswa.riwayat', [
            'pengajuan' => $pengajuan,
            'filter' => $filter,
            'jumlah' => $jumlah,
            'total' => $kartu->count(),
            'tempatTerkunci' => $tempatTerkunci,
            'aktif' => $mhs->pengajuanAktif(),
            'bisaDaftar' => ! $mhs->cekPrasyarat() && ! $this->sudahDiterima($mhs) && ! $mhs->pengajuanAktif(),
        ]);
    }

    /** Menu Draft: pengajuan yang disimpan tetapi belum dikirim. */
    public function draft(Request $request): View
    {
        $mhs = $this->mahasiswa($request);
        $draft = $this->pengajuanBisaDiubah($mhs);
        $draft = $draft?->punyaDraft() ? $draft->load('kuota.instansi', 'kuota.dosen.user', 'berkas') : null;

        return view('mahasiswa.draft', compact('draft'));
    }

    /** Hapus draft pengajuan baru (yang belum pernah dikirim). */
    public function hapusDraft(Request $request): RedirectResponse
    {
        $draft = $this->pengajuanBisaDiubah($this->mahasiswa($request));
        if (! $draft || $draft->status !== 'draft') {
            return back()->with('error', 'Tidak ada draft baru yang bisa dihapus.');
        }

        DB::transaction(function () use ($draft) {
            $draft->berkas->each(fn ($b) => Storage::disk('public')->delete($b->path));
            $draft->delete(); // berkas & surat ikut terhapus (cascade)
        });

        return redirect()->route('mahasiswa.draft')->with('success', 'Draft dihapus.');
    }

    /** Detail pengajuan: progress, data, berkas, riwayat persetujuan, surat. */
    public function show(Request $request, PengajuanKp $pengajuan): View
    {
        abort_unless((int) $pengajuan->mahasiswa_id === (int) $this->mahasiswa($request)->id, 403);
        $pengajuan->sinkronStatusWaktu();

        $pengajuan->load(['kuota.instansi', 'kuota.dosen.user', 'berkas', 'persetujuan.user', 'suratPengantar.instansi', 'dosenPembimbing.user', 'pembimbingLapangan']);

        return view('mahasiswa.detail', compact('pengajuan'));
    }

    /**
     * Surat pengantar untuk pengajuan eksternal:
     * - draft surat yang belum ditandatangani dipakai ulang (instansinya disesuaikan);
     * - jika surat terakhir sudah terbit/ditolak, dibuat surat baru (surat lama jadi riwayat).
     */
    private function siapkanSurat(PengajuanKp $pengajuan, KuotaKp $kuota): void
    {
        $terakhir = $pengajuan->suratPengantar()->latest('id')->first();

        if ($kuota->jenis !== 'eksternal') {
            if ($terakhir?->status === 'draft') {
                $terakhir->delete(); // pindah ke KP internal: draft surat tidak diperlukan
            }

            return;
        }

        if ($terakhir?->status === 'draft') {
            $terakhir->update(['instansi_id' => $kuota->instansi_id]);
        } else {
            $pengajuan->suratPengantar()->create([
                'instansi_id' => $kuota->instansi_id,
                'status'      => 'draft',
                'balasan'     => 'menunggu',
            ]);
        }
    }

    /** Pengajuan aktif yang masih boleh diubah lewat form (draft, revisi, ditolak instansi). */
    private function pengajuanBisaDiubah(Mahasiswa $mhs): ?PengajuanKp
    {
        $p = $mhs->pengajuanAktif();

        return $p && in_array($p->status, PengajuanKp::STATUS_BISA_DIUBAH, true) ? $p : null;
    }

    /** Kuota harus masih buka dan bukan milik tempat yang pernah menolak mahasiswa. */
    private function tolakKuota(Mahasiswa $mhs, KuotaKp $kuota): ?RedirectResponse
    {
        $lama = $this->pengajuanBisaDiubah($mhs);

        if ($mhs->pernahDitolakDi($kuota)) {
            return redirect()->route('mahasiswa.kuota', ['jenis' => $kuota->jenis])
                ->with('error', 'Anda pernah ditolak di '.$kuota->pembuka().'. Silakan pilih tempat lain.');
        }
        if ($lama && $mhs->pernahDitolakDi($kuota, $lama->tempatDitolakWali())) {
            return redirect()->route('mahasiswa.kuota', ['jenis' => $kuota->jenis])
                ->with('error', 'Dosen wali menilai '.$kuota->pembuka().' tidak sesuai untuk pengajuan ini. Silakan pilih tempat lain.');
        }
        if (! PeriodeKp::dalamMasa()->whereKey($kuota->periode_id)->exists()) {
            return redirect()->route('mahasiswa.kuota', ['jenis' => $kuota->jenis])
                ->with('error', 'Periode pendaftaran untuk kuota ini sudah ditutup.');
        }

        // Kuota yang sedang dipakai draft tetap boleh dibuka walau sudah penuh, supaya draft bisa dilihat
        $kuotaSendiri = $lama && (int) $lama->kuota_id === (int) $kuota->id;
        if (($kuota->sisa() < 1 && ! $kuotaSendiri) || $kuota->status !== 'dipublikasikan') {
            return redirect()->route('mahasiswa.kuota', ['jenis' => $kuota->jenis])
                ->with('error', 'Kuota ini sudah penuh atau ditutup. Silakan pilih yang lain.');
        }

        return null;
    }

    /** Sudah diterima KP (sedang/selesai menjalankan KP): tidak perlu mendaftar lagi. */
    private function sudahDiterima(Mahasiswa $mhs): bool
    {
        return $mhs->pengajuan()->whereIn('status', AlurKp::SETELAH_DITERIMA)->exists();
    }

    /**
     * Aturan mendaftar lagi:
     * - harus lolos prasyarat;
     * - pengajuan sebelumnya harus sudah punya keputusan akhir (ditolak). Selama masih diproses
     *   (diajukan, menunggu TTD, menunggu balasan instansi, dst.) tidak bisa mendaftar lagi;
     * - jika sudah diterima, tidak perlu mendaftar lagi;
     * - pengajuan draft/revisi tetap bisa dilanjutkan lewat form.
     */
    private function tolakJikaTidakBoleh(Mahasiswa $mhs): ?RedirectResponse
    {
        if ($mhs->cekPrasyarat()) {
            return redirect()->route('mahasiswa.dashboard')->with('error', 'Anda belum memenuhi prasyarat KP.');
        }
        if ($this->sudahDiterima($mhs)) {
            return redirect()->route('mahasiswa.dashboard')->with('error', 'Anda sudah diterima KP, tidak perlu mendaftar lagi.');
        }
        if (($aktif = $mhs->pengajuanAktif()) && ! in_array($aktif->status, PengajuanKp::STATUS_BISA_DIUBAH, true)) {
            return redirect()->route('mahasiswa.pengajuan.show', $aktif)
                ->with('error', 'Pengajuan KP Anda masih diproses ('.$aktif->statusLabel().'). Anda bisa mendaftar lagi setelah ada keputusan diterima atau ditolak.');
        }

        return null;
    }
}
