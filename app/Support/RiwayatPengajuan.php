<?php

namespace App\Support;

use App\Models\Persetujuan;
use App\Models\PengajuanKp;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Menyusun timeline satu pengajuan KP dari data yang sudah tercatat:
 * persetujuan, surat pengantar, berkas laporan, dan nilai akhir.
 */
class RiwayatPengajuan
{
    /** Kelompok status untuk filter halaman riwayat. */
    public static function kelompok(PengajuanKp $p): string
    {
        return match (true) {
            $p->ditolak() => 'ditolak',
            in_array($p->status, AlurKp::SETELAH_DITERIMA, true) => 'diterima',
            default => 'diproses',
        };
    }

    /**
     * @return Collection<int, array{tanggal: \Carbon\CarbonInterface, judul: string, ket: ?string, catatan: ?string, warna: string, file: ?string, link: ?string}>
     */
    public static function timeline(PengajuanKp $p): Collection
    {
        $e = collect();
        $tambah = function ($tanggal, string $judul, string $warna = 'zinc', ?string $ket = null, ?string $catatan = null, ?string $file = null, ?string $link = null) use ($e) {
            if ($tanggal) {
                $e->push(['tanggal' => $tanggal, 'urut' => $e->count()] + compact('judul', 'warna', 'ket', 'catatan', 'file', 'link'));
            }
        };

        foreach ($p->persetujuan->sortBy('id') as $s) {
            $peran = Persetujuan::PERAN_LABEL[$s->peran] ?? $s->peran;
            if ($s->peran === 'dekanat') {
                continue; // diwakili event "Surat pengantar terbit" di bawah
            }
            if ($s->keputusan === 'disetujui') {
                $judul = match ($s->peran) {
                    'dosen_wali' => 'Disetujui & TTE dosen wali',
                    'koordinator_prodi' => 'Disetujui & TTE Koordinator Prodi',
                    'dosen_internal' => 'Diterima dosen pembuka kuota, pembimbing ditetapkan',
                    default => 'Disetujui '.$peran,
                };
                $tambah($s->diputuskan_at, $judul, 'emerald', $s->user?->name, $s->catatan);
            } else {
                $tempat = ($s->kuota ?? $p->kuota)->pembuka();
                [$judul, $ket] = match (true) {
                    $s->peran === 'dosen_internal' => ['Ditolak dosen pembuka kuota', $tempat.' · tempat terkunci'],
                    $s->jenis_tolak === 'tempat' => ['Dosen wali: tempat KP tidak sesuai', $tempat.' tidak bisa dipilih untuk pengajuan ini'],
                    default => ['Dosen wali meminta revisi (perbaiki isian)', $s->user?->name],
                };
                $tambah($s->diputuskan_at, $judul, $s->peran === 'dosen_internal' || $s->jenis_tolak === 'tempat' ? 'red' : 'amber', $ket, $s->catatan);
                if ($s->peran === 'dosen_wali') {
                    // Penolakan dosen wali menutup satu pengiriman; pengiriman berikutnya = pendaftaran baru
                    $akhir = $e->pop();
                    $akhir['tutup'] = $s;
                    $e->push($akhir);
                }
            }
        }

        foreach ($p->suratPengantar->sortBy('id') as $surat) {
            $tambah($surat->terbit_at, 'Surat pengantar terbit', 'emerald',
                'No. '.$surat->nomor_surat.' untuk '.$surat->instansi->nama, link: route('surat.pdf', $surat));
            if ($surat->balasan === 'diterima') {
                $tambah($surat->balasan_at, 'Diterima '.$surat->instansi->nama.', pembimbing ditetapkan', 'emerald',
                    catatan: $surat->catatan_balasan, file: $surat->file_balasan);
            } elseif ($surat->balasan === 'ditolak') {
                $tambah($surat->balasan_at, 'Ditolak '.$surat->instansi->nama, 'red', 'Tempat terkunci',
                    $surat->catatan_balasan, $surat->file_balasan);
            }
        }

        foreach ($p->berkas->whereIn('jenis', ['laporan_akhir', 'laporan_revisi'])->sortBy('id') as $b) {
            $tambah($b->created_at, $b->jenis === 'laporan_akhir' ? 'Laporan akhir diunggah' : 'Revisi laporan diunggah', 'zinc', $b->nama_file, file: $b->path);
        }

        $nilai = DB::table('nilai_akhir')->where('pengajuan_id', $p->id)->first();
        if ($nilai) {
            $tambah($nilai->created_at ? \Illuminate\Support\Carbon::parse($nilai->created_at) : null, 'Nilai direkap', 'zinc', "{$nilai->nilai_angka} ({$nilai->nilai_huruf})");
            if ($nilai->status_verifikasi === 'disahkan' && $nilai->diverifikasi_at) {
                $tambah(\Illuminate\Support\Carbon::parse($nilai->diverifikasi_at), 'Nilai disahkan Koordinator KP', 'emerald', "Nilai {$nilai->nilai_huruf}");
            }
            if ($nilai->dikirim_siakad_at) {
                $tambah(\Illuminate\Support\Carbon::parse($nilai->dikirim_siakad_at), 'Berkas diarsip, nilai terkirim ke SIAKAD', 'emerald');
            }
        }

        return $e->sortBy([['tanggal', 'asc'], ['urut', 'asc']])->values();
    }

