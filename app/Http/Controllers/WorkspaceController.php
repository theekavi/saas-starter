<?php

namespace App\Http\Controllers;

use App\Models\Workspace;
use App\Services\AuditService;
use App\Services\WorkspaceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WorkspaceController extends Controller
{
    public function __construct(
        private readonly WorkspaceService $workspaces,
        private readonly AuditService $audit,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $workspaces = $request->user()->workspaces()->get();
        return response()->json(['workspaces' => $workspaces]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|min:2|max:100',
        ]);

        $workspace = $this->workspaces->create($request->user(), $validated['name']);

        return response()->json(['workspace' => $workspace], 201);
    }

    public function show(Request $request, Workspace $workspace): JsonResponse
    {
        $this->authorize('view', $workspace);

        return response()->json([
            'workspace' => $workspace,
            'role' => $workspace->userRole($request->user()),
            'members' => $workspace->members()->get(['users.id', 'users.name', 'users.email']),
        ]);
    }

    public function update(Request $request, Workspace $workspace): JsonResponse
    {
        $this->authorize('update', $workspace);

        $validated = $request->validate([
            'name' => 'required|string|min:2|max:100',
        ]);

        $original = $workspace->only(['name']);
        $workspace->update($validated);

        $this->audit->log('workspace.updated', $workspace, [
            'old' => $original,
            'new' => $workspace->only(['name']),
        ]);

        return response()->json(['workspace' => $workspace]);
    }

    public function destroy(Request $request, Workspace $workspace): JsonResponse
    {
        $this->authorize('delete', $workspace);

        $this->audit->log('workspace.deleted', $workspace, ['name' => $workspace->name]);
        $workspace->delete();

        return response()->json(['status' => 'deleted']);
    }
}
