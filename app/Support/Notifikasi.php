<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Pengiriman notifikasi ke tabel `notifications` (dibaca di halaman /notifikasi).
 * Dipanggil setiap kali status berubah, ke pihak yang harus bertindak berikutnya.
 */
class Notifikasi
{
    /**
     * @param  int|iterable<int>|null  $userIds
     * @param  string|null  $url  Halaman tujuan saat notifikasi dibuka
     */
    public static function kirim(int|iterable|null $userIds, string $judul, string $pesan, ?string $url = null): void
    {
        $ids = collect(is_iterable($userIds) ? $userIds : [$userIds])->filter()->unique();
        if ($ids->isEmpty()) {
            return;
        }

        $data = json_encode(array_filter(['judul' => $judul, 'pesan' => $pesan, 'url' => $url]));
        $now = now();

        DB::table('notifications')->insert($ids->map(fn ($id) => [
            'id' => Str::uuid()->toString(),
            'type' => 'App\\Notifications\\StatusPengajuan',
            'notifiable_type' => User::class,
            'notifiable_id' => $id,
            'data' => $data,
            'created_at' => $now,
            'updated_at' => $now,
        ])->values()->all());
    }

    /** Kirim ke semua akun dengan role tertentu, mis. semua Koordinator KP. */
    public static function keRole(string $role, string $judul, string $pesan, ?string $url = null): void
    {
        self::kirim(User::where('role', $role)->pluck('id'), $judul, $pesan, $url);
    }
}
