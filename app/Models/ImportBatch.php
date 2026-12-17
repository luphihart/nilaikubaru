<?php

namespace App\Models;

use App\Enums\StatusImport;
use App\Enums\TipeImport;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportBatch extends Model
{
    protected $fillable = [
        'tipe',
        'tahun_ajaran_id',
        'semester',
        'kelas_id',
        'jurusan_id',
        'tingkat',
        'nama_file',
        'status',
        'total_baris',
        'total_error',
        'detail_error',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'tipe' => TipeImport::class,
            'status' => StatusImport::class,
            'detail_error' => 'array',
        ];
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

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
