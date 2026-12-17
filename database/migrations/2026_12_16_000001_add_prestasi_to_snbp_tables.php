<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('snbp_settings', function (Blueprint $table) {
            $table->decimal('poin_prestasi_kota', 5, 2)->default(0.50)->after('catatan');
            $table->decimal('poin_prestasi_provinsi', 5, 2)->default(1.00)->after('poin_prestasi_kota');
            $table->decimal('poin_prestasi_nasional', 5, 2)->default(2.00)->after('poin_prestasi_provinsi');
            $table->decimal('poin_prestasi_internasional', 5, 2)->default(3.00)->after('poin_prestasi_nasional');
        });

        Schema::table('snbp_pendaftaran', function (Blueprint $table) {
            $table->boolean('punya_prestasi')->default(false)->after('jumlah_daftar_ulang');
            $table->string('prestasi_nama', 200)->nullable()->after('punya_prestasi');
            $table->enum('prestasi_tingkat', ['kota_kab', 'provinsi', 'nasional', 'internasional'])->nullable()->after('prestasi_nama');
            $table->string('prestasi_keterangan', 255)->nullable()->after('prestasi_tingkat');
            $table->string('prestasi_bukti_path', 255)->nullable()->after('prestasi_keterangan');
            $table->enum('prestasi_status', ['menunggu', 'disetujui', 'ditolak'])->nullable()->after('prestasi_bukti_path');
            $table->string('prestasi_catatan_admin', 255)->nullable()->after('prestasi_status');
            $table->foreignId('prestasi_diverifikasi_by')->nullable()->after('prestasi_catatan_admin')->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->timestamp('prestasi_diverifikasi_at')->nullable()->after('prestasi_diverifikasi_by');
            $table->decimal('poin_prestasi_snapshot', 5, 2)->nullable()->after('rata_snapshot');
            $table->decimal('skor_snapshot', 7, 4)->nullable()->after('poin_prestasi_snapshot');
        });
    }

    public function down(): void
    {
        Schema::table('snbp_pendaftaran', function (Blueprint $table) {
            $table->dropForeign(['prestasi_diverifikasi_by']);
            $table->dropColumn([
                'punya_prestasi',
                'prestasi_nama',
                'prestasi_tingkat',
                'prestasi_keterangan',
                'prestasi_bukti_path',
                'prestasi_status',
                'prestasi_catatan_admin',
                'prestasi_diverifikasi_by',
                'prestasi_diverifikasi_at',
                'poin_prestasi_snapshot',
                'skor_snapshot',
            ]);
        });

        Schema::table('snbp_settings', function (Blueprint $table) {
            $table->dropColumn([
                'poin_prestasi_kota',
                'poin_prestasi_provinsi',
                'poin_prestasi_nasional',
                'poin_prestasi_internasional',
            ]);
        });
    }
};
