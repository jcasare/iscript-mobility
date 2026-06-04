# Mobility Platform — Progress Log

> Living record of decisions, milestones, and open threads.
> **Authoritative spec**: [PLAN.md](./PLAN.md) (mirrored from `/Users/ijay/Documents/Codex/automobilepan.md`).
> Newest log entries on top.

---

## Project Snapshot

> If you're picking this up cold — read this section, then [PLAN.md](./PLAN.md). Everything else is historical context.

### What this is

Enterprise mobility platform — automotive CRM, vehicle inventory, contracts (Work & Pay / outright purchase / fleet lease / rental), financial ledger, fleet operations, compliance/document vault, BI analytics, and an LLM-based decision support layer. Primary market Ghana, multi-currency-ready. Designed to expand into fleet financing, leasing, corporate fleet, logistics, EV, insurance partnerships. See [PLAN.md](./PLAN.md) for the full spec.

### Stack (locked in)

- **Backend**: Laravel 12 + PostgreSQL 17 + Redis 8.
- **Frontend**: Vue 3 (`<script setup lang="ts">`) + Inertia.js + Tailwind v3 + shadcn-vue. Monolithic — no SPA, no REST API split, no JWT. Sanctum API can be added alongside Inertia later for mobile/partners.
- **Auth + permissions**: Laravel session auth + `spatie/laravel-permission` (roles: super_admin, admin, manager, agent, finance, fleet_ops; driver/customer added when portals come online).
- **Impersonation**: `lab404/laravel-impersonate` from day 1. Super admins immune to being impersonated.
- **Object storage**: Cloudflare R2 (S3-compatible), configured as the `r2` disk in `config/filesystems.php`.
- **Error tracking**: Sentry (Laravel SDK + planned `@sentry/vue`).
- **Branding**: env-driven via `config/branding.php`. Brand name and folder are placeholders — nothing in code hardcodes "iScript Mobility".
- **Dev env (canonical)**: Laravel Sail (Docker). Postgres/Redis/Mailpit containers.
- **Dev env (Mac fast path, optional)**: Herd Lite + Homebrew `postgresql@16` / `redis` / `mailpit`. Switch by stopping one and starting the other — never run both at once (port collisions, split-brain DB).
- **CI**: GitHub Actions — Pint, Larastan, Pest, ESLint, Prettier, Vitest, `npm run build`, `composer audit`, `npm audit`. Runs against Sail definition.
- **CD**: Hybrid — GitHub Actions triggers a Laravel Forge deploy webhook only on green CI against `main`. Pre-deploy hook backs up DB to R2 before `migrate --force`.
- **Deployment target**: Hetzner Cloud VPS via Laravel Forge. Postgres co-located initially. R2 stays external.
- **Frontend aesthetic**: see [PLAN.md § Frontend Design & User Experience Standards](./PLAN.md). Reference products: Linear, Notion, Stripe Dashboard, Ramp, Retool, Attio. Monochrome + one accent, type-led hierarchy, no decorative chrome, dense+elegant tables, subtle motion, mobile-first, dark mode first-class.
- **Git workflow**: every phase/feature/fix lives on its own branch (`feature/<kebab>`, `fix/<kebab>`, `chore/<kebab>`, `docs/<kebab>`). Push to the branch; user reviews and merges to `main` via PR. See [PLAN.md § Version Control Conventions](./PLAN.md).
- **Commit messages, PR descriptions, code comments, and in-repo docs contain no AI attribution.** Subject + body only, no co-author trailers, no "generated with" footers. Rule captured in [PLAN.md § Version Control Conventions](./PLAN.md).

### Repo + paths

- **GitHub repo** (private): https://github.com/jcasare/iscript-mobility
- **Local clone**: `/Users/ijay/Documents/Codex/iscript-mobility/`
- **Folder name** `iscript-mobility` is a placeholder — renameable via plain `mv`. No code references it.
- **Brand placeholder** "iScript Mobility" — read from `APP_NAME` / `config('branding.name')`. Change `.env` to rebrand.

### How to run locally

**Sail path (canonical, what new devs use):**
```bash
git clone git@github.com:jcasare/iscript-mobility.git
cd iscript-mobility
cp .env.example .env
./vendor/bin/sail up -d              # boots app + pgsql + redis + mailpit
./vendor/bin/sail composer install
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate
./vendor/bin/sail artisan db:seed    # creates roles + first super admin
./vendor/bin/sail npm install
./vendor/bin/sail npm run dev        # Vite dev server
# App: http://localhost  |  Mailpit: http://localhost:8025
```

