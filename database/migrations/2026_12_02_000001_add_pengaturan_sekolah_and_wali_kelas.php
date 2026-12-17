<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan_sekolah', function (Blueprint $table) {
            $table->id();
            $table->string('nama_sekolah', 150)->default('SMK Negeri 1');
            $table->string('npsn', 30)->nullable();
            $table->string('alamat', 255)->nullable();
            $table->string('logo_path', 255)->nullable();
            $table->decimal('kktp', 5, 2)->default(75.00);
            $table->timestamps();
        });

        if (DB::getDriverName() === 'mysql' || DB::getDriverName() === 'mariadb') {
            DB::statement("ALTER TABLE users MODIFY role ENUM('admin', 'bk', 'wali_kelas', 'siswa') NOT NULL DEFAULT 'siswa'");
        }

        Schema::table('kelas', function (Blueprint $table) {
            $table->foreignId('wali_kelas_user_id')
                ->nullable()
                ->after('wali_kelas')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('kelas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('wali_kelas_user_id');
        });

        if (DB::getDriverName() === 'mysql' || DB::getDriverName() === 'mariadb') {
            DB::statement("ALTER TABLE users MODIFY role ENUM('admin', 'bk', 'siswa') NOT NULL DEFAULT 'siswa'");
        }

        Schema::dropIfExists('pengaturan_sekolah');
    }
};
