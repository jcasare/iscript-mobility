# iScript Autos

A mobility platform unifying automotive CRM, vehicle inventory, contracts (Work & Pay, lease, rental, outright), ledger, and fleet operations. Built for Ghana, designed multi-currency-ready.

## Stack

Laravel 12 · Vue 3 + Inertia.js (TypeScript) · PostgreSQL 17 · Redis · Tailwind v3 + shadcn-vue · Spatie Laravel-Permission · `lab404/laravel-impersonate` · Cloudflare R2 · Sentry. Monolithic — no SPA/API split.

## Quick start (Sail, canonical)

```bash
git clone git@github.com:jcasare/iscript-mobility.git
cd iscript-mobility
cp .env.example .env
./vendor/bin/sail up -d
./vendor/bin/sail composer install
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate
./vendor/bin/sail artisan db:seed
./vendor/bin/sail npm install
./vendor/bin/sail npm run dev
```

App: http://localhost · Mailpit: http://localhost:8025

**Dev sign-in** (override before any deploy via `SUPER_ADMIN_*` env vars and re-seed):

- Email: `admin@iscript.test`
- Password: `changeme123!`

## Alternate: Herd (Mac-native fast path)

Stop Sail first (`./vendor/bin/sail down`), then start Homebrew services and point `.env` at `127.0.0.1`. Run Sail OR Herd, never both at once. See [PROGRESS.md](./PROGRESS.md) for details.

## Where things live

- [PLAN.md](./PLAN.md) — authoritative product spec (mirrored from `automobilepan.md`).
- [PROGRESS.md](./PROGRESS.md) — living log, snapshot, decisions, current phase status.

## License

Proprietary. All rights reserved.
