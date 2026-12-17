<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SnbpMapelPrioritas extends Model
{
    protected $table = 'snbp_mapel_prioritas';

    protected $fillable = [
        'snbp_setting_id',
        'jurusan_id',
        'mapel_id',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
        ];
    }

    public function snbpSetting(): BelongsTo
    {
        return $this->belongsTo(SnbpSetting::class);
    }

    public function jurusan(): BelongsTo
    {
        return $this->belongsTo(Jurusan::class);
    }

    public function mapel(): BelongsTo
    {
        return $this->belongsTo(Mapel::class);
    }
}
