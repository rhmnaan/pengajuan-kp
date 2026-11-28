<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Logbook extends Model
{
    protected $table = 'logbook';

    protected $guarded = ['id'];

    protected $casts = ['tanggal' => 'date'];

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanKp::class, 'pengajuan_id');
    }

    public function monev(): HasMany
    {
        return $this->hasMany(Monev::class, 'logbook_id');
    }
}
