<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * The currently active workspace for this user (set in session).
     * In production, prefer storing this on the user record or in JWT claims.
     */
    public function currentWorkspace(): ?Workspace
    {
        if ($id = session('current_workspace_id')) {
            return $this->workspaces()->where('workspaces.id', $id)->first();
        }

        return $this->workspaces()->first();
    }

    public function workspaces(): BelongsToMany
    {
        return $this->belongsToMany(Workspace::class, 'workspace_members')
            ->withPivot('role', 'joined_at')
            ->withTimestamps();
    }

    public function ownedWorkspaces(): HasMany
    {
        return $this->hasMany(Workspace::class, 'owner_id');
    }

    public function roleIn(Workspace $workspace): ?string
    {
        $member = $this->workspaces()
            ->where('workspaces.id', $workspace->id)
            ->first();

        return $member?->pivot->role;
    }
}
