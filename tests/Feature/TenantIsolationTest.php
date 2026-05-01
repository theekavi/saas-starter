<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The single most important test in this codebase: prove that data
 * created in Workspace A is *invisible* to a user in Workspace B,
 * even when querying directly through Eloquent.
 */
class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_cannot_see_projects_from_other_workspaces(): void
    {
        // Setup: two workspaces with separate owners and projects
        $alice = User::factory()->create();
        $aliceWorkspace = Workspace::factory()->create(['owner_id' => $alice->id]);
        $aliceWorkspace->members()->attach($alice->id, ['role' => 'owner', 'joined_at' => now()]);

        $bob = User::factory()->create();
        $bobWorkspace = Workspace::factory()->create(['owner_id' => $bob->id]);
        $bobWorkspace->members()->attach($bob->id, ['role' => 'owner', 'joined_at' => now()]);

        // Act in Alice's context
        $this->actingAs($alice);
        session(['current_workspace_id' => $aliceWorkspace->id]);
        $aliceProject = Project::create(['name' => 'Alice secret project']);

        // Act in Bob's context
        $this->actingAs($bob);
        session(['current_workspace_id' => $bobWorkspace->id]);
        $bobProject = Project::create(['name' => 'Bob secret project']);

        // Assert: Bob queries projects, sees only his own
        $bobProjects = Project::all();
        $this->assertCount(1, $bobProjects);
        $this->assertSame($bobProject->id, $bobProjects->first()->id);

        // Assert: Bob cannot find Alice's project even by id
        $this->assertNull(Project::find($aliceProject->id));

        // Switch back to Alice — she sees only hers
        $this->actingAs($alice);
        session(['current_workspace_id' => $aliceWorkspace->id]);
        $aliceProjects = Project::all();
        $this->assertCount(1, $aliceProjects);
        $this->assertSame($aliceProject->id, $aliceProjects->first()->id);
    }

    public function test_api_returns_404_for_other_tenants_resource(): void
    {
        $alice = User::factory()->create();
        $aliceWorkspace = Workspace::factory()->create(['owner_id' => $alice->id]);
        $aliceWorkspace->members()->attach($alice->id, ['role' => 'owner', 'joined_at' => now()]);

        $bob = User::factory()->create();
        $bobWorkspace = Workspace::factory()->create(['owner_id' => $bob->id]);
        $bobWorkspace->members()->attach($bob->id, ['role' => 'owner', 'joined_at' => now()]);

        // Alice creates a project
        $this->actingAs($alice);
        session(['current_workspace_id' => $aliceWorkspace->id]);
        $aliceProject = Project::create(['name' => 'Alice project']);

        // Bob tries to access Alice's project by id — 404
        $this->actingAs($bob);
        session(['current_workspace_id' => $bobWorkspace->id]);
        $this->getJson("/api/projects/{$aliceProject->id}")->assertStatus(404);
    }

    public function test_creating_a_project_assigns_current_workspace(): void
    {
        $alice = User::factory()->create();
        $workspace = Workspace::factory()->create(['owner_id' => $alice->id]);
        $workspace->members()->attach($alice->id, ['role' => 'owner', 'joined_at' => now()]);

        $this->actingAs($alice);
        session(['current_workspace_id' => $workspace->id]);

        $project = Project::create(['name' => 'New project']);

        $this->assertSame($workspace->id, $project->workspace_id);
    }
}
