<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\MapelKurikulum;
use App\Models\Nilai;
use App\Models\NilaiPkl;
use App\Models\RiwayatKelas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\Ranking\RankingSemesterService;
use App\Services\Ranking\RankingSnbpService;
use Illuminate\Database\Seeder;

class DevSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DatabaseSeeder::class);

        $ta23 = TahunAjaran::firstOrCreate(['nama' => '2023/2024'], ['tahun_mulai' => 2023, 'is_aktif' => false]);
        $ta24 = TahunAjaran::firstOrCreate(['nama' => '2024/2025'], ['tahun_mulai' => 2024, 'is_aktif' => false]);
        $ta25 = TahunAjaran::firstOrCreate(['nama' => '2025/2026'], ['tahun_mulai' => 2025, 'is_aktif' => true]);

        $tkj = Jurusan::where('kode', 'TKJ')->firstOrFail();
        $rpl = Jurusan::where('kode', 'RPL')->firstOrFail();

        $mapelDefs = [
            ['kode' => 'PAI', 'nama' => 'Pendidikan Agama', 'kelompok' => 'Umum'],
            ['kode' => 'BIN', 'nama' => 'Bahasa Indonesia', 'kelompok' => 'Umum'],
            ['kode' => 'MTK', 'nama' => 'Matematika', 'kelompok' => 'Umum'],
            ['kode' => 'BIG', 'nama' => 'Bahasa Inggris', 'kelompok' => 'Umum'],
            ['kode' => 'KJR', 'nama' => 'Produktif Kejuruan', 'kelompok' => 'Kejuruan'],
        ];

        $mapels = [];
        foreach ($mapelDefs as $def) {
            $mapels[$def['kode']] = Mapel::firstOrCreate(
                ['kode' => $def['kode']],
                ['nama' => $def['nama'], 'kelompok' => $def['kelompok'], 'is_aktif' => true]
            );
        }

        // Kurikulum untuk TKJ & RPL tingkat 10, 11, 12
        foreach ([$tkj, $rpl] as $jur) {
            foreach ([10, 11, 12] as $tingkat) {
                $urutan = 1;
                foreach ($mapels as $m) {
                    MapelKurikulum::firstOrCreate(
                        ['jurusan_id' => $jur->id, 'tingkat' => $tingkat, 'mapel_id' => $m->id],
                        ['urutan' => $urutan, 'is_aktif' => true]
                    );
                    $urutan++;
                }
            }
        }

        // Kelas paralel TKJ (2023/2024 -> 2025/2026)
        $kX23_1 = Kelas::firstOrCreate(['tahun_ajaran_id' => $ta23->id, 'nama' => 'X TKJ 1'], ['jurusan_id' => $tkj->id, 'tingkat' => 10]);
        $kX23_2 = Kelas::firstOrCreate(['tahun_ajaran_id' => $ta23->id, 'nama' => 'X TKJ 2'], ['jurusan_id' => $tkj->id, 'tingkat' => 10]);
        $kXI24_1 = Kelas::firstOrCreate(['tahun_ajaran_id' => $ta24->id, 'nama' => 'XI TKJ 1'], ['jurusan_id' => $tkj->id, 'tingkat' => 11]);
        $kXI24_2 = Kelas::firstOrCreate(['tahun_ajaran_id' => $ta24->id, 'nama' => 'XI TKJ 2'], ['jurusan_id' => $tkj->id, 'tingkat' => 11]);
        $kXII25_1 = Kelas::firstOrCreate(['tahun_ajaran_id' => $ta25->id, 'nama' => 'XII TKJ 1'], ['jurusan_id' => $tkj->id, 'tingkat' => 12]);
        $kXII25_2 = Kelas::firstOrCreate(['tahun_ajaran_id' => $ta25->id, 'nama' => 'XII TKJ 2'], ['jurusan_id' => $tkj->id, 'tingkat' => 12]);

        // Kelas X & XI di TA aktif 2025/2026
        $kXI25_1 = Kelas::firstOrCreate(['tahun_ajaran_id' => $ta25->id, 'nama' => 'XI TKJ 1'], ['jurusan_id' => $tkj->id, 'tingkat' => 11]);
        $kX25_1 = Kelas::firstOrCreate(['tahun_ajaran_id' => $ta25->id, 'nama' => 'X TKJ 1'], ['jurusan_id' => $tkj->id, 'tingkat' => 10]);

        // 5 siswa reguler kelas XII TKJ (angkatan 2023)
        $siswaXiiData = [
            ['nis' => '23001', 'nama' => 'Rina Putri', 'kelas' => [$kX23_1, $kXI24_1, $kXII25_1], 'base' => 90],
            ['nis' => '23002', 'nama' => 'Budi Santoso', 'kelas' => [$kX23_1, $kXI24_1, $kXII25_1], 'base' => 86],
            ['nis' => '23003', 'nama' => 'Citra Lestari', 'kelas' => [$kX23_1, $kXI24_1, $kXII25_1], 'base' => 88],
            ['nis' => '23004', 'nama' => 'Dimas Pratama', 'kelas' => [$kX23_2, $kXI24_2, $kXII25_2], 'base' => 91],
            ['nis' => '23005', 'nama' => 'Eka Wijaya', 'kelas' => [$kX23_2, $kXI24_2, $kXII25_2], 'base' => 84],
        ];

        foreach ($siswaXiiData as $idx => $d) {
            $siswa = $this->buatSiswa($d['nis'], $d['nama'], $tkj->id, 2023);
            RiwayatKelas::firstOrCreate(['siswa_id' => $siswa->id, 'tahun_ajaran_id' => $ta23->id], ['kelas_id' => $d['kelas'][0]->id]);
            RiwayatKelas::firstOrCreate(['siswa_id' => $siswa->id, 'tahun_ajaran_id' => $ta24->id], ['kelas_id' => $d['kelas'][1]->id]);
            RiwayatKelas::firstOrCreate(['siswa_id' => $siswa->id, 'tahun_ajaran_id' => $ta25->id], ['kelas_id' => $d['kelas'][2]->id]);

            $this->isiNilaiSemester($siswa->id, $ta23->id, $d['kelas'][0]->id, 1, $mapels, $d['base'] - 2);
            $this->isiNilaiSemester($siswa->id, $ta23->id, $d['kelas'][0]->id, 2, $mapels, $d['base'] - 1);
            $this->isiNilaiSemester($siswa->id, $ta24->id, $d['kelas'][1]->id, 3, $mapels, $d['base']);
            $this->isiNilaiSemester($siswa->id, $ta24->id, $d['kelas'][1]->id, 4, $mapels, $d['base'] + 1);
            $this->isiNilaiSemester($siswa->id, $ta25->id, $d['kelas'][2]->id, 5, $mapels, $d['base'] + 2);

            NilaiPkl::firstOrCreate(
                ['siswa_id' => $siswa->id, 'tahun_ajaran_id' => $ta25->id],
                ['nilai' => $d['base'] + 3, 'tempat_pkl' => 'PT Telkom Indonesia', 'keterangan' => 'Baik']
            );
        }

        // 1 siswa pindahan kelas XII (nilai sem 1-2 dilengkapi dengan kelas_id = NULL)
        $pindahan = $this->buatSiswa('23099', 'Fajar Pindahan', $tkj->id, 2023);
        RiwayatKelas::firstOrCreate(['siswa_id' => $pindahan->id, 'tahun_ajaran_id' => $ta24->id], ['kelas_id' => $kXI24_1->id]);
        RiwayatKelas::firstOrCreate(['siswa_id' => $pindahan->id, 'tahun_ajaran_id' => $ta25->id], ['kelas_id' => $kXII25_1->id]);
        $this->isiNilaiSemester($pindahan->id, $ta23->id, null, 1, $mapels, 85);
        $this->isiNilaiSemester($pindahan->id, $ta23->id, null, 2, $mapels, 86);
        $this->isiNilaiSemester($pindahan->id, $ta24->id, $kXI24_1->id, 3, $mapels, 87);
        $this->isiNilaiSemester($pindahan->id, $ta24->id, $kXI24_1->id, 4, $mapels, 88);
        $this->isiNilaiSemester($pindahan->id, $ta25->id, $kXII25_1->id, 5, $mapels, 89);

        // 1 siswa tinggal kelas di kelas XI (2024/2025 di XI TKJ 1, 2025/2026 mengulang di XI TKJ 1)
        $tinggal = $this->buatSiswa('23088', 'Galih Mengulang', $tkj->id, 2023);
        RiwayatKelas::firstOrCreate(['siswa_id' => $tinggal->id, 'tahun_ajaran_id' => $ta23->id], ['kelas_id' => $kX23_1->id]);
        RiwayatKelas::firstOrCreate(['siswa_id' => $tinggal->id, 'tahun_ajaran_id' => $ta24->id], ['kelas_id' => $kXI24_1->id]);
        RiwayatKelas::firstOrCreate(['siswa_id' => $tinggal->id, 'tahun_ajaran_id' => $ta25->id], ['kelas_id' => $kXI25_1->id]);
        $this->isiNilaiSemester($tinggal->id, $ta23->id, $kX23_1->id, 1, $mapels, 72);
        $this->isiNilaiSemester($tinggal->id, $ta23->id, $kX23_1->id, 2, $mapels, 73);
        $this->isiNilaiSemester($tinggal->id, $ta24->id, $kXI24_1->id, 3, $mapels, 68);
        $this->isiNilaiSemester($tinggal->id, $ta25->id, $kXI25_1->id, 3, $mapels, 80);

        // 1 siswa kelas X angkatan 2025
        $siswaX = $this->buatSiswa('25001', 'Hana Angkatan 25', $tkj->id, 2025);
        RiwayatKelas::firstOrCreate(['siswa_id' => $siswaX->id, 'tahun_ajaran_id' => $ta25->id], ['kelas_id' => $kX25_1->id]);
        $this->isiNilaiSemester($siswaX->id, $ta25->id, $kX25_1->id, 1, $mapels, 87);

        // Hitung ulang seluruh ranking semester & SNBP
        $rankSem = app(RankingSemesterService::class);
        $rankSem->hitungUlang($ta23->id, 1);
        $rankSem->hitungUlang($ta23->id, 2);
        $rankSem->hitungUlang($ta24->id, 3);
        $rankSem->hitungUlang($ta24->id, 4);
        $rankSem->hitungUlang($ta25->id, 1);
        $rankSem->hitungUlang($ta25->id, 3);
        $rankSem->hitungUlang($ta25->id, 5);

        app(RankingSnbpService::class)->hitungUlang($ta25->id);
    }

    private function buatSiswa(string $nis, string $nama, int $jurusanId, int $angkatan): Siswa
    {
        $user = User::firstOrCreate(
            ['username' => $nis],
            [
                'name' => $nama,
                'password' => Role::Siswa->defaultPassword(),
                'role' => Role::Siswa,
                'is_active' => true,
                'must_change_password' => true,
            ]
        );

        return Siswa::firstOrCreate(
            ['nis' => $nis],
            [
                'user_id' => $user->id,
                'nama' => $nama,
                'jurusan_id' => $jurusanId,
                'angkatan' => $angkatan,
                'status' => 'aktif',
            ]
        );
    }

    private function isiNilaiSemester(int $siswaId, int $taId, ?int $kelasId, int $semester, array $mapels, int $base): void
    {
        $offset = 0;
        foreach ($mapels as $m) {
            $nilai = min(100, max(0, $base + ($offset % 3) - 1));
            Nilai::updateOrCreate(
                [
                    'siswa_id' => $siswaId,
                    'mapel_id' => $m->id,
                    'semester' => $semester,
                    'tahun_ajaran_id' => $taId,
                ],
                [
                    'kelas_id' => $kelasId,
                    'nilai' => $nilai,
                ]
            );
            $offset++;
        }
    }
}
