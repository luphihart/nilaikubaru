<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengaturan_sekolah', function (Blueprint $table) {
            $table->string('kop_logo_path', 255)->nullable()->after('logo_path');
            $table->string('kop_baris1', 150)->nullable()->after('kop_logo_path');
            $table->string('kop_baris2', 150)->nullable()->after('kop_baris1');
            $table->string('kop_baris3', 150)->nullable()->after('kop_baris2');
            $table->string('kop_baris4', 150)->nullable()->after('kop_baris3');
            $table->string('kop_alamat', 255)->nullable()->after('kop_baris4');
            $table->string('kop_telp', 100)->nullable()->after('kop_alamat');
            $table->string('kop_email', 120)->nullable()->after('kop_telp');
            $table->string('kop_web', 120)->nullable()->after('kop_email');
            $table->string('kop_sosmed', 150)->nullable()->after('kop_web');
            $table->string('kota_ttd', 100)->nullable()->after('kop_sosmed');
            $table->string('kepsek_nama', 150)->nullable()->after('kota_ttd');
            $table->string('kepsek_nip', 50)->nullable()->after('kepsek_nama');
            $table->string('kepsek_ttd_path', 255)->nullable()->after('kepsek_nip');
        });
    }

    public function down(): void
    {
        Schema::table('pengaturan_sekolah', function (Blueprint $table) {
            $table->dropColumn([
                'kop_logo_path',
                'kop_baris1',
                'kop_baris2',
                'kop_baris3',
                'kop_baris4',
                'kop_alamat',
                'kop_telp',
                'kop_email',
                'kop_web',
                'kop_sosmed',
                'kota_ttd',
                'kepsek_nama',
                'kepsek_nip',
                'kepsek_ttd_path',
            ]);
        });
    }
};
