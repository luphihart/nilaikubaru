<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('snbp_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->unique()->constrained('tahun_ajarans')->cascadeOnUpdate()->restrictOnDelete();
            $table->boolean('is_aktif')->default(false);
            $table->enum('status', ['draft', 'buka', 'tutup', 'final'])->default('draft');
            $table->dateTime('tanggal_buka')->nullable();
            $table->dateTime('tanggal_tutup')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamp('finalized_at')->nullable();
            $table->foreignId('finalized_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('snbp_kuota', function (Blueprint $table) {
            $table->id();
            $table->foreignId('snbp_setting_id')->constrained('snbp_settings')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('jurusan_id')->constrained('jurusans')->cascadeOnUpdate()->restrictOnDelete();
            $table->unsignedSmallInteger('kuota')->default(0);
            $table->timestamps();

            $table->unique(['snbp_setting_id', 'jurusan_id'], 'snbp_kuota_setting_jurusan_unique');
        });

        Schema::create('snbp_mapel_prioritas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('snbp_setting_id')->constrained('snbp_settings')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('jurusan_id')->constrained('jurusans')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('mapel_id')->constrained('mapels')->cascadeOnUpdate()->restrictOnDelete();
            $table->unsignedSmallInteger('urutan');
            $table->timestamps();

            $table->unique(['snbp_setting_id', 'jurusan_id', 'mapel_id'], 'smp_setting_jurusan_mapel_unique');
            $table->index(['snbp_setting_id', 'jurusan_id', 'urutan'], 'smp_setting_jurusan_urutan_idx');
        });

        Schema::create('snbp_pendaftaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('snbp_setting_id')->constrained('snbp_settings')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('siswa_id')->constrained('siswas')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('jurusan_id')->constrained('jurusans')->cascadeOnUpdate()->restrictOnDelete();
            $table->dateTime('tanggal_daftar');
            $table->dateTime('dibatalkan_at')->nullable();
            $table->unsignedTinyInteger('jumlah_daftar_ulang')->default(0);
            $table->enum('status_terakhir', ['eligible', 'cadangan'])->nullable();
            $table->dateTime('status_berubah_at')->nullable();
            $table->enum('status_final', ['eligible', 'cadangan'])->nullable();
            $table->unsignedSmallInteger('rank_snapshot')->nullable();
            $table->unsignedSmallInteger('urutan_snapshot')->nullable();
            $table->decimal('rata_snapshot', 7, 4)->nullable();
            $table->timestamps();

            $table->unique(['snbp_setting_id', 'siswa_id'], 'sp_setting_siswa_unique');
            $table->index(['snbp_setting_id', 'jurusan_id', 'dibatalkan_at'], 'sp_setting_jurusan_batal_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('snbp_pendaftaran');
        Schema::dropIfExists('snbp_mapel_prioritas');
        Schema::dropIfExists('snbp_kuota');
        Schema::dropIfExists('snbp_settings');
    }
};
