<?php

namespace App\Support;

use App\Models\KuotaKp;
use App\Models\SuratPengantar;
use Illuminate\Support\Facades\DB;

/**
 * Langkah alur KP yang dipakai lebih dari satu halaman (instansi dan mahasiswa),
 * supaya aturan bisnisnya hanya ditulis sekali.
 */
class AlurKp
{
    /** Status pengajuan eksternal yang masih menunggu balasan instansi. */
    public const MENUNGGU_BALASAN = ['ttd_korprodi', 'surat_terbit', 'dikirim_instansi'];

    /** Status setelah mahasiswa diterima (kuota sudah terhitung). */
    public const SETELAH_DITERIMA = ['diterima', 'berjalan', 'penyusunan_laporan', 'dinilai', 'terverifikasi', 'selesai'];

    /**
     * Instansi menerima mahasiswa (aturan bisnis #8):
     * status "diterima", kuota +1, pembimbing ditetapkan, notifikasi ke pihak terkait.
     * Mengembalikan pesan error, atau null jika berhasil.
     */
    public static function terimaEksternal(SuratPengantar $surat, ?string $fileBalasan = null, ?string $catatan = null): ?string
    {
        return DB::transaction(function () use ($surat, $fileBalasan, $catatan) {
            $pengajuan = $surat->pengajuan()->lockForUpdate()->first();
            if (! self::suratTerbaru($surat)) {
                return 'Surat ini sudah digantikan surat untuk instansi lain.';
            }
            $sudahDiterima = in_array($pengajuan->status, self::SETELAH_DITERIMA, true)
                && (int) $pengajuan->kuota->instansi_id === (int) $surat->instansi_id;

            if (! $sudahDiterima) {
                if (! in_array($pengajuan->status, self::MENUNGGU_BALASAN, true)) {
                    return 'Surat pengantar ini belum ditandatangani lengkap, belum bisa dibalas.';
                }
                $kuota = KuotaKp::whereKey($pengajuan->kuota_id)->lockForUpdate()->first();
                if ($kuota->sisa() < 1) {
                    return 'Kuota posisi ini sudah penuh.';
                }
                $kuota->increment('kuota_terisi');
            }

            $surat->update(array_filter([
                'balasan' => 'diterima',
                'catatan_balasan' => $catatan,
                'file_balasan' => $fileBalasan,
                'balasan_at' => now(),
            ], fn ($v) => $v !== null));

            if ($sudahDiterima) {
                return null; // hanya melengkapi berkas balasan, tidak mengubah alur
            }

            $mahasiswa = $pengajuan->mahasiswa;
            $pembimbingLapangan = $surat->instansi?->user_id;

            // Aturan pembimbing KP eksternal: lapangan = akun instansi, dosen pembimbing = dosen wali
            $pengajuan->update([
                'status' => 'diterima',
                'dosen_pembimbing_id' => $mahasiswa->dosen_wali_id,
                'pembimbing_lapangan_id' => $pembimbingLapangan,
            ]);

            $nama = $mahasiswa->user->name;
            $instansi = $surat->instansi->nama;
            Notifikasi::kirim($mahasiswa->user_id, 'Diterima KP di '.$instansi,
                'Selamat! Anda diterima. Mulai isi logbook mingguan saat KP berjalan.', route('mahasiswa.pengajuan.show', $pengajuan));
            Notifikasi::kirim($mahasiswa->dosenWali?->user_id, 'Mahasiswa wali diterima KP',
                "{$nama} diterima KP di {$instansi}. Anda tercatat sebagai dosen pembimbing.");
            Notifikasi::kirim($pembimbingLapangan, 'Mahasiswa KP baru',
                "{$nama} resmi KP di instansi Anda. Anda tercatat sebagai pembimbing lapangan.");

            return null;
        });
    }

    /** Instansi menolak: mahasiswa harus memilih instansi lain. */
    public static function tolakEksternal(SuratPengantar $surat, ?string $fileBalasan = null, ?string $catatan = null): ?string
    {
        if (! in_array($surat->pengajuan->status, self::MENUNGGU_BALASAN, true) || ! self::suratTerbaru($surat)) {
            return 'Pengajuan ini tidak sedang menunggu balasan instansi.';
        }

        return DB::transaction(function () use ($surat, $fileBalasan, $catatan) {
            $surat->update(array_filter([
                'balasan' => 'ditolak',
                'catatan_balasan' => $catatan,
                'file_balasan' => $fileBalasan,
                'balasan_at' => now(),
            ], fn ($v) => $v !== null));

            $pengajuan = $surat->pengajuan;
            $pengajuan->update(['status' => 'ditolak_instansi']);

            Notifikasi::kirim($pengajuan->mahasiswa->user_id, 'Ditolak '.$surat->instansi->nama,
                ($catatan ? "Alasan: {$catatan}. " : '').'Anda bisa mendaftar lagi ke tempat lain.', route('mahasiswa.riwayat', ['filter' => 'ditolak']));
            Notifikasi::kirim($pengajuan->mahasiswa->dosenWali?->user_id, 'Mahasiswa wali ditolak instansi',
                "{$pengajuan->mahasiswa->user->name} ditolak {$surat->instansi->nama} dan akan memilih instansi lain.");

            return null;
        });
    }

    /** Hanya surat terakhir sebuah pengajuan yang masih berlaku (surat lama = riwayat ganti instansi). */
    public static function suratTerbaru(SuratPengantar $surat): bool
    {
        return (int) SuratPengantar::where('pengajuan_id', $surat->pengajuan_id)->max('id') === (int) $surat->id;
    }
}
