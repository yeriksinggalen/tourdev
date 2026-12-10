<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;

class AuditLogger
{
    public static function log(
        ?User $user,
        ?int $versionId,
        string $action,
        string $objectType,
        ?int $objectId = null,
        array $changes = []
    ): AuditLog {
        return AuditLog::create([
            'user_id' => $user?->id,
            'version_id' => $versionId,
            'action' => $action,
            'object_type' => $objectType,
            'object_id' => $objectId,
            'changes' => $changes,
            'created_at' => now(),
        ]);
    }
}
