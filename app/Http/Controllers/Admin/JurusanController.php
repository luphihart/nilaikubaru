<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\JurusanRequest;
use App\Models\Jurusan;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class JurusanController extends Controller
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function index(): View
    {
        $jurusans = Jurusan::withCount(['kelas', 'siswas'])
            ->orderBy('kode')
            ->get();

        return view('admin.jurusan.index', compact('jurusans'));
    }

    public function store(JurusanRequest $request): RedirectResponse
    {
        $jurusan = Jurusan::create([
            'kode' => strtoupper(trim($request->validated('kode'))),
            'nama' => trim($request->validated('nama')),
            'is_aktif' => true,
        ]);

        $this->audit->catat('create', $jurusan, null, $jurusan->toArray());

        return redirect()->route('admin.jurusan.index')
            ->with('sukses', "Jurusan {$jurusan->kode} berhasil ditambahkan.");
    }

    public function update(JurusanRequest $request, Jurusan $jurusan): RedirectResponse
    {
        $lama = $jurusan->toArray();

        $jurusan->update([
            'kode' => strtoupper(trim($request->validated('kode'))),
            'nama' => trim($request->validated('nama')),
            'is_aktif' => $request->boolean('is_aktif', true),
        ]);

        $this->audit->catat('update', $jurusan, $lama, $jurusan->fresh()->toArray());

        return redirect()->route('admin.jurusan.index')
            ->with('sukses', "Jurusan {$jurusan->kode} berhasil diperbarui.");
    }

    public function destroy(Jurusan $jurusan): RedirectResponse
    {
        if (
            $jurusan->kelas()->exists()
            || $jurusan->siswas()->exists()
            || $jurusan->mapelKurikulums()->exists()
            || $jurusan->importBatches()->exists()
            || $jurusan->rankingSemesters()->exists()
            || $jurusan->rankingSnbps()->exists()
            || $jurusan->snbpKuotas()->exists()
            || $jurusan->snbpMapelPrioritas()->exists()
            || $jurusan->snbpPendaftarans()->exists()
        ) {
            return redirect()->route('admin.jurusan.index')
                ->with('error', "Jurusan {$jurusan->kode} sudah digunakan pada data lain. Nonaktifkan saja alih-alih menghapus.");
        }

        $lama = $jurusan->toArray();
        $jurusan->delete();
        $this->audit->catat('delete', Jurusan::class, $lama, null, $lama['id']);

        return redirect()->route('admin.jurusan.index')
            ->with('sukses', "Jurusan {$lama['kode']} berhasil dihapus.");
    }
}
