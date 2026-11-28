<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Status otomatis berdasarkan tanggal: diterima → berjalan → penyusunan_laporan.
// Jalankan manual: php artisan kp:perbarui-status  (terjadwal tiap hari lewat `php artisan schedule:work`)
Artisan::command('kp:perbarui-status', function () {
    $n = \App\Models\PengajuanKp::perbaruiStatusOtomatis();
    $this->info("{$n} pengajuan diperbarui.");
})->purpose('Perbarui status pengajuan KP sesuai tanggal mulai/selesai');

\Illuminate\Support\Facades\Schedule::command('kp:perbarui-status')->dailyAt('00:05');
