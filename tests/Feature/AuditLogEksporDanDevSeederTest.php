<?php

namespace Tests\Feature;

use App\Models\RankingSnbp;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Database\Seeders\DevSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogEksporDanDevSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_dev_seeder_ekspor_ranking_audit_log_dan_grafik_siswa(): void
    {
        $this->seed(DevSeeder::class);

        $admin = User::where('username', 'admin')->firstOrFail();
        $bk = User::where('username', 'bk')->firstOrFail();
        $rina = Siswa::with('user')->where('nis', '23001')->firstOrFail();
        $pindahan = Siswa::where('nis', '23099')->firstOrFail();
        $ta25 = TahunAjaran::where('nama', '2025/2026')->firstOrFail();

        // Bypass wajib ganti password untuk uji halaman
        $admin->update(['must_change_password' => false]);
        $bk->update(['must_change_password' => false]);
        $rina->user->update(['must_change_password' => false]);

        // Siswa pindahan & reguler lengkap dan masuk ranking SNBP
        $this->assertTrue(RankingSnbp::where('siswa_id', $rina->id)->where('tahun_ajaran_id', $ta25->id)->firstOrFail()->is_lengkap);
        $this->assertTrue(RankingSnbp::where('siswa_id', $pindahan->id)->where('tahun_ajaran_id', $ta25->id)->firstOrFail()->is_lengkap);

        // Audit log hanya untuk admin (BK & siswa ditolak 403)
        $this->actingAs($admin)->get(route('admin.audit-log.index'))->assertOk();
        $this->actingAs($bk)->get(route('admin.audit-log.index'))->assertForbidden();
        $this->actingAs($rina->user)->get(route('admin.audit-log.index'))->assertForbidden();

        // Ekspor ranking semester oleh Admin & Guru BK berhasil
        $this->actingAs($admin)->get(route('admin.ranking.ekspor', ['tahun_ajaran_id' => $ta25->id, 'semester' => 5]))->assertOk();
        $this->actingAs($bk)->get(route('bk.ranking.ekspor', ['tahun_ajaran_id' => $ta25->id, 'semester' => 5]))->assertOk();

        // Grafik perkembangan nilai tampil di halaman Peringkat Siswa
        $this->actingAs($rina->user)
            ->get(route('siswa.peringkat.index'))
            ->assertOk()
            ->assertSee('Perkembangan rata-rata antar semester');
    }
}
