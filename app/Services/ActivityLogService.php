<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use App\Models\Workspace;

class ActivityLogService
{
    public function record(
        Workspace $workspace,
        ?User $user,
        string $action,
        string $detail,
        array $metadata = [],
        ?string $ipAddress = null
    ): ActivityLog {
        return ActivityLog::create([
            'workspace_id' => $workspace->id,
            'user_id' => $user?->id,
            'actor_name' => $user?->name ?? 'Sistem Otomatis',
            'action' => $action,
            'detail' => $detail,
            'metadata' => $metadata,
            'ip_address' => $ipAddress ?? request()?->ip(),
        ]);
    }
}
