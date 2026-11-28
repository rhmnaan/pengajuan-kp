<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Urutan penting: pengguna dulu, lalu kuota, lalu data pengajuan demo.
     */
    public function run(): void
    {
        $this->call([
            PenggunaSeeder::class,
            KuotaSeeder::class,
            PengajuanDemoSeeder::class,
        ]);
    }
}
