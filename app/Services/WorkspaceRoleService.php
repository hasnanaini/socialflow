<?php

namespace App\Services;

use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;

class WorkspaceRoleService
{
    /**
     * @var array<string, list<string>>
     */
    protected const PERMISSIONS = [
        'manage_billing' => ['Owner'],
        'manage_workspace' => ['Owner', 'Admin'],
        'manage_team' => ['Owner', 'Admin'],
        'manage_channels' => ['Owner', 'Admin'],
        'create_edit_content' => ['Owner', 'Admin', 'Editor', 'Publisher'],
        'publish_content' => ['Owner', 'Admin', 'Publisher'],
    ];

    public function resolveRole(User $user, Workspace $workspace): string
    {
        if ($user->isSuperAdmin() || (int) $workspace->owner_id === (int) $user->id) {
            return 'Owner';
        }

        $memberRole = WorkspaceMember::forWorkspace($workspace->id)
            ->where('user_id', $user->id)
            ->value('role');

        if (in_array($memberRole, ['Super Admin', 'Workspace Owner'], true)) {
            return 'Owner';
        }

        if (in_array($memberRole, ['Admin', 'Editor', 'Publisher', 'Viewer'], true)) {
            return (string) $memberRole;
        }

        return 'Viewer';
    }

    public function allows(User $user, Workspace $workspace, string $ability): bool
    {
        $role = $this->resolveRole($user, $workspace);
        $allowedRoles = self::PERMISSIONS[$ability] ?? [];

        return in_array($role, $allowedRoles, true);
    }
}
