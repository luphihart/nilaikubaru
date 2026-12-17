<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\MapelKurikulum;
use App\Models\RiwayatKelas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\Import\ImportKelasService;
use App\Services\Import\ImportRiwayatKelasService;
use App\Services\Import\ImportSiswaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use Tests\TestCase;

class MasterDataDanKurikulumTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Administrator',
            'username' => 'admin',
            'password' => 'sandiAdmin99',
            'role' => Role::Admin,
            'is_active' => true,
            'must_change_password' => false,
        ]);
    }

    public function test_hanya_satu_tahun_ajaran_aktif(): void
    {
        $ta1 = TahunAjaran::create(['nama' => '2024/2025', 'tahun_mulai' => 2024, 'is_aktif' => true]);

        $this->actingAs($this->admin)
            ->post(route('admin.tahun-ajaran.store'), [
                'nama' => '2025/2026',
                'tahun_mulai' => 2025,
                'is_aktif' => '1',
            ])
            ->assertRedirect(route('admin.tahun-ajaran.index'));

        $this->assertFalse($ta1->fresh()->is_aktif);
        $this->assertTrue(TahunAjaran::where('nama', '2025/2026')->first()->is_aktif);
    }

    public function test_tambah_siswa_otomatis_membuat_akun_dengan_password_awal(): void
    {
        $jurusan = Jurusan::create(['kode' => 'TKJ', 'nama' => 'Teknik Komputer', 'is_aktif' => true]);

        $this->actingAs($this->admin)
            ->post(route('admin.siswa.store'), [
                'nis' => '25001',
                'nisn' => '0081234567',
                'nama' => 'Rina Putri',
                'jenis_kelamin' => 'P',
                'jurusan_id' => $jurusan->id,
                'angkatan' => 2025,
                'status' => 'aktif',
            ])
            ->assertRedirect(route('admin.siswa.index'));

        $siswa = Siswa::with('user')->where('nis', '25001')->firstOrFail();
        $this->assertNotNull($siswa->user);
        $this->assertSame('25001', $siswa->user->username);
        $this->assertSame(Role::Siswa, $siswa->user->role);
        $this->assertTrue($siswa->user->must_change_password);
        $this->assertTrue(Hash::check('siswa123', $siswa->user->password));
        $this->assertTrue(AuditLog::where('aksi', 'create')->where('target_id', $siswa->id)->exists());

        // Reset password
        $siswa->user->update(['password' => 'sudahDiganti123', 'must_change_password' => false]);

        $this->actingAs($this->admin)
            ->post(route('admin.siswa.reset-password', $siswa))
            ->assertRedirect(route('admin.siswa.index'));

        $siswa->user->refresh();
        $this->assertTrue($siswa->user->must_change_password);
        $this->assertTrue(Hash::check('siswa123', $siswa->user->password));
    }

    public function test_kurikulum_urutan_dan_salin(): void
    {
        $tkj = Jurusan::create(['kode' => 'TKJ', 'nama' => 'TKJ', 'is_aktif' => true]);
        $rpl = Jurusan::create(['kode' => 'RPL', 'nama' => 'RPL', 'is_aktif' => true]);

        $mtk = Mapel::create(['kode' => 'MTK', 'nama' => 'Matematika', 'is_aktif' => true]);
        $bin = Mapel::create(['kode' => 'BIN', 'nama' => 'Bahasa Indonesia', 'is_aktif' => true]);

        $this->actingAs($this->admin)->post(route('admin.kurikulum.store'), [
            'jurusan_id' => $tkj->id,
            'tingkat' => 10,
            'mapel_id' => $mtk->id,
        ]);

        $this->actingAs($this->admin)->post(route('admin.kurikulum.store'), [
            'jurusan_id' => $tkj->id,
            'tingkat' => 10,
            'mapel_id' => $bin->id,
        ]);

        $itemBin = MapelKurikulum::where('jurusan_id', $tkj->id)->where('mapel_id', $bin->id)->firstOrFail();
        $this->assertSame(2, $itemBin->urutan);

        // Geser BIN naik ke urutan 1
        $this->actingAs($this->admin)->post(route('admin.kurikulum.geser', $itemBin), ['arah' => 'naik']);
        $this->assertSame(1, $itemBin->fresh()->urutan);

        // Salin dari X TKJ ke X RPL
        $this->actingAs($this->admin)->post(route('admin.kurikulum.salin'), [
            'sumber_jurusan_id' => $tkj->id,
            'sumber_tingkat' => 10,
            'target_jurusan_id' => $rpl->id,
            'target_tingkat' => 10,
        ]);

        $this->assertSame(2, MapelKurikulum::where('jurusan_id', $rpl->id)->where('tingkat', 10)->count());
    }

    public function test_riwayat_kelas_kenaikan_tinggal_kelas_dan_validasi_jurusan(): void
    {
        $tkj = Jurusan::create(['kode' => 'TKJ', 'nama' => 'TKJ', 'is_aktif' => true]);
        $rpl = Jurusan::create(['kode' => 'RPL', 'nama' => 'RPL', 'is_aktif' => true]);

        $ta1 = TahunAjaran::create(['nama' => '2024/2025', 'tahun_mulai' => 2024, 'is_aktif' => false]);
        $ta2 = TahunAjaran::create(['nama' => '2025/2026', 'tahun_mulai' => 2025, 'is_aktif' => true]);

        $kelasX1 = Kelas::create(['tahun_ajaran_id' => $ta1->id, 'jurusan_id' => $tkj->id, 'tingkat' => 10, 'nama' => 'X TKJ 1']);
        $kelasXI1 = Kelas::create(['tahun_ajaran_id' => $ta2->id, 'jurusan_id' => $tkj->id, 'tingkat' => 11, 'nama' => 'XI TKJ 1']);
        $kelasXUlang = Kelas::create(['tahun_ajaran_id' => $ta2->id, 'jurusan_id' => $tkj->id, 'tingkat' => 10, 'nama' => 'X TKJ 1']);
        $kelasRpl = Kelas::create(['tahun_ajaran_id' => $ta2->id, 'jurusan_id' => $rpl->id, 'tingkat' => 10, 'nama' => 'X RPL 1']);

        $siswaNaik = Siswa::create(['nis' => '24001', 'nama' => 'Budi', 'jurusan_id' => $tkj->id, 'angkatan' => 2024, 'status' => 'aktif']);
        $siswaTinggal = Siswa::create(['nis' => '24002', 'nama' => 'Andi', 'jurusan_id' => $tkj->id, 'angkatan' => 2024, 'status' => 'aktif']);

        // Tahun ajaran 1: keduanya di X TKJ 1
        $this->actingAs($this->admin)->post(route('admin.riwayat-kelas.store'), [
            'kelas_id' => $kelasX1->id,
            'siswa_ids' => [$siswaNaik->id, $siswaTinggal->id],
        ])->assertSessionHas('sukses');

        // Tahun ajaran 2: Budi naik ke XI TKJ 1, Andi tinggal kelas di X TKJ 1 (TA baru)
        $this->actingAs($this->admin)->post(route('admin.riwayat-kelas.store'), [
            'kelas_id' => $kelasXI1->id,
            'siswa_ids' => [$siswaNaik->id],
        ])->assertSessionHas('sukses');

        $this->actingAs($this->admin)->post(route('admin.riwayat-kelas.store'), [
            'kelas_id' => $kelasXUlang->id,
            'siswa_ids' => [$siswaTinggal->id],
        ])->assertSessionHas('sukses');

        // Riwayat lama tidak tertimpa (masing-masing punya 2 baris)
        $this->assertSame(2, RiwayatKelas::where('siswa_id', $siswaNaik->id)->count());
        $this->assertSame(2, RiwayatKelas::where('siswa_id', $siswaTinggal->id)->count());

        // Siswa jurusan TKJ tidak boleh ditempatkan ke kelas RPL (R-AKD-05)
        $siswaBaru = Siswa::create(['nis' => '25009', 'nama' => 'Citra', 'jurusan_id' => $tkj->id, 'angkatan' => 2025, 'status' => 'aktif']);
        $this->actingAs($this->admin)->post(route('admin.riwayat-kelas.store'), [
            'kelas_id' => $kelasRpl->id,
            'siswa_ids' => [$siswaBaru->id],
        ])->assertSessionHas('error');

        $this->assertSame(0, RiwayatKelas::where('siswa_id', $siswaBaru->id)->count());
    }

    public function test_ubah_data_kelas_berhasil(): void
    {
        $ta = TahunAjaran::create(['nama' => '2026/2027', 'tahun_mulai' => 2026, 'is_aktif' => true]);
        $dkv = Jurusan::create(['kode' => 'DKV', 'nama' => 'Desain Komunikasi Visual', 'is_aktif' => true]);
        $dpib = Jurusan::create(['kode' => 'DPIB', 'nama' => 'DPIB', 'is_aktif' => true]);

        $kelas = Kelas::create([
            'tahun_ajaran_id' => $ta->id,
            'jurusan_id' => $dkv->id,
            'tingkat' => 12,
            'nama' => 'XII-B2',
            'wali_kelas' => null,
        ]);

        $this->actingAs($this->admin)
            ->put(route('admin.kelas.update', $kelas), [
                'tahun_ajaran_id' => $ta->id,
                'jurusan_id' => $dpib->id,
                'tingkat' => 12,
                'nama' => 'XII-B2',
                'wali_kelas' => 'Ibu Sari',
            ])
            ->assertRedirect(route('admin.kelas.index', ['tahun_ajaran_id' => $ta->id]));

        $kelas->refresh();
        $this->assertSame($dpib->id, $kelas->jurusan_id);
        $this->assertSame('Ibu Sari', $kelas->wali_kelas);
    }

    public function test_import_kelas_dari_excel_berhasil_dan_validasi_error(): void
    {
        $ta = TahunAjaran::create(['nama' => '2026/2027', 'tahun_mulai' => 2026, 'is_aktif' => true]);
        Jurusan::create(['kode' => 'DKV', 'nama' => 'DKV', 'is_aktif' => true]);
        Jurusan::create(['kode' => 'DPIB', 'nama' => 'DPIB', 'is_aktif' => true]);

        // Unduh template kelas berhasil (200)
        $this->actingAs($this->admin)
            ->get(route('admin.kelas.template', ['tahun_ajaran_id' => $ta->id]))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.ms-excel');

        // Buat file valid (menerima 10/11/12 maupun Romawi XII)
        $ss = new Spreadsheet;
        $sheet = $ss->getActiveSheet();
        $sheet->fromArray([
            ['Kode Jurusan', 'Tingkat', 'Nama Kelas', 'Wali Kelas'],
            ['DKV', 'XII', 'XII-D1', 'Pak Adi'],
            ['DPIB', 11, 'XI-B1', ''],
        ]);
        $path = tempnam(sys_get_temp_dir(), 'kelas_ok_').'.xls';
        (new Xls($ss))->save($path);

        $this->actingAs($this->admin);
        $hasil = app(ImportKelasService::class)->impor($path, $ta->id);
        $this->assertTrue($hasil['berhasil']);
        $this->assertSame(2, $hasil['jumlah']);
        $this->assertSame(12, Kelas::where('nama', 'XII-D1')->firstOrFail()->tingkat);
        $this->assertSame('Pak Adi', Kelas::where('nama', 'XII-D1')->firstOrFail()->wali_kelas);
        @unlink($path);

        // Buat file dengan error -> batal total
        $ssErr = new Spreadsheet;
        $ssErr->getActiveSheet()->fromArray([
            ['Kode Jurusan', 'Tingkat', 'Nama Kelas', 'Wali Kelas'],
            ['TIDAKADA', 15, '', ''],
        ]);
        $pathErr = tempnam(sys_get_temp_dir(), 'kelas_err_').'.xls';
        (new Xls($ssErr))->save($pathErr);

        $hasilErr = app(ImportKelasService::class)->impor($pathErr, $ta->id);
        $this->assertFalse($hasilErr['berhasil']);
        $this->assertCount(3, $hasilErr['errors']);
        $this->assertSame(2, Kelas::where('tahun_ajaran_id', $ta->id)->count());
        @unlink($pathErr);
    }

    public function test_import_siswa_dari_excel_otomatis_buat_akun_dan_validasi_error(): void
    {
        Jurusan::create(['kode' => 'DKV', 'nama' => 'DKV', 'is_aktif' => true]);

        // Unduh template siswa berhasil (200)
        $this->actingAs($this->admin)
            ->get(route('admin.siswa.template'))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.ms-excel');

        // Import valid
        $ss = new Spreadsheet;
        $ss->getActiveSheet()->fromArray([
            ['NIS', 'NISN', 'Nama', 'Jenis Kelamin', 'Kode Jurusan', 'Angkatan', 'Status'],
            ['26001', '0081111111', 'Nadia Putri', 'Perempuan', 'DKV', 2026, 'aktif'],
            ['26002', '', 'Raka Pratama', 'L', 'DKV', 2026, ''],
        ]);
        $path = tempnam(sys_get_temp_dir(), 'siswa_ok_').'.xls';
        (new Xls($ss))->save($path);

        $this->actingAs($this->admin);
        $hasil = app(ImportSiswaService::class)->impor($path, 'siswa.xls');
        $this->assertTrue($hasil['berhasil']);
        $this->assertSame(2, $hasil['baru']);

        $nadia = Siswa::with('user')->where('nis', '26001')->firstOrFail();
        $this->assertSame('P', $nadia->jenis_kelamin->value);
        $this->assertNotNull($nadia->user);
        $this->assertTrue(Hash::check('siswa123', $nadia->user->password));
        $this->assertTrue($nadia->user->must_change_password);
        @unlink($path);

        // Import dengan error -> batal total
        $ssErr = new Spreadsheet;
        $ssErr->getActiveSheet()->fromArray([
            ['NIS', 'NISN', 'Nama', 'Jenis Kelamin', 'Kode Jurusan', 'Angkatan', 'Status'],
            ['26003', '', '', 'X', 'TIDAKADA', 'bukan_tahun', 'status_asing'],
        ]);
        $pathErr = tempnam(sys_get_temp_dir(), 'siswa_err_').'.xls';
        (new Xls($ssErr))->save($pathErr);

        $hasilErr = app(ImportSiswaService::class)->impor($pathErr, 'siswa_err.xls');
        $this->assertFalse($hasilErr['berhasil']);
        $this->assertGreaterThanOrEqual(5, count($hasilErr['errors']));
        $this->assertNull(Siswa::where('nis', '26003')->first());
        @unlink($pathErr);
    }

    public function test_penempatan_kelas_excel_dan_naik_kelas_1_klik(): void
    {
        $ta1 = TahunAjaran::create(['nama' => '2025/2026', 'tahun_mulai' => 2025, 'is_aktif' => false]);
        $ta2 = TahunAjaran::create(['nama' => '2026/2027', 'tahun_mulai' => 2026, 'is_aktif' => true]);
        $dpib = Jurusan::create(['kode' => 'DPIB', 'nama' => 'DPIB', 'is_aktif' => true]);

        $xiB1 = Kelas::create(['tahun_ajaran_id' => $ta1->id, 'jurusan_id' => $dpib->id, 'tingkat' => 11, 'nama' => 'XI-B1']);
        $xiiB1 = Kelas::create(['tahun_ajaran_id' => $ta2->id, 'jurusan_id' => $dpib->id, 'tingkat' => 12, 'nama' => 'XII-B1']);
        $xiiB2 = Kelas::create(['tahun_ajaran_id' => $ta2->id, 'jurusan_id' => $dpib->id, 'tingkat' => 12, 'nama' => 'XII-B2']);

        $s1 = Siswa::create(['nis' => '17001', 'nama' => 'Siswa 1', 'jurusan_id' => $dpib->id, 'angkatan' => 2024, 'status' => 'aktif']);
        $s2 = Siswa::create(['nis' => '17002', 'nama' => 'Siswa 2', 'jurusan_id' => $dpib->id, 'angkatan' => 2024, 'status' => 'aktif']);
        $s3 = Siswa::create(['nis' => '17003', 'nama' => 'Siswa 3', 'jurusan_id' => $dpib->id, 'angkatan' => 2024, 'status' => 'aktif']);

        // 1. Unduh template penempatan berhasil
        $this->actingAs($this->admin)
            ->get(route('admin.riwayat-kelas.template', ['tahun_ajaran_id' => $ta1->id]))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.ms-excel');

        // 2. Import penempatan massal via Excel untuk TA 1
        $ss = new Spreadsheet;
        $ss->getActiveSheet()->fromArray([
            ['NIS', 'Nama Siswa', 'Jurusan', 'Nama Kelas'],
            ['17001', 'Siswa 1', 'DPIB', 'XI-B1'],
            ['17002', 'Siswa 2', 'DPIB', 'XI-B1'],
        ]);
        $path = tempnam(sys_get_temp_dir(), 'rk_ok_').'.xls';
        (new Xls($ss))->save($path);

        $hasil = app(ImportRiwayatKelasService::class)->impor($path, $ta1->id);
        $this->assertTrue($hasil['berhasil']);
        $this->assertSame(2, $hasil['jumlah']);
        @unlink($path);

        // 3. Naik kelas 1 klik dari XI-B1 (TA 1) ke XII-B1 (TA 2)
        $this->actingAs($this->admin)
            ->post(route('admin.riwayat-kelas.naik-dari-kelas'), [
                'kelas_asal_id' => $xiB1->id,
                'kelas_tujuan_id' => $xiiB1->id,
            ])
            ->assertSessionHas('sukses');

        $this->assertSame(2, RiwayatKelas::where('kelas_id', $xiiB1->id)->count());
        // Riwayat lama tetap terjaga
        $this->assertSame(2, RiwayatKelas::where('kelas_id', $xiB1->id)->count());

        // 4. Import s3 ke XII-B2 via format ringkas (NIS, Nama Kelas)
        $ss2 = new Spreadsheet;
        $ss2->getActiveSheet()->fromArray([
            ['NIS', 'Nama Kelas'],
            ['17003', 'XII-B2'],
        ]);
        $path2 = tempnam(sys_get_temp_dir(), 'rk_ok2_').'.xls';
        (new Xls($ss2))->save($path2);

        $hasil2 = app(ImportRiwayatKelasService::class)->impor($path2, $ta2->id);
        $this->assertTrue($hasil2['berhasil']);
        $this->assertSame(1, $hasil2['jumlah']);
        $this->assertSame(1, RiwayatKelas::where('kelas_id', $xiiB2->id)->count());
        @unlink($path2);
    }
}
