<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatusImport;
use App\Enums\TipeImport;
use App\Models\ImportBatch;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\MapelKurikulum;
use App\Models\Nilai;
use App\Models\RankingSnbp;
use App\Models\RiwayatKelas;
use App\Models\Siswa;
use App\Models\SnbpMapelPrioritas;
use App\Models\SnbpSetting;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\Master\SiswaService;
use App\Services\Nilai\NilaiManualService;
use App\Services\Snbp\SnbpPengaturanService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditPerbaikanRegresiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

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
    }

    public function test_simpan_jadwal_snbp_tanpa_tanggal_buka_berhasil_dan_deadline_lewat_ditolak_saat_aktifkan(): void
    {
        $ta = TahunAjaran::create(['nama' => '2025/2026', 'tahun_mulai' => 2025, 'is_aktif' => true]);
        $setting = app(SnbpPengaturanService::class)->buatAtauAmbil($ta->id);

        // Simpan jadwal dengan tanggal_buka kosong (opsional) -> harus berhasil!
        $this->actingAs($this->admin)
            ->post(route('admin.snbp.jadwal', $setting), [
                'tanggal_buka' => '',
                'tanggal_tutup' => now()->addDays(5)->format('Y-m-d\TH:i'),
                'catatan' => 'Catatan uji',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('sukses');

        $this->assertNull($setting->fresh()->tanggal_buka);
        $this->assertNotNull($setting->fresh()->tanggal_tutup);

        // Bila deadline sudah lewat -> aktivasi ditolak
        $setting->update(['tanggal_tutup' => now()->subHour()]);
        $this->expectException(DomainException::class);
        app(SnbpPengaturanService::class)->ubahAktif($setting->fresh(), true);
    }

    public function test_input_nilai_siswa_pindahan_otomatis_memperbarui_ranking_snbp(): void
    {
        $this->actingAs($this->admin);

        $ta10 = TahunAjaran::create(['nama' => '2023/2024', 'tahun_mulai' => 2023, 'is_aktif' => false]);
        $ta11 = TahunAjaran::create(['nama' => '2024/2025', 'tahun_mulai' => 2024, 'is_aktif' => false]);
        $ta12 = TahunAjaran::create(['nama' => '2025/2026', 'tahun_mulai' => 2025, 'is_aktif' => true]);
        $tkj = Jurusan::create(['kode' => 'TKJ', 'nama' => 'TKJ', 'is_aktif' => true]);
        $k11 = Kelas::create(['tahun_ajaran_id' => $ta11->id, 'jurusan_id' => $tkj->id, 'tingkat' => 11, 'nama' => 'XI TKJ 1']);
        $k12 = Kelas::create(['tahun_ajaran_id' => $ta12->id, 'jurusan_id' => $tkj->id, 'tingkat' => 12, 'nama' => 'XII TKJ 1']);
        $mtk = Mapel::create(['kode' => 'MTK', 'nama' => 'Matematika', 'is_aktif' => true]);

        foreach ([10, 11, 12] as $t) {
            MapelKurikulum::create(['jurusan_id' => $tkj->id, 'tingkat' => $t, 'mapel_id' => $mtk->id, 'urutan' => 1, 'is_aktif' => true]);
        }

        // Periode SNBP sudah dibuat (status draft/buka)
        SnbpSetting::create(['tahun_ajaran_id' => $ta12->id, 'is_aktif' => false, 'status' => 'draft']);

        $pindahan = Siswa::create(['nis' => '23099', 'nama' => 'Pindahan', 'jurusan_id' => $tkj->id, 'angkatan' => 2023, 'status' => 'aktif']);
        RiwayatKelas::create(['siswa_id' => $pindahan->id, 'kelas_id' => $k11->id, 'tahun_ajaran_id' => $ta11->id]);
        RiwayatKelas::create(['siswa_id' => $pindahan->id, 'kelas_id' => $k12->id, 'tahun_ajaran_id' => $ta12->id]);

        // Isi nilai sem 3, 4, 5 secara reguler
        Nilai::create(['siswa_id' => $pindahan->id, 'mapel_id' => $mtk->id, 'semester' => 3, 'tahun_ajaran_id' => $ta11->id, 'kelas_id' => $k11->id, 'nilai' => 85]);
        Nilai::create(['siswa_id' => $pindahan->id, 'mapel_id' => $mtk->id, 'semester' => 4, 'tahun_ajaran_id' => $ta11->id, 'kelas_id' => $k11->id, 'nilai' => 85]);
        Nilai::create(['siswa_id' => $pindahan->id, 'mapel_id' => $mtk->id, 'semester' => 5, 'tahun_ajaran_id' => $ta12->id, 'kelas_id' => $k12->id, 'nilai' => 85]);

        // Admin lengkapi nilai sem 1 & 2 via NilaiManualService -> ranking_snbp harus otomatis terhitung lengkap!
        $manual = app(NilaiManualService::class);
        $manual->simpanNilaiPindahan($pindahan->id, $ta10->id, 1, [$mtk->id => 90]);
        $manual->simpanNilaiPindahan($pindahan->id, $ta10->id, 2, [$mtk->id => 90]);

        $rk = RankingSnbp::where('siswa_id', $pindahan->id)->where('tahun_ajaran_id', $ta12->id)->first();
        $this->assertNotNull($rk);
        $this->assertTrue($rk->is_lengkap);
        $this->assertEquals('87.0000', $rk->rata_rata_snbp);
    }

    public function test_ubah_status_siswa_menonaktifkan_akun_login(): void
    {
        $this->actingAs($this->admin);
        $tkj = Jurusan::create(['kode' => 'TKJ', 'nama' => 'TKJ', 'is_aktif' => true]);

        $service = app(SiswaService::class);
        $siswa = $service->buat([
            'nis' => '25055',
            'nisn' => null,
            'nama' => 'Siswa Keluar',
            'jenis_kelamin' => 'L',
            'jurusan_id' => $tkj->id,
            'angkatan' => 2025,
            'status' => 'aktif',
        ]);

        $this->assertTrue($siswa->user->fresh()->is_active);

        $service->perbarui($siswa, [
            'nis' => '25055',
            'nisn' => null,
            'nama' => 'Siswa Keluar',
            'jenis_kelamin' => 'L',
            'jurusan_id' => $tkj->id,
            'angkatan' => 2025,
            'status' => 'keluar',
        ]);

        $this->assertFalse($siswa->user->fresh()->is_active);
    }

    public function test_hapus_master_terpakai_tidak_error_500_dan_kuota_jurusan_asing_ditolak(): void
    {
        $ta = TahunAjaran::create(['nama' => '2025/2026', 'tahun_mulai' => 2025, 'is_aktif' => true]);
        $tkj = Jurusan::create(['kode' => 'TKJ', 'nama' => 'TKJ', 'is_aktif' => true]);
        $kelas = Kelas::create(['tahun_ajaran_id' => $ta->id, 'jurusan_id' => $tkj->id, 'tingkat' => 10, 'nama' => 'X TKJ 1']);
        $mapel = Mapel::create(['kode' => 'MTK', 'nama' => 'Matematika', 'is_aktif' => true]);

        // Kelas dipakai di import_batches -> hapus harus redirect error, bukan 500
        ImportBatch::create([
            'tipe' => TipeImport::Nilai,
            'tahun_ajaran_id' => $ta->id,
            'semester' => 1,
            'kelas_id' => $kelas->id,
            'jurusan_id' => $tkj->id,
            'tingkat' => 10,
            'nama_file' => 'uji.xls',
            'status' => StatusImport::Gagal,
            'total_baris' => 1,
            'total_error' => 1,
            'user_id' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.kelas.destroy', $kelas))
            ->assertRedirect()
            ->assertSessionHas('error');

        // Mapel dipakai di snbp_mapel_prioritas -> hapus harus redirect error, bukan 500
        $setting = SnbpSetting::create(['tahun_ajaran_id' => $ta->id, 'is_aktif' => false, 'status' => 'draft']);
        SnbpMapelPrioritas::create(['snbp_setting_id' => $setting->id, 'jurusan_id' => $tkj->id, 'mapel_id' => $mapel->id, 'urutan' => 1]);

        $this->actingAs($this->admin)
            ->delete(route('admin.mapel.destroy', $mapel))
            ->assertRedirect()
            ->assertSessionHas('error');

        // Kuota dengan jurusan_id tidak valid ditolak dengan DomainException
        $this->expectException(DomainException::class);
        app(SnbpPengaturanService::class)->simpanKuota($setting, [99999 => 10]);
    }
}
