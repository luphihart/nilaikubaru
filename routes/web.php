<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BerandaController as AdminBerandaController;
use App\Http\Controllers\Admin\ImportNilaiController;
use App\Http\Controllers\Admin\JurusanController;
use App\Http\Controllers\Admin\KelasController;
use App\Http\Controllers\Admin\KurikulumController;
use App\Http\Controllers\Admin\LaporanNilaiController as AdminLaporanNilaiController;
use App\Http\Controllers\Admin\MapelController;
use App\Http\Controllers\Admin\NilaiController;
use App\Http\Controllers\Admin\NilaiPklController;
use App\Http\Controllers\Admin\PengaturanSekolahController;
use App\Http\Controllers\Admin\PenggunaController;
use App\Http\Controllers\Admin\RankingController as AdminRankingController;
use App\Http\Controllers\Admin\RiwayatKelasController;
use App\Http\Controllers\Admin\SiswaController;
use App\Http\Controllers\Admin\SnbpController as AdminSnbpController;
use App\Http\Controllers\Admin\TahunAjaranController;
use App\Http\Controllers\Auth\GantiPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Bk\BerandaController as BkBerandaController;
use App\Http\Controllers\Bk\EligibleController as BkEligibleController;
use App\Http\Controllers\Bk\NilaiController as BkNilaiController;
use App\Http\Controllers\Bk\RankingController as BkRankingController;
use App\Http\Controllers\CariSiswaController;
use App\Http\Controllers\Siswa\BerandaController as SiswaBerandaController;
use App\Http\Controllers\Siswa\LaporanNilaiController as SiswaLaporanNilaiController;
use App\Http\Controllers\Siswa\NilaiController as SiswaNilaiController;
use App\Http\Controllers\Siswa\PeringkatController as SiswaPeringkatController;
use App\Http\Controllers\Siswa\SnbpController as SiswaSnbpController;
use App\Http\Controllers\TranskripController;
use App\Http\Controllers\WaliKelas\BerandaController as WaliKelasBerandaController;
use App\Http\Controllers\WaliKelas\EligibleController as WaliKelasEligibleController;
use App\Http\Controllers\WaliKelas\NilaiController as WaliKelasNilaiController;
use App\Http\Controllers\WaliKelas\RankingController as WaliKelasRankingController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route(auth()->user()->role->dashboardRoute());
    }

    return redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.proses');
});

