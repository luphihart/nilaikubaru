<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatusSiswa;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\MapelKurikulum;
use App\Models\Nilai;
use App\Models\PengaturanSekolah;
use App\Models\RiwayatKelas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class PengaturanWaliKelasKktpTest extends TestCase
{
    use RefreshDatabase;

    private function buatAdmin(): User
    {
        return User::create([
            'name' => 'Admin Uji',
            'username' => 'admin_uji',
            'password' => 'rahasia123',
            'role' => Role::Admin,
            'is_active' => true,
            'must_change_password' => false,
        ]);
    }

    public function test_admin_mengatur_identitas_sekolah_dan_tampil_di_login_serta_beranda(): void
    {
        PengaturanSekolah::bersihkanCache();
        $admin = $this->buatAdmin();

        $this->actingAs($admin)
            ->put(route('admin.pengaturan.update'), [
                'nama_sekolah' => 'SMK Negeri 7 Nusantara',
                'kktp' => '78',
            ])
            ->assertRedirect(route('admin.pengaturan.index'))
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('pengaturan_sekolah', [
            'nama_sekolah' => 'SMK Negeri 7 Nusantara',
            'kktp' => 78.00,
        ]);

        // Tampil di beranda admin
        $this->actingAs($admin)
            ->get(route('admin.beranda'))
            ->assertOk()
            ->assertSee('SMK Negeri 7 Nusantara');

        // Tampil di halaman login
        auth()->logout();
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('SMK Negeri 7 Nusantara');
    }

    public function test_wali_kelas_hanya_bisa_melihat_nilai_kelas_yang_diampu_dan_penanda_kktp_muncul(): void
    {
        PengaturanSekolah::bersihkanCache();
        PengaturanSekolah::ambil()->update(['kktp' => 75.00]);
        PengaturanSekolah::bersihkanCache();

        $admin = $this->buatAdmin();

        $ta = TahunAjaran::create(['nama' => '2026/2027', 'tahun_mulai' => 2026, 'is_aktif' => true]);
        $jur = Jurusan::create(['kode' => 'TKJ', 'nama' => 'Teknik Komputer Jaringan', 'is_aktif' => true]);
        $mapel = Mapel::create(['kode' => 'MTK', 'nama' => 'Matematika', 'is_aktif' => true]);
        MapelKurikulum::create([
            'jurusan_id' => $jur->id,
            'tingkat' => 10,
            'mapel_id' => $mapel->id,
            'urutan' => 1,
            'is_aktif' => true,
        ]);

        // Buat akun wali kelas lewat controller admin
        $this->actingAs($admin)
            ->post(route('admin.pengguna.store'), [
                'name' => 'Bu Sari',
                'username' => 'walas_sari',
                'role' => Role::WaliKelas->value,
            ])
            ->assertRedirect(route('admin.pengguna.index'));

        $waliKelas = User::where('username', 'walas_sari')->firstOrFail();
        $waliKelas->update(['must_change_password' => false]);

        $kelasAmpu = Kelas::create([
            'tahun_ajaran_id' => $ta->id,
            'jurusan_id' => $jur->id,
            'tingkat' => 10,
            'nama' => 'X TKJ 1',
            'wali_kelas_user_id' => $waliKelas->id,
            'wali_kelas' => 'Bu Sari',
        ]);

        $kelasLain = Kelas::create([
            'tahun_ajaran_id' => $ta->id,
            'jurusan_id' => $jur->id,
            'tingkat' => 10,
            'nama' => 'X TKJ 2',
        ]);

        $userSiswa = User::create([
            'name' => 'Budi Santoso',
            'username' => '10001',
            'password' => 'siswa123',
            'role' => Role::Siswa,
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $siswa = Siswa::create([
            'user_id' => $userSiswa->id,
            'nis' => '10001',
            'nama' => 'Budi Santoso',
            'jurusan_id' => $jur->id,
            'angkatan' => 2026,
            'status' => StatusSiswa::Aktif,
        ]);

        RiwayatKelas::create([
            'siswa_id' => $siswa->id,
            'kelas_id' => $kelasAmpu->id,
            'tahun_ajaran_id' => $ta->id,
        ]);

        Nilai::create([
            'siswa_id' => $siswa->id,
            'kelas_id' => $kelasAmpu->id,
            'tahun_ajaran_id' => $ta->id,
            'semester' => 1,
            'mapel_id' => $mapel->id,
            'nilai' => 68.50,
            'sumber' => 'manual',
        ]);

        // Wali kelas bisa buka beranda & nilai kelas ampu + melihat penanda di bawah KKTP
        $this->actingAs($waliKelas)
            ->get(route('wali-kelas.beranda'))
            ->assertOk()
            ->assertSee('X TKJ 1')
            ->assertDontSee('X TKJ 2');

        $this->actingAs($waliKelas)
            ->get(route('wali-kelas.nilai.index', ['kelas_id' => $kelasAmpu->id, 'semester' => 1]))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('68,50')
            ->assertSee('1 nilai di bawah KKTP');

        // Wali kelas ditolak 403 saat mencoba melihat kelas lain
        $this->actingAs($waliKelas)
            ->get(route('wali-kelas.nilai.index', ['kelas_id' => $kelasLain->id, 'semester' => 1]))
            ->assertForbidden();

        // Wali kelas ditolak 403 saat mencoba mengakses halaman admin
        $this->actingAs($waliKelas)
            ->get(route('admin.beranda'))
            ->assertForbidden();

        // Siswa juga melihat badge "Di bawah KKTP" pada nilai 68,50
        $this->actingAs($userSiswa)
            ->get(route('siswa.nilai.index', ['tab' => 1]))
            ->assertOk()
            ->assertSee('Di bawah KKTP')
            ->assertSee('68,50');
    }

    public function test_import_pengguna_dari_excel_berhasil_dan_validasi_error_atomik(): void
    {
        $admin = $this->buatAdmin();

        // Unduh template
        $this->actingAs($admin)
            ->get(route('admin.pengguna.template'))
            ->assertOk();

        // 1. File valid (Wali Kelas + Guru BK)
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['Nama Lengkap', 'Username', 'Role', 'Email'],
            ['Pak Joko', 'walas_joko', 'wali_kelas', 'joko@sekolah.sch.id'],
            ['Bu Rina', 'bk_rina', 'Guru BK', ''],
        ]);
        $pathValid = tempnam(sys_get_temp_dir(), 'usr_ok_').'.xlsx';
        (new Xlsx($spreadsheet))->save($pathValid);

        $this->actingAs($admin)
            ->post(route('admin.pengguna.impor'), [
                'file' => new UploadedFile($pathValid, 'pengguna.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true),
            ])
            ->assertRedirect(route('admin.pengguna.index'))
            ->assertSessionHas('sukses');

        @unlink($pathValid);

        $this->assertDatabaseHas('users', ['username' => 'walas_joko', 'role' => Role::WaliKelas->value]);
        $this->assertDatabaseHas('users', ['username' => 'bk_rina', 'role' => Role::Bk->value]);

        // 2. File dengan error (duplikat username + role siswa ditolak) -> atomik batal semua
        $spErr = new Spreadsheet;
        $spErr->getActiveSheet()->fromArray([
            ['Nama Lengkap', 'Username', 'Role', 'Email'],
            ['Akun Baru Sah', 'walas_baru', 'wali_kelas', ''],
            ['Duplikat', 'walas_joko', 'siswa', ''],
        ]);
        $pathErr = tempnam(sys_get_temp_dir(), 'usr_err_').'.xlsx';
        (new Xlsx($spErr))->save($pathErr);

        $this->actingAs($admin)
            ->post(route('admin.pengguna.impor'), [
                'file' => new UploadedFile($pathErr, 'pengguna_err.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true),
            ])
            ->assertRedirect(route('admin.pengguna.index'))
            ->assertSessionHas('import_pengguna_errors');

        @unlink($pathErr);

        $this->assertDatabaseMissing('users', ['username' => 'walas_baru']);
    }
}
