<?php

namespace App\Http\Middleware;

use App\Models\SnbpSetting;
use App\Models\TahunAjaran;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSnbpAktif
{
    public function handle(Request $request, Closure $next): Response
    {
        $taAktif = TahunAjaran::aktif()->first();
        $setting = $taAktif
            ? SnbpSetting::where('tahun_ajaran_id', $taAktif->id)->first()
            : null;

        if (! $setting || ! $setting->isTerbukaUntukSiswa()) {
            if ($request->isMethod('GET')) {
                return $next($request);
            }

            abort(403, 'Pendaftaran SNBP belum dibuka.');
        }

        return $next($request);
    }
}
