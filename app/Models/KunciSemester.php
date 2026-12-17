<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KunciSemester extends Model
{
    protected $fillable = [
        'tahun_ajaran_id',
        'semester',
        'is_terkunci',
        'dikunci_at',
        'dikunci_by',
        'dibuka_at',
        'dibuka_by',
        'alasan_buka',
    ];

    protected function casts(): array
    {
        return [
            'semester' => 'integer',
            'is_terkunci' => 'boolean',
            'dikunci_at' => 'datetime',
            'dibuka_at' => 'datetime',
        ];
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    public function pengunci(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dikunci_by');
    }

    public function pembuka(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuka_by');
    }
}
