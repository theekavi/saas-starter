<?php

namespace App\Http\Controllers;

use App\Models\Workspace;
use App\Services\WorkspaceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvitationController extends Controller
{
    public function __construct(private readonly WorkspaceService $workspaces) {}

    public function store(Request $request, Workspace $workspace): JsonResponse
    {
        $this->authorize('invite', $workspace);

        $validated = $request->validate([
            'email' => 'required|email|max:255',
            'role' => 'required|in:admin,member',
        ]);

        try {
            $invitation = $this->workspaces->invite(
                $workspace,
                $request->user(),
                $validated['email'],
                $validated['role'],
            );
        } catch (\DomainException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }

        return response()->json([
            'invitation' => $invitation->only(['id', 'email', 'role', 'expires_at']),
            'accept_url' => url("/invitations/{$invitation->token}"),
        ], 201);
    }

    public function accept(Request $request, string $token): JsonResponse
    {
        try {
            $workspace = $this->workspaces->acceptInvitation($token, $request->user());
        } catch (\DomainException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            return response()->json(['error' => 'invitation not found'], 404);
        }

        return response()->json([
            'status' => 'accepted',
            'workspace' => $workspace,
        ]);
    }
}
