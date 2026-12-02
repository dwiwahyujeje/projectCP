<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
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
        // Tampilan nomor halaman sendiri (bawaan Laravel memakai Tailwind, yang tidak ada di proyek ini)
        Paginator::defaultView('partials.halaman');
    }
}
