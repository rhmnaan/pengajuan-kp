<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Nama bulan & "x jam yang lalu" dalam bahasa Indonesia (tanpa mengubah bahasa pesan validasi)
        \Illuminate\Support\Carbon::setLocale('id');
    }
}
