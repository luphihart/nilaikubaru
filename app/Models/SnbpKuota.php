<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SnbpKuota extends Model
{
    protected $table = 'snbp_kuota';

    protected $fillable = [
        'snbp_setting_id',
        'jurusan_id',
        'kuota',
    ];

    protected function casts(): array
    {
        return [
            'kuota' => 'integer',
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
}
