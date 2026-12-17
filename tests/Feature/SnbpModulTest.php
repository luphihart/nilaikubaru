<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatusEligible;
use App\Enums\StatusSnbp;
use App\Enums\StatusVerifikasiPrestasi;
use App\Enums\TingkatPrestasi;
use App\Models\AuditLog;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\MapelKurikulum;
use App\Models\Nilai;
use App\Models\RankingSnbp;
use App\Models\RiwayatKelas;
use App\Models\Siswa;
use App\Models\SnbpPendaftaran;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\Nilai\NilaiManualService;
use App\Services\Ranking\RankingSnbpService;
use App\Services\Snbp\FinalisasiService;
use App\Services\Snbp\PendaftaranService;
use App\Services\Snbp\SnbpPengaturanService;
use App\Services\Snbp\StatusEligibleService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class SnbpModulTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $bk;

    private TahunAjaran $ta10;

    private TahunAjaran $ta11;

    private TahunAjaran $ta12;

    private Jurusan $tkj;

    private Kelas $kelas10;

    private Kelas $kelas11;

    private Kelas $kelas12;

    private Mapel $mtk;

    private Mapel $bin;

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

        $this->bk = User::create([
            'name' => 'Guru BK',
            'username' => 'bk1',
            'password' => 'rahasia123',
            'role' => Role::Bk,
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $this->ta10 = TahunAjaran::create(['nama' => '2023/2024', 'tahun_mulai' => 2023, 'is_aktif' => false]);
        $this->ta11 = TahunAjaran::create(['nama' => '2024/2025', 'tahun_mulai' => 2024, 'is_aktif' => false]);
        $this->ta12 = TahunAjaran::create(['nama' => '2025/2026', 'tahun_mulai' => 2025, 'is_aktif' => true]);

        $this->tkj = Jurusan::create(['kode' => 'TKJ', 'nama' => 'TKJ', 'is_aktif' => true]);
        $this->kelas10 = Kelas::create(['tahun_ajaran_id' => $this->ta10->id, 'jurusan_id' => $this->tkj->id, 'tingkat' => 10, 'nama' => 'X TKJ 1']);
        $this->kelas11 = Kelas::create(['tahun_ajaran_id' => $this->ta11->id, 'jurusan_id' => $this->tkj->id, 'tingkat' => 11, 'nama' => 'XI TKJ 1']);
        $this->kelas12 = Kelas::create(['tahun_ajaran_id' => $this->ta12->id, 'jurusan_id' => $this->tkj->id, 'tingkat' => 12, 'nama' => 'XII TKJ 1']);

        $this->mtk = Mapel::create(['kode' => 'MTK', 'nama' => 'Matematika', 'is_aktif' => true]);
        $this->bin = Mapel::create(['kode' => 'BIN', 'nama' => 'Bahasa Indonesia', 'is_aktif' => true]);

        // Kurikulum: tingkat 10 = MTK (1 mapel), tingkat 11 = MTK+BIN (2 mapel), tingkat 12 = MTK (1 mapel)
        MapelKurikulum::create(['jurusan_id' => $this->tkj->id, 'tingkat' => 10, 'mapel_id' => $this->mtk->id, 'urutan' => 1, 'is_aktif' => true]);
        MapelKurikulum::create(['jurusan_id' => $this->tkj->id, 'tingkat' => 11, 'mapel_id' => $this->mtk->id, 'urutan' => 1, 'is_aktif' => true]);
        MapelKurikulum::create(['jurusan_id' => $this->tkj->id, 'tingkat' => 11, 'mapel_id' => $this->bin->id, 'urutan' => 2, 'is_aktif' => true]);
        MapelKurikulum::create(['jurusan_id' => $this->tkj->id, 'tingkat' => 12, 'mapel_id' => $this->mtk->id, 'urutan' => 1, 'is_aktif' => true]);
    }

    private function buatSiswaXii(string $nis, string $nama, bool $pindahan = false): Siswa
    {
        $user = User::create([
            'name' => $nama,
            'username' => $nis,
            'password' => 'rahasia123',
            'role' => Role::Siswa,
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $siswa = Siswa::create([
            'user_id' => $user->id,
            'nis' => $nis,
            'nama' => $nama,
            'jurusan_id' => $this->tkj->id,
            'angkatan' => 2023,
            'status' => 'aktif',
        ]);

        if (! $pindahan) {
            RiwayatKelas::create(['siswa_id' => $siswa->id, 'kelas_id' => $this->kelas10->id, 'tahun_ajaran_id' => $this->ta10->id]);
        }
        RiwayatKelas::create(['siswa_id' => $siswa->id, 'kelas_id' => $this->kelas11->id, 'tahun_ajaran_id' => $this->ta11->id]);
        RiwayatKelas::create(['siswa_id' => $siswa->id, 'kelas_id' => $this->kelas12->id, 'tahun_ajaran_id' => $this->ta12->id]);

        return $siswa;
    }

    private function isiNilaiSem1Sampai5(Siswa $siswa, float $mtkVal, float $binVal, bool $pindahanSem12 = false): void
    {
        // Sem 1 & 2 (tingkat 10: 1 mapel MTK)
        foreach ([1, 2] as $sem) {
            Nilai::create([
                'siswa_id' => $siswa->id,
                'mapel_id' => $this->mtk->id,
                'semester' => $sem,
                'tahun_ajaran_id' => $this->ta10->id,
                'kelas_id' => $pindahanSem12 ? null : $this->kelas10->id,
                'nilai' => $mtkVal,
            ]);
        }
        // Sem 3 & 4 (tingkat 11: 2 mapel MTK + BIN)
        foreach ([3, 4] as $sem) {
            Nilai::create([
                'siswa_id' => $siswa->id,
                'mapel_id' => $this->mtk->id,
                'semester' => $sem,
                'tahun_ajaran_id' => $this->ta11->id,
                'kelas_id' => $this->kelas11->id,
                'nilai' => $mtkVal,
            ]);
            Nilai::create([
                'siswa_id' => $siswa->id,
                'mapel_id' => $this->bin->id,
                'semester' => $sem,
                'tahun_ajaran_id' => $this->ta11->id,
                'kelas_id' => $this->kelas11->id,
                'nilai' => $binVal,
            ]);
        }
        // Sem 5 (tingkat 12: 1 mapel MTK)
        Nilai::create([
            'siswa_id' => $siswa->id,
            'mapel_id' => $this->mtk->id,
            'semester' => 5,
            'tahun_ajaran_id' => $this->ta12->id,
            'kelas_id' => $this->kelas12->id,
            'nilai' => $mtkVal,
        ]);
    }

    public function test_rumus_rata_rata_snbp_seluruh_mapel_sem_1_5_dan_siswa_pindahan(): void
    {
        $reguler = $this->buatSiswaXii('23001', 'Reguler');
        // MTK (5 kali: sem 1,2,3,4,5) = 90, BIN (2 kali: sem 3,4) = 76
        // Total 7 mapel = (5*90 + 2*76) / 7 = 602 / 7 = 86.0000
        // (Jika pakai rata-rata 5 semester hasilnya beda: (90+90+83+83+90)/5 = 87.2000!)
        $this->isiNilaiSem1Sampai5($reguler, 90, 76);

        $pindahan = $this->buatSiswaXii('23002', 'Pindahan', true);
        $this->isiNilaiSem1Sampai5($pindahan, 80, 80, true);

        app(RankingSnbpService::class)->hitungUlang($this->ta12->id);

        $rkReg = RankingSnbp::where('siswa_id', $reguler->id)->firstOrFail();
        $this->assertTrue($rkReg->is_lengkap);
        $this->assertSame(7, $rkReg->jumlah_mapel_total);
        $this->assertEquals('86.0000', $rkReg->rata_rata_snbp);
        $this->assertSame(1, $rkReg->rank_jurusan);

        $rkPind = RankingSnbp::where('siswa_id', $pindahan->id)->firstOrFail();
        $this->assertTrue($rkPind->is_lengkap);
        $this->assertEquals('80.0000', $rkPind->rata_rata_snbp);
        $this->assertSame(2, $rkPind->rank_jurusan);
    }

    public function test_aturan_imbang_dengan_mapel_prioritas_admin(): void
    {
        $this->actingAs($this->admin);

        $s1 = $this->buatSiswaXii('23001', 'Siswa BIN Tinggi');
        $s2 = $this->buatSiswaXii('23002', 'Siswa MTK Tinggi');

        // Keduanya rata-rata SNBP tepat 85.0000 (5*MTK + 2*BIN = 595):
        // s1: MTK=83 (5*83=415), BIN=90 (2*90=180) -> total 595 / 7 = 85.0000
        // s2: MTK=87 (5*87=435), BIN=80 (2*80=160) -> total 595 / 7 = 85.0000
        $this->isiNilaiSem1Sampai5($s1, 83, 90);
        $this->isiNilaiSem1Sampai5($s2, 87, 80);

        $pengaturan = app(SnbpPengaturanService::class);
        $setting = $pengaturan->buatAtauAmbil($this->ta12->id);
        $pengaturan->perbaruiJadwalDanCatatan($setting, [
            'tanggal_buka' => now()->subHour(),
            'tanggal_tutup' => now()->addDay(),
            'catatan' => null,
        ]);
        $pengaturan->simpanKuota($setting, [$this->tkj->id => 1]);
        $pengaturan->ubahAktif($setting, true);

        // Kedua siswa mendaftar
        $pendaftaranService = app(PendaftaranService::class);
        $pendaftaranService->daftar($s1, $setting->fresh());
        $pendaftaranService->daftar($s2, $setting->fresh());

        // Admin set MTK sebagai mapel prioritas #1 -> s2 (MTK 87) harus Eligible!
        $prMtk = $pengaturan->tambahMapelPrioritas($setting->fresh(), $this->tkj->id, $this->mtk->id);
        $daftar = app(StatusEligibleService::class)->daftarPerJurusan($setting->fresh(), $this->tkj->id);

        $this->assertSame($s2->id, $daftar[0]['siswa_id']);
        $this->assertSame(StatusEligible::Eligible, $daftar[0]['status']);
        $this->assertSame($s1->id, $daftar[1]['siswa_id']);
        $this->assertSame(StatusEligible::Cadangan, $daftar[1]['status']);

        // Admin hapus MTK, set BIN sebagai prioritas #1 -> s1 (BIN 90) naik jadi Eligible!
        $pengaturan->hapusMapelPrioritas($prMtk);
        $pengaturan->tambahMapelPrioritas($setting->fresh(), $this->tkj->id, $this->bin->id);

        $daftarBaru = app(StatusEligibleService::class)->daftarPerJurusan($setting->fresh(), $this->tkj->id);
        $this->assertSame($s1->id, $daftarBaru[0]['siswa_id']);
        $this->assertSame(StatusEligible::Eligible, $daftarBaru[0]['status']);
    }

    public function test_modul_nonaktif_menolak_pendaftaran_dan_bk_tidak_melihat(): void
    {
        $s1 = $this->buatSiswaXii('23001', 'Siswa 1');
        $this->isiNilaiSem1Sampai5($s1, 88, 88);

        $this->actingAs($s1->user)->get(route('siswa.snbp.index'))->assertOk()->assertSee('belum dibuka');
        $this->actingAs($s1->user)->post(route('siswa.snbp.daftar'))->assertForbidden();
        $this->actingAs($this->bk)->get(route('bk.eligible.index'))->assertOk()->assertSee('belum dibuka');
    }

    public function test_cadangan_naik_otomatis_dan_daftar_ulang_bebas_sebelum_deadline(): void
    {
        $this->actingAs($this->admin);

        $s1 = $this->buatSiswaXii('23001', 'Top 1');
        $s2 = $this->buatSiswaXii('23002', 'Top 2');
        $this->isiNilaiSem1Sampai5($s1, 95, 95);
        $this->isiNilaiSem1Sampai5($s2, 85, 85);

        $pengaturan = app(SnbpPengaturanService::class);
        $setting = $pengaturan->buatAtauAmbil($this->ta12->id);
        $pengaturan->perbaruiJadwalDanCatatan($setting, [
            'tanggal_buka' => now()->subHour(),
            'tanggal_tutup' => now()->addDay(),
            'catatan' => null,
        ]);
        $pengaturan->simpanKuota($setting, [$this->tkj->id => 1]);
        $setting = $pengaturan->ubahAktif($setting, true);

        $pendaftaran = app(PendaftaranService::class);
        $pendaftaran->daftar($s1, $setting);
        $pendaftaran->daftar($s2, $setting);

        // s1 batalkan -> s2 naik jadi Eligible dan status_berubah_at terisi
        $pendaftaran->batalkan($s1, $setting);

        $daftar = app(StatusEligibleService::class)->daftarPerJurusan($setting, $this->tkj->id);
        $this->assertCount(1, $daftar);
        $this->assertSame($s2->id, $daftar[0]['siswa_id']);
        $this->assertSame(StatusEligible::Eligible, $daftar[0]['status']);
        $this->assertNotNull(SnbpPendaftaran::where('siswa_id', $s2->id)->first()->status_berubah_at);

        // s1 bebas daftar ulang berkali-kali sebelum deadline (R-SNBP-17)
        $pendaftaran->daftar($s1, $setting);
        $pendaftaran->batalkan($s1, $setting);
        $pendaftaran->daftar($s1, $setting);

        $recS1 = SnbpPendaftaran::where('siswa_id', $s1->id)->firstOrFail();
        $this->assertSame(2, $recS1->jumlah_daftar_ulang);
        $this->assertNull($recS1->dibatalkan_at);

        // Setelah melewati deadline tanggal_tutup -> pembatalan/daftar ulang ditolak
        $setting->update(['tanggal_tutup' => now()->subMinute()]);
        $this->expectException(DomainException::class);
        $pendaftaran->batalkan($s1, $setting->fresh());
    }

    public function test_finalisasi_snapshot_kunci_nilai_buka_kembali_dan_ekspor_excel(): void
    {
        $this->actingAs($this->admin);

        $s1 = $this->buatSiswaXii('23001', 'Final 1');
        $this->isiNilaiSem1Sampai5($s1, 90, 90);

        $pengaturan = app(SnbpPengaturanService::class);
        $setting = $pengaturan->buatAtauAmbil($this->ta12->id);
        $pengaturan->perbaruiJadwalDanCatatan($setting, [
            'tanggal_buka' => now()->subHour(),
            'tanggal_tutup' => now()->addDay(),
            'catatan' => null,
        ]);
        $pengaturan->simpanKuota($setting, [$this->tkj->id => 1]);
        $setting = $pengaturan->ubahAktif($setting, true);

        app(PendaftaranService::class)->daftar($s1, $setting);
        $setting = $pengaturan->tutupPeriode($setting);
        $setting = app(FinalisasiService::class)->finalisasi($setting);

        $this->assertSame(StatusSnbp::Final, $setting->status);
        $rec = SnbpPendaftaran::where('siswa_id', $s1->id)->firstOrFail();
        $this->assertSame(StatusEligible::Eligible, $rec->status_final);
        $this->assertSame(1, $rec->urutan_snapshot);

        // Koreksi nilai siswa peserta periode final ditolak (R-SNBP-32, R-IMP-15)
        $nilaiS1 = Nilai::where('siswa_id', $s1->id)->firstOrFail();
        $ditolakNilai = false;
        try {
            app(NilaiManualService::class)->koreksiNilai($nilaiS1, 99, 'Coba ubah');
        } catch (DomainException $e) {
            $ditolakNilai = true;
        }
        $this->assertTrue($ditolakNilai);

        // Ekspor Excel oleh Admin dan Guru BK berhasil
        $this->actingAs($this->admin)->get(route('admin.snbp.ekspor', $setting))->assertOk();
        $this->actingAs($this->bk)->get(route('bk.eligible.ekspor', ['tahun_ajaran_id' => $this->ta12->id]))->assertOk();

        // Admin membuka kembali periode final dengan alasan tertulis (R-SNBP-33)
        $this->actingAs($this->admin);
        $setting = app(FinalisasiService::class)->bukaKembali($setting, 'Ada perbaikan nilai rapor');
        $this->assertSame(StatusSnbp::Tutup, $setting->status);
        $this->assertNull($rec->fresh()->status_final);
        $this->assertTrue(AuditLog::where('aksi', 'buka_kembali')->exists());
    }

    public function test_admin_dapat_membatalkan_pendaftaran_siswa_dan_cadangan_naik_otomatis(): void
    {
        $this->actingAs($this->admin);

        $s1 = $this->buatSiswaXii('23001', 'Peserta Utama');
        $s2 = $this->buatSiswaXii('23002', 'Peserta Cadangan');
        $this->isiNilaiSem1Sampai5($s1, 95, 95);
        $this->isiNilaiSem1Sampai5($s2, 85, 85);

        $pengaturan = app(SnbpPengaturanService::class);
        $setting = $pengaturan->buatAtauAmbil($this->ta12->id);
        $pengaturan->perbaruiJadwalDanCatatan($setting, [
            'tanggal_buka' => now()->subHour(),
            'tanggal_tutup' => now()->addDay(),
            'catatan' => "Baris pengumuman 1\nBaris pengumuman 2",
        ]);
        $pengaturan->simpanKuota($setting, [$this->tkj->id => 1]);
        $setting = $pengaturan->ubahAktif($setting, true);

        $pendaftaran = app(PendaftaranService::class);
        $p1 = $pendaftaran->daftar($s1, $setting);
        $p2 = $pendaftaran->daftar($s2, $setting);

        // Pengumuman multi-baris tampil di halaman siswa
        $this->actingAs($s1->user)
            ->get(route('siswa.snbp.index'))
            ->assertOk()
            ->assertSee('Baris pengumuman 1')
            ->assertSee('Baris pengumuman 2');

        // Admin menutup periode pendaftaran lalu membatalkan pendaftar s1 dari sisi admin
        $this->actingAs($this->admin);
        $setting = $pengaturan->tutupPeriode($setting);

        $this->post(route('admin.snbp.pendaftaran.batalkan', $p1))
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $this->assertNotNull($p1->fresh()->dibatalkan_at);
        $this->assertTrue(AuditLog::where('aksi', 'batalkan_pendaftaran')->exists());

        // Cadangan (s2) otomatis naik menjadi Eligible
        $daftar = app(StatusEligibleService::class)->daftarPerJurusan($setting->fresh(), $this->tkj->id);
        $this->assertCount(1, $daftar);
        $this->assertSame($s2->id, $daftar[0]['siswa_id']);
        $this->assertSame(StatusEligible::Eligible, $daftar[0]['status']);

        // Setelah finalisasi, admin tidak boleh langsung membatalkan pendaftaran s2 tanpa buka kembali periode
        app(FinalisasiService::class)->finalisasi($setting->fresh());
        $this->post(route('admin.snbp.pendaftaran.batalkan', $p2))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertNull($p2->fresh()->dibatalkan_at);
    }

    public function test_prestasi_sertifikat_verifikasi_admin_dan_rekap_peringkat_sem_1_5(): void
    {
        $this->actingAs($this->admin);

        $sTinggi = $this->buatSiswaXii('23010', 'Nilai Tinggi');
        $sPrestasi = $this->buatSiswaXii('23011', 'Punya Prestasi');
        $this->isiNilaiSem1Sampai5($sTinggi, 88, 88);   // rata-rata 88.00
        $this->isiNilaiSem1Sampai5($sPrestasi, 87, 87); // rata-rata 87.00

        $pengaturan = app(SnbpPengaturanService::class);
        $setting = $pengaturan->buatAtauAmbil($this->ta12->id);
        $pengaturan->perbaruiJadwalDanCatatan($setting, [
            'tanggal_buka' => now()->subHour(),
            'tanggal_tutup' => now()->addDay(),
            'catatan' => null,
        ]);
        $pengaturan->simpanKuota($setting, [$this->tkj->id => 1]);
        $setting = $pengaturan->ubahAktif($setting, true);

        // 1. Admin & BK dapat melihat rekap peringkat semester 1-5 & ekspor Excel
        $this->actingAs($this->admin)
            ->get(route('admin.ranking.index', ['tahun_ajaran_id' => $this->ta12->id, 'semester' => 'rekap', 'jurusan_id' => $this->tkj->id]))
            ->assertOk()
            ->assertSee('Rekap Peringkat Semester 1–5')
            ->assertSee('Nilai Tinggi')
            ->assertSee('88,00');

        $this->actingAs($this->admin)
            ->get(route('admin.ranking.ekspor', ['tahun_ajaran_id' => $this->ta12->id, 'semester' => 'rekap', 'jurusan_id' => $this->tkj->id]))
            ->assertOk();

        $this->actingAs($this->bk)
            ->get(route('bk.ranking.index', ['tahun_ajaran_id' => $this->ta12->id, 'semester' => 'rekap', 'jurusan_id' => $this->tkj->id]))
            ->assertOk()
            ->assertSee('Nilai Tinggi');

        // 2. Halaman SNBP siswa menampilkan rata-rata & peringkat jurusan semester 1-5 sebelum mendaftar
        $this->actingAs($sPrestasi->user)
            ->get(route('siswa.snbp.index'))
            ->assertOk()
            ->assertSee('Rekap Nilai')
            ->assertSee('87,00')
            ->assertSee('#2');

        // 3. Siswa pertama daftar tanpa prestasi, siswa kedua daftar dengan prestasi Nasional (+2.00) + bukti sertifikat
        $this->actingAs($sTinggi->user)
            ->post(route('siswa.snbp.daftar'), ['punya_prestasi' => '0'])
            ->assertRedirect(route('siswa.snbp.index'));

        $bukti = UploadedFile::fake()->create('sertifikat-nasional.pdf', 120, 'application/pdf');
        $this->actingAs($sPrestasi->user)
            ->post(route('siswa.snbp.daftar'), [
                'punya_prestasi' => '1',
                'prestasi_nama' => 'Juara 1 LKS Nasional',
                'prestasi_tingkat' => TingkatPrestasi::Nasional->value,
                'prestasi_keterangan' => 'Kemendikbud 2025',
                'prestasi_bukti' => $bukti,
            ])
            ->assertRedirect(route('siswa.snbp.index'))
            ->assertSessionHas('sukses');

        $pPrestasi = SnbpPendaftaran::where('siswa_id', $sPrestasi->id)->firstOrFail();
        $this->assertTrue($pPrestasi->punya_prestasi);
        $this->assertSame(StatusVerifikasiPrestasi::Menunggu, $pPrestasi->prestasi_status);
        $this->assertNotNull($pPrestasi->prestasi_bukti_path);
        $this->assertFileExists(public_path($pPrestasi->prestasi_bukti_path));

        // Selama masih "menunggu", poin belum ditambah -> sTinggi (88.00) tetap urutan 1
        $daftarAwal = app(StatusEligibleService::class)->daftarPerJurusan($setting->fresh(), $this->tkj->id);
        $this->assertSame($sTinggi->id, $daftarAwal[0]['siswa_id']);
        $this->assertEquals(0.0, $daftarAwal[1]['poin_prestasi']);

        // 4. Admin menyetujui prestasi -> sPrestasi menjadi 87 + 2.00 = 89.00 -> naik ke urutan 1 (Eligible)
        $this->actingAs($this->admin)
            ->post(route('admin.snbp.pendaftaran.verifikasi-prestasi', $pPrestasi), [
                'status' => 'disetujui',
            ])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $daftarDisetujui = app(StatusEligibleService::class)->daftarPerJurusan($setting->fresh(), $this->tkj->id);
        $this->assertSame($sPrestasi->id, $daftarDisetujui[0]['siswa_id']);
        $this->assertEquals(2.0, $daftarDisetujui[0]['poin_prestasi']);
        $this->assertEquals(89.0, $daftarDisetujui[0]['skor_akhir']);
        $this->assertSame(StatusEligible::Eligible, $daftarDisetujui[0]['status']);

        // Finalisasi membekukan poin_prestasi_snapshot & skor_snapshot
        $pengaturan->tutupPeriode($setting->fresh());
        $settingFinal = app(FinalisasiService::class)->finalisasi($setting->fresh());
        $pFinal = $pPrestasi->fresh();
        $this->assertEquals('2.00', $pFinal->poin_prestasi_snapshot);
        $this->assertEquals('89.0000', $pFinal->skor_snapshot);

        // Bersihkan file bukti uji
        if ($pFinal->prestasi_bukti_path && is_file(public_path($pFinal->prestasi_bukti_path))) {
            @unlink(public_path($pFinal->prestasi_bukti_path));
        }

        $this->assertSame(StatusSnbp::Final, $settingFinal->status);
    }
}
