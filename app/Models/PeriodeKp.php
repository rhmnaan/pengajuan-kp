<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PeriodeKp extends Model
{
    protected $table = 'periode_kp';

    protected $guarded = ['id'];

    protected $casts = ['tanggal_buka' => 'date', 'tanggal_tutup' => 'date'];

    public function kuota(): HasMany
    {
        return $this->hasMany(KuotaKp::class, 'periode_id');
    }

    public static function aktif(): ?self
    {
        return static::where('status', 'buka')->latest('tanggal_buka')->first();
    }

    /**
     * Periode yang sedang dalam masanya: status "buka" dan hari ini di antara tanggal buka–tutup.
     * Hanya di masa ini instansi/dosen bisa input kuota dan mahasiswa bisa mendaftar.
     */
    public static function berjalan(): ?self
    {
        return static::query()->dalamMasa()->latest('tanggal_buka')->first();
    }

    /** Periode berikutnya yang sudah dijadwalkan (untuk info "dibuka mulai ..."). */
    public static function berikutnya(): ?self
    {
        return static::where('status', 'buka')->whereDate('tanggal_buka', '>', today())->oldest('tanggal_buka')->first();
    }

    public function scopeDalamMasa(Builder $q): Builder
    {
        return $q->where('status', 'buka')
            ->whereDate('tanggal_buka', '<=', today())
            ->whereDate('tanggal_tutup', '>=', today());
    }
}
