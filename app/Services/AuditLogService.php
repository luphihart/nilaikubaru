<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLogService
{
    public function catat(
        string $aksi,
        Model|string $target,
        ?array $dataLama = null,
        ?array $dataBaru = null,
        ?int $targetId = null,
    ): AuditLog {
        $targetType = $target instanceof Model ? $target::class : $target;
        $resolvedTargetId = $target instanceof Model ? $target->getKey() : $targetId;

        return AuditLog::create([
            'user_id' => Auth::id(),
            'aksi' => $aksi,
            'target_type' => $targetType,
            'target_id' => $resolvedTargetId,
            'data_lama' => $dataLama,
            'data_baru' => $dataBaru,
            'ip_address' => request()?->ip(),
            'created_at' => now(),
        ]);
    }
}
