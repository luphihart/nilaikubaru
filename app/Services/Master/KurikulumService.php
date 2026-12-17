<?php

namespace App\Services\Master;

use App\Models\MapelKurikulum;
use App\Services\AuditLogService;
use DomainException;
use Illuminate\Support\Facades\DB;

class KurikulumService
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function tambahMapel(int $jurusanId, int $tingkat, int $mapelId): MapelKurikulum
    {
        return DB::transaction(function () use ($jurusanId, $tingkat, $mapelId) {
            $sudahAda = MapelKurikulum::where('jurusan_id', $jurusanId)
                ->where('tingkat', $tingkat)
                ->where('mapel_id', $mapelId)
                ->exists();

            if ($sudahAda) {
                throw new DomainException('Mata pelajaran tersebut sudah ada di kurikulum tingkat dan jurusan ini.');
            }

            $urutanTerakhir = (int) MapelKurikulum::where('jurusan_id', $jurusanId)
                ->where('tingkat', $tingkat)
                ->max('urutan');

            $item = MapelKurikulum::create([
                'jurusan_id' => $jurusanId,
                'tingkat' => $tingkat,
                'mapel_id' => $mapelId,
                'urutan' => $urutanTerakhir + 1,
                'is_aktif' => true,
            ]);

            $this->audit->catat('create', $item, null, $item->toArray());

            return $item;
        });
    }

    public function geserUrutan(MapelKurikulum $item, string $arah): void
    {
        DB::transaction(function () use ($item, $arah) {
            $daftar = MapelKurikulum::where('jurusan_id', $item->jurusan_id)
                ->where('tingkat', $item->tingkat)
                ->orderBy('urutan')
                ->orderBy('id')
                ->get()
                ->values();

            $index = $daftar->search(fn (MapelKurikulum $row) => $row->id === $item->id);
            if ($index === false) {
                return;
            }

            $targetIndex = $arah === 'naik' ? $index - 1 : $index + 1;
            if ($targetIndex < 0 || $targetIndex >= $daftar->count()) {
                return;
            }

            $lain = $daftar[$targetIndex];
            $urutanLama = $item->urutan;
            $item->update(['urutan' => $lain->urutan]);
            $lain->update(['urutan' => $urutanLama]);

            $this->normalisasiUrutan($item->jurusan_id, $item->tingkat);
        });
    }

    public function hapusMapel(MapelKurikulum $item): void
    {
        DB::transaction(function () use ($item) {
            $lama = $item->toArray();
            $jurusanId = $item->jurusan_id;
            $tingkat = $item->tingkat;

            $item->delete();
            $this->normalisasiUrutan($jurusanId, $tingkat);

            $this->audit->catat('delete', MapelKurikulum::class, $lama, null, $lama['id']);
        });
    }

    public function salinDari(int $sumberJurusanId, int $sumberTingkat, int $targetJurusanId, int $targetTingkat): int
    {
        if ($sumberJurusanId === $targetJurusanId && $sumberTingkat === $targetTingkat) {
            throw new DomainException('Sumber dan tujuan kurikulum tidak boleh sama.');
        }

        return DB::transaction(function () use ($sumberJurusanId, $sumberTingkat, $targetJurusanId, $targetTingkat) {
            $sumberList = MapelKurikulum::where('jurusan_id', $sumberJurusanId)
                ->where('tingkat', $sumberTingkat)
                ->where('is_aktif', true)
                ->orderBy('urutan')
                ->get();

            if ($sumberList->isEmpty()) {
                throw new DomainException('Kurikulum sumber masih kosong.');
            }

            $mapelSudahAda = MapelKurikulum::where('jurusan_id', $targetJurusanId)
                ->where('tingkat', $targetTingkat)
                ->pluck('mapel_id')
                ->all();

            $urutan = (int) MapelKurikulum::where('jurusan_id', $targetJurusanId)
                ->where('tingkat', $targetTingkat)
                ->max('urutan');

            $jumlahDisalin = 0;
            foreach ($sumberList as $sumber) {
                if (in_array($sumber->mapel_id, $mapelSudahAda, true)) {
                    continue;
                }

                $urutan++;
                MapelKurikulum::create([
                    'jurusan_id' => $targetJurusanId,
                    'tingkat' => $targetTingkat,
                    'mapel_id' => $sumber->mapel_id,
                    'urutan' => $urutan,
                    'is_aktif' => true,
                ]);
                $jumlahDisalin++;
            }

            $this->audit->catat('create', MapelKurikulum::class, null, [
                'aksi' => 'salin_kurikulum',
                'sumber' => ['jurusan_id' => $sumberJurusanId, 'tingkat' => $sumberTingkat],
                'target' => ['jurusan_id' => $targetJurusanId, 'tingkat' => $targetTingkat],
                'jumlah_disalin' => $jumlahDisalin,
            ]);

            return $jumlahDisalin;
        });
    }

    private function normalisasiUrutan(int $jurusanId, int $tingkat): void
    {
        $items = MapelKurikulum::where('jurusan_id', $jurusanId)
            ->where('tingkat', $tingkat)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        foreach ($items as $idx => $row) {
            $urutanBaru = $idx + 1;
            if ($row->urutan !== $urutanBaru) {
                $row->update(['urutan' => $urutanBaru]);
            }
        }
    }
}