    /**
     * Pengajuan dibagi per pengiriman. Pengiriman yang dikembalikan dosen wali berdiri sendiri
     * (masuk kelompok "ditolak"); pengiriman terakhir mengikuti status pengajuan.
     *
     * @return list<array{ke: int, jumlah: int, terakhir: bool, kuota: ?\App\Models\KuotaKp, judul: ?string,
     *     mulai: ?\Carbon\CarbonInterface, selesai: ?\Carbon\CarbonInterface, kelompok: string,
     *     label: string, warna: string, tolak: ?Persetujuan, event: Collection}>
     */
    public static function putaran(PengajuanKp $p): array
    {
        $rows = $p->pengiriman->sortBy('id')->values();

        $grup = [];
        $isi = collect();
        foreach (self::timeline($p) as $ev) {
            $isi->push($ev);
            if (isset($ev['tutup'])) {
                $grup[] = ['event' => $isi, 'tolak' => $ev['tutup']];
                $isi = collect();
            }
        }
        // Pengiriman yang sedang berjalan (sudah dikirim ulang / belum ada penolakan)
        if ($isi->isNotEmpty() || $rows->count() > count($grup) || (! $grup && $p->status !== 'draft')) {
            $grup[] = ['event' => $isi, 'tolak' => null];
        }

        $jumlah = count($grup);
        $hasil = [];
        foreach ($grup as $i => $g) {
            $row = $rows[$i] ?? null;
            $terakhir = $i === $jumlah - 1;
            $kuota = $row?->kuota ?? $g['tolak']?->kuota ?? ($terakhir ? $p->kuota : null);

            $event = $g['event'];
            $diajukan = $row?->diajukan_at ?? ($i === 0 ? $p->created_at : null);
            if ($diajukan) {
                $event = $event->prepend([
                    'tanggal' => $diajukan, 'urut' => -1, 'judul' => $i === 0 ? 'Diajukan' : 'Diajukan ulang', 'warna' => 'zinc',
                    'ket' => $kuota ? 'Ke '.$kuota->pembuka() : null, 'catatan' => null, 'file' => null, 'link' => null,
                ]);
            }

            if ($g['tolak']) {
                $kelompok = 'ditolak';
                $label = 'Dikembalikan dosen wali · '.(Persetujuan::JENIS_TOLAK_LABEL[$g['tolak']->jenis_tolak] ?? 'Perbaiki isian');
                $warna = 'bg-red-50 text-red-700 ring-1 ring-red-200';
            } else {
                $kelompok = self::kelompok($p);
                $label = $p->statusLabel();
                $warna = $p->statusWarna();
            }

            $hasil[] = [
                'ke' => $i + 1,
                'jumlah' => $jumlah,
                'terakhir' => $terakhir,
                'kuota' => $kuota,
                'judul' => $row?->judul_usulan ?? ($terakhir ? $p->judul_usulan : null),
                'mulai' => $row?->tanggal_mulai ?? ($terakhir ? $p->tanggal_mulai : null),
                'selesai' => $row?->tanggal_selesai ?? ($terakhir ? $p->tanggal_selesai : null),
                'kelompok' => $kelompok,
                'label' => $label,
                'warna' => $warna,
                'tolak' => $g['tolak'],
                'event' => $event,
            ];
        }

        return $hasil;
    }
}