**Herd fast path (Mac native, optional):**
1. Stop Sail if running: `./vendor/bin/sail down`
2. Start Homebrew services: `brew services start postgresql@16 redis mailpit`
3. In `.env`, override: `DB_HOST=127.0.0.1`, `REDIS_HOST=127.0.0.1`, `MAIL_HOST=127.0.0.1`
4. Create the dev DB: `/opt/homebrew/opt/postgresql@16/bin/createdb iscript_mobility`
5. Update `.env` `DB_DATABASE=iscript_mobility`, `DB_USERNAME=ijay` (or your Mac user), `DB_PASSWORD=` (empty)
6. `php artisan migrate && php artisan db:seed && npm run dev`

**Switch back to Sail**: `brew services stop mailpit postgresql@16 redis && ./vendor/bin/sail up -d` and revert the `.env` host overrides.

### First super admin (dev)

- Email: `admin@iscript.test`
- Password: `changeme123!`
- Override before any deploy via `SUPER_ADMIN_EMAIL`, `SUPER_ADMIN_PASSWORD`, `SUPER_ADMIN_NAME` in `.env` then re-run `db:seed`.

### Where things live

```
iscript-mobility/
├─ PLAN.md                                 # Authoritative spec (mirror of automobilepan.md)
├─ PROGRESS.md                             # This file
├─ compose.yaml                            # Sail (Docker)
├─ app/
│  ├─ Enums/{LeadStatus,LeadType}.php
│  ├─ Http/Controllers/LeadController.php
│  ├─ Http/Requests/{StoreLeadRequest,StoreInternalLeadRequest,UpdateLeadStatusRequest}.php
│  ├─ Http/Middleware/HandleInertiaRequests.php
│  ├─ Models/{User,Lead,LeadStatusChange}.php
│  └─ Observers/LeadObserver.php
├─ bootstrap/app.php                       # Spatie middleware aliases registered
├─ config/{branding,permission,sentry,laravel-impersonate,filesystems}.php
├─ database/
│  ├─ migrations/                          # users/cache/jobs + permission tables + leads + lead_status_changes
│  ├─ seeders/{RolesAndPermissionsSeeder,SuperAdminSeeder,DatabaseSeeder}.php
│  └─ factories/{UserFactory,LeadFactory}.php
├─ resources/
│  ├─ css/app.css
│  └─ js/
│     ├─ pages/{Welcome,Dashboard,Apply,ApplyThanks,auth/*,settings/*}.vue
│     ├─ pages/Leads/{Index,Create,Show}.vue
│     ├─ layouts/{AppLayout,AuthLayout,MarketingLayout}.vue
│     ├─ components/ui/                    # shadcn-vue components
│     ├─ types/{index,lead}.ts
│     └─ lib/{money,statusColors,utils}.ts
└─ routes/{web,auth,settings,console}.php
```

### Phase 1 status (in flight)

| # | Task | Status |
|---|------|--------|
| 1 | Laravel 12 scaffold (Vue Starter Kit + Pest) | ✅ done |
| 2 | Sail with Postgres/Redis/Mailpit | ✅ done |
| 3 | Platform packages (Spatie / Impersonate / Sentry / R2 flysystem / Larastan) | ✅ done |
| 4 | Configs published, R2 disk, `config/branding.php`, `.env.example` rewrite | ✅ done |
| 5 | Base migrations + roles seeder + first super admin | ✅ done |
| 6 | Leads domain (enums, migrations, models, observer, factory, controller, requests, routes) | ✅ done |
| 7 | Public Apply page (`/apply`) + ApplyThanks (`/apply/thanks`) | ✅ done |
| 14 | KYC schema + backend (lead_documents, guarantors, guarantor_documents) | ✅ done |
| 15 | Work & Pay KYC wizard (`/apply/{lead}/continue`) | ✅ done |
| 8 | Internal lead dashboard Vue pages (`/leads`, `/leads/create`, `/leads/{lead}`) | ⏳ pending |
| 9 | In-app bug reporter + Sentry wiring | ⏳ pending |
| 10 | Impersonation audit + UI banner | ⏳ pending |
| 11 | GitHub Actions CI workflow | ⏳ pending |
| 12 | README (Sail + Herd onboarding) | ⏳ pending |
| 13 | Initial git commit + push to GitHub | ⏳ pending |
| 16 | Cross-device email resume link | ⏳ deferred |

### Subsequent phases (from [PLAN.md](./PLAN.md))

