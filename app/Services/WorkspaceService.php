<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;

class WorkspaceService
{
    public function __construct(private readonly AuditService $audit) {}

    public function create(User $owner, string $name): Workspace
    {
        return DB::transaction(function () use ($owner, $name) {
            $workspace = Workspace::create([
                'name' => $name,
                'owner_id' => $owner->id,
            ]);

            $workspace->members()->attach($owner->id, [
                'role' => Workspace::ROLE_OWNER,
                'joined_at' => now(),
            ]);

            $this->audit->log('workspace.created', $workspace, ['name' => $name], user: $owner, workspace: $workspace);

            return $workspace;
        });
    }

    public function invite(Workspace $workspace, User $inviter, string $email, string $role): Invitation
    {
        if (! in_array($role, [Workspace::ROLE_ADMIN, Workspace::ROLE_MEMBER], true)) {
            throw new \InvalidArgumentException("Cannot invite with role: {$role}");
        }

        // Already a member?
        if ($workspace->members()->where('email', $email)->exists()) {
            throw new \DomainException("{$email} is already a member of this workspace");
        }

        // Pending invite already? Refresh it.
        $invitation = Invitation::firstOrNew([
            'workspace_id' => $workspace->id,
            'email' => $email,
            'accepted_at' => null,
        ]);

        $invitation->fill([
            'role' => $role,
            'invited_by' => $inviter->id,
            'expires_at' => now()->addDays(7),
        ])->save();

        $this->audit->log('member.invited', $invitation, ['email' => $email, 'role' => $role], user: $inviter, workspace: $workspace);

        // In production: dispatch a Mail/Notification job here.
        // SendInvitationEmail::dispatch($invitation);

        return $invitation;
    }

    public function acceptInvitation(string $token, User $user): Workspace
    {
        $invitation = Invitation::where('token', $token)->whereNull('accepted_at')->firstOrFail();

        if ($invitation->isExpired()) {
            throw new \DomainException('This invitation has expired');
        }

        if (strcasecmp($invitation->email, $user->email) !== 0) {
            throw new \DomainException('This invitation was sent to a different email address');
        }

        return DB::transaction(function () use ($invitation, $user) {
            $invitation->workspace->members()->attach($user->id, [
                'role' => $invitation->role,
                'joined_at' => now(),
            ]);

            $invitation->update(['accepted_at' => now()]);

            $this->audit->log('member.joined', $invitation, ['role' => $invitation->role], user: $user, workspace: $invitation->workspace);

            return $invitation->workspace;
        });
    }

    public function removeMember(Workspace $workspace, User $remover, User $target): void
    {
        if ($target->id === $workspace->owner_id) {
            throw new \DomainException('Cannot remove the workspace owner');
        }

        $workspace->members()->detach($target->id);

        $this->audit->log('member.removed', $workspace, ['user_id' => $target->id], user: $remover, workspace: $workspace);
    }
}
