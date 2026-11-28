<?php

namespace App\Http\Controllers;

use App\Models\SuratPengantar;
use App\Support\SuratPdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Unduh/pratinjau PDF surat pengantar untuk pihak yang terlibat. */
class SuratPdfController extends Controller
{
    public function __invoke(Request $request, SuratPengantar $surat): Response
    {
        $user = $request->user();
        $surat->load('pengajuan.mahasiswa');
        $mhs = $surat->pengajuan->mahasiswa;

        $boleh = match ($user->role) {
            'mahasiswa' => (int) $mhs->user_id === (int) $user->id,
            'dosen' => (int) $mhs->dosen_wali_id === (int) $user->dosen?->id,
            'instansi' => (int) $surat->instansi_id === (int) $user->instansi?->id
                && in_array($surat->status, ['terbit', 'dikirim'], true),
            'koordinator_prodi', 'dekanat', 'koordinator_kp', 'staff' => true,
            default => false,
        };
        abort_unless($boleh, 403);

        $pdf = SuratPdf::buat($surat);
        $nama = SuratPdf::namaFile($surat);

        return $request->boolean('unduh') ? $pdf->download($nama) : $pdf->stream($nama);
    }
}
