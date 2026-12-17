<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jurusans', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 10)->unique();
            $table->string('nama', 100);
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('tahun_ajarans', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 9)->unique();
            $table->unsignedSmallInteger('tahun_mulai');
            $table->boolean('is_aktif')->default(false);
            $table->timestamps();
        });

        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajarans')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('jurusan_id')->constrained('jurusans')->cascadeOnUpdate()->restrictOnDelete();
            $table->unsignedTinyInteger('tingkat');
            $table->string('nama', 30);
            $table->string('wali_kelas', 120)->nullable();
            $table->timestamps();

            $table->unique(['tahun_ajaran_id', 'nama'], 'kelas_ta_nama_unique');
            $table->index(['tahun_ajaran_id', 'jurusan_id', 'tingkat'], 'kelas_ta_jurusan_tingkat_idx');
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE kelas ADD CONSTRAINT chk_kelas_tingkat CHECK (tingkat IN (10, 11, 12))');
        }

        Schema::create('siswas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->string('nis', 20)->unique();
            $table->string('nisn', 20)->nullable()->unique();
            $table->string('nama', 120);
            $table->enum('jenis_kelamin', ['L', 'P'])->nullable();
            $table->foreignId('jurusan_id')->constrained('jurusans')->cascadeOnUpdate()->restrictOnDelete();
            $table->unsignedSmallInteger('angkatan');
            $table->enum('status', ['aktif', 'lulus', 'pindah', 'keluar'])->default('aktif');
            $table->timestamps();

            $table->index(['angkatan', 'jurusan_id'], 'siswas_angkatan_jurusan_idx');
        });

        Schema::create('riwayat_kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswas')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajarans')->cascadeOnUpdate()->restrictOnDelete();
            $table->timestamps();

            $table->unique(['siswa_id', 'tahun_ajaran_id'], 'riwayat_kelas_siswa_ta_unique');
            $table->index(['kelas_id', 'tahun_ajaran_id'], 'riwayat_kelas_kelas_ta_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_kelas');
        Schema::dropIfExists('siswas');
        Schema::dropIfExists('kelas');
        Schema::dropIfExists('tahun_ajarans');
        Schema::dropIfExists('jurusans');
    }
};
