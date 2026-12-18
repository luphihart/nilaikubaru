<?php

namespace App\Providers;

use App\Models\PengaturanSekolah;
use Illuminate\Database\Eloquent\Model;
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
        Model::preventLazyLoading(! app()->isProduction());

        View::composer([
            'auth.login',
            'admin.beranda',
            'siswa.beranda',
            'bk.beranda',
            'wali-kelas.beranda',
            'admin.nilai.index',
            'bk.nilai',
            'siswa.nilai',
            'wali-kelas.nilai',
            'shared.profil-siswa',
        ], function ($view): void {
            $view->with('pengaturanSekolah', PengaturanSekolah::ambil());
        });
    }
}
