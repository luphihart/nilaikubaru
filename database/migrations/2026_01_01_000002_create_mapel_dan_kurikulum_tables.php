<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mapels', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama', 150);
            $table->string('kelompok', 50)->nullable();
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('mapel_kurikulum', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mapel_id')->constrained('mapels')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('jurusan_id')->constrained('jurusans')->cascadeOnUpdate()->restrictOnDelete();
            $table->unsignedTinyInteger('tingkat');
            $table->unsignedSmallInteger('urutan');
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();

            $table->unique(['mapel_id', 'jurusan_id', 'tingkat'], 'mk_mapel_jurusan_tingkat_unique');
            $table->index(['jurusan_id', 'tingkat', 'urutan'], 'mk_jurusan_tingkat_urutan_idx');
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE mapel_kurikulum ADD CONSTRAINT chk_mk_tingkat CHECK (tingkat IN (10, 11, 12))');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mapel_kurikulum');
        Schema::dropIfExists('mapels');
    }
};
