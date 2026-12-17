<?php

namespace App\Services\Master;

use App\Enums\StatusSiswa;
use App\Models\Kelas;
use App\Models\Nilai;
use App\Models\RiwayatKelas;
use App\Models\Siswa;
use App\Services\AuditLogService;
use DomainException;
use Illuminate\Support\Facades\DB;

class RiwayatKelasService
{
    public function __construct(private readonly AuditLogService $audit) {}

    /**
     * Penempatan awal, kenaikan kelas massal, atau siswa tinggal kelas pada tahun ajaran baru.
     * Tidak pernah menimpa riwayat kelas tahun ajaran sebelumnya (R-AKD-06, R-AKD-08).
     */
    public function tempatkanMassal(int $kelasId, array $siswaIds): int
    {
        $kelas = Kelas::find($kelasId);
        if (! $kelas) {
            throw new DomainException('Kelas tujuan tidak ditemukan.');
        }
        $ids = array_values(array_unique(array_map('intval', $siswaIds)));

        if ($ids === []) {
            throw new DomainException('Pilih minimal satu siswa untuk ditempatkan ke kelas.');
        }

        return DB::transaction(function () use ($kelas, $ids) {
            $siswas = Siswa::whereIn('id', $ids)->get();

            foreach ($siswas as $siswa) {
                if ($siswa->status !== StatusSiswa::Aktif) {
                    throw new DomainException("Siswa {$siswa->nama} tidak berstatus aktif sehingga tidak dapat ditempatkan.");
                }

                if ($siswa->jurusan_id !== $kelas->jurusan_id) {
                    throw new DomainException("Siswa {$siswa->nama} bukan dari jurusan kelas {$kelas->nama} (R-AKD-05).");
                }
            }

            $sudahPunyaKelas = RiwayatKelas::where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
                ->whereIn('siswa_id', $ids)
                ->pluck('siswa_id')
                ->all();

            $ditempatkan = 0;
            foreach ($siswas as $siswa) {
                if (in_array($siswa->id, $sudahPunyaKelas, true)) {
                    continue;
                }

                RiwayatKelas::create([
                    'siswa_id' => $siswa->id,
                    'kelas_id' => $kelas->id,
                    'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
                ]);
                $ditempatkan++;
            }

            if ($ditempatkan === 0) {
                throw new DomainException('Semua siswa yang dipilih sudah memiliki kelas pada tahun ajaran ini.');
            }

            $this->audit->catat('create', RiwayatKelas::class, null, [
                'kelas_id' => $kelas->id,
                'kelas_nama' => $kelas->nama,
                'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
                'jumlah_siswa' => $ditempatkan,
            ]);

            return $ditempatkan;
        });
    }

    /**
     * Kenaikan kelas 1 klik dari kelas di tahun ajaran sebelumnya ke kelas tujuan.
     */
    public function naikDariKelasAsal(int $kelasAsalId, int $kelasTujuanId): int
    {
        $asal = Kelas::find($kelasAsalId);
        $tujuan = Kelas::find($kelasTujuanId);
        if (! $asal || ! $tujuan) {
            throw new DomainException('Kelas asal atau kelas tujuan tidak ditemukan.');
        }

        if ($asal->tahun_ajaran_id === $tujuan->tahun_ajaran_id) {
            throw new DomainException('Kelas asal dan kelas tujuan harus berasal dari tahun ajaran yang berbeda.');
        }

        if ($asal->jurusan_id !== $tujuan->jurusan_id) {
            throw new DomainException('Jurusan kelas asal dan kelas tujuan harus sama (R-AKD-05).');
        }

        $siswaAsalIds = RiwayatKelas::where('kelas_id', $asal->id)
            ->whereHas('siswa', fn ($q) => $q->where('status', StatusSiswa::Aktif))
            ->pluck('siswa_id')
            ->all();

        if ($siswaAsalIds === []) {
            throw new DomainException("Tidak ada siswa aktif di kelas asal {$asal->nama}.");
        }

        return $this->tempatkanMassal($tujuan->id, $siswaAsalIds);
    }

    public function hapusPenempatan(RiwayatKelas $riwayat): void
    {
        $punyaNilai = Nilai::where('siswa_id', $riwayat->siswa_id)
            ->where('tahun_ajaran_id', $riwayat->tahun_ajaran_id)
            ->where('kelas_id', $riwayat->kelas_id)
            ->exists();

        if ($punyaNilai) {
            throw new DomainException('Siswa sudah memiliki nilai di kelas ini sehingga penempatan tidak dapat dihapus.');
        }

        $lama = $riwayat->toArray();
        $riwayat->delete();

        $this->audit->catat('delete', RiwayatKelas::class, $lama, null, $lama['id']);
    }

    /**
     * Luluskan massal siswa aktif kelas XII pada tahun ajaran tertentu (semua kelas XII atau satu kelas XII).
     * Riwayat kelas, nilai, dan peringkat tetap aman tersimpan sebagai arsip.
     */
    public function luluskanKelasXii(int $tahunAjaranId, ?int $kelasId = null): int
    {
        $kelasQuery = Kelas::where('tahun_ajaran_id', $tahunAjaranId)
            ->where('tingkat', 12);

        if ($kelasId !== null) {
            $kelasQuery->where('id', $kelasId);
        }

        $kelasXii = $kelasQuery->get();
        if ($kelasXii->isEmpty()) {
            throw new DomainException('Tidak ditemukan kelas tingkat XII yang sesuai pada tahun ajaran yang dipilih.');
        }

        $kelasIds = $kelasXii->pluck('id')->all();

        return DB::transaction(function () use ($tahunAjaranId, $kelasId, $kelasXii, $kelasIds) {
            $siswaIds = RiwayatKelas::whereIn('kelas_id', $kelasIds)
                ->whereHas('siswa', fn ($q) => $q->where('status', StatusSiswa::Aktif->value))
                ->pluck('siswa_id')
                ->unique()
                ->values()
                ->all();

            if ($siswaIds === []) {
                throw new DomainException('Tidak ada siswa berstatus aktif pada kelas XII yang dipilih (kemungkinan sudah diluluskan).');
            }

            $jumlah = Siswa::whereIn('id', $siswaIds)
                ->where('status', StatusSiswa::Aktif->value)
                ->update(['status' => StatusSiswa::Lulus->value]);

            $cakupan = $kelasId !== null
                ? 'Kelas '.$kelasXii->first()->nama
                : 'Semua kelas XII ('.$kelasXii->count().' kelas)';

            $this->audit->catat('luluskan_kelas', Siswa::class, null, [
                'tahun_ajaran_id' => $tahunAjaranId,
                'cakupan' => $cakupan,
                'jumlah_lulus' => $jumlah,
            ]);

            return $jumlah;
        });
    }
}
