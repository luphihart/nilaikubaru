<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_batches', function (Blueprint $table) {
            $table->id();
            $table->enum('tipe', ['nilai', 'nilai_pkl', 'siswa']);
            $table->foreignId('tahun_ajaran_id')->nullable()->constrained('tahun_ajarans')->cascadeOnUpdate()->restrictOnDelete();
            $table->unsignedTinyInteger('semester')->nullable();
            $table->foreignId('kelas_id')->nullable()->constrained('kelas')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('jurusan_id')->nullable()->constrained('jurusans')->cascadeOnUpdate()->restrictOnDelete();
            $table->unsignedTinyInteger('tingkat')->nullable();
            $table->string('nama_file', 255);
            $table->enum('status', ['berhasil', 'gagal']);
            $table->unsignedInteger('total_baris');
            $table->unsignedInteger('total_error')->default(0);
            $table->json('detail_error')->nullable();
            $table->foreignId('user_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('nilais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswas')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('mapel_id')->constrained('mapels')->cascadeOnUpdate()->restrictOnDelete();
            $table->unsignedTinyInteger('semester');
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajarans')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('kelas_id')->nullable()->constrained('kelas')->cascadeOnUpdate()->restrictOnDelete();
            $table->decimal('nilai', 5, 2);
            $table->foreignId('import_batch_id')->nullable()->constrained('import_batches')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->timestamps();

            $table->unique(['siswa_id', 'mapel_id', 'semester', 'tahun_ajaran_id'], 'nilais_siswa_mapel_sem_ta_unique');
            $table->index(['kelas_id', 'semester'], 'nilais_kelas_sem_idx');
            $table->index(['tahun_ajaran_id', 'semester'], 'nilais_ta_sem_idx');
            $table->index(['siswa_id', 'semester'], 'nilais_siswa_sem_idx');
        });

        Schema::create('nilai_pkl', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswas')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajarans')->cascadeOnUpdate()->restrictOnDelete();
            $table->decimal('nilai', 5, 2);
            $table->string('tempat_pkl', 200)->nullable();
            $table->text('keterangan')->nullable();
            $table->foreignId('import_batch_id')->nullable()->constrained('import_batches')->cascadeOnUpdate()->nullOnDelete();
            $table->timestamps();

            $table->unique(['siswa_id', 'tahun_ajaran_id'], 'nilai_pkl_siswa_ta_unique');
        });

        Schema::create('kunci_semesters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajarans')->cascadeOnUpdate()->restrictOnDelete();
            $table->unsignedTinyInteger('semester');
            $table->boolean('is_terkunci')->default(false);
            $table->timestamp('dikunci_at')->nullable();
            $table->foreignId('dikunci_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->timestamp('dibuka_at')->nullable();
            $table->foreignId('dibuka_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->text('alasan_buka')->nullable();
            $table->timestamps();

            $table->unique(['tahun_ajaran_id', 'semester'], 'kunci_sem_ta_sem_unique');
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE nilais ADD CONSTRAINT chk_nilais_semester CHECK (semester BETWEEN 1 AND 5)');
            DB::statement('ALTER TABLE nilais ADD CONSTRAINT chk_nilais_nilai CHECK (nilai BETWEEN 0 AND 100)');
            DB::statement('ALTER TABLE nilai_pkl ADD CONSTRAINT chk_nilai_pkl_nilai CHECK (nilai BETWEEN 0 AND 100)');
            DB::statement('ALTER TABLE kunci_semesters ADD CONSTRAINT chk_kunci_semester CHECK (semester BETWEEN 1 AND 6)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kunci_semesters');
        Schema::dropIfExists('nilai_pkl');
        Schema::dropIfExists('nilais');
        Schema::dropIfExists('import_batches');
    }
};
