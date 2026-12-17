<?php

namespace App\Services\Import;

use App\Enums\StatusImport;
use App\Enums\StatusSiswa;
use App\Enums\TipeImport;
use App\Jobs\HitungUlangRankingJob;
use App\Models\ImportBatch;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\MapelKurikulum;
use App\Models\Nilai;
use App\Models\RiwayatKelas;
use App\Models\TahunAjaran;
use App\Services\AuditLogService;
use App\Services\Nilai\KunciSemesterService;
use App\Support\AkademikHelper;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ImportNilaiService
{
    public function __construct(
        private readonly KunciSemesterService $kunciService,
        private readonly AuditLogService $audit,
    ) {}

    public function impor(
        string $filePath,
        string $namaFileAsli,
        int $tahunAjaranId,
        int $semester,
        string $cakupan,
        ?int $kelasId = null,
        ?int $jurusanId = null,
        bool $konfirmasiTimpa = false,
    ): ImportNilaiResult {
        if ($semester < 1 || $semester > 5) {
            throw new DomainException('Import nilai mapel hanya untuk semester 1 sampai 5.');
        }

        // Cek kunci semester (R-IMP-16)
        $this->kunciService->pastikanTidakTerkunci($tahunAjaranId, $semester);

        $tingkat = AkademikHelper::tingkatDariSemester($semester);
        $ta = TahunAjaran::find($tahunAjaranId);
        if (! $ta) {
            throw new DomainException('Tahun ajaran yang dipilih tidak ditemukan.');
        }

        if ($cakupan === 'kelas') {
            $kelas = $kelasId ? Kelas::with('jurusan')->find($kelasId) : null;
            if (! $kelas) {
                throw new DomainException('Kelas yang dipilih tidak ditemukan.');
            }
            if ($kelas->tahun_ajaran_id !== $ta->id) {
                throw new DomainException('Kelas terpilih tidak berada pada tahun ajaran yang dipilih.');
            }
            if ($kelas->tingkat !== $tingkat) {
                throw new DomainException("Semester {$semester} hanya untuk kelas tingkat {$tingkat}, bukan tingkat {$kelas->tingkat}.");
            }
            $batchJurusanId = $kelas->jurusan_id;
            $jurusanIds = [$kelas->jurusan_id];
            $kelasIds = [$kelas->id];
            $labelCakupan = $kelas->nama;
        } elseif ($cakupan === 'jurusan') {
            $jurusan = $jurusanId ? Jurusan::find($jurusanId) : null;
            if (! $jurusan) {
                throw new DomainException('Jurusan yang dipilih tidak ditemukan.');
            }
            $kelasIds = Kelas::where('tahun_ajaran_id', $ta->id)
                ->where('jurusan_id', $jurusan->id)
                ->where('tingkat', $tingkat)
                ->pluck('id')
                ->all();

            if ($kelasIds === []) {
                throw new DomainException("Belum ada kelas tingkat {$tingkat} untuk jurusan {$jurusan->kode} pada tahun ajaran {$ta->nama}.");
            }
            $kelasId = null;
            $batchJurusanId = $jurusan->id;
            $jurusanIds = [$jurusan->id];
            $labelCakupan = "Tingkat {$tingkat} {$jurusan->kode}";
        } else {
            $kelasSemua = Kelas::where('tahun_ajaran_id', $ta->id)
                ->where('tingkat', $tingkat)
                ->get();

            if ($kelasSemua->isEmpty()) {
                throw new DomainException("Belum ada kelas tingkat {$tingkat} pada tahun ajaran {$ta->nama}.");
            }

            $kelasId = null;
            $batchJurusanId = null;
            $kelasIds = $kelasSemua->pluck('id')->all();
            $jurusanIds = $kelasSemua->pluck('jurusan_id')->unique()->values()->all();
            $labelCakupan = "Semua Jurusan Tingkat {$tingkat}";
        }

        $kurikulumSemua = MapelKurikulum::with('mapel')
            ->whereIn('jurusan_id', $jurusanIds)
            ->where('tingkat', $tingkat)
            ->where('is_aktif', true)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $jurusanAdaKurikulum = $kurikulumSemua->pluck('jurusan_id')->unique()->all();
        $jurusanTanpaKurikulum = array_diff($jurusanIds, $jurusanAdaKurikulum);
        if ($jurusanTanpaKurikulum !== []) {
            $kodeKurang = Jurusan::whereIn('id', $jurusanTanpaKurikulum)->pluck('kode')->implode(', ');
            throw new DomainException("Kurikulum tingkat {$tingkat} untuk jurusan {$kodeKurang} belum diatur.");
        }

        $kurikulum = $kurikulumSemua->unique('mapel_id')->values();
        $mapelWajibPerJurusan = [];
        foreach ($kurikulumSemua as $mk) {
            $mapelWajibPerJurusan[$mk->jurusan_id][$mk->mapel_id] = true;
        }

        // Peta siswa dalam cakupan (NIS -> RiwayatKelas)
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

        // Tahap 1: Parse & Validasi penuh di memori (kumpulkan SEMUA error, R-IMP-10)
        $spreadsheet = IOFactory::load($filePath);
        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, false, false);

        $errors = [];
        if ($rows === [] || empty($rows[0])) {
            $errors[] = ['baris' => 1, 'kolom' => 'Header', 'alasan' => 'File kosong atau baris judul tidak ditemukan.'];

            return $this->catatGagal($ta->id, $semester, $kelasId, $batchJurusanId, $tingkat, $namaFileAsli, 0, $errors);
        }

        // Validasi header (R-IMP-05)
        $rawHeader = array_map(fn ($v) => trim((string) ($v ?? '')), $rows[0]);
        // Buang kolom kosong di ujung kanan
        while ($rawHeader !== [] && end($rawHeader) === '') {
            array_pop($rawHeader);
        }

        $expectedMapelByKode = [];
        foreach ($kurikulum as $mk) {
            $expectedMapelByKode[strtoupper(trim($mk->mapel->kode))] = $mk->mapel;
        }

        if (($rawHeader[0] ?? '') !== 'NIS' && strtoupper($rawHeader[0] ?? '') !== 'NIS') {
            $errors[] = ['baris' => 1, 'kolom' => 'Kolom A', 'alasan' => 'Kolom pertama harus berjudul "NIS".'];
        }
        if (strtoupper($rawHeader[1] ?? '') !== 'NAMA') {
            $errors[] = ['baris' => 1, 'kolom' => 'Kolom B', 'alasan' => 'Kolom kedua harus berjudul "Nama".'];
        }

        $kolomMapel = []; // colIndex => Mapel
        $kodeDitemukan = [];
        for ($c = 2; $c < count($rawHeader); $c++) {
            $kode = strtoupper($rawHeader[$c]);
            if ($kode === '') {
                $errors[] = ['baris' => 1, 'kolom' => 'Kolom '.($c + 1), 'alasan' => 'Header kolom mapel kosong.'];

                continue;
            }
            if (! isset($expectedMapelByKode[$kode])) {
                $errors[] = ['baris' => 1, 'kolom' => $rawHeader[$c], 'alasan' => "Kolom \"{$rawHeader[$c]}\" tidak ada di kurikulum {$labelCakupan}."];

                continue;
            }
            if (isset($kodeDitemukan[$kode])) {
                $errors[] = ['baris' => 1, 'kolom' => $rawHeader[$c], 'alasan' => "Kolom mapel \"{$rawHeader[$c]}\" ganda."];

                continue;
            }
            $kodeDitemukan[$kode] = true;
            $kolomMapel[$c] = $expectedMapelByKode[$kode];
        }

        foreach ($expectedMapelByKode as $kode => $mapel) {
            if (! isset($kodeDitemukan[$kode])) {
                $errors[] = ['baris' => 1, 'kolom' => $kode, 'alasan' => "Kolom mapel kurikulum \"{$kode}\" ({$mapel->nama}) tidak ditemukan di file."];
            }
        }

        // Validasi baris data (mulai baris 2)
        $barisDataDitemukan = 0;
        $nisTerlihat = [];
        $dataSiapSimpan = []; // list of ['siswa_id', 'kelas_id', 'mapel_id', 'nilai']
        $siswaIdsDalamFile = [];

        for ($r = 1; $r < count($rows); $r++) {
            $row = $rows[$r];
            $barisExcel = $r + 1;

            // Lewati baris yang seluruh selnya kosong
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

            $barisDataDitemukan++;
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
                $errors[] = ['baris' => $barisExcel, 'kolom' => 'NIS', 'alasan' => "NIS {$nis} tidak terdaftar di {$labelCakupan} pada tahun ajaran {$ta->nama}."];

                continue;
            }

            $riwayat = $petaSiswaByNis[$nis];
            $siswaIdsDalamFile[] = $riwayat->siswa_id;

            // Validasi setiap sel nilai mapel (R-IMP-08, R-IMP-09)
            $jurusanSiswaId = $riwayat->siswa->jurusan_id;
            foreach ($kolomMapel as $colIdx => $mapel) {
                $rawVal = $row[$colIdx] ?? null;

                // Pada cakupan semua jurusan, mapel di luar kurikulum jurusan siswa boleh kosong atau '-'
                if ($cakupan === 'semua' && ! isset($mapelWajibPerJurusan[$jurusanSiswaId][$mapel->id])) {
                    $strVal = trim((string) ($rawVal ?? ''));
                    if ($strVal === '' || $strVal === '-') {
                        continue;
                    }
                }

                [$valid, $nilaiAngka, $alasan] = AkademikHelper::parseNilai($rawVal);

                if (! $valid) {
                    $errors[] = [
                        'baris' => $barisExcel,
                        'kolom' => "{$mapel->nama} ({$mapel->kode})",
                        'alasan' => $alasan,
                    ];

                    continue;
                }

                $dataSiapSimpan[] = [
                    'siswa_id' => $riwayat->siswa_id,
                    'kelas_id' => $riwayat->kelas_id,
                    'mapel_id' => $mapel->id,
                    'nilai' => $nilaiAngka,
                ];
            }
        }

        if ($barisDataDitemukan === 0) {
            $errors[] = ['baris' => 2, 'kolom' => 'Data', 'alasan' => 'Tidak ada baris data siswa di dalam file.'];
        }

        // Cek semua siswa aktif dalam cakupan wajib ada di file (R-IMP-07)
        foreach ($siswaAktifWajib as $nisWajib => $namaWajib) {
            if (! isset($nisTerlihat[$nisWajib])) {
                $errors[] = [
                    'baris' => 0,
                    'kolom' => 'NIS',
                    'alasan' => "Siswa aktif {$namaWajib} (NIS {$nisWajib}) belum tercantum di file.",
                ];
            }
        }

        // Cek penguncian SNBP final (R-IMP-15)
        if ($siswaIdsDalamFile !== []) {
            try {
                $this->kunciService->pastikanTidakTerkunciSnbpFinal($siswaIdsDalamFile, $semester);
            } catch (DomainException $e) {
                $errors[] = ['baris' => 0, 'kolom' => 'SNBP Final', 'alasan' => $e->getMessage()];
            }
        }

        // Bila ada 1 error saja -> batal total! (R-IMP-08, R-IMP-13)
        if ($errors !== []) {
            return $this->catatGagal($ta->id, $semester, $kelasId, $batchJurusanId, $tingkat, $namaFileAsli, $barisDataDitemukan, $errors);
        }

        // Cek apakah akan menimpa nilai lama (R-IMP-12, FR-26)
        $mapelIds = $kurikulum->pluck('mapel_id')->all();
        $nilaiLama = Nilai::where('tahun_ajaran_id', $ta->id)
            ->where('semester', $semester)
            ->whereIn('siswa_id', $siswaIdsDalamFile)
            ->whereIn('mapel_id', $mapelIds)
            ->get();

        if ($nilaiLama->isNotEmpty() && ! $konfirmasiTimpa) {
            return new ImportNilaiResult(
                status: 'butuh_konfirmasi',
                jumlahSiswa: count($siswaIdsDalamFile),
                jumlahMapel: count($mapelIds),
                jumlahTimpa: $nilaiLama->count(),
            );
        }

        // Tahap 2: Simpan seluruh nilai dalam 1 transaksi atomik (R-IMP-11)
        $batch = DB::transaction(function () use (
            $ta,
            $semester,
            $kelasId,
            $batchJurusanId,
            $tingkat,
            $namaFileAsli,
            $barisDataDitemukan,
            $dataSiapSimpan,
            $nilaiLama,
            $labelCakupan,
        ) {
            $userId = Auth::id();

            $batch = ImportBatch::create([
                'tipe' => TipeImport::Nilai,
                'tahun_ajaran_id' => $ta->id,
                'semester' => $semester,
                'kelas_id' => $kelasId,
                'jurusan_id' => $batchJurusanId,
                'tingkat' => $tingkat,
                'nama_file' => $namaFileAsli,
                'status' => StatusImport::Berhasil,
                'total_baris' => $barisDataDitemukan,
                'total_error' => 0,
                'detail_error' => null,
                'user_id' => $userId,
            ]);

            if ($nilaiLama->isNotEmpty()) {
                $this->audit->catat('timpa_nilai', $batch, [
                    'jumlah_nilai_lama' => $nilaiLama->count(),
                    'sampel_lama' => $nilaiLama->take(20)->map(fn ($n) => [
                        'siswa_id' => $n->siswa_id,
                        'mapel_id' => $n->mapel_id,
                        'nilai' => $n->nilai,
                    ])->values()->all(),
                ], [
                    'cakupan' => $labelCakupan,
                    'semester' => $semester,
                    'batch_id' => $batch->id,
                ]);
            }

            $now = now();
            $rowsToUpsert = array_map(fn ($item) => [
                'siswa_id' => $item['siswa_id'],
                'mapel_id' => $item['mapel_id'],
                'semester' => $semester,
                'tahun_ajaran_id' => $ta->id,
                'kelas_id' => $item['kelas_id'],
                'nilai' => $item['nilai'],
                'import_batch_id' => $batch->id,
                'created_by' => $userId,
                'created_at' => $now,
                'updated_at' => $now,
            ], $dataSiapSimpan);

            foreach (array_chunk($rowsToUpsert, 500) as $chunk) {
                Nilai::upsert(
                    $chunk,
                    ['siswa_id', 'mapel_id', 'semester', 'tahun_ajaran_id'],
                    ['kelas_id', 'nilai', 'import_batch_id', 'created_by', 'updated_at']
                );
            }

            $this->audit->catat('import', $batch, null, [
                'cakupan' => $labelCakupan,
                'tahun_ajaran' => $ta->nama,
                'semester' => $semester,
                'jumlah_siswa' => $barisDataDitemukan,
                'jumlah_nilai' => count($dataSiapSimpan),
            ]);

            return $batch;
        });

        // Hitung ulang ranking semester otomatis (R-IMP-14, FR-31)
        HitungUlangRankingJob::dispatchSync($ta->id, $semester);

        return new ImportNilaiResult(
            status: 'berhasil',
            batch: $batch,
            jumlahSiswa: count($siswaIdsDalamFile),
            jumlahMapel: count($mapelIds),
            jumlahTimpa: $nilaiLama->count(),
        );
    }

    private function catatGagal(
        int $tahunAjaranId,
        int $semester,
        ?int $kelasId,
        ?int $jurusanId,
        int $tingkat,
        string $namaFileAsli,
        int $totalBaris,
        array $errors,
    ): ImportNilaiResult {
        $batch = ImportBatch::create([
            'tipe' => TipeImport::Nilai,
            'tahun_ajaran_id' => $tahunAjaranId,
            'semester' => $semester,
            'kelas_id' => $kelasId,
            'jurusan_id' => $jurusanId,
            'tingkat' => $tingkat,
            'nama_file' => $namaFileAsli,
            'status' => StatusImport::Gagal,
            'total_baris' => $totalBaris,
            'total_error' => count($errors),
            'detail_error' => $errors,
            'user_id' => Auth::id(),
        ]);

        return new ImportNilaiResult(
            status: 'gagal',
            errors: $errors,
            batch: $batch,
        );
    }
}
