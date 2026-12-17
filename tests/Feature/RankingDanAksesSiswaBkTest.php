<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\MapelKurikulum;
use App\Models\Nilai;
use App\Models\RankingSemester;
use App\Models\RiwayatKelas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\Nilai\NilaiManualService;
use App\Services\Ranking\RankingSemesterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RankingDanAksesSiswaBkTest extends TestCase
{
    use RefreshDatabase;

    private TahunAjaran $ta;

    private Jurusan $tkj;

    private Kelas $kelas1;

    private Kelas $kelas2;

    private Mapel $mtk;

    private Mapel $bin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ta = TahunAjaran::create(['nama' => '2025/2026', 'tahun_mulai' => 2025, 'is_aktif' => true]);
        $this->tkj = Jurusan::create(['kode' => 'TKJ', 'nama' => 'TKJ', 'is_aktif' => true]);
        $this->kelas1 = Kelas::create(['tahun_ajaran_id' => $this->ta->id, 'jurusan_id' => $this->tkj->id, 'tingkat' => 10, 'nama' => 'X TKJ 1']);
        $this->kelas2 = Kelas::create(['tahun_ajaran_id' => $this->ta->id, 'jurusan_id' => $this->tkj->id, 'tingkat' => 10, 'nama' => 'X TKJ 2']);

        $this->mtk = Mapel::create(['kode' => 'MTK', 'nama' => 'Matematika', 'is_aktif' => true]);
        $this->bin = Mapel::create(['kode' => 'BIN', 'nama' => 'Bahasa Indonesia', 'is_aktif' => true]);

        MapelKurikulum::create(['jurusan_id' => $this->tkj->id, 'tingkat' => 10, 'mapel_id' => $this->mtk->id, 'urutan' => 1, 'is_aktif' => true]);
        MapelKurikulum::create(['jurusan_id' => $this->tkj->id, 'tingkat' => 10, 'mapel_id' => $this->bin->id, 'urutan' => 2, 'is_aktif' => true]);
    }

    private function buatSiswaDiKelas(string $nis, string $nama, Kelas $kelas): Siswa
    {
        $user = User::create([
            'name' => $nama,
            'username' => $nis,
            'password' => 'sandiBaru123',
            'role' => Role::Siswa,
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $siswa = Siswa::create([
            'user_id' => $user->id,
            'nis' => $nis,
            'nama' => $nama,
            'jurusan_id' => $this->tkj->id,
            'angkatan' => 2025,
            'status' => 'aktif',
        ]);

        RiwayatKelas::create([
            'siswa_id' => $siswa->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $this->ta->id,
        ]);

        return $siswa;
    }

    private function isiNilai(Siswa $siswa, Kelas $kelas, Mapel $mapel, float $nilai): void
    {
        Nilai::create([
            'siswa_id' => $siswa->id,
            'mapel_id' => $mapel->id,
            'semester' => 1,
            'tahun_ajaran_id' => $this->ta->id,
            'kelas_id' => $kelas->id,
            'nilai' => $nilai,
        ]);
    }

    public function test_competition_ranking_kelas_paralel_dan_siswa_belum_lengkap_tidak_menggeser(): void
    {
        $a = $this->buatSiswaDiKelas('25001', 'Ayu', $this->kelas1);
        $b = $this->buatSiswaDiKelas('25002', 'Budi', $this->kelas1);
        $c = $this->buatSiswaDiKelas('25003', 'Citra', $this->kelas1);
        $d = $this->buatSiswaDiKelas('25004', 'Dodi', $this->kelas1);
        $e = $this->buatSiswaDiKelas('25005', 'Eko Belum Lengkap', $this->kelas1);
        $f = $this->buatSiswaDiKelas('25006', 'Fani Kelas 2', $this->kelas2);

        $this->isiNilai($a, $this->kelas1, $this->mtk, 90);
        $this->isiNilai($a, $this->kelas1, $this->bin, 90);

        $this->isiNilai($b, $this->kelas1, $this->mtk, 80);
        $this->isiNilai($b, $this->kelas1, $this->bin, 80);

        $this->isiNilai($c, $this->kelas1, $this->mtk, 80);
        $this->isiNilai($c, $this->kelas1, $this->bin, 80);

        $this->isiNilai($d, $this->kelas1, $this->mtk, 70);
        $this->isiNilai($d, $this->kelas1, $this->bin, 70);

        // Eko hanya punya 1 dari 2 mapel tapi nilainya 100 — tidak boleh menggeser ranking!
        $this->isiNilai($e, $this->kelas1, $this->mtk, 100);

        // Fani di kelas paralel 2 punya rata-rata tertinggi (95)
        $this->isiNilai($f, $this->kelas2, $this->mtk, 95);
        $this->isiNilai($f, $this->kelas2, $this->bin, 95);

        app(RankingSemesterService::class)->hitungUlang($this->ta->id, 1);

        $rk = fn (Siswa $s) => RankingSemester::where('siswa_id', $s->id)->where('semester', 1)->firstOrFail();

        // Eko belum lengkap
        $this->assertFalse($rk($e)->is_lengkap);
        $this->assertNull($rk($e)->rank_kelas);
        $this->assertNull($rk($e)->rank_jurusan);

        // Competition ranking di kelas 1: 1, 2, 2, 4 dari total 4 (bukan 5)
        $this->assertSame(1, $rk($a)->rank_kelas);
        $this->assertSame(4, $rk($a)->total_kelas);
        $this->assertSame(2, $rk($b)->rank_kelas);
        $this->assertSame(2, $rk($c)->rank_kelas);
        $this->assertSame(4, $rk($d)->rank_kelas);

        // Ranking paralel lintas kelas 1 & 2: F=1, A=2, B=3, C=3, D=5 dari total 5 (bukan 6)
        $this->assertSame(1, $rk($f)->rank_jurusan);
        $this->assertSame(5, $rk($f)->total_jurusan);
        $this->assertSame(1, $rk($f)->rank_kelas);
        $this->assertSame(1, $rk($f)->total_kelas);
        $this->assertSame(2, $rk($a)->rank_jurusan);
        $this->assertSame(3, $rk($b)->rank_jurusan);
        $this->assertSame(3, $rk($c)->rank_jurusan);
        $this->assertSame(5, $rk($d)->rank_jurusan);
    }

    public function test_nilai_siswa_pindahan_tidak_mengubah_peringkat_kelas_lama(): void
    {
        $a = $this->buatSiswaDiKelas('25001', 'Ayu', $this->kelas1);
        $this->isiNilai($a, $this->kelas1, $this->mtk, 85);
        $this->isiNilai($a, $this->kelas1, $this->bin, 85);

        // Siswa pindahan tanpa riwayat_kelas di TA ini, diberi nilai 99 via NilaiManualService (kelas_id = NULL)
        $pindahan = Siswa::create([
            'nis' => '25099',
            'nama' => 'Gita Pindahan',
            'jurusan_id' => $this->tkj->id,
            'angkatan' => 2025,
            'status' => 'aktif',
        ]);
        app(NilaiManualService::class)->simpanNilaiPindahan($pindahan->id, $this->ta->id, 1, [
            $this->mtk->id => 99,
            $this->bin->id => 99,
        ]);

        app(RankingSemesterService::class)->hitungUlang($this->ta->id, 1);

        $rkA = RankingSemester::where('siswa_id', $a->id)->firstOrFail();
        $this->assertSame(1, $rkA->rank_kelas);
        $this->assertSame(1, $rkA->rank_jurusan);
        $this->assertSame(1, $rkA->total_jurusan);
        $this->assertNull(RankingSemester::where('siswa_id', $pindahan->id)->first());
    }

    public function test_siswa_hanya_bisa_melihat_data_sendiri_dan_akses_lintas_ditolak_403(): void
    {
        $a = $this->buatSiswaDiKelas('25001', 'Ayu', $this->kelas1);
        $b = $this->buatSiswaDiKelas('25002', 'Budi', $this->kelas1);

        $this->isiNilai($a, $this->kelas1, $this->mtk, 90);
        $this->isiNilai($a, $this->kelas1, $this->bin, 88);
        $this->isiNilai($b, $this->kelas1, $this->mtk, 75);
        $this->isiNilai($b, $this->kelas1, $this->bin, 75);

        app(RankingSemesterService::class)->hitungUlang($this->ta->id, 1);

        $this->actingAs($a->user)->get(route('siswa.beranda'))->assertOk()->assertSee('Ayu')->assertDontSee('Budi');
        $this->actingAs($a->user)->get(route('siswa.nilai.index'))->assertOk()->assertSee('Matematika')->assertDontSee('Budi');
        $this->actingAs($a->user)->get(route('siswa.peringkat.index'))->assertOk()->assertDontSee('Budi');

        // Akses lintas siswa ditolak 403 (R-ACL-05)
        $this->actingAs($a->user)->get(route('siswa.nilai.show', $b))->assertForbidden();
        $this->actingAs($a->user)->get(route('siswa.nilai.show', $a))->assertOk();
    }

    public function test_guru_bk_bisa_membaca_semua_dan_tidak_bisa_menulis(): void
    {
        $bk = User::create([
            'name' => 'Guru BK',
            'username' => 'bk1',
            'password' => 'sandiBaru123',
            'role' => Role::Bk,
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $this->actingAs($bk)->get(route('bk.beranda'))->assertOk();
        $this->actingAs($bk)->get(route('bk.nilai.index'))->assertOk();
        $this->actingAs($bk)->get(route('bk.ranking.index'))->assertOk();

        $this->actingAs($bk)->post(route('admin.ranking.hitung-ulang'), [
            'tahun_ajaran_id' => $this->ta->id,
            'semester' => 1,
        ])->assertForbidden();
    }
}