2. Accounts & document vault (R2 wiring + KYC) → 3. Vehicle inventory → 4. Contract engine (Work & Pay, outright, lease, rental) → 5. Billing & ledger (multi-currency, FX rates, snapshots) → 6. Payment integrations (Paystack, Hubtel, MTN MoMo, Vodafone Cash; sandbox creds pending) → 7. Fleet operations + GPS telematics → 8. Analytics & BI → 9. LLM-based decision support.

---

## 2026-06-04 — Public Apply + Work & Pay KYC wizard shipped

### Done

**Brand + design system**
- Real `iScript Autos` logo dropped into `public/images/logo.png`. Shown in marketing navbar + footer (light mode); typographic wordmark fallback in dark mode (logo PNG has dark text that wouldn't read on the dark canvas).
- Brand palette swapped from saffron-amber to **deep cobalt** (logo primary `#1A3DA4` in light, brighter sky `#2D8BD6` in dark). Secondary brand exposed as `bg-brand-2` / `text-brand-2`. `status-contacted` shifted to teal so it no longer collides with the new brand blue.
- Typeface: **Satoshi** (Fontshare) for everything, **JetBrains Mono** for tabular numerics, **Caveat** (Google Fonts) for typed-signature preview. Em-dashes (`—`) banned in user-facing copy (replaced with periods, colons, or `·`); rule saved as a sticky memory.
- `APP_NAME` updated from "iScript Mobility" → "iScript Autos" to match the logo. Brand stays env-driven; folder/repo name `iscript-mobility` retained as a renameable placeholder.

**Public `/apply` page**
- Editorial hero (asymmetric grid, big numeral, "In the showroom" overlay on a vehicle image), "The approach" propositions strip (4 commitments), Inventory Spotlight, lead-type chooser (large radio cards with numerals 01–04), then form, then footer.
- Inventory Spotlight is a single featured vehicle with a 3-image gallery (exterior + interior + front detail) and a spec panel with **two pricing tracks**: Outright `GHS 210,000` (negotiable, 1 yr warranty) and Work & Pay `GHS 236,000` (total, 1 yr comprehensive insurance). Driven by a `spotlight` const in `pages/Apply.vue`; gallery images live under `public/images/inventory/eado-ev460/`.
- Form copy softened to be neutral across all lead types: "Apply" → "Get started", "Submit application" → "Send", "Apply for this vehicle" → "I'm interested", "One short form. Then we talk." → "Tell us about you. Then we talk." Header CTA also flipped.
- Form simplified per request: monthly income and occupation **removed** from the public page (they live on the W&P wizard now). Vehicle preference is now a **select** populated from `config/inventory.php` (`Changan Eado EV460` + "Other or not sure yet"), with a disabled `Pick from inventory` placeholder.
- Responsiveness tightened: hero `04` numeral scales `5rem → 7rem → 10rem`, headline `2.5rem → 5xl → 7xl → 5.5rem`, lead-type cards stay 2-col on phone (blurbs hidden) and 4-col on `lg`. Header height drops to `h-14` on phone.

**Work & Pay KYC wizard (`/apply/{lead}/continue`)**
- Server flow: public POST `/apply` creates a basic Lead (status `new`); if `lead_type === work_and_pay` it redirects to a **signed URL** valid 7 days; else straight to `/apply/thanks`. Wizard POSTs to a separate signed `apply.complete` route.
- 4-step wizard rendered in a single page with `MarketingLayout`: **01 Your identity** → **02 Guarantor 1** → **03 Guarantor 2** → **04 Review & submit**. Step indicator bar at top, Back / Continue / Submit at bottom.
- Step 01 opens with an optional "A little about you" panel (occupation + monthly income in GHS) — fields the user moved off `/apply`. Then 5 required document uploads (selfie, ID front/back, licence front/back), typed signature (rendered live in Caveat with a "this is my signature" consent), and an optional "Extra documents" section with add-another rows.
- Each guarantor step collects name, phone, email (optional), address, occupation (optional), relationship (optional), 4 required documents (selfie, ID front/back, **bank statement**), typed signature, consent, and optional extras.
- File uploads: drag-free upload via `<FileField>` component (image preview, replace, remove). Hint shows accepted formats + size cap. Backend cap is 5 MB per file, recommended < 2 MB, enforced both client and server side.
- localStorage persists text fields + extra-doc labels + consent + current step (keyed per-lead). Files stay in memory; refresh keeps the form but asks for files again.
- Final submit goes through `LeadIntakeService::attachKyc()` inside a DB transaction: updates Lead (signature, signed_at, occupation, income), writes applicant documents + extras to R2 disk (or local in dev), creates 2 Guarantors with their documents + extras. Idempotent via `updateOrCreate`.

**`/apply/thanks` (context-aware)**
- Kicker, headline, lede, and step copy all vary by lead type. **Work & Pay**: "Application received" + review/call/decision flow. **Others**: "Thanks for reaching out" + read/call/make-it-happen flow.
- Refresh of `/apply/thanks` 302s back to `/apply` (the session flash is gone, so we don't show a stale thanks page).

**Schema + backend changes**
- `DocumentKind` enum extended: added `BankStatement` and `Other`. `guarantorSet()` now includes `bank_statement`.
- New migration `2026_06_04_110000_add_description_and_drop_unique_from_documents.php`: adds `description` (nullable) on `lead_documents` and `guarantor_documents`, drops the `(lead_id, kind)` / `(guarantor_id, kind)` unique constraints so multiple `kind=other` rows can coexist (one per labelled extra).
- `StoreLeadRequest` slimmed: just basic lead data, no KYC required (KYC lives in `CompleteLeadKycRequest`).
- `CompleteLeadKycRequest` covers all KYC validation: applicant docs, extras array, guarantor info + docs (including `bank_statement` required) + extras. File rule reads mimes/max from `config/uploads.php`.
- `LeadIntakeService` split into `createBasicLead()` (public form) and `attachKyc()` (wizard). Constructor now resolves the disk from `config('uploads.documents_disk')` so Laravel can auto-inject it without a binding.
- Inertia shared props extended: `branding` (env-driven name, support_email, etc.), `flash` (success/error). TypeScript `SharedData` and a new `types/lead.ts` cover the domain model.

**Dev infra**
- Sail PHP container picks up `docker/php/local.ini` (mounted into both CLI and FPM `conf.d`): `upload_max_filesize=8M`, `post_max_size=80M`, `max_file_uploads=40`, `memory_limit=256M` so multi-file uploads survive PHP's default 2 MB cap.
- `components.json` cleaned up: removed deprecated `tsConfigPath` + `framework` keys, lowercased the alias paths so Linux/CI doesn't break.
- Added `select`, `textarea`, `badge`, `sonner`, `radio-group` shadcn-vue components.

**Repo + handoff**
- Spec mirrored from `/Users/ijay/Documents/Codex/automobilepan.md` → in-repo `PLAN.md`. Memory rule saved: keep them identical whenever the parent edits.
- PROGRESS.md grew a "Project Snapshot" section at the top: stack, locked decisions, repo + paths, how to run locally (Sail + Herd), first super admin credentials, file map, phase status — everything needed to pick up cold from GitHub.

### Open

- Local dev server (`sail npm run dev`) is what's been driving the visual review. No `git init` yet — **everything since scaffold is uncommitted**. Next safest move: initial commit + push to `jcasare/iscript-mobility` before more code lands.
- Vetur / intelephense diagnostics surface frequently in the IDE (Eloquent magic `$model->id`, `redirect()->route()` chain, `@/types/lead` module resolution, FormDataConvertible typing). All false positives — Vite builds clean, Larastan can be wired up in CI to give real PHP feedback.

### Next (in order)

1. **Initial git commit + push** to `jcasare/iscript-mobility` (preserve everything in the cloud before more changes land). Configure `.gitignore`, write a first README, push `main`.
2. **Internal lead dashboard**: `/leads` (filterable + searchable table, status pills), `/leads/create` (staff intake), `/leads/{lead}` (detail with timeline + transition panel + document gallery + guarantor cards).
3. **Impersonation banner + audit log** (`lab404` is installed, need the `impersonation_logs` table + red banner UI).
4. **In-app bug reporter** + Sentry SDK wiring (Laravel + `@sentry/vue`).
5. **GitHub Actions CI** workflow (Pint, Larastan, Pest, ESLint, Prettier, Vitest, build, audits).
6. **README**: Sail canonical + Herd fast path onboarding.

---

## 2026-06-04 — Phase 1 scaffold landed

### Done

- **Laravel 12.61** scaffolded with Vue Starter Kit (Inertia + Vue 3 + TypeScript + Tailwind v4 + shadcn-vue) + Pest. Vite build verified.
- **Sail** installed with Postgres 17 + Redis + Mailpit services. Compose file at `compose.yaml` (modern Sail naming, no `docker-` prefix).
- **Native Mac stack** (Herd fast path) installed via Homebrew: `postgresql@16`, `redis`, `mailpit`. Currently **stopped** (Sail canonical until we explicitly switch).
- **Port collision resolved**: Homebrew Mailpit was blocking Sail Mailpit on port 1025. Rule adopted: run Sail OR Herd, not both. Switching means `brew services stop ...` ↔ `sail up`. README will codify.
- **Composer packages** installed:
  - `spatie/laravel-permission ^6.25` — roles & permissions
  - `lab404/laravel-impersonate ^1.7` — staff impersonation
  - `sentry/sentry-laravel ^4.25` — error tracking
  - `league/flysystem-aws-s3-v3 ^3.34` — R2 storage driver
  - `larastan/larastan ^3.10` (dev) — static analysis
- **Configs published**: `config/permission.php`, `config/laravel-impersonate.php`, `config/sentry.php`. Spatie migration stub created.
- **R2 disk** added to `config/filesystems.php` as `'r2'` (S3-compatible, region `auto`, path-style endpoints).
- **`config/branding.php`** — env-driven brand name, legal name, support email/phone, address, default currency (GHS), locale, timezone (Africa/Accra).
- **`.env.example`** rewritten as canonical template (DB/Redis/Mail Sail-aligned, R2, Sentry, Branding, Super admin seeder keys, multi-currency hints, Herd path notes).
- **`.env`** localized: APP_NAME="iScript Mobility", APP_TIMEZONE=Africa/Accra, R2/Sentry/Branding sections added.
- **Sail up** — Postgres 17, Redis 8, Mailpit, app container all running on Docker network `iscript-mobility_sail`.
- **Base migrations applied** via Sail: users, cache, jobs, sessions, password_reset_tokens (Laravel 12 consolidated 0001_01_01_*), Spatie permission tables.
- **User model** updated: `Spatie\Permission\Traits\HasRoles` + `Lab404\Impersonate\Models\Impersonate`. `canImpersonate()` requires `super_admin`; `canBeImpersonated()` excludes `super_admin`.
- **Seeders**: `RolesAndPermissionsSeeder` (6 roles), `SuperAdminSeeder` (env-driven). First super admin: `admin@iscript.test` / `changeme123!` (dev only — must be overridden).
- **PROGRESS.md** moved from `Codex/` into project root.

### In progress

- **Task #6** — Build Leads domain (migration, model, status enum, type enum, audit table, observer, controller, requests).

### Open

- Sentry DSN, R2 credentials, payment-gateway creds blank — fine until each phase needs them.
- Login route (`/login`) and dashboard from Vue Starter Kit work out of the box. Still need to: disable public registration (CRM is staff-only), add admin invite flow (later phase).

### Next

1. Finish Leads domain (in progress).
2. Public application form `/apply` (Inertia page, throttled, no auth).
3. Internal lead dashboard `/leads` (auth + role-gated).
4. In-app bug reporter + Sentry wiring.
5. Impersonation audit + UI banner.
6. GitHub Actions CI workflow.
7. README + git init + push.

---

## 2026-06-04 — Project kickoff, pre-scaffold

### Repo + folder

- **GitHub repo** (private): `https://github.com/jcasare/iscript-mobility.git`
- **Local folder**: `/Users/ijay/Documents/Codex/iscript-mobility/`
- **Working brand placeholder**: "iScript Mobility" — env-driven; brand and folder name remain renameable per the no-hardcode rule.

### Decisions locked in (updated)

- **Folder name**: `iscript-mobility` (matches repo).
- **Postgres**: install via Homebrew (`postgresql@16`) for dev/prod parity with Forge-provisioned Hetzner box.
- **Local dev environment**: **Laravel Sail is the canonical team env** (Docker-based; new devs `sail up` and run). **Herd Lite + Homebrew Postgres is an optional Mac-native fast path** for the solo phase — same `.env` schema, just better performance. CI runs against the Sail/Docker definition so the team env is the tested env. Rationale: user plans to bring in collaborators, so cross-OS parity must be baked in from scaffold time. **Not Lando** (stewardship concerns, less Laravel-aligned). **Not DDEV** (extra tool to learn for a Laravel-only team). README will document both paths.
- **CI**: GitHub Actions. One workflow runs Pint + Larastan + Pest/PHPUnit (PHP) and ESLint + Prettier + Vitest (JS) + build check + `composer audit`/`npm audit`. Branch protection on `main` requires green CI to merge.
- **CD**: Hybrid — GitHub Actions triggers Forge deploy webhook *only on green CI against `main`*. Avoids Forge "Quick Deploy" which would push untested code. Pre-deploy hook backs up DB to R2 before `migrate --force`. Zero-downtime symlink swap handled by Forge.
- **Environments**: `local` (Mac), `staging` (small Hetzner box, deploys from `develop`), `production` (Hetzner, deploys from `main`).
- **Phase 1 CI/CD scope**: ship the GitHub Actions CI workflow. CD wiring waits until first deployable build.

### Decisions locked in

- **Architecture**: Monolithic Laravel + Inertia + Vue. No REST/SPA split, no JWT, no microservices. Sanctum API can be added alongside Inertia later (mobile/partners) without restructure.
- **Stack**: Laravel 12 (not 13 — not released yet), Vue 3, Inertia.js, PostgreSQL, Tailwind CSS, Spatie Laravel-Permission, `lab404/laravel-impersonate`, Cloudflare R2, Sentry (Laravel + Vue SDKs).
- **Tenancy**: Single-tenant for now. Multi-tenancy not baked in but models stay flexible.
- **Currency**: GHS at launch, multi-currency soon. Money columns: `amount_minor BIGINT` + `currency_code CHAR(3)` everywhere from day 1. FX rate table planned in Phase 5.
- **Lead approval**: Manual by staff (no auto-conversion).
- **Ledger**: Derive balances from entries; periodic balance snapshots OK for performance.
- **AI layer (Phase 9)**: LLM-based (Claude), thin orchestration over structured data — not in-house ML.
- **Payment gateways (Phase 6)**: Paystack, Hubtel, MTN MoMo, Vodafone Cash. No sandbox creds yet → stub until Phase 6.
- **Deployment**: Hetzner Cloud VPS + Laravel Forge. Postgres co-located initially. R2 stays external.
- **Roles (Spatie)**: `super_admin`, `admin`, `manager`, `agent`, `finance`, `fleet_ops`. `driver`/`customer` added when portals come online. Phase 1 seeds only `super_admin`, `admin`, `agent`.
- **Impersonation**: From day 1. `lab404/laravel-impersonate` + `impersonation_logs` audit table + red banner UI. Super admins cannot be impersonated by other super admins.
- **Bug reporting**: Two layers — (1) in-app floating reporter (URL + console + screenshot → R2 + `bug_reports` table) and (2) Sentry for unhandled exceptions.
- **Brand flexibility**: Never hardcode project/company name. `APP_NAME` env-driven everywhere. Generic namespaces and model names. Folder name on disk is a placeholder; can be `mv`'d freely.
- **Frontend**: Use the `frontend-design` skill when building UI (lead dashboard, app shell, public form). Not needed for Laravel scaffolding.

### Environment verified

- PHP 8.2.29 (Herd Lite), Composer 2.8.3, Node 24.7.0, npm 11.5.2, Laravel installer present.
- Postgres **not installed locally** — needs install (Homebrew or Docker) before scaffolding can run migrations.

### Open questions

- None blocking. Ready to start scaffolding on user's go-ahead.

### Next

1. `laravel new mobility-platform --with=pgsql,redis,mailpit` (provisions Sail with Postgres + Redis + Mailpit). Pin Laravel 12.
2. Install Breeze (Vue + Inertia + Tailwind), Spatie Permission, `lab404/laravel-impersonate`, Sentry SDK, Pest. Configure R2 disk via `league/flysystem-aws-s3-v3`.
3. (Mac fast path, optional) `brew install postgresql@16 redis mailpit` so Herd users can run natively against the same schema.
4. Seed roles (`super_admin`, `admin`, `manager`, `agent`, `finance`, `fleet_ops`) + first super admin user. Phase 1 only seeds `super_admin`, `admin`, `agent`.
5. Build `leads` migration, `Lead` model, `LeadController`, `StoreLeadRequest`, public application form (throttled), internal lead dashboard with status filters and manual approve/reject + audit log.
6. Wire in-app bug reporter (`bug_reports` table + Vue modal + R2 screenshot upload) and Sentry exception capture.
7. Wire impersonation (`lab404`) + `impersonation_logs` audit table + red banner UI guard.
8. Ship initial GitHub Actions CI workflow (Pint, Larastan, Pest, ESLint, Prettier, Vitest, build check) — runs against the Sail/Docker definition.
9. Write `README.md` with both onboarding paths (Sail canonical, Herd optional).
10. Initialize git, first commit, push to GitHub (set up repo + branch protection).
