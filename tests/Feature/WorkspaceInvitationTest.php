<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\User;
use App\Models\Workspace;
use App\Services\WorkspaceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkspaceInvitationTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_invite_a_member(): void
    {
        [$owner, $workspace] = $this->makeWorkspace();

        $service = app(WorkspaceService::class);
        $invitation = $service->invite($workspace, $owner, 'invitee@example.com', 'member');

        $this->assertInstanceOf(Invitation::class, $invitation);
        $this->assertSame('invitee@example.com', $invitation->email);
        $this->assertSame('member', $invitation->role);
        $this->assertNotEmpty($invitation->token);
        $this->assertTrue($invitation->expires_at->isFuture());
    }

    public function test_invitee_can_accept_and_become_member(): void
    {
        [$owner, $workspace] = $this->makeWorkspace();

        $service = app(WorkspaceService::class);
        $invitation = $service->invite($workspace, $owner, 'invitee@example.com', 'member');

        $invitee = User::factory()->create(['email' => 'invitee@example.com']);

        $service->acceptInvitation($invitation->token, $invitee);

        $this->assertTrue($workspace->fresh()->hasMember($invitee));
        $this->assertSame('member', $workspace->userRole($invitee));
        $this->assertNotNull($invitation->fresh()->accepted_at);
    }

    public function test_cannot_accept_invitation_with_wrong_email(): void
    {
        [$owner, $workspace] = $this->makeWorkspace();

        $service = app(WorkspaceService::class);
        $invitation = $service->invite($workspace, $owner, 'invitee@example.com', 'member');

        $wrongPerson = User::factory()->create(['email' => 'imposter@example.com']);

        $this->expectException(\DomainException::class);
        $service->acceptInvitation($invitation->token, $wrongPerson);
    }

    public function test_cannot_invite_existing_member(): void
    {
        [$owner, $workspace] = $this->makeWorkspace();
        $existingMember = User::factory()->create(['email' => 'member@example.com']);
        $workspace->members()->attach($existingMember->id, ['role' => 'member', 'joined_at' => now()]);

        $service = app(WorkspaceService::class);

        $this->expectException(\DomainException::class);
        $service->invite($workspace, $owner, 'member@example.com', 'member');
    }

    public function test_expired_invitation_cannot_be_accepted(): void
    {
        [$owner, $workspace] = $this->makeWorkspace();

        $service = app(WorkspaceService::class);
        $invitation = $service->invite($workspace, $owner, 'late@example.com', 'member');

        // Force expiration
        $invitation->update(['expires_at' => now()->subDay()]);

        $invitee = User::factory()->create(['email' => 'late@example.com']);

        $this->expectException(\DomainException::class);
        $service->acceptInvitation($invitation->token, $invitee);
    }

    /**
     * @return array{0: User, 1: Workspace}
     */
    private function makeWorkspace(): array
    {
        $owner = User::factory()->create();
        $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);
        $workspace->members()->attach($owner->id, ['role' => 'owner', 'joined_at' => now()]);
        return [$owner, $workspace];
    }
}
