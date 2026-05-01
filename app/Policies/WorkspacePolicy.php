<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Workspace;

class WorkspacePolicy
{
    public function view(User $user, Workspace $workspace): bool
    {
        return $workspace->hasMember($user);
    }

    public function update(User $user, Workspace $workspace): bool
    {
        $role = $workspace->userRole($user);
        return in_array($role, [Workspace::ROLE_OWNER, Workspace::ROLE_ADMIN], true);
    }

    public function delete(User $user, Workspace $workspace): bool
    {
        return $workspace->owner_id === $user->id;
    }

    public function invite(User $user, Workspace $workspace): bool
    {
        $role = $workspace->userRole($user);
        return in_array($role, [Workspace::ROLE_OWNER, Workspace::ROLE_ADMIN], true);
    }
}
