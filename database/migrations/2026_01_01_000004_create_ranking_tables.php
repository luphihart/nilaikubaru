<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ranking_semesters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswas')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajarans')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('jurusan_id')->constrained('jurusans')->cascadeOnUpdate()->restrictOnDelete();
            $table->unsignedTinyInteger('tingkat');
            $table->unsignedTinyInteger('semester');
            $table->unsignedTinyInteger('jumlah_mapel')->default(0);
            $table->boolean('is_lengkap')->default(false);
            $table->decimal('rata_rata', 7, 4)->nullable();
            $table->unsignedSmallInteger('rank_kelas')->nullable();
            $table->unsignedSmallInteger('total_kelas')->default(0);
            $table->unsignedSmallInteger('rank_jurusan')->nullable();
            $table->unsignedSmallInteger('total_jurusan')->default(0);
            $table->timestamp('dihitung_at');
            $table->timestamps();

            $table->unique(['siswa_id', 'semester', 'tahun_ajaran_id'], 'rs_siswa_sem_ta_unique');
            $table->index(['kelas_id', 'semester', 'rank_kelas'], 'rs_kelas_sem_rank_idx');
            $table->index(['jurusan_id', 'tingkat', 'tahun_ajaran_id', 'semester', 'rank_jurusan'], 'rs_jurusan_rank_idx');
        });

        Schema::create('ranking_snbp', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswas')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajarans')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('jurusan_id')->constrained('jurusans')->cascadeOnUpdate()->restrictOnDelete();
            $table->decimal('rata_sem1', 7, 4)->nullable();
            $table->decimal('rata_sem2', 7, 4)->nullable();
            $table->decimal('rata_sem3', 7, 4)->nullable();
            $table->decimal('rata_sem4', 7, 4)->nullable();
            $table->decimal('rata_sem5', 7, 4)->nullable();
            $table->unsignedSmallInteger('jumlah_mapel_total')->nullable();
            $table->decimal('rata_rata_snbp', 7, 4)->nullable();
            $table->boolean('is_lengkap')->default(false);
            $table->unsignedSmallInteger('rank_jurusan')->nullable();
            $table->unsignedSmallInteger('total_jurusan')->default(0);
            $table->timestamp('dihitung_at');
            $table->timestamps();

            $table->unique(['siswa_id', 'tahun_ajaran_id'], 'rsnbp_siswa_ta_unique');
            $table->index(['tahun_ajaran_id', 'jurusan_id', 'rank_jurusan'], 'rsnbp_ta_jurusan_rank_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ranking_snbp');
        Schema::dropIfExists('ranking_semesters');
    }
};
