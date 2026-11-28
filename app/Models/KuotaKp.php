<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KuotaKp extends Model
{
    protected $table = 'kuota_kp';

    protected $guarded = ['id'];

    protected $casts = [
        'wajib_proposal' => 'boolean',
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
    ];

    public function periode(): BelongsTo
    {
        return $this->belongsTo(PeriodeKp::class, 'periode_id');
    }

    public function instansi(): BelongsTo
    {
        return $this->belongsTo(Instansi::class);
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class);
    }

    public function sisa(): int
    {
        return max(0, $this->jumlah_kuota - $this->kuota_terisi);
    }

    /** Nama pembuka kuota: instansi (eksternal) atau dosen (internal). */
    public function pembuka(): string
    {
        return $this->jenis === 'eksternal'
            ? ($this->instansi?->nama ?? '-')
            : ($this->dosen?->user?->name ?? '-');
    }

    /** Kuota yang boleh dipilih mahasiswa: periode dalam masanya, dipublikasikan, masih ada sisa. */
    public function scopeTersedia(Builder $q): Builder
    {
        return $q->where('status', 'dipublikasikan')
            ->whereColumn('kuota_terisi', '<', 'jumlah_kuota')
            ->whereHas('periode', fn ($p) => $p->dalamMasa());
    }

    /** Kuota hanya bisa diubah/dipublikasikan pada periode yang sedang berjalan. */
    public function bisaDiubah(?PeriodeKp $berjalan): bool
    {
        return $berjalan && (int) $this->periode_id === (int) $berjalan->id;
    }
}
