<?php

namespace App\Providers;

use App\Models\AppNotification;
use Carbon\Carbon;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('id');
        Paginator::defaultView('partials.pagination');

        // Pemakaian di Blade: @rupiah($angka) => Rp 16.500
        Blade::directive('rupiah', fn ($expression) => "<?php echo 'Rp ' . number_format((int) ({$expression}), 0, ',', '.'); ?>");

        View::composer('layouts.app', function ($view) {
            $view->with('unreadCount', AppNotification::where('is_read', false)->count());
        });
    }
}