<?php

namespace App\Services\Import;

use App\Enums\StatusImport;
use App\Enums\StatusSiswa;
use App\Enums\TipeImport;
use App\Models\ImportBatch;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\NilaiPkl;
use App\Models\RiwayatKelas;
use App\Models\TahunAjaran;
use App\Services\AuditLogService;
use App\Services\Nilai\KunciSemesterService;
use App\Support\AkademikHelper;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ImportNilaiPklService
{
    public function __construct(
        private readonly KunciSemesterService $kunciService,
        private readonly AuditLogService $audit,
    ) {}

    public function impor(
        string $filePath,
        string $namaFileAsli,
        int $tahunAjaranId,
        string $cakupan,
        ?int $kelasId = null,
        ?int $jurusanId = null,
        bool $konfirmasiTimpa = false,
    ): ImportNilaiResult {
        $this->kunciService->pastikanTidakTerkunci($tahunAjaranId, 6);

        $ta = TahunAjaran::find($tahunAjaranId);
        if (! $ta) {
            throw new DomainException('Tahun ajaran yang dipilih tidak ditemukan.');
        }

        if ($cakupan === 'kelas') {
            $kelas = $kelasId ? Kelas::with('jurusan')->find($kelasId) : null;
            if (! $kelas) {
                throw new DomainException('Kelas XII yang dipilih tidak ditemukan.');
            }
            if ($kelas->tahun_ajaran_id !== $ta->id || $kelas->tingkat !== 12) {
                throw new DomainException('Import nilai PKL (semester 6) hanya untuk kelas XII pada tahun ajaran terpilih.');
            }
            $batchJurusanId = $kelas->jurusan_id;
            $kelasIds = [$kelas->id];
            $labelCakupan = $kelas->nama;
        } elseif ($cakupan === 'jurusan') {
            $jurusan = $jurusanId ? Jurusan::find($jurusanId) : null;
            if (! $jurusan) {
                throw new DomainException('Jurusan yang dipilih tidak ditemukan.');
            }
            $kelasIds = Kelas::where('tahun_ajaran_id', $ta->id)
                ->where('jurusan_id', $jurusan->id)
                ->where('tingkat', 12)
                ->pluck('id')
                ->all();

            if ($kelasIds === []) {
                throw new DomainException("Belum ada kelas XII untuk jurusan {$jurusan->kode} pada tahun ajaran {$ta->nama}.");
            }
            $kelasId = null;
            $batchJurusanId = $jurusan->id;
            $labelCakupan = "Kelas XII {$jurusan->kode}";
        } else {
            $kelasIds = Kelas::where('tahun_ajaran_id', $ta->id)
                ->where('tingkat', 12)
                ->pluck('id')
                ->all();

            if ($kelasIds === []) {
                throw new DomainException("Belum ada kelas XII pada tahun ajaran {$ta->nama}.");
            }
            $kelasId = null;
            $batchJurusanId = null;
            $labelCakupan = 'Semua Jurusan Kelas XII';
        }

        $riwayatCakupan = RiwayatKelas::with('siswa')
            ->where('tahun_ajaran_id', $ta->id)
            ->whereIn('kelas_id', $kelasIds)
            ->get();

        $petaSiswaByNis = [];
        $siswaAktifWajib = [];
        foreach ($riwayatCakupan as $r) {
            $nisKey = trim($r->siswa->nis);
            $petaSiswaByNis[$nisKey] = $r;
            if ($r->siswa->status === StatusSiswa::Aktif) {
                $siswaAktifWajib[$nisKey] = $r->siswa->nama;
            }
        }

        $spreadsheet = IOFactory::load($filePath);
        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, false, false);

        $errors = [];
        if ($rows === [] || empty($rows[0])) {
            $errors[] = ['baris' => 1, 'kolom' => 'Header', 'alasan' => 'File kosong atau baris judul tidak ditemukan.'];

            return $this->catatGagal($ta->id, $kelasId, $batchJurusanId, $namaFileAsli, 0, $errors);
        }

        $header = array_map(fn ($v) => strtoupper(trim((string) ($v ?? ''))), $rows[0]);
        if (($header[0] ?? '') !== 'NIS' || ($header[1] ?? '') !== 'NAMA' || ($header[2] ?? '') !== 'NILAI') {
            $errors[] = ['baris' => 1, 'kolom' => 'Header', 'alasan' => 'Kolom A–C harus berjudul: NIS, Nama, Nilai (gunakan template resmi PKL).'];
        }

        $barisData = 0;
        $nisTerlihat = [];
        $dataSiapSimpan = [];
        $siswaIds = [];

        for ($r = 1; $r < count($rows); $r++) {
            $row = $rows[$r];
            $barisExcel = $r + 1;

            $semuaKosong = true;
            foreach ($row as $cell) {
                if (trim((string) ($cell ?? '')) !== '') {
                    $semuaKosong = false;
                    break;
                }
            }
            if ($semuaKosong) {
                continue;
            }

            $barisData++;
            $nis = trim((string) ($row[0] ?? ''));
            if ($nis === '') {
                $errors[] = ['baris' => $barisExcel, 'kolom' => 'NIS', 'alasan' => 'NIS kosong.'];

                continue;
            }
            if (isset($nisTerlihat[$nis])) {
                $errors[] = ['baris' => $barisExcel, 'kolom' => 'NIS', 'alasan' => "NIS {$nis} ganda (sudah muncul di baris {$nisTerlihat[$nis]})."];

                continue;
            }
            $nisTerlihat[$nis] = $barisExcel;

            if (! isset($petaSiswaByNis[$nis])) {
                $errors[] = ['baris' => $barisExcel, 'kolom' => 'NIS', 'alasan' => "NIS {$nis} tidak terdaftar di {$labelCakupan}."];

                continue;
            }

            [$valid, $nilaiAngka, $alasan] = AkademikHelper::parseNilai($row[2] ?? null);
            if (! $valid) {
                $errors[] = ['baris' => $barisExcel, 'kolom' => 'Nilai', 'alasan' => $alasan];

                continue;
            }

            $riwayat = $petaSiswaByNis[$nis];
            $siswaIds[] = $riwayat->siswa_id;

            $dataSiapSimpan[] = [
                'siswa_id' => $riwayat->siswa_id,
                'nilai' => $nilaiAngka,
                'tempat_pkl' => trim((string) ($row[3] ?? '')) ?: null,
                'keterangan' => trim((string) ($row[4] ?? '')) ?: null,
            ];
        }

        if ($barisData === 0) {
            $errors[] = ['baris' => 2, 'kolom' => 'Data', 'alasan' => 'Tidak ada baris data siswa di dalam file.'];
        }

        foreach ($siswaAktifWajib as $nisWajib => $namaWajib) {
            if (! isset($nisTerlihat[$nisWajib])) {
                $errors[] = [
                    'baris' => 0,
                    'kolom' => 'NIS',
                    'alasan' => "Siswa aktif {$namaWajib} (NIS {$nisWajib}) belum tercantum di file.",
                ];
            }
        }

        if ($errors !== []) {
            return $this->catatGagal($ta->id, $kelasId, $batchJurusanId, $namaFileAsli, $barisData, $errors);
        }

        $nilaiLama = NilaiPkl::where('tahun_ajaran_id', $ta->id)
            ->whereIn('siswa_id', $siswaIds)
            ->get();

        if ($nilaiLama->isNotEmpty() && ! $konfirmasiTimpa) {
            return new ImportNilaiResult(
                status: 'butuh_konfirmasi',
                jumlahSiswa: count($siswaIds),
                jumlahMapel: 1,
                jumlahTimpa: $nilaiLama->count(),
            );
        }

        $batch = DB::transaction(function () use ($ta, $kelasId, $batchJurusanId, $namaFileAsli, $barisData, $dataSiapSimpan, $labelCakupan) {
            $batch = ImportBatch::create([
                'tipe' => TipeImport::NilaiPkl,
                'tahun_ajaran_id' => $ta->id,
                'semester' => 6,
                'kelas_id' => $kelasId,
                'jurusan_id' => $batchJurusanId,
                'tingkat' => 12,
                'nama_file' => $namaFileAsli,
                'status' => StatusImport::Berhasil,
                'total_baris' => $barisData,
                'total_error' => 0,
                'detail_error' => null,
                'user_id' => Auth::id(),
            ]);

            $now = now();
            $rowsToUpsert = array_map(fn ($item) => [
                'siswa_id' => $item['siswa_id'],
                'tahun_ajaran_id' => $ta->id,
                'nilai' => $item['nilai'],
                'tempat_pkl' => $item['tempat_pkl'],
                'keterangan' => $item['keterangan'],
                'import_batch_id' => $batch->id,
                'created_at' => $now,
                'updated_at' => $now,
            ], $dataSiapSimpan);

            NilaiPkl::upsert(
                $rowsToUpsert,
                ['siswa_id', 'tahun_ajaran_id'],
                ['nilai', 'tempat_pkl', 'keterangan', 'import_batch_id', 'updated_at']
            );

            $this->audit->catat('import', $batch, null, [
                'tipe' => 'nilai_pkl',
                'cakupan' => $labelCakupan,
                'tahun_ajaran' => $ta->nama,
                'jumlah_siswa' => $barisData,
            ]);

            return $batch;
        });

        return new ImportNilaiResult(
            status: 'berhasil',
            batch: $batch,
            jumlahSiswa: count($siswaIds),
            jumlahMapel: 1,
            jumlahTimpa: $nilaiLama->count(),
        );
    }

    private function catatGagal(
        int $tahunAjaranId,
        ?int $kelasId,
        ?int $jurusanId,
        string $namaFileAsli,
        int $totalBaris,
        array $errors,
    ): ImportNilaiResult {
        $batch = ImportBatch::create([
            'tipe' => TipeImport::NilaiPkl,
            'tahun_ajaran_id' => $tahunAjaranId,
            'semester' => 6,
            'kelas_id' => $kelasId,
            'jurusan_id' => $jurusanId,
            'tingkat' => 12,
            'nama_file' => $namaFileAsli,
            'status' => StatusImport::Gagal,
            'total_baris' => $totalBaris,
            'total_error' => count($errors),
            'detail_error' => $errors,
            'user_id' => Auth::id(),
        ]);

        return new ImportNilaiResult(status: 'gagal', errors: $errors, batch: $batch);
    }
}
