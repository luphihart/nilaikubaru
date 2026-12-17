<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RankingSemester extends Model
{
    protected $fillable = [
        'siswa_id',
        'tahun_ajaran_id',
        'kelas_id',
        'jurusan_id',
        'tingkat',
        'semester',
        'jumlah_mapel',
        'is_lengkap',
        'rata_rata',
        'rank_kelas',
        'total_kelas',
        'rank_jurusan',
        'total_jurusan',
        'dihitung_at',
    ];

    protected function casts(): array
    {
        return [
            'is_lengkap' => 'boolean',
            'rata_rata' => 'decimal:4',
            'dihitung_at' => 'datetime',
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

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function jurusan(): BelongsTo
    {
        return $this->belongsTo(Jurusan::class);
    }
}
