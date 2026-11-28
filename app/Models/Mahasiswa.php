<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mahasiswa extends Model
{
    protected $table = 'mahasiswa';

    protected $guarded = ['id'];

    protected $casts = ['ipk' => 'decimal:2'];

    // Batas prasyarat KP (sesuai panduan KP)
    public const MIN_IPK = 2.75;
    public const MIN_SKS = 70;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function dosenWali(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_wali_id');
    }

    public function pengajuan(): HasMany
    {
        return $this->hasMany(PengajuanKp::class);
    }

    /**
     * Pengajuan yang masih berjalan: belum selesai dan belum ditolak tempat KP.
     */
    public function pengajuanAktif(): ?PengajuanKp
    {
        return $this->pengajuan()
            ->whereNotIn('status', ['selesai', ...PengajuanKp::STATUS_DITOLAK])
            ->latest('id')->first();
    }

    /**
     * Tempat KP yang pernah menolak mahasiswa ini (tidak boleh dipilih lagi).
     *
     * @return array{instansi: list<int>, dosen: list<int>}
     */
    public function tempatDitolak(): array
    {
        $pengajuanIds = $this->pengajuan()->pluck('id');

        return [
            'instansi' => SuratPengantar::whereIn('pengajuan_id', $pengajuanIds)
                ->where('balasan', 'ditolak')->pluck('instansi_id')->unique()->values()->all(),
            'dosen' => KuotaKp::whereIn('id', $this->pengajuan()->where('status', 'ditolak_dosen')->pluck('kuota_id'))
                ->pluck('dosen_id')->filter()->unique()->values()->all(),
        ];
    }

    /**
     * Tempat yang tidak boleh dipilih saat ini: penolakan permanen (instansi/dosen pembuka kuota)
     * ditambah tempat yang dinilai dosen wali tidak sesuai pada pengajuan yang sedang diperbaiki.
     *
     * @return array{instansi: list<int>, dosen: list<int>}
     */
    public function tempatTerblokir(?PengajuanKp $pengajuanAktif = null): array
    {
        $permanen = $this->tempatDitolak();
        if (! $pengajuanAktif) {
            return $permanen;
        }
        $wali = $pengajuanAktif->tempatDitolakWali();

        return [
            'instansi' => array_values(array_unique([...$permanen['instansi'], ...$wali['instansi']])),
            'dosen' => array_values(array_unique([...$permanen['dosen'], ...$wali['dosen']])),
        ];
    }

    /** Apakah kuota ini milik tempat yang pernah menolak mahasiswa. */
    public function pernahDitolakDi(KuotaKp $kuota, ?array $ditolak = null): bool
    {
        $ditolak ??= $this->tempatDitolak();

        return $kuota->jenis === 'eksternal'
            ? in_array($kuota->instansi_id, $ditolak['instansi'])
            : in_array($kuota->dosen_id, $ditolak['dosen']);
    }

    /**
     * Validasi prasyarat otomatis. Mengembalikan daftar alasan gagal (kosong = lolos).
     *
     * @return list<string>
     */
    public function cekPrasyarat(): array
    {
        $alasan = [];
        if ($this->status_akademik !== 'aktif') {
            $alasan[] = "Status akademik Anda \"{$this->status_akademik}\", harus aktif.";
        }
        if ((float) $this->ipk < self::MIN_IPK) {
            $alasan[] = "IPK Anda {$this->ipk}, minimal ".number_format(self::MIN_IPK, 2).'.';
        }
        if ($this->sks_lulus < self::MIN_SKS) {
            $alasan[] = "SKS lulus Anda {$this->sks_lulus}, minimal ".self::MIN_SKS.' SKS.';
        }

        return $alasan;
    }
}
