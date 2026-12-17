<?php

namespace App\Services\Import;

use App\Enums\StatusSiswa;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\MapelKurikulum;
use App\Models\RiwayatKelas;
use App\Models\TahunAjaran;
use App\Support\AkademikHelper;
use DomainException;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

class TemplateNilaiService
{
    /**
     * @return array{spreadsheet: Spreadsheet, filename: string}
     */
    public function buatTemplateNilai(
        int $tahunAjaranId,
        int $semester,
        string $cakupan,
        ?int $kelasId = null,
        ?int $jurusanId = null,
    ): array {
        if ($semester < 1 || $semester > 5) {
            throw new DomainException('Template nilai mapel hanya untuk semester 1 sampai 5.');
        }

        $tingkat = AkademikHelper::tingkatDariSemester($semester);
        $ta = TahunAjaran::find($tahunAjaranId);
        if (! $ta) {
            throw new DomainException('Tahun ajaran yang dipilih tidak ditemukan.');
        }

        if ($cakupan === 'kelas') {
            if (! $kelasId) {
                throw new DomainException('Pilih kelas terlebih dahulu. Jika daftar kelas masih kosong, tambahkan kelas di menu Kelas.');
            }
            $kelas = Kelas::with('jurusan')->find($kelasId);
            if (! $kelas) {
                throw new DomainException('Kelas yang dipilih tidak ditemukan.');
            }
            if ($kelas->tahun_ajaran_id !== $ta->id) {
                throw new DomainException('Kelas terpilih tidak berada pada tahun ajaran yang dipilih.');
            }
            if ($kelas->tingkat !== $tingkat) {
                throw new DomainException("Semester {$semester} hanya untuk kelas tingkat {$tingkat}, bukan tingkat {$kelas->tingkat}.");
            }
            $jurusanIds = [$kelas->jurusan_id];
            $labelCakupan = $kelas->nama;
            $kelasIds = [$kelas->id];
        } elseif ($cakupan === 'jurusan') {
            if (! $jurusanId) {
                throw new DomainException('Pilih jurusan terlebih dahulu.');
            }
            $jurusan = Jurusan::find($jurusanId);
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
            $jurusanIds = [$jurusan->id];
            $labelCakupan = "tingkat_{$tingkat}_{$jurusan->kode}";
        } else {
            // Cakupan seluruh siswa (semua jurusan) pada tingkat terkait
            $kelasSemua = Kelas::with('jurusan')
                ->where('tahun_ajaran_id', $ta->id)
                ->where('tingkat', $tingkat)
                ->get();

            if ($kelasSemua->isEmpty()) {
                throw new DomainException("Belum ada kelas tingkat {$tingkat} pada tahun ajaran {$ta->nama}.");
            }

            $kelasIds = $kelasSemua->pluck('id')->all();
            $jurusanIds = $kelasSemua->pluck('jurusan_id')->unique()->values()->all();
            $labelCakupan = "tingkat_{$tingkat}_semua_jurusan";
        }

        $kurikulumSemua = MapelKurikulum::with('mapel')
            ->whereIn('jurusan_id', $jurusanIds)
            ->where('tingkat', $tingkat)
            ->where('is_aktif', true)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        // Pastikan tiap jurusan dalam cakupan memiliki kurikulum aktif
        $jurusanAdaKurikulum = $kurikulumSemua->pluck('jurusan_id')->unique()->all();
        $jurusanTanpaKurikulum = array_diff($jurusanIds, $jurusanAdaKurikulum);
        if ($jurusanTanpaKurikulum !== []) {
            $kodeKurang = Jurusan::whereIn('id', $jurusanTanpaKurikulum)->pluck('kode')->implode(', ');
            throw new DomainException("Kurikulum tingkat {$tingkat} untuk jurusan {$kodeKurang} belum diatur.");
        }

        // Gabungkan mapel unik terurut (jika lintas jurusan)
        $kurikulum = $kurikulumSemua->unique('mapel_id')->values();

        $peserta = RiwayatKelas::with(['siswa', 'kelas'])
            ->where('tahun_ajaran_id', $ta->id)
            ->whereIn('kelas_id', $kelasIds)
            ->whereHas('siswa', fn ($q) => $q->where('status', StatusSiswa::Aktif))
            ->get()
            ->sortBy(fn ($r) => $r->kelas->nama.'|'.$r->siswa->nama)
            ->values();

        if ($peserta->isEmpty()) {
            throw new DomainException('Belum ada siswa aktif yang ditempatkan pada cakupan tersebut.');
        }

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle("Nilai Sem {$semester}");

        // Header baris 1: NIS, Nama, lalu kode mapel sesuai urutan kurikulum (R-MPL-02, R-IMP-05)
        $headers = ['NIS', 'Nama'];
        foreach ($kurikulum as $mk) {
            $headers[] = $mk->mapel->kode;
        }

        foreach ($headers as $idx => $header) {
            $col = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$col}1", $header);
            $sheet->getStyle("{$col}1")->getFont()->setBold(true);
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Isi daftar siswa aktif (NIS ditulis sebagai string agar nol di depan tidak hilang)
        foreach ($peserta as $rowIdx => $riwayat) {
            $baris = $rowIdx + 2;
            $sheet->setCellValueExplicit("A{$baris}", $riwayat->siswa->nis, DataType::TYPE_STRING);
            $sheet->setCellValue("B{$baris}", $riwayat->siswa->nama);
        }

        $slug = Str::slug("template_nilai_sem{$semester}_{$labelCakupan}_{$ta->nama}", '_');

        return [
            'spreadsheet' => $spreadsheet,
            'filename' => "{$slug}.xls",
        ];
    }

