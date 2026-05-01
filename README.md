# Multi-tenant SaaS Starter

> A production-ready Laravel boilerplate for building B2B SaaS products.
> Skip 2-3 weeks of plumbing. Start shipping features on day one.

[![Laravel](https://img.shields.io/badge/Laravel-11.x-red)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.3-purple)](https://php.net)
[![Stripe](https://img.shields.io/badge/Stripe-integrated-635bff)](https://stripe.com)
[![Docker](https://img.shields.io/badge/Docker-ready-blue)](https://docker.com)
[![Tests](https://img.shields.io/badge/tests-passing-brightgreen)](#testing)
[![License](https://img.shields.io/badge/license-MIT-green)](#license)

---

## The Problem

Every B2B SaaS founder rebuilds the same plumbing from scratch:

- Multi-tenant data isolation
- Team invitations and role-based access
- Stripe subscriptions with plan upgrades
- Webhook handling for billing events
- Audit trails for compliance

This wastes 2-3 weeks before you ship a single business feature. Worse,
most teams get the security details wrong (cross-tenant data leaks,
unverified webhooks, missing rate limits).

This starter gives you all of it — done right.

## What's Included

### 🏢 Multi-tenancy (Single Database)

Every tenant is a `Workspace`. Every model that belongs to a workspace
has a `workspace_id` and is automatically scoped via a global Eloquent scope.
No accidental cross-tenant data leaks.

```php
// You write this:
$projects = Project::all();

// You get only the current workspace's projects, automatically.
```

### 👥 Team Management

- Invite users by email
- Roles: `owner`, `admin`, `member`
- Pending invitations with expiring tokens
- Role-based permissions via Laravel Gates

### 💳 Stripe Subscriptions

- Three plans: Starter, Pro, Business
- Self-serve checkout flow
- Plan upgrades with prorated billing
- Subscription cancellation (at period end)
- Webhook handler with HMAC verification + replay protection

### 🔍 Audit Logging

Every business action is logged with:
- Who (user)
- What (action + model)
- When (timestamp)
- Where (IP + user-agent)
- Old → new state diff

Queryable for compliance reports.

### 🛡️ Security

- HMAC-verified Stripe webhooks
- Rate limiting on sensitive endpoints
- Password hashing with Argon2id
- CSRF protection on state-changing requests
- Sanitized audit log values (no PII leak)

## Architecture

```mermaid
flowchart TB
    User[User] -->|signs up| Auth[Auth Layer]
    Auth -->|creates| Workspace[(Workspace)]
    Workspace --> Members[Members<br/>roles: owner/admin/member]
    Workspace --> Resources[Tenant Resources<br/>projects, etc.]
    Workspace --> Subscription[Subscription]

    Subscription <-->|sync| Stripe[Stripe API]
    Stripe -->|webhooks| WH[Webhook Handler]
    WH -->|HMAC verified| Subscription

    User -.->|every action| Audit[(Audit Log)]
```

### Key Decisions

| Decision | Why |
|---|---|
| **Single DB, scoped queries** | Simpler ops than DB-per-tenant. Works to ~10K tenants. |
| **Workspace-scoped global scope** | Prevents accidental cross-tenant queries by default. |
| **Stripe Checkout (not custom)** | PCI compliance is Stripe's problem, not yours. |
| **Webhook idempotency via event_id** | Stripe retries don't double-charge customers. |
| **Audit log in same DB** | Transactional consistency. Move to separate DB at scale. |

## Quick Start

```bash
# 1. Clone and configure
git clone https://github.com/theekavi/saas-starter.git
cd saas-starter
cp .env.example .env

# 2. Set Stripe test keys in .env (get from https://dashboard.stripe.com/test/apikeys)
# STRIPE_KEY=pk_test_...
# STRIPE_SECRET=sk_test_...
# STRIPE_WEBHOOK_SECRET=whsec_...

# 3. Boot everything
docker compose up -d

# 4. Install + migrate
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed

# 5. Open
open http://localhost:8000
```

Demo accounts (from seeder):

```
Owner:   alice@example.com / password
Member:  bob@example.com / password
```

## Database Schema

```
users
  id, name, email, password

workspaces                          ← the tenant
  id, name, slug, owner_id

workspace_members                   ← join table with role
  workspace_id, user_id, role, joined_at

invitations                         ← pending invites
  workspace_id, email, role, token, expires_at

projects                            ← example tenant resource
  id, workspace_id, name, description

subscriptions                       ← Stripe sync state
  workspace_id, stripe_customer_id, stripe_subscription_id,
  plan, status, current_period_end

audit_logs
  user_id, workspace_id, action, subject_type, subject_id,
  changes (json), ip_address, user_agent, created_at
```

## API

Full REST API with API token authentication (Laravel Sanctum).

### Workspaces
```
GET    /api/workspaces           List user's workspaces
POST   /api/workspaces           Create workspace
GET    /api/workspaces/{id}      Show workspace
PATCH  /api/workspaces/{id}      Update (admin+)
DELETE /api/workspaces/{id}      Delete (owner only)
```

### Members & Invitations
```
GET    /api/workspaces/{id}/members           List members
POST   /api/workspaces/{id}/invitations       Invite by email (admin+)
POST   /api/invitations/{token}/accept        Accept invitation
DELETE /api/workspaces/{id}/members/{userId}  Remove member (admin+)
```

### Subscriptions
```
GET  /api/subscription                Current plan + status
POST /api/subscription/checkout       Create Stripe Checkout session
POST /api/subscription/portal         Create Customer Portal session
POST /webhooks/stripe                 Stripe webhook (HMAC-verified)
```

### Projects (example tenant resource)
```
GET    /api/projects                  List (auto-scoped to workspace)
POST   /api/projects                  Create
PATCH  /api/projects/{id}             Update
DELETE /api/projects/{id}             Delete
```

## Testing

```bash
docker compose exec app php artisan test
docker compose exec app php artisan test --testsuite=Feature
docker compose exec app php artisan test --coverage
```

Test suite covers:

- Tenant isolation (User A cannot see Workspace B's data)
- Role permissions (member cannot invite, only owner can delete workspace)
- Subscription state machine (trial → active → canceled)
- Stripe webhook signature verification
- Audit log integrity

## What This Demonstrates

This starter showcases:

- **Multi-tenancy patterns** — scoped queries, role-based access, isolation tests
- **Payment integration** — Stripe Checkout, webhook security, subscription lifecycle
- **API design** — RESTful, auth-protected, well-documented
- **Security mindset** — HMAC verification, replay protection, audit trails
- **Testing discipline** — feature tests proving isolation, not just unit tests
- **Production readiness** — Docker, queues, structured logging, error handling
- **Developer experience** — `docker compose up` to running app

Built as a portfolio piece, but the patterns mirror production B2B SaaS
products I've shipped for early-stage clients.

## License

MIT — fork it, learn from it, ship with it.

## Author

**Thee Kavi** — Backend engineer, Bangkok 🇹🇭
[theekavi.dev](https://theekavi.dev) · [github.com/theekavi](https://github.com/theekavi)
