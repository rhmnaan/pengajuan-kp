<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu kali pengajuan dikirim (tombol "Kirim"). */
class PengirimanPengajuan extends Model
{
    protected $table = 'pengiriman_pengajuan';

    protected $guarded = ['id'];

    protected $casts = [
        'diajukan_at' => 'datetime',
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
    ];

    public function kuota(): BelongsTo
    {
        return $this->belongsTo(KuotaKp::class, 'kuota_id');
    }
}
