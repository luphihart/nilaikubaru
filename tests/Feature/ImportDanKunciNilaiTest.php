<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatusImport;
use App\Models\AuditLog;
use App\Models\ImportBatch;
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
use App\Services\Import\ImportNilaiPklService;
use App\Services\Import\ImportNilaiService;
use App\Services\Nilai\KunciSemesterService;
use App\Services\Nilai\NilaiManualService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use Tests\TestCase;

class ImportDanKunciNilaiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private TahunAjaran $ta;

    private Jurusan $tkj;

    private Kelas $kelasX;

    private Mapel $mtk;

    private Mapel $bin;

    private Siswa $siswa1;

    private Siswa $siswa2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin',
            'username' => 'admin',
            'password' => 'rahasia123',
            'role' => Role::Admin,
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->actingAs($this->admin);

        $this->ta = TahunAjaran::create(['nama' => '2025/2026', 'tahun_mulai' => 2025, 'is_aktif' => true]);
        $this->tkj = Jurusan::create(['kode' => 'TKJ', 'nama' => 'TKJ', 'is_aktif' => true]);
        $this->kelasX = Kelas::create([
            'tahun_ajaran_id' => $this->ta->id,
            'jurusan_id' => $this->tkj->id,
            'tingkat' => 10,
            'nama' => 'X TKJ 1',
        ]);

        $this->mtk = Mapel::create(['kode' => 'MTK', 'nama' => 'Matematika', 'is_aktif' => true]);
        $this->bin = Mapel::create(['kode' => 'BIN', 'nama' => 'Bahasa Indonesia', 'is_aktif' => true]);

        MapelKurikulum::create(['jurusan_id' => $this->tkj->id, 'tingkat' => 10, 'mapel_id' => $this->mtk->id, 'urutan' => 1, 'is_aktif' => true]);
        MapelKurikulum::create(['jurusan_id' => $this->tkj->id, 'tingkat' => 10, 'mapel_id' => $this->bin->id, 'urutan' => 2, 'is_aktif' => true]);

        $this->siswa1 = Siswa::create(['nis' => '25001', 'nama' => 'Andi', 'jurusan_id' => $this->tkj->id, 'angkatan' => 2025, 'status' => 'aktif']);
        $this->siswa2 = Siswa::create(['nis' => '25002', 'nama' => 'Budi', 'jurusan_id' => $this->tkj->id, 'angkatan' => 2025, 'status' => 'aktif']);

        RiwayatKelas::create(['siswa_id' => $this->siswa1->id, 'kelas_id' => $this->kelasX->id, 'tahun_ajaran_id' => $this->ta->id]);
        RiwayatKelas::create(['siswa_id' => $this->siswa2->id, 'kelas_id' => $this->kelasX->id, 'tahun_ajaran_id' => $this->ta->id]);
    }

    private function buatFileXls(array $rows): string
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();

        foreach ($rows as $rIdx => $row) {
            foreach ($row as $cIdx => $val) {
                $col = Coordinate::stringFromColumnIndex($cIdx + 1);
                $baris = $rIdx + 1;
                if ($rIdx > 0 && $cIdx === 0 && $val !== null) {
                    $sheet->setCellValueExplicit("{$col}{$baris}", (string) $val, DataType::TYPE_STRING);
                } else {
                    $sheet->setCellValue("{$col}{$baris}", $val);
                }
            }
        }

        $path = tempnam(sys_get_temp_dir(), 'nilai_test_').'.xls';
        (new Xls($spreadsheet))->save($path);

        return $path;
    }

    public function test_import_nilai_berhasil_dan_konfirmasi_timpa(): void
    {
        $file = $this->buatFileXls([
            ['NIS', 'Nama', 'MTK', 'BIN'],
            ['25001', 'Andi', 85.5, 90],
            ['25002', 'Budi', 78, 82.25],
        ]);

        $service = app(ImportNilaiService::class);
        $res = $service->impor($file, 'nilai_x.xls', $this->ta->id, 1, 'kelas', $this->kelasX->id);

        $this->assertTrue($res->berhasil());
        $this->assertSame(4, Nilai::count());
        $this->assertSame(StatusImport::Berhasil, $res->batch->status);

        // Unggah ulang tanpa konfirmasi_timpa -> butuh_konfirmasi
        $file2 = $this->buatFileXls([
            ['NIS', 'Nama', 'MTK', 'BIN'],
            ['25001', 'Andi', 95, 92],
            ['25002', 'Budi', 80, 84],
        ]);
        $resKonfirm = $service->impor($file2, 'nilai_x_rev.xls', $this->ta->id, 1, 'kelas', $this->kelasX->id, null, false);
        $this->assertTrue($resKonfirm->butuhKonfirmasi());
        $this->assertSame(4, $resKonfirm->jumlahTimpa);
        $this->assertEquals('85.50', Nilai::where('siswa_id', $this->siswa1->id)->where('mapel_id', $this->mtk->id)->first()->nilai);

        // Unggah ulang dengan konfirmasi_timpa = true -> menimpa & catat audit timpa_nilai
        $resTimpa = $service->impor($file2, 'nilai_x_rev.xls', $this->ta->id, 1, 'kelas', $this->kelasX->id, null, true);
        $this->assertTrue($resTimpa->berhasil());
        $this->assertEquals('95.00', Nilai::where('siswa_id', $this->siswa1->id)->where('mapel_id', $this->mtk->id)->first()->nilai);
        $this->assertTrue(AuditLog::where('aksi', 'timpa_nilai')->exists());

        @unlink($file);
        @unlink($file2);
    }

    public function test_satu_sel_kosong_membatalkan_seluruh_import(): void
    {
        $file = $this->buatFileXls([
            ['NIS', 'Nama', 'MTK', 'BIN'],
            ['25001', 'Andi', 85, ''], // sel kosong!
            ['25002', 'Budi', 78, 82],
        ]);

        $res = app(ImportNilaiService::class)->impor($file, 'kosong.xls', $this->ta->id, 1, 'kelas', $this->kelasX->id);

        $this->assertSame('gagal', $res->status);
        $this->assertSame(0, Nilai::count()); // batal total (R-IMP-08)
        $this->assertSame(StatusImport::Gagal, ImportBatch::latest()->first()->status);
        $this->assertCount(1, $res->errors);
        $this->assertSame(2, $res->errors[0]['baris']);
        $this->assertStringContainsString('kosong', $res->errors[0]['alasan']);

        @unlink($file);
    }

    public function test_semua_error_dikumpulkan_sekaligus(): void
    {
        // Header asing (IPA), nilai > 100, lebih dari 2 desimal, NIS ganda, siswa 25002 tidak ada
        $file = $this->buatFileXls([
            ['NIS', 'Nama', 'MTK', 'BIN', 'IPA'],
            ['25001', 'Andi', 105, 80.125, 90],
            ['25001', 'Andi Duplikat', 80, 80, 90],
        ]);

        $res = app(ImportNilaiService::class)->impor($file, 'banyak_error.xls', $this->ta->id, 1, 'kelas', $this->kelasX->id);

        $this->assertSame('gagal', $res->status);
        $this->assertSame(0, Nilai::count());
        // Minimal ada error header asing, nilai > 100, > 2 desimal, NIS ganda, siswa 25002 belum tercantum
        $this->assertGreaterThanOrEqual(5, count($res->errors));

        @unlink($file);
    }

    public function test_kunci_semester_menolak_import_koreksi_dan_bisa_dibuka_admin(): void
    {
        $file = $this->buatFileXls([
            ['NIS', 'Nama', 'MTK', 'BIN'],
            ['25001', 'Andi', 85, 90],
            ['25002', 'Budi', 78, 82],
        ]);

        app(ImportNilaiService::class)->impor($file, 'awal.xls', $this->ta->id, 1, 'kelas', $this->kelasX->id);

        $kunciService = app(KunciSemesterService::class);
        $kunciService->kunci($this->ta->id, 1);
        $this->assertTrue($kunciService->isTerkunci($this->ta->id, 1));

        // Import ditolak saat terkunci
        $ditolakImport = false;
        try {
            app(ImportNilaiService::class)->impor($file, 'awal.xls', $this->ta->id, 1, 'kelas', $this->kelasX->id, null, true);
        } catch (DomainException $e) {
            $ditolakImport = true;
        }
        $this->assertTrue($ditolakImport);

        // Koreksi nilai ditolak saat terkunci
        $nilaiAndi = Nilai::where('siswa_id', $this->siswa1->id)->where('mapel_id', $this->mtk->id)->firstOrFail();
        $ditolakKoreksi = false;
        try {
            app(NilaiManualService::class)->koreksiNilai($nilaiAndi, 91, 'Salah ketik');
        } catch (DomainException $e) {
            $ditolakKoreksi = true;
        }
        $this->assertTrue($ditolakKoreksi);

        // Admin membuka kunci dengan alasan -> koreksi berhasil
        $kunciService->bukaKunci($this->ta->id, 1, 'Perbaikan nilai salah ketik');
        $this->assertTrue(AuditLog::where('aksi', 'buka_kunci_semester')->exists());

        app(NilaiManualService::class)->koreksiNilai($nilaiAndi, 91, 'Perbaikan nilai');
        $this->assertEquals('91.00', $nilaiAndi->fresh()->nilai);
        $this->assertTrue(AuditLog::where('aksi', 'koreksi_nilai')->exists());

        @unlink($file);
    }

    public function test_nilai_siswa_pindahan_disimpan_dengan_kelas_null(): void
    {
        $pindahan = Siswa::create([
            'nis' => '25099',
            'nama' => 'Cinta Pindahan',
            'jurusan_id' => $this->tkj->id,
            'angkatan' => 2025,
            'status' => 'aktif',
        ]);

        $jumlah = app(NilaiManualService::class)->simpanNilaiPindahan(
            $pindahan->id,
            $this->ta->id,
            1,
            [
                $this->mtk->id => '88.5',
                $this->bin->id => '90',
            ]
        );

        $this->assertSame(2, $jumlah);
        $baris = Nilai::where('siswa_id', $pindahan->id)->get();
        $this->assertCount(2, $baris);
        $this->assertNull($baris[0]->kelas_id);
        $this->assertTrue(AuditLog::where('aksi', 'input_nilai_pindahan')->exists());
    }

    public function test_import_nilai_pkl_semester_6_dan_kunci(): void
    {
        $kelasXii = Kelas::create([
            'tahun_ajaran_id' => $this->ta->id,
            'jurusan_id' => $this->tkj->id,
            'tingkat' => 12,
            'nama' => 'XII TKJ 1',
        ]);
        $siswaXii = Siswa::create(['nis' => '23001', 'nama' => 'Dedi XII', 'jurusan_id' => $this->tkj->id, 'angkatan' => 2023, 'status' => 'aktif']);
        RiwayatKelas::create(['siswa_id' => $siswaXii->id, 'kelas_id' => $kelasXii->id, 'tahun_ajaran_id' => $this->ta->id]);

        $file = $this->buatFileXls([
            ['NIS', 'Nama', 'Nilai', 'Tempat PKL', 'Keterangan'],
            ['23001', 'Dedi XII', 92.5, 'PT Telkom', 'Sangat baik'],
        ]);

        $res = app(ImportNilaiPklService::class)->impor($file, 'pkl.xls', $this->ta->id, 'kelas', $kelasXii->id);
        $this->assertTrue($res->berhasil());
        $this->assertEquals('92.50', NilaiPkl::where('siswa_id', $siswaXii->id)->first()->nilai);

        // Kunci semester 6 menolak import PKL berikutnya
        app(KunciSemesterService::class)->kunci($this->ta->id, 6);
        $this->expectException(DomainException::class);
        app(ImportNilaiPklService::class)->impor($file, 'pkl.xls', $this->ta->id, 'kelas', $kelasXii->id, null, true);

        @unlink($file);
    }

    public function test_unduh_template_tanpa_kelas_tidak_404_dan_template_valid_berhasil(): void
    {
        // Tanpa kelas_id -> redirect dengan pesan error ramah (bukan 404)
        $this->get(route('admin.import-nilai.template', [
            'tahun_ajaran_id' => $this->ta->id,
            'semester' => 1,
            'cakupan' => 'kelas',
            'kelas_id' => '',
        ]))->assertRedirect(route('admin.import-nilai.index'))
            ->assertSessionHas('error');

        // Dengan kelas valid -> 200 Excel download
        $this->get(route('admin.import-nilai.template', [
            'tahun_ajaran_id' => $this->ta->id,
            'semester' => 1,
            'cakupan' => 'kelas',
            'kelas_id' => $this->kelasX->id,
        ]))->assertOk()
            ->assertHeader('content-type', 'application/vnd.ms-excel');
    }

    public function test_import_nilai_cakupan_semua_jurusan_lintas_kurikulum(): void
    {
        // Tambah jurusan RPL dengan mapel umum (MTK) + mapel kejuruan khusus (PBO)
        $rpl = Jurusan::create(['kode' => 'RPL', 'nama' => 'Rekayasa Perangkat Lunak', 'is_aktif' => true]);
        $pbo = Mapel::create(['kode' => 'PBO', 'nama' => 'Pemrograman Berorientasi Objek', 'is_aktif' => true]);

        MapelKurikulum::create(['jurusan_id' => $rpl->id, 'tingkat' => 10, 'mapel_id' => $this->mtk->id, 'urutan' => 1, 'is_aktif' => true]);
        MapelKurikulum::create(['jurusan_id' => $rpl->id, 'tingkat' => 10, 'mapel_id' => $pbo->id, 'urutan' => 2, 'is_aktif' => true]);

        $kelasRpl = Kelas::create([
            'tahun_ajaran_id' => $this->ta->id,
            'jurusan_id' => $rpl->id,
            'tingkat' => 10,
            'nama' => 'X RPL 1',
        ]);
        $siswaRpl = Siswa::create(['nis' => '25099', 'nama' => 'Eka RPL', 'jurusan_id' => $rpl->id, 'angkatan' => 2025, 'status' => 'aktif']);
        RiwayatKelas::create(['siswa_id' => $siswaRpl->id, 'kelas_id' => $kelasRpl->id, 'tahun_ajaran_id' => $this->ta->id]);

        // Unduh template cakupan semua jurusan -> 200 Excel
        $this->get(route('admin.import-nilai.template', [
            'tahun_ajaran_id' => $this->ta->id,
            'semester' => 1,
            'cakupan' => 'semua',
        ]))->assertOk()
            ->assertHeader('content-type', 'application/vnd.ms-excel');

        // Impor lintas TKJ (MTK, BIN) & RPL (MTK, PBO): mapel di luar kurikulum jurusan siswa boleh kosong / '-'
        $file = $this->buatFileXls([
            ['NIS', 'Nama', 'MTK', 'BIN', 'PBO'],
            ['25001', 'Ani', 85, 90, ''],
            ['25002', 'Budi', 78, 82, '-'],
            ['25099', 'Eka RPL', 88, '', 92],
        ]);

        $res = app(ImportNilaiService::class)->impor($file, 'semua_jurusan.xls', $this->ta->id, 1, 'semua');
        @unlink($file);

        $this->assertTrue($res->berhasil());
        $this->assertEquals(3, $res->jumlahSiswa);
        $this->assertNull($res->batch->kelas_id);
        $this->assertNull($res->batch->jurusan_id);

        // Nilai tersimpan sesuai mapel masing-masing jurusan (tidak membuat nilai kosong untuk mapel jurusan lain)
        $this->assertEquals(2, Nilai::where('siswa_id', $this->siswa1->id)->count());
        $this->assertEquals(2, Nilai::where('siswa_id', $siswaRpl->id)->count());
        $this->assertEquals('92.00', Nilai::where('siswa_id', $siswaRpl->id)->where('mapel_id', $pbo->id)->value('nilai'));
    }
}
