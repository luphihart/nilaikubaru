<?php

namespace App\Models;

use App\Enums\StatusLaporanNilai;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LaporanNilai extends Model
{
    protected $table = 'laporan_nilais';

    protected $fillable = [
        'siswa_id',
        'tahun_ajaran_id',
        'semester',
        'mapel_id',
        'nilai_sistem',
        'nilai_seharusnya',
        'keterangan',
        'status',
        'catatan_admin',
        'ditangani_by',
        'ditangani_at',
    ];

    protected function casts(): array
    {
        return [
            'semester' => 'integer',
            'nilai_sistem' => 'decimal:2',
            'nilai_seharusnya' => 'decimal:2',
            'status' => StatusLaporanNilai::class,
            'ditangani_at' => 'datetime',
        ];
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    public function mapel(): BelongsTo
    {
        return $this->belongsTo(Mapel::class);
    }

    public function penangan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditangani_by');
    }
}