    /**
     * Template nilai PKL (semester 6, kelas XII).
     *
     * @return array{spreadsheet: Spreadsheet, filename: string}
     */
    public function buatTemplatePkl(
        int $tahunAjaranId,
        string $cakupan,
        ?int $kelasId = null,
        ?int $jurusanId = null,
    ): array {
        $ta = TahunAjaran::find($tahunAjaranId);
        if (! $ta) {
            throw new DomainException('Tahun ajaran yang dipilih tidak ditemukan.');
        }

        if ($cakupan === 'kelas') {
            if (! $kelasId) {
                throw new DomainException('Pilih kelas XII terlebih dahulu. Jika belum ada, tambahkan kelas XII di menu Kelas.');
            }
            $kelas = Kelas::with('jurusan')->find($kelasId);
            if (! $kelas) {
                throw new DomainException('Kelas XII yang dipilih tidak ditemukan.');
            }
            if ($kelas->tahun_ajaran_id !== $ta->id || $kelas->tingkat !== 12) {
                throw new DomainException('Nilai PKL (semester 6) hanya berlaku untuk kelas XII pada tahun ajaran terpilih.');
            }
            $labelCakupan = $kelas->nama;
            $kelasIds = [$kelas->id];
        } elseif ($cakupan === 'jurusan') {
            if (! $jurusanId) {
                throw new DomainException('Pilih jurusan terlebih dahulu.');
            }
            $jurusan = Jurusan::find($jurusanId);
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
            $labelCakupan = "xii_{$jurusan->kode}";
        } else {
            $kelasIds = Kelas::where('tahun_ajaran_id', $ta->id)
                ->where('tingkat', 12)
                ->pluck('id')
                ->all();

            if ($kelasIds === []) {
                throw new DomainException("Belum ada kelas XII pada tahun ajaran {$ta->nama}.");
            }
            $labelCakupan = 'xii_semua_jurusan';
        }

        $peserta = RiwayatKelas::with(['siswa', 'kelas'])
            ->where('tahun_ajaran_id', $ta->id)
            ->whereIn('kelas_id', $kelasIds)
            ->whereHas('siswa', fn ($q) => $q->where('status', StatusSiswa::Aktif))
            ->get()
            ->sortBy(fn ($r) => $r->kelas->nama.'|'.$r->siswa->nama)
            ->values();

        if ($peserta->isEmpty()) {
            throw new DomainException('Belum ada siswa aktif kelas XII pada cakupan tersebut.');
        }

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Nilai PKL Sem 6');

        $headers = ['NIS', 'Nama', 'Nilai', 'Tempat PKL', 'Keterangan'];
        foreach ($headers as $idx => $header) {
            $col = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$col}1", $header);
            $sheet->getStyle("{$col}1")->getFont()->setBold(true);
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        foreach ($peserta as $rowIdx => $riwayat) {
            $baris = $rowIdx + 2;
            $sheet->setCellValueExplicit("A{$baris}", $riwayat->siswa->nis, DataType::TYPE_STRING);
            $sheet->setCellValue("B{$baris}", $riwayat->siswa->nama);
        }

        $slug = Str::slug("template_nilai_pkl_{$labelCakupan}_{$ta->nama}", '_');

        return [
            'spreadsheet' => $spreadsheet,
            'filename' => "{$slug}.xls",
        ];
    }
}
