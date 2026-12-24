<?php

namespace App\Providers;

use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        require_once app_path('Support/helpers.php');
    }

    public function boot(): void
    {
        // Variabel umum untuk semua view: pesan flash dan status login
        View::composer('*', function ($view) {
            $view->with([
                'msg' => session('msg'),
                'error' => session('error'),
                'success' => session('success'),
                'is_logged_in' => auth()->check(),
            ]);
        });
    }
}
