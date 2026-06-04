# iScript Autos

A mobility platform unifying automotive CRM, vehicle inventory, contracts (Work & Pay, lease, rental, outright), financial ledger, and fleet operations. Built for Ghana; designed multi-currency-ready.

The full product spec lives in [PLAN.md](./PLAN.md). The running decision log + project snapshot lives in [PROGRESS.md](./PROGRESS.md). When in doubt, read those.

---

## Stack at a glance

- **Backend** — Laravel 12 monolith (no SPA/API split), PostgreSQL 17, Redis 8, Mailpit.
- **Frontend** — Vue 3 + Inertia.js, TypeScript, Tailwind v3, shadcn-vue. Onest (Google Fonts) as the sans; Caveat for typed signatures; JetBrains Mono for numerics.
- **Auth + permissions** — Laravel session auth + `spatie/laravel-permission` (six roles seeded: super_admin, admin, manager, agent, finance, fleet_ops). `lab404/laravel-impersonate` wired for staff impersonation with a server-side audit log.
- **Object storage** — Cloudflare R2 as the `r2` disk. Document uploads default to `local` in dev (`DOCUMENTS_DISK`).
- **Error tracking** — Sentry SDK installed (DSN-driven; wiring is a follow-up branch).
- **Dev environments** — Laravel Sail (Docker, canonical for everyone) and an optional Herd fast-path for Mac-native development. **One or the other, not both**.
- **CI** — GitHub Actions: Pint, Larastan (level 3), Pest, Prettier, ESLint, Vite build, composer + npm audits. Postgres 17 service container.

---

## Quick start (Sail, canonical)

Pre-reqs: Docker Desktop or OrbStack running, plus `git`.

```bash
git clone git@github.com:jcasare/iscript-mobility.git
cd iscript-mobility

cp .env.example .env

./vendor/bin/sail up -d
./vendor/bin/sail composer install
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate
./vendor/bin/sail artisan db:seed       # creates roles + first super admin
./vendor/bin/sail npm install
./vendor/bin/sail npm run dev
```

App: <http://localhost> · Mailpit (catch-all SMTP): <http://localhost:8025>

### First sign-in

| Email | Password | Role |
|-------|----------|------|
| `admin@iscript.test` | `changeme123!` | super_admin |

Override before any non-local deploy via `SUPER_ADMIN_EMAIL` / `SUPER_ADMIN_PASSWORD` / `SUPER_ADMIN_NAME` in `.env`, then re-run `db:seed`.

### Convenience: alias `sail`

```bash
echo "alias sail='[ -f sail ] && sh sail || sh vendor/bin/sail'" >> ~/.zshrc
source ~/.zshrc
```

After this, `sail …` works from any project that uses Sail.

---

## Alternate: Herd fast path (Mac native, optional)

When you want faster file watching than Docker can offer on macOS:

1. Stop Sail: `./vendor/bin/sail down`
2. Start native services: `brew services start postgresql@16 redis mailpit`
3. In `.env`, override hosts: `DB_HOST=127.0.0.1`, `REDIS_HOST=127.0.0.1`, `MAIL_HOST=127.0.0.1`
4. Create the dev DB: `/opt/homebrew/opt/postgresql@16/bin/createdb iscript_mobility`
5. Point `.env` at it: `DB_DATABASE=iscript_mobility`, `DB_USERNAME=<your mac user>`, `DB_PASSWORD=` (empty)
6. `php artisan migrate && php artisan db:seed && npm run dev`

**Switch back to Sail:** `brew services stop mailpit postgresql@16 redis` then revert the `.env` host overrides and `./vendor/bin/sail up -d`.

---

## Day-to-day commands

All assume you have the `sail` alias. Drop the prefix if you're on Herd.

```bash
# Stack
sail up -d                          # start containers in the background
sail down                           # stop everything
sail logs -f laravel.test           # tail the app container

# Backend
sail artisan migrate                # run pending migrations
sail artisan migrate:fresh --seed   # nuke DB, re-migrate, re-seed
sail artisan db:seed                # re-run seeders (idempotent)
sail artisan tinker                 # REPL
sail artisan route:list             # registered routes

# Frontend
sail npm run dev                    # Vite dev server with HMR
sail npm run build                  # production build into public/build
sail npm run lint:check             # ESLint, no fixes (matches CI)
sail npm run format:check           # Prettier, no fixes (matches CI)
sail npm run lint                   # ESLint with --fix
sail npm run format                 # Prettier --write

# CI checks locally (all must pass before merge)
sail exec laravel.test ./vendor/bin/pint --test
sail exec laravel.test ./vendor/bin/phpstan analyse --memory-limit=512M
sail exec laravel.test ./vendor/bin/pest
sail npm run format:check
sail npm run lint:check
sail npm run build
```

