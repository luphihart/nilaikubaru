<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthDanRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_pertama_langsung_ke_beranda_dan_tetap_bisa_ganti_password(): void
    {
        $admin = User::create([
            'name' => 'Admin Uji',
            'username' => 'adminuji',
            'password' => Role::Admin->defaultPassword(),
            'role' => Role::Admin,
            'is_active' => true,
            'must_change_password' => true,
        ]);

        $response = $this->post(route('login.proses'), [
            'username' => 'adminuji',
            'password' => 'admin123',
        ]);

        $response->assertRedirect(route('admin.beranda'));
        $this->assertAuthenticatedAs($admin);

        // Langsung bisa membuka beranda admin tanpa dipaksa ganti password
        $this->get(route('admin.beranda'))->assertOk();

        // Tetap bisa mengganti password secara sukarela
        $this->post(route('password.ganti.simpan'), [
            'password_lama' => 'admin123',
            'password' => 'rahasiaBaru99',
            'password_confirmation' => 'rahasiaBaru99',
        ])->assertRedirect(route('admin.beranda'));

        $admin->refresh();
        $this->assertFalse($admin->must_change_password);
        $this->assertTrue(Hash::check('rahasiaBaru99', $admin->password));
    }

    public function test_akun_nonaktif_ditolak_login(): void
    {
        User::create([
            'name' => 'BK Nonaktif',
            'username' => 'bk_off',
            'password' => Role::Bk->defaultPassword(),
            'role' => Role::Bk,
            'is_active' => false,
            'must_change_password' => false,
        ]);

        $response = $this->post(route('login.proses'), [
            'username' => 'bk_off',
            'password' => 'guru123',
        ]);

        $response->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_pembatasan_akses_berdasarkan_role(): void
    {
        $bk = User::create([
            'name' => 'Guru BK',
            'username' => 'bk1',
            'password' => 'sandiBaru123',
            'role' => Role::Bk,
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $siswa = User::create([
            'name' => 'Siswa 1',
            'username' => '24001',
            'password' => 'sandiBaru123',
            'role' => Role::Siswa,
            'is_active' => true,
            'must_change_password' => false,
        ]);

        // BK tidak boleh akses route admin (termasuk route tulis)
        $this->actingAs($bk)->get(route('admin.beranda'))->assertForbidden();
        $this->actingAs($bk)->post(route('admin.jurusan.store'), ['kode' => 'X', 'nama' => 'X'])->assertForbidden();
        $this->actingAs($bk)->get(route('bk.beranda'))->assertOk();

        // Siswa tidak boleh akses route admin maupun BK
        $this->actingAs($siswa)->get(route('admin.beranda'))->assertForbidden();
        $this->actingAs($siswa)->get(route('bk.beranda'))->assertForbidden();
        $this->actingAs($siswa)->get(route('siswa.beranda'))->assertOk();
    }
}
