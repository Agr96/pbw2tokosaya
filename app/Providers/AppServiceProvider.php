<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\Keranjang;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Mail;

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
        // Kirim jumlah item keranjang ke navbar, di setiap halaman
        View::composer('user_front.partials.navbar', function ($view) {
            $view->with('jumlahKeranjang', Keranjang::totalItem());
        });

        // ... isi boot() yang sudah ada

        // Pertemuan 13: saat uji coba, semua email dikirim ke satu alamat
        if ($alamat = config('mail.alihkan_ke')) {
            Mail::alwaysTo($alamat);
        }

    }
}
