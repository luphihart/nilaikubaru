<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MapelRequest;
use App\Models\Mapel;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MapelController extends Controller
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function index(): View
    {
        $mapels = Mapel::withCount(['mapelKurikulums', 'nilais'])
            ->orderBy('kode')
            ->get();

        return view('admin.mapel.index', compact('mapels'));
    }

    public function store(MapelRequest $request): RedirectResponse
    {
        $mapel = Mapel::create([
            'kode' => strtoupper(trim($request->validated('kode'))),
            'nama' => trim($request->validated('nama')),
            'kelompok' => $request->validated('kelompok') ?: null,
            'is_aktif' => true,
        ]);

        $this->audit->catat('create', $mapel, null, $mapel->toArray());

        return redirect()->route('admin.mapel.index')
            ->with('sukses', "Mapel {$mapel->nama} berhasil ditambahkan.");
    }

    public function update(MapelRequest $request, Mapel $mapel): RedirectResponse
    {
        $lama = $mapel->toArray();

        $mapel->update([
            'kode' => strtoupper(trim($request->validated('kode'))),
            'nama' => trim($request->validated('nama')),
            'kelompok' => $request->validated('kelompok') ?: null,
            'is_aktif' => $request->boolean('is_aktif', true),
        ]);

        $this->audit->catat('update', $mapel, $lama, $mapel->fresh()->toArray());

        return redirect()->route('admin.mapel.index')
            ->with('sukses', "Mapel {$mapel->nama} berhasil diperbarui.");
    }

    public function destroy(Mapel $mapel): RedirectResponse
    {
        if (
            $mapel->nilais()->exists()
            || $mapel->mapelKurikulums()->exists()
            || $mapel->snbpMapelPrioritas()->exists()
        ) {
            return redirect()->route('admin.mapel.index')
                ->with('error', "Mapel {$mapel->nama} sudah dipakai di kurikulum, nilai, atau mapel prioritas SNBP. Nonaktifkan saja.");
        }

        $lama = $mapel->toArray();
        $mapel->delete();
        $this->audit->catat('delete', Mapel::class, $lama, null, $lama['id']);

        return redirect()->route('admin.mapel.index')
            ->with('sukses', "Mapel {$lama['nama']} berhasil dihapus.");
    }
}
