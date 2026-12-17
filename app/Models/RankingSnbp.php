<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RankingSnbp extends Model
{
    protected $table = 'ranking_snbp';

    protected $fillable = [
        'siswa_id',
        'tahun_ajaran_id',
        'jurusan_id',
        'rata_sem1',
        'rata_sem2',
        'rata_sem3',
        'rata_sem4',
        'rata_sem5',
        'jumlah_mapel_total',
        'rata_rata_snbp',
        'is_lengkap',
        'rank_jurusan',
        'total_jurusan',
        'dihitung_at',
    ];

    protected function casts(): array
    {
        return [
            'rata_sem1' => 'decimal:4',
            'rata_sem2' => 'decimal:4',
            'rata_sem3' => 'decimal:4',
            'rata_sem4' => 'decimal:4',
            'rata_sem5' => 'decimal:4',
            'rata_rata_snbp' => 'decimal:4',
            'is_lengkap' => 'boolean',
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

    public function jurusan(): BelongsTo
    {
        return $this->belongsTo(Jurusan::class);
    }
}
