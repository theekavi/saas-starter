<?php

namespace App\Models\Concerns;

use App\Models\Scopes\WorkspaceScope;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Apply this trait to any model that belongs to a workspace.
 * It automatically:
 *   - Adds the WorkspaceScope global scope
 *   - Sets workspace_id on creation from the current workspace
 *   - Provides a workspace() relationship
 */
trait BelongsToWorkspace
{
    public static function bootBelongsToWorkspace(): void
    {
        static::addGlobalScope(new WorkspaceScope);

        static::creating(function ($model) {
            if (empty($model->workspace_id)) {
                $workspace = static::resolveCurrentWorkspace();
                if ($workspace) {
                    $model->workspace_id = $workspace->id;
                }
            }
        });
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    private static function resolveCurrentWorkspace(): ?Workspace
    {
        if (app()->bound('current_workspace')) {
            return app('current_workspace');
        }

        return auth()->user()?->currentWorkspace();
    }
}
