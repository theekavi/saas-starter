# Architecture Deep Dive

This document explains the design decisions behind the SaaS Starter, in
case you're evaluating it for a project or learning from it.

## Multi-tenancy Strategy

There are three common approaches to multi-tenancy:

| Strategy | Pros | Cons | When to use |
|---|---|---|---|
| **Database per tenant** | Strong isolation, easy backups per tenant | Operational overhead, hard to query across | Enterprise, regulated industries (healthcare, finance) |
| **Schema per tenant** | Logical isolation in same DB | Migrations are complex | Mid-market B2B, < 1000 tenants |
| **Shared DB, scoped queries** | Simple ops, easy aggregations, scales to ~10K tenants | Bug-prone if scope is forgotten | SaaS startups, B2B tools |

This starter uses **shared DB, scoped queries** — the right default for
most SaaS products.

### How the scope works

```php
// app/Models/Scopes/WorkspaceScope.php

class WorkspaceScope implements Scope {
    public function apply(Builder $builder, Model $model): void {
        $workspace = $this->currentWorkspace();
        if (!$workspace) {
            $builder->whereRaw('1 = 0');  // Fail safe
            return;
        }
        $builder->where($model->qualifyColumn('workspace_id'), $workspace->id);
    }
}
```

Every model that uses the `BelongsToWorkspace` trait inherits this scope.
The scope:

1. Reads the current workspace from app container or auth user
2. Adds a `WHERE workspace_id = ?` clause to every query
3. Fails closed (returns no rows) if no workspace context exists

### Bypassing the scope (when you need to)

```php
// Admin tools, jobs, tests
Project::withoutGlobalScope(WorkspaceScope::class)->get();

// Or bind a workspace explicitly
app()->instance('current_workspace', $workspace);
Project::all(); // now scoped to that workspace
```

## Stripe Integration

### Why Stripe Checkout (not Stripe Elements)

We use **Stripe Checkout** (hosted page) instead of Elements (embedded).

Pros:
- PCI compliance is Stripe's problem
- Works without a frontend SPA
- Apple Pay / Google Pay free
- Stripe handles 3D Secure flow

Cons:
- Less customization
- Redirect off-domain

For a starter, Checkout wins. Upgrade to Elements when you need bespoke UX.

### Webhook handling

Three things matter for webhooks:

1. **Verify signature** — `Webhook::constructEvent()` from stripe-php
2. **Idempotency** — track `event_id` in `processed_stripe_events` table
3. **Replay tolerance** — handler must produce same result if called twice

The `StripeWebhookController` handles all three.

## Audit Log Design

Every business action calls `AuditService::log()`:

```php
$audit->log('project.created', $project, [
    'name' => $project->name,
]);
```

The audit log captures:
- **Who** — `user_id`
- **What** — `action` (e.g. `project.created`) + `subject_type` + `subject_id`
- **When** — `created_at`
- **Where** — `ip_address`, `user_agent`
- **What changed** — `changes` JSON column with before/after diffs

Sensitive fields (`password`, `token`, etc.) are auto-redacted by
`AuditService::sanitize()` so secrets never end up in logs.

### Querying the audit log

```php
// Show recent activity in this workspace
AuditLog::where('workspace_id', $workspace->id)
    ->latest('created_at')
    ->limit(50)
    ->get();

// All actions on a specific project
AuditLog::where('subject_type', Project::class)
    ->where('subject_id', $project->id)
    ->get();
```

## Role-Based Access

Three roles per workspace:

| Role | Can read | Can write | Can invite | Can delete workspace |
|---|---|---|---|---|
| `owner` | ✅ | ✅ | ✅ | ✅ |
| `admin` | ✅ | ✅ | ✅ | ❌ |
| `member` | ✅ | ✅ | ❌ | ❌ |

Enforced via `WorkspacePolicy` and Laravel Gate authorization.

## Where this scales (and where it doesn't)

This architecture works well for:
- ✅ B2B SaaS up to ~10K tenants
- ✅ Workspace-centric products (project tools, CRMs, internal apps)
- ✅ Teams of < 100 members per workspace

It doesn't fit:
- ❌ Consumer products (no workspace concept)
- ❌ Enterprise products requiring full data residency / DB-per-tenant
- ❌ Real-time collaboration (you'd add Pusher/Reverb on top)
- ❌ Heavy multi-tenant analytics (use a separate analytics DB)
