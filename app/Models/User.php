<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public const ROLE_LABEL = [
        'mahasiswa' => 'Mahasiswa',
        'dosen' => 'Dosen',
        'koordinator_kp' => 'Koordinator KP',
        'koordinator_prodi' => 'Koordinator Prodi',
        'dekanat' => 'Dekanat',
        'staff' => 'Staff Administrasi',
        'instansi' => 'Instansi',
    ];

    public function mahasiswa(): HasOne
    {
        return $this->hasOne(Mahasiswa::class);
    }

    public function dosen(): HasOne
    {
        return $this->hasOne(Dosen::class);
    }

    public function instansi(): HasOne
    {
        return $this->hasOne(Instansi::class);
    }

    public function roleLabel(): string
    {
        return self::ROLE_LABEL[$this->role] ?? $this->role;
    }
}
