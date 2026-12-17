<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GeserUrutanRequest;
use App\Http\Requests\Admin\KurikulumRequest;
use App\Http\Requests\Admin\SalinKurikulumRequest;
use App\Models\Jurusan;
use App\Models\Mapel;
use App\Models\MapelKurikulum;
use App\Services\Master\KurikulumService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KurikulumController extends Controller
{
    public function __construct(private readonly KurikulumService $service) {}

    public function index(Request $request): View
    {
        $jurusans = Jurusan::aktif()->orderBy('kode')->get();
        $jurusanId = $request->integer('jurusan_id') ?: ($jurusans->first()?->id ?? 0);
        $tingkat = in_array($request->integer('tingkat'), [10, 11, 12], true) ? $request->integer('tingkat') : 10;

        $kurikulumList = MapelKurikulum::with('mapel')
            ->where('jurusan_id', $jurusanId)
            ->where('tingkat', $tingkat)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $mapelTerpakaiIds = $kurikulumList->pluck('mapel_id')->all();
        $mapelTersedia = Mapel::aktif()
            ->whereNotIn('id', $mapelTerpakaiIds)
            ->orderBy('kode')
            ->get();

        return view('admin.kurikulum.index', compact(
            'jurusans',
            'jurusanId',
            'tingkat',
            'kurikulumList',
            'mapelTersedia',
        ));
    }

    public function store(KurikulumRequest $request): RedirectResponse
    {
        $data = $request->validated();

        try {
            $this->service->tambahMapel((int) $data['jurusan_id'], (int) $data['tingkat'], (int) $data['mapel_id']);
        } catch (DomainException $e) {
            return redirect()->route('admin.kurikulum.index', [
                'jurusan_id' => $data['jurusan_id'],
                'tingkat' => $data['tingkat'],
            ])->with('error', $e->getMessage());
        }

        return redirect()->route('admin.kurikulum.index', [
            'jurusan_id' => $data['jurusan_id'],
            'tingkat' => $data['tingkat'],
        ])->with('sukses', 'Mapel berhasil ditambahkan ke kurikulum.');
    }

    public function geser(GeserUrutanRequest $request, MapelKurikulum $kurikulum): RedirectResponse
    {
        $this->service->geserUrutan($kurikulum, $request->validated('arah'));

        return redirect()->route('admin.kurikulum.index', [
            'jurusan_id' => $kurikulum->jurusan_id,
            'tingkat' => $kurikulum->tingkat,
        ])->with('sukses', 'Urutan mapel diperbarui.');
    }

    public function salin(SalinKurikulumRequest $request): RedirectResponse
    {
        $data = $request->validated();

        try {
            $jumlah = $this->service->salinDari(
                (int) $data['sumber_jurusan_id'],
                (int) $data['sumber_tingkat'],
                (int) $data['target_jurusan_id'],
                (int) $data['target_tingkat'],
            );
        } catch (DomainException $e) {
            return redirect()->route('admin.kurikulum.index', [
                'jurusan_id' => $data['target_jurusan_id'],
                'tingkat' => $data['target_tingkat'],
            ])->with('error', $e->getMessage());
        }

        return redirect()->route('admin.kurikulum.index', [
            'jurusan_id' => $data['target_jurusan_id'],
            'tingkat' => $data['target_tingkat'],
        ])->with('sukses', "Berhasil menyalin {$jumlah} mata pelajaran ke kurikulum ini.");
    }

    public function destroy(MapelKurikulum $kurikulum): RedirectResponse
    {
        $jurusanId = $kurikulum->jurusan_id;
        $tingkat = $kurikulum->tingkat;

        $this->service->hapusMapel($kurikulum);

        return redirect()->route('admin.kurikulum.index', [
            'jurusan_id' => $jurusanId,
            'tingkat' => $tingkat,
        ])->with('sukses', 'Mapel dihapus dari kurikulum.');
    }
}
