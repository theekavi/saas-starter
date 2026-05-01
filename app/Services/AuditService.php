<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AuditService
{
    /**
     * Record an audit log entry.
     *
     * @param  array<string, mixed>|null  $changes
     */
    public function log(
        string $action,
        ?Model $subject = null,
        ?array $changes = null,
        ?User $user = null,
        ?Workspace $workspace = null,
    ): AuditLog {
        $user = $user ?? auth()->user();
        $workspace = $workspace ?? $user?->currentWorkspace();

        /** @var Request|null $request */
        $request = app()->bound('request') ? app('request') : null;

        return AuditLog::create([
            'user_id' => $user?->id,
            'workspace_id' => $workspace?->id,
            'action' => $action,
            'subject_type' => $subject ? get_class($subject) : null,
            'subject_id' => $subject?->getKey(),
            'changes' => $changes ? $this->sanitize($changes) : null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? substr($request->userAgent() ?? '', 0, 500) : null,
            'created_at' => now(),
        ]);
    }

    /**
     * Strip sensitive fields from audit data so we never log secrets.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function sanitize(array $data): array
    {
        $sensitive = ['password', 'remember_token', 'api_token', 'stripe_secret', 'token'];

        array_walk_recursive($data, function (&$value, $key) use ($sensitive) {
            if (in_array($key, $sensitive, true)) {
                $value = '[REDACTED]';
            }
        });

        return $data;
    }
}
