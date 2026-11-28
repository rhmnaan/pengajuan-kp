<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TugasKp extends Model
{
    protected $table = 'tugas_kp';

    protected $guarded = ['id'];

    protected $casts = ['tenggat' => 'date'];

    public const STATUS_LABEL = [
        'diberikan' => 'Belum dikerjakan',
        'dikerjakan' => 'Sedang dikerjakan',
        'selesai' => 'Selesai',
    ];

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanKp::class, 'pengajuan_id');
    }

    public function pemberi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diberikan_oleh');
    }

    public function terlambat(): bool
    {
        return $this->status !== 'selesai' && $this->tenggat && $this->tenggat->isBefore(today());
    }
}
