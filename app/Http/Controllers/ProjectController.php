<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    /**
     * List all projects in the current workspace.
     * Note: thanks to WorkspaceScope, Project::query() already filters by tenant.
     */
    public function index(): JsonResponse
    {
        $projects = Project::orderBy('created_at', 'desc')->get();

        return response()->json(['projects' => $projects]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:2000',
        ]);

        // workspace_id is set automatically by BelongsToWorkspace trait
        $project = Project::create($validated);

        $this->audit->log('project.created', $project, $validated);

        return response()->json(['project' => $project], 201);
    }

    public function show(Project $project): JsonResponse
    {
        // No authorization check needed: WorkspaceScope already filtered.
        // Attempting to access another tenant's project returns 404.
        return response()->json(['project' => $project]);
    }

    public function update(Request $request, Project $project): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:120',
            'description' => 'nullable|string|max:2000',
        ]);

        $original = $project->only(array_keys($validated));
        $project->update($validated);

        $this->audit->log('project.updated', $project, [
            'old' => $original,
            'new' => $validated,
        ]);

        return response()->json(['project' => $project]);
    }

    public function destroy(Project $project): JsonResponse
    {
        $this->audit->log('project.deleted', $project, ['name' => $project->name]);
        $project->delete();

        return response()->json(['status' => 'deleted']);
    }
}
