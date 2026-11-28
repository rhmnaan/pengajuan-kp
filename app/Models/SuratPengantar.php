<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuratPengantar extends Model
{
    protected $table = 'surat_pengantar';

    protected $guarded = ['id'];

    protected $casts = [
        'ttd_dosen_wali_at' => 'datetime',
        'ttd_korprodi_at' => 'datetime',
        'terbit_at' => 'datetime',
        'balasan_at' => 'datetime',
    ];

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanKp::class, 'pengajuan_id');
    }

    public function instansi(): BelongsTo
    {
        return $this->belongsTo(Instansi::class);
    }
}
