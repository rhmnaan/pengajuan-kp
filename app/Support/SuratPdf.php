<?php

namespace App\Support;

use App\Models\SuratPengantar;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

/** Membuat PDF surat pengantar KP (draft atau resmi). */
class SuratPdf
{
    public static function buat(SuratPengantar $surat): \Barryvdh\DomPDF\PDF
    {
        $surat->loadMissing('pengajuan.mahasiswa.user', 'pengajuan.mahasiswa.dosenWali.user', 'pengajuan.kuota', 'instansi', 'pengajuan.persetujuan.user');

        // Nama penanda tangan diambil dari riwayat persetujuan surat
        $penandatangan = fn (string $peran) => $surat->pengajuan->persetujuan
            ->where('peran', $peran)->where('keputusan', 'disetujui')
            ->sortByDesc('diputuskan_at')->first()?->user?->name;

        return Pdf::loadView('pdf.surat-pengantar', [
            'surat' => $surat,
            'resmi' => in_array($surat->status, ['terbit', 'dikirim'], true),
            'korprodi' => $surat->ttd_korprodi_at ? $penandatangan('koordinator_prodi') : null,
            'dekanat' => $surat->terbit_at ? $penandatangan('dekanat') : null,
        ])->setPaper('a4');
    }

    public static function namaFile(SuratPengantar $surat): string
    {
        $nim = $surat->pengajuan->mahasiswa->nim;

        return 'Surat_Pengantar_KP_'.$nim.'_'.$surat->id.'.pdf';
    }

    /** Simpan PDF resmi ke storage publik dan catat di kolom file_resmi. */
    public static function simpanResmi(SuratPengantar $surat): string
    {
        $path = "surat/{$surat->pengajuan_id}/".self::namaFile($surat);
        Storage::disk('public')->put($path, self::buat($surat)->output());
        $surat->update(['file_resmi' => $path]);

        return $path;
    }
}
