<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan_nilais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswas')->cascadeOnDelete();
            $table->foreignId('tahun_ajaran_id')->nullable()->constrained('tahun_ajarans')->nullOnDelete();
            $table->unsignedTinyInteger('semester');
            $table->foreignId('mapel_id')->constrained('mapels')->cascadeOnDelete();
            $table->decimal('nilai_sistem', 5, 2)->nullable();
            $table->decimal('nilai_seharusnya', 5, 2)->nullable();
            $table->text('keterangan');
            $table->string('status', 20)->default('menunggu')->index();
            $table->text('catatan_admin')->nullable();
            $table->foreignId('ditangani_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ditangani_at')->nullable();
            $table->timestamps();

            $table->index(['siswa_id', 'status']);
            $table->index(['semester', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_nilais');
    }
};