---

## How we work

Branching is mandatory; direct pushes to `main` are reserved for foundational policy changes (and a green hotfix when `main` is broken).

- Cut a branch: `git checkout main && git pull && git checkout -b feature/<kebab-case-name>`
- Naming: `feature/`, `fix/`, `chore/`, `docs/` slash-prefix, kebab-case after.
- Commit on the branch with clean messages. **No AI attribution** — no `Co-Authored-By` trailers, no "generated with" footers, no AI mentions in comments or docs. This is captured formally in [PLAN.md § Version Control Conventions](./PLAN.md).
- Push with `-u` once: `git push -u origin feature/<name>`. Open a PR against `main`.
- Reviewer merges. After merge: `git checkout main && git pull` before starting the next branch.

CI runs on every PR + every push to `main`. Branch protection on `main` requires green CI to merge.

---

## Where things live

```
iscript-mobility/
├─ PLAN.md                     # Authoritative product spec
├─ PROGRESS.md                 # Running log + project snapshot (read this on cold-start)
├─ README.md                   # This file
├─ compose.yaml                # Sail (Docker) services
├─ docker/php/local.ini        # PHP upload-limit overrides used by Sail
├─ phpstan.neon                # Larastan config (level 3)
├─ app/
│  ├─ Enums/                   # LeadStatus, LeadType, DocumentKind
│  ├─ Http/Controllers/        # LeadController, StaffController, …
│  ├─ Http/Middleware/         # HandleInertiaRequests (shared Inertia props)
│  ├─ Http/Requests/           # StoreLeadRequest, CompleteLeadKycRequest, …
│  ├─ Listeners/               # LogImpersonationStart, LogImpersonationEnd
│  ├─ Models/                  # User, Lead, Guarantor, *Document, ImpersonationLog, …
│  ├─ Observers/               # LeadObserver
│  └─ Services/                # LeadIntakeService
├─ bootstrap/app.php           # Spatie middleware aliases registered here
├─ config/
│  ├─ branding.php             # env-driven brand identity (name, email, address, …)
│  ├─ inventory.php            # available vehicles list
│  ├─ uploads.php              # DOCUMENTS_DISK + size cap
│  └─ {permission,sentry,laravel-impersonate,filesystems}.php
├─ database/
│  ├─ migrations/              # users + permission + leads + KYC + impersonation tables
│  └─ seeders/                 # Roles + Super admin + DatabaseSeeder
├─ resources/
│  ├─ css/app.css              # Tailwind base + brand palette + status keyframes
│  └─ js/
│     ├─ pages/                # Inertia pages (Landing, Apply, Contact, Leads/*, Staff/*, …)
│     ├─ layouts/              # AppLayout, AuthLayout, MarketingLayout
│     ├─ components/           # StatusPill, Wordmark, AppSidebar, ui/* (shadcn-vue)
│     ├─ types/                # SharedData + Lead types
│     └─ lib/                  # money, statusColors, relativeTime, leadTypes
├─ routes/
│  ├─ web.php                  # public + internal + impersonation routes
│  ├─ auth.php                 # starter-kit auth (login, password reset, verify)
│  └─ settings.php             # profile / password / appearance
└─ .github/workflows/ci.yml    # CI pipeline
```

---

## Deployment

Target: Hetzner Cloud VPS provisioned via [Laravel Forge](https://forge.laravel.com/). Postgres co-located on the box initially; R2 stays external. CD pattern: GitHub Actions calls a Forge deploy webhook **only on green CI against `main`** (avoids Forge "Quick Deploy" which would push untested code).

Pre-deploy hook backs up the DB to R2 before `migrate --force`. Zero-downtime symlink swap handled by Forge.

---

## Useful internal URLs

| Where | What |
|-------|------|
| `/` | Public marketing landing |
| `/get-started` | Public application / enquiry form |
| `/get-started/{lead}/continue` | Work & Pay KYC wizard (signed URL, 7-day window) |
| `/contact` | Contact page (email, phone, showroom address) |
| `/login` | Staff sign-in (split-screen) |
| `/dashboard` | Authenticated landing for staff |
| `/leads` | Internal lead inbox (filterable, sortable, paginated) |
| `/leads/{lead}` | Lead detail (pipeline, documents, guarantors, timeline) |
| `/leads/create` | Staff intake form |
| `/staff` | Team listing + impersonation (super_admin / admin only) |

---

## License

Proprietary. All rights reserved.
