<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TahunAjaranRequest;
use App\Models\TahunAjaran;
use App\Services\Master\TahunAjaranService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TahunAjaranController extends Controller
{
    public function __construct(private readonly TahunAjaranService $service) {}

    public function index(): View
    {
        $tahunAjarans = TahunAjaran::withCount(['kelas', 'riwayatKelas'])
            ->orderByDesc('tahun_mulai')
            ->get();

        return view('admin.tahun-ajaran.index', compact('tahunAjarans'));
    }

    public function store(TahunAjaranRequest $request): RedirectResponse
    {
        $ta = $this->service->buat($request->validated());

        return redirect()->route('admin.tahun-ajaran.index')
            ->with('sukses', "Tahun ajaran {$ta->nama} berhasil ditambahkan.");
    }

    public function update(TahunAjaranRequest $request, TahunAjaran $tahunAjaran): RedirectResponse
    {
        $this->service->perbarui($tahunAjaran, $request->validated());

        return redirect()->route('admin.tahun-ajaran.index')
            ->with('sukses', "Tahun ajaran {$tahunAjaran->nama} berhasil diperbarui.");
    }

    public function aktifkan(TahunAjaran $tahunAjaran): RedirectResponse
    {
        $this->service->aktifkan($tahunAjaran);

        return redirect()->route('admin.tahun-ajaran.index')
            ->with('sukses', "Tahun ajaran {$tahunAjaran->nama} kini aktif.");
    }
}
