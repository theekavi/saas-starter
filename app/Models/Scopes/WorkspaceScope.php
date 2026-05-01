<?php

namespace App\Models\Scopes;

use App\Models\Workspace;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Automatically scopes queries to the current workspace.
 *
 * This is the heart of multi-tenancy: any model using this scope can only
 * see records belonging to the currently-active workspace. Cross-tenant
 * queries become physically impossible without explicitly bypassing the scope.
 *
 * Bypass when needed (e.g. admin tooling, jobs, tests):
 *   Project::withoutGlobalScope(WorkspaceScope::class)->get();
 */
class WorkspaceScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $workspace = $this->currentWorkspace();
        if (! $workspace) {
            // No workspace context: return no results to fail safe.
            $builder->whereRaw('1 = 0');
            return;
        }

        $builder->where($model->qualifyColumn('workspace_id'), $workspace->id);
    }

    private function currentWorkspace(): ?Workspace
    {
        // 1. Explicitly bound (used in jobs, tests)
        if ($workspace = app()->bound('current_workspace') ? app('current_workspace') : null) {
            return $workspace;
        }

        // 2. Authenticated user's current workspace
        if (auth()->check()) {
            return auth()->user()->currentWorkspace();
        }

        return null;
    }
}