Route::middleware(['auth', 'user.active'])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/ganti-password', [GantiPasswordController::class, 'edit'])->name('password.ganti');
    Route::post('/ganti-password', [GantiPasswordController::class, 'update'])->name('password.ganti.simpan');

    // Grup Admin (R-ACL-02, R-DEV-20)
    Route::middleware(['password.changed', 'role:admin'])
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::get('/', [AdminBerandaController::class, 'index'])->name('beranda');

            Route::resource('jurusan', JurusanController::class)->only(['index', 'store', 'update', 'destroy']);
            Route::resource('tahun-ajaran', TahunAjaranController::class)->only(['index', 'store', 'update']);
            Route::post('tahun-ajaran/{tahun_ajaran}/aktifkan', [TahunAjaranController::class, 'aktifkan'])->name('tahun-ajaran.aktifkan');

            Route::get('kelas/template', [KelasController::class, 'unduhTemplate'])->name('kelas.template');
            Route::post('kelas/impor', [KelasController::class, 'impor'])->name('kelas.impor');
            Route::resource('kelas', KelasController::class)->parameters(['kelas' => 'kelas'])->only(['index', 'store', 'update', 'destroy']);
            Route::resource('mapel', MapelController::class)->only(['index', 'store', 'update', 'destroy']);

            Route::get('kurikulum', [KurikulumController::class, 'index'])->name('kurikulum.index');
            Route::post('kurikulum', [KurikulumController::class, 'store'])->name('kurikulum.store');
            Route::post('kurikulum/{kurikulum}/geser', [KurikulumController::class, 'geser'])->name('kurikulum.geser');
            Route::post('kurikulum/salin', [KurikulumController::class, 'salin'])->name('kurikulum.salin');
            Route::delete('kurikulum/{kurikulum}', [KurikulumController::class, 'destroy'])->name('kurikulum.destroy');

            Route::get('siswa', [SiswaController::class, 'index'])->name('siswa.index');
            Route::get('siswa/template', [SiswaController::class, 'unduhTemplate'])->name('siswa.template');
            Route::post('siswa/impor', [SiswaController::class, 'impor'])->name('siswa.impor');
            Route::post('siswa', [SiswaController::class, 'store'])->name('siswa.store');
            Route::put('siswa/{siswa}', [SiswaController::class, 'update'])->name('siswa.update');
            Route::post('siswa/{siswa}/reset-password', [SiswaController::class, 'resetPassword'])->name('siswa.reset-password');
            Route::get('siswa/{siswa}/transkrip', [TranskripController::class, 'unduhUntukSiswa'])->name('siswa.transkrip');
            Route::get('cari-siswa/suggest', [CariSiswaController::class, 'suggest'])->name('cari-siswa.suggest');
            Route::get('cari-siswa/{siswa}', [CariSiswaController::class, 'show'])->name('cari-siswa.show');

            Route::get('riwayat-kelas', [RiwayatKelasController::class, 'index'])->name('riwayat-kelas.index');
            Route::get('riwayat-kelas/template', [RiwayatKelasController::class, 'unduhTemplate'])->name('riwayat-kelas.template');
            Route::post('riwayat-kelas/impor', [RiwayatKelasController::class, 'impor'])->name('riwayat-kelas.impor');
            Route::post('riwayat-kelas/naik-dari-kelas', [RiwayatKelasController::class, 'naikDariKelas'])->name('riwayat-kelas.naik-dari-kelas');
            Route::post('riwayat-kelas/luluskan', [RiwayatKelasController::class, 'luluskan'])->name('riwayat-kelas.luluskan');
            Route::post('riwayat-kelas', [RiwayatKelasController::class, 'store'])->name('riwayat-kelas.store');
            Route::delete('riwayat-kelas/{riwayatKelas}', [RiwayatKelasController::class, 'destroy'])->name('riwayat-kelas.destroy');

            // Fase 2: Import Nilai, Nilai & Koreksi, Siswa Pindahan, PKL, Kunci Semester
            Route::get('import-nilai', [ImportNilaiController::class, 'index'])->name('import-nilai.index');
            Route::get('import-nilai/template', [ImportNilaiController::class, 'unduhTemplate'])->name('import-nilai.template');
            Route::post('import-nilai', [ImportNilaiController::class, 'store'])->name('import-nilai.store');
            Route::get('import-nilai/laporan-error/{batch}', [ImportNilaiController::class, 'unduhLaporanError'])->name('import-nilai.laporan-error');

            Route::get('nilai', [NilaiController::class, 'index'])->name('nilai.index');
            Route::put('nilai/{nilai}/koreksi', [NilaiController::class, 'koreksi'])->name('nilai.koreksi');
            Route::post('nilai/kunci', [NilaiController::class, 'kunci'])->name('nilai.kunci');
            Route::post('nilai/buka-kunci', [NilaiController::class, 'bukaKunci'])->name('nilai.buka-kunci');
            Route::get('nilai/pindahan', [NilaiController::class, 'pindahan'])->name('nilai.pindahan');
            Route::post('nilai/pindahan', [NilaiController::class, 'simpanPindahan'])->name('nilai.pindahan.simpan');

            Route::get('nilai-pkl', [NilaiPklController::class, 'index'])->name('nilai-pkl.index');
            Route::get('nilai-pkl/template', [NilaiPklController::class, 'unduhTemplate'])->name('nilai-pkl.template');
            Route::post('nilai-pkl', [NilaiPklController::class, 'store'])->name('nilai-pkl.store');

            Route::get('laporan-nilai', [AdminLaporanNilaiController::class, 'index'])->name('laporan-nilai.index');
            Route::post('laporan-nilai/{laporan}/tangani', [AdminLaporanNilaiController::class, 'tangani'])->name('laporan-nilai.tangani');

            // Fase 3 & 5: Ranking Semester & Ekspor
            Route::get('ranking', [AdminRankingController::class, 'index'])->name('ranking.index');
            Route::post('ranking/hitung-ulang', [AdminRankingController::class, 'hitungUlang'])->name('ranking.hitung-ulang');
            Route::get('ranking/ekspor', [AdminRankingController::class, 'eksporExcel'])->name('ranking.ekspor');

            // Fase 4: Modul SNBP
            Route::get('snbp', [AdminSnbpController::class, 'index'])->name('snbp.index');
            Route::post('snbp/{setting}/jadwal', [AdminSnbpController::class, 'simpanJadwal'])->name('snbp.jadwal');
            Route::post('snbp/{setting}/toggle-aktif', [AdminSnbpController::class, 'toggleAktif'])->name('snbp.toggle-aktif');
            Route::post('snbp/{setting}/toggle-pendaftar-siswa', [AdminSnbpController::class, 'togglePendaftarSiswa'])->name('snbp.toggle-pendaftar-siswa');
            Route::post('snbp/{setting}/buka', [AdminSnbpController::class, 'bukaPeriode'])->name('snbp.buka');
            Route::post('snbp/{setting}/tutup', [AdminSnbpController::class, 'tutupPeriode'])->name('snbp.tutup');
            Route::post('snbp/{setting}/buka-dari-tutup', [AdminSnbpController::class, 'bukaDariTutup'])->name('snbp.buka-dari-tutup');
            Route::post('snbp/{setting}/kuota', [AdminSnbpController::class, 'simpanKuota'])->name('snbp.kuota');
            Route::post('snbp/{setting}/bobot-prestasi', [AdminSnbpController::class, 'simpanBobotPrestasi'])->name('snbp.bobot-prestasi');
            Route::post('snbp/{setting}/prioritas', [AdminSnbpController::class, 'tambahPrioritas'])->name('snbp.prioritas.tambah');
            Route::post('snbp/prioritas/{prioritas}/geser', [AdminSnbpController::class, 'geserPrioritas'])->name('snbp.prioritas.geser');
            Route::delete('snbp/prioritas/{prioritas}', [AdminSnbpController::class, 'hapusPrioritas'])->name('snbp.prioritas.hapus');
            Route::post('snbp/{setting}/hitung-ulang', [AdminSnbpController::class, 'hitungUlangRanking'])->name('snbp.hitung-ulang');
            Route::post('snbp/{setting}/finalisasi', [AdminSnbpController::class, 'finalisasi'])->name('snbp.finalisasi');
            Route::post('snbp/{setting}/buka-kembali', [AdminSnbpController::class, 'bukaKembali'])->name('snbp.buka-kembali');
            Route::post('snbp/{setting}/tambah-manual', [AdminSnbpController::class, 'tambahManual'])->name('snbp.tambah-manual');
            Route::post('snbp/pendaftaran/{pendaftaran}/verifikasi-prestasi', [AdminSnbpController::class, 'verifikasiPrestasi'])->name('snbp.pendaftaran.verifikasi-prestasi');
            Route::post('snbp/pendaftaran/{pendaftaran}/batalkan', [AdminSnbpController::class, 'batalkanPendaftaran'])->name('snbp.pendaftaran.batalkan');
            Route::get('snbp/{setting}/ekspor', [AdminSnbpController::class, 'eksporExcel'])->name('snbp.ekspor');
            Route::get('snbp/{setting}/ekspor-pdss', [AdminSnbpController::class, 'eksporPdss'])->name('snbp.ekspor-pdss');

            Route::get('pengaturan', [PengaturanSekolahController::class, 'index'])->name('pengaturan.index');
            Route::put('pengaturan', [PengaturanSekolahController::class, 'update'])->name('pengaturan.update');

            Route::get('pengguna', [PenggunaController::class, 'index'])->name('pengguna.index');
            Route::get('pengguna/template', [PenggunaController::class, 'unduhTemplate'])->name('pengguna.template');
            Route::post('pengguna/impor', [PenggunaController::class, 'impor'])->name('pengguna.impor');
            Route::post('pengguna', [PenggunaController::class, 'store'])->name('pengguna.store');
            Route::post('pengguna/{user}/reset-password', [PenggunaController::class, 'resetPassword'])->name('pengguna.reset-password');
            Route::post('pengguna/{user}/toggle-aktif', [PenggunaController::class, 'toggleAktif'])->name('pengguna.toggle-aktif');

            // Fase 5: Audit Log (hanya baca, tidak bisa diubah/dihapus, R-AUD-03)
            Route::get('audit-log', [AuditLogController::class, 'index'])->name('audit-log.index');
        });

    // Grup Guru BK — hanya baca, nol route tulis (R-ACL-03)
    Route::middleware(['password.changed', 'role:bk'])
        ->prefix('bk')
        ->name('bk.')
        ->group(function () {
            Route::get('/', [BkBerandaController::class, 'index'])->name('beranda');
            Route::get('/nilai', [BkNilaiController::class, 'index'])->name('nilai.index');
            Route::get('/ranking', [BkRankingController::class, 'index'])->name('ranking.index');
            Route::get('/ranking/ekspor', [BkRankingController::class, 'eksporExcel'])->name('ranking.ekspor');
            Route::get('/eligible', [BkEligibleController::class, 'index'])->name('eligible.index');
            Route::get('/eligible/ekspor', [BkEligibleController::class, 'eksporExcel'])->name('eligible.ekspor');
            Route::get('/eligible/ekspor-pdss', [BkEligibleController::class, 'eksporPdss'])->name('eligible.ekspor-pdss');
            Route::get('/siswa/{siswa}/transkrip', [TranskripController::class, 'unduhUntukSiswa'])->name('siswa.transkrip');
            Route::get('/cari-siswa/suggest', [CariSiswaController::class, 'suggest'])->name('cari-siswa.suggest');
            Route::get('/cari-siswa/{siswa}', [CariSiswaController::class, 'show'])->name('cari-siswa.show');
        });

    // Grup Wali Kelas — hanya baca khusus kelas yang diampu
    Route::middleware(['password.changed', 'role:wali_kelas'])
        ->prefix('wali-kelas')
        ->name('wali-kelas.')
        ->group(function () {
            Route::get('/', [WaliKelasBerandaController::class, 'index'])->name('beranda');
            Route::get('/nilai', [WaliKelasNilaiController::class, 'index'])->name('nilai.index');
            Route::get('/nilai/ekspor', [WaliKelasNilaiController::class, 'eksporLeger'])->name('nilai.ekspor');
            Route::get('/ranking', [WaliKelasRankingController::class, 'index'])->name('ranking.index');
            Route::get('/ranking/ekspor', [WaliKelasRankingController::class, 'ekspor'])->name('ranking.ekspor');
            Route::get('/eligible', [WaliKelasEligibleController::class, 'index'])->name('eligible.index');
            Route::get('/siswa/{siswa}/transkrip', [TranskripController::class, 'unduhUntukSiswa'])->name('siswa.transkrip');
        });

    // Grup Siswa (R-ACL-04, R-ACL-05)
    Route::middleware(['password.changed', 'role:siswa'])
        ->prefix('siswa')
        ->name('siswa.')
        ->group(function () {
            Route::get('/', [SiswaBerandaController::class, 'index'])->name('beranda');
            Route::get('/nilai', [SiswaNilaiController::class, 'index'])->name('nilai.index');
            Route::get('/nilai/{siswa}', [SiswaNilaiController::class, 'show'])->name('nilai.show');
            Route::post('/laporan-nilai', [SiswaLaporanNilaiController::class, 'store'])->name('laporan-nilai.store');
            Route::get('/transkrip/pdf', [TranskripController::class, 'unduhSiswa'])->name('transkrip.pdf');
            Route::get('/peringkat', [SiswaPeringkatController::class, 'index'])->name('peringkat.index');

            // Modul SNBP dilindungi middleware snbp.aktif (R-DEV-22)
            Route::middleware('snbp.aktif')->group(function () {
                Route::get('/snbp', [SiswaSnbpController::class, 'index'])->name('snbp.index');
                Route::post('/snbp/daftar', [SiswaSnbpController::class, 'daftar'])->name('snbp.daftar');
                Route::post('/snbp/batal', [SiswaSnbpController::class, 'batalkan'])->name('snbp.batal');
            });
        });
});
