<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Persetujuan extends Model
{
    protected $table = 'persetujuan';

    protected $guarded = ['id'];

    protected $casts = ['diputuskan_at' => 'datetime'];

    public const JENIS_TOLAK_LABEL = [
        'isian' => 'Perbaiki isian',
        'tempat' => 'Tempat KP tidak sesuai',
    ];

    public function kuota(): BelongsTo
    {
        return $this->belongsTo(KuotaKp::class, 'kuota_id');
    }

    public const PERAN_LABEL = [
        'dosen_wali' => 'Dosen Wali',
        'koordinator_prodi' => 'Koordinator Prodi',
        'dekanat' => 'Dekanat',
        'dosen_internal' => 'Dosen pembuka kuota',
    ];

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanKp::class, 'pengajuan_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
