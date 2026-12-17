<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MapelKurikulum extends Model
{
    protected $table = 'mapel_kurikulum';

    protected $fillable = [
        'mapel_id',
        'jurusan_id',
        'tingkat',
        'urutan',
        'is_aktif',
    ];

    protected function casts(): array
    {
        return [
            'tingkat' => 'integer',
            'urutan' => 'integer',
            'is_aktif' => 'boolean',
        ];
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_aktif', true);
    }

    public function mapel(): BelongsTo
    {
        return $this->belongsTo(Mapel::class);
    }

    public function jurusan(): BelongsTo
    {
        return $this->belongsTo(Jurusan::class);
    }
}
