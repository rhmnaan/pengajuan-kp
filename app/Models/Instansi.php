<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Instansi extends Model
{
    protected $table = 'instansi';

    protected $guarded = ['id'];

    public const KATEGORI_LABEL = [
        'pemerintah' => 'Instansi Pemerintah',
        'bumn_bumd' => 'BUMN/BUMD',
        'swasta' => 'Perusahaan Swasta',
        'konsultan' => 'Perusahaan Konsultan',
        'umkm' => 'UMKM',
        'lainnya' => 'Lainnya',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function kuota(): HasMany
    {
        return $this->hasMany(KuotaKp::class);
    }
}
