<?php

namespace App\Http\Controllers\Bk;

use App\Http\Controllers\Controller;
use App\Services\DashboardStatistikService;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function __construct(private readonly DashboardStatistikService $statistikService) {}

    public function index(): View
    {
        $statistikJurusan = $this->statistikService->ambilStatistikJurusan(true);

        return view('bk.beranda', compact('statistikJurusan'));
    }
}
