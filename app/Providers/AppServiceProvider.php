<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Tampilan pagination memakai Bootstrap 5
        Paginator::useBootstrapFive();

        // Nama hari/bulan dalam Bahasa Indonesia (mis. "29 November 2026")
        Carbon::setLocale(config('app.locale'));

        // @rupiah($angka)  ->  Rp 1.250.000
        Blade::directive('rupiah', function (string $expression) {
            return "<?php echo 'Rp ' . number_format((float) ({$expression}), 0, ',', '.'); ?>";
        });

        // @role('admin', 'gudang') ... @endrole  ->  tampilkan konten hanya untuk role tertentu
        Blade::if('role', function (string ...$roles) {
            return auth()->check() && auth()->user()->hasRole(...$roles);
        });
    }
}
