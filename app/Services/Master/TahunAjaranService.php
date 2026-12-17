<?php

namespace App\Services\Master;

use App\Models\TahunAjaran;
use App\Services\AuditLogService;
use Illuminate\Support\Facades\DB;

class TahunAjaranService
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function buat(array $data): TahunAjaran
    {
        return DB::transaction(function () use ($data) {
            $aktif = (bool) ($data['is_aktif'] ?? false);

            if ($aktif) {
                TahunAjaran::where('is_aktif', true)->update(['is_aktif' => false]);
            }

            $ta = TahunAjaran::create([
                'nama' => $data['nama'],
                'tahun_mulai' => $data['tahun_mulai'],
                'is_aktif' => $aktif,
            ]);

            $this->audit->catat('create', $ta, null, $ta->toArray());

            return $ta;
        });
    }

    public function perbarui(TahunAjaran $tahunAjaran, array $data): TahunAjaran
    {
        return DB::transaction(function () use ($tahunAjaran, $data) {
            $lama = $tahunAjaran->toArray();
            $aktif = (bool) ($data['is_aktif'] ?? $tahunAjaran->is_aktif);

            if ($aktif) {
                TahunAjaran::where('id', '!=', $tahunAjaran->id)
                    ->where('is_aktif', true)
                    ->update(['is_aktif' => false]);
            }

            $tahunAjaran->update([
                'nama' => $data['nama'],
                'tahun_mulai' => $data['tahun_mulai'],
                'is_aktif' => $aktif,
            ]);

            $this->audit->catat('update', $tahunAjaran, $lama, $tahunAjaran->fresh()->toArray());

            return $tahunAjaran;
        });
    }

    public function aktifkan(TahunAjaran $tahunAjaran): void
    {
        DB::transaction(function () use ($tahunAjaran) {
            $lama = $tahunAjaran->toArray();
            TahunAjaran::where('is_aktif', true)->update(['is_aktif' => false]);
            $tahunAjaran->update(['is_aktif' => true]);

            $this->audit->catat('update', $tahunAjaran, $lama, $tahunAjaran->fresh()->toArray());
        });
    }
}
