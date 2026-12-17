<?php

namespace App\Http\Controllers\WaliKelas;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function index(Request $request): View
    {
        $kelasDiampu = Kelas::with(['jurusan', 'tahunAjaran'])
            ->withCount('riwayatKelas')
            ->where('wali_kelas_user_id', $request->user()->id)
            ->join('tahun_ajarans', 'tahun_ajarans.id', '=', 'kelas.tahun_ajaran_id')
            ->orderByDesc('tahun_ajarans.tahun_mulai')
            ->orderBy('kelas.tingkat')
            ->orderBy('kelas.nama')
            ->select('kelas.*')
            ->get();

        return view('wali-kelas.beranda', compact('kelasDiampu'));
    }
}
