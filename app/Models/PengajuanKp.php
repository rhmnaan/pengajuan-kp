<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PengajuanKp extends Model
{
    protected $table = 'pengajuan_kp';

    protected $guarded = ['id'];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'pernyataan_setuju' => 'boolean',
        'draft_disimpan_at' => 'datetime',
    ];

    public const STATUS_LABEL = [
        'draft' => 'Draft',
        'diajukan' => 'Menunggu persetujuan dosen wali',
        'revisi' => 'Perlu revisi',
        'disetujui_wali' => 'Disetujui dosen wali',
        'ttd_korprodi' => 'Ditandatangani Koordinator Prodi',
        'surat_terbit' => 'Surat pengantar terbit',
        'dikirim_instansi' => 'Menunggu balasan instansi',
        'ditolak_instansi' => 'Ditolak instansi',
        'ditolak_dosen' => 'Ditolak dosen pembuka kuota',
        'diterima' => 'Diterima',
        'berjalan' => 'KP berjalan',
        'penyusunan_laporan' => 'Penyusunan laporan',
        'dinilai' => 'Sudah dinilai',
        'terverifikasi' => 'Nilai disahkan',
        'selesai' => 'Selesai',
    ];

    /** Urutan langkah untuk progress bar di halaman detail. */
    public const LANGKAH = [
        'diajukan' => 'Diajukan',
        'disetujui_wali' => 'Disetujui wali',
        'diterima' => 'Diterima',
        'berjalan' => 'Berjalan',
        'penyusunan_laporan' => 'Laporan',
        'terverifikasi' => 'Dinilai',
        'selesai' => 'Selesai',
    ];

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function kuota(): BelongsTo
    {
        return $this->belongsTo(KuotaKp::class, 'kuota_id');
    }

    public function dosenPembimbing(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_pembimbing_id');
    }

    public function pembimbingLapangan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pembimbing_lapangan_id');
    }

    public function persetujuan(): HasMany
    {
        return $this->hasMany(Persetujuan::class, 'pengajuan_id');
    }

    public function suratPengantar(): HasMany
    {
        return $this->hasMany(SuratPengantar::class, 'pengajuan_id');
    }

    public function berkas(): HasMany
    {
        return $this->hasMany(Berkas::class, 'pengajuan_id');
    }

    public function pengiriman(): HasMany
    {
        return $this->hasMany(PengirimanPengajuan::class, 'pengajuan_id');
    }

    public function tugas(): HasMany
    {
        return $this->hasMany(TugasKp::class, 'pengajuan_id');
    }

    public function logbook(): HasMany
    {
        return $this->hasMany(Logbook::class, 'pengajuan_id');
    }

    public function monev(): HasMany
    {
        return $this->hasMany(Monev::class, 'pengajuan_id');
    }

    /** Status yang masih boleh diubah mahasiswa lewat form pendaftaran. */
    public const STATUS_BISA_DIUBAH = ['draft', 'revisi'];

    /**
     * Keputusan akhir "ditolak" oleh tempat KP (instansi / dosen pembuka kuota).
     * Pengajuan dianggap selesai; mahasiswa boleh mendaftar lagi dengan pengajuan baru di tempat lain.
     */
    public const STATUS_DITOLAK = ['ditolak_instansi', 'ditolak_dosen'];

    /** Ada draft tersimpan yang belum dikirim (pengajuan baru berstatus draft, atau revisi yang disimpan sebagai draft). */
    public function punyaDraft(): bool
    {
        return in_array($this->status, self::STATUS_BISA_DIUBAH, true)
            && ($this->status === 'draft' || $this->draft_disimpan_at !== null);
    }

    public function ditolak(): bool
    {
        return in_array($this->status, self::STATUS_DITOLAK, true);
    }

    /**
     * Persetujuan pada pengiriman terakhir saja. Setiap kali dosen wali mengembalikan pengajuan (revisi),
     * pengiriman berikutnya dianggap pendaftaran baru, sehingga keputusan sebelumnya tidak ikut ditampilkan.
     * Jika sedang revisi, yang ditampilkan adalah pengiriman yang baru saja dikembalikan (termasuk penolakannya).
     */
    public function persetujuanTerkini(): \Illuminate\Support\Collection
    {
        $semua = $this->persetujuan->sortBy('id')->values();
        $batas = $semua->keys()->filter(fn ($i) => $semua[$i]->peran === 'dosen_wali' && $semua[$i]->keputusan === 'ditolak')->values();
        if ($batas->isEmpty()) {
            return $semua;
        }

        if ($this->status === 'revisi') {
            $akhir = $batas->last();
            $awal = $batas->count() > 1 ? $batas[$batas->count() - 2] + 1 : 0;

            return $semua->slice($awal, $akhir - $awal + 1)->values();
        }

        return $semua->slice($batas->last() + 1)->values();
    }

    /** Penolakan dosen wali terakhir (jika pengajuan sedang revisi). */
    public function revisiTerakhir(): ?Persetujuan
    {
        // Urut id (bukan waktu): dua keputusan bisa tercatat di detik yang sama
        return $this->persetujuan()->where('peran', 'dosen_wali')->where('keputusan', 'ditolak')
            ->latest('id')->first();
    }

    /** Revisi karena tempat KP tidak sesuai: mahasiswa wajib memilih tempat lain. */
    public function wajibGantiTempat(): bool
    {
        return $this->status === 'revisi' && $this->revisiTerakhir()?->jenis_tolak === 'tempat';
    }

    /**
     * Tempat yang dinilai dosen wali tidak sesuai untuk pengajuan ini (hanya berlaku di pengajuan ini).
     *
     * @return array{instansi: list<int>, dosen: list<int>}
     */
    public function tempatDitolakWali(): array
    {
        $kuota = KuotaKp::whereIn('id', $this->persetujuan()->where('peran', 'dosen_wali')
            ->where('jenis_tolak', 'tempat')->pluck('kuota_id'))->get();

        return [
            'instansi' => $kuota->pluck('instansi_id')->filter()->unique()->values()->all(),
            'dosen' => $kuota->pluck('dosen_id')->filter()->unique()->values()->all(),
        ];
    }

    /** Status saat KP sudah diterima dan sedang dijalankan (tugas, logbook, monev). */
    public const STATUS_PELAKSANAAN = ['diterima', 'berjalan', 'penyusunan_laporan'];

    /**
     * Perubahan status otomatis berdasarkan tanggal (dijalankan sistem):
     * diterima → berjalan saat tanggal mulai tiba; berjalan → penyusunan_laporan setelah tanggal selesai.
     */
    public function sinkronStatusWaktu(): void
    {
        if ($this->status === 'diterima' && $this->tanggal_mulai?->lte(today())) {
            $this->update(['status' => 'berjalan']);
        }
        if ($this->status === 'berjalan' && $this->tanggal_selesai?->lt(today())) {
            $this->update(['status' => 'penyusunan_laporan']);
        }
    }

    /** Versi massal untuk dijadwalkan harian (lihat routes/console.php). */
    public static function perbaruiStatusOtomatis(): int
    {
        return static::where('status', 'diterima')->whereDate('tanggal_mulai', '<=', today())->update(['status' => 'berjalan'])
            + static::where('status', 'berjalan')->whereDate('tanggal_selesai', '<', today())->update(['status' => 'penyusunan_laporan']);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABEL[$this->status] ?? $this->status;
    }

    public function statusWarna(): string
    {
        return match ($this->status) {
            'revisi', 'ditolak_instansi', 'ditolak_dosen' => 'bg-red-50 text-red-700 ring-1 ring-red-200',
            'selesai', 'terverifikasi', 'diterima' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
            'diajukan', 'dikirim_instansi' => 'bg-amber-50 text-amber-800 ring-1 ring-amber-200',
            default => 'bg-zinc-100 text-zinc-700 ring-1 ring-zinc-200',
        };
    }
}
