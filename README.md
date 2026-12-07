# SupportIQ

AI-assisted helpdesk and support ticket system (Web Engineering group project).
Customers raise tickets; agents resolve them faster with AI triage and AI-drafted replies that a human always approves.

- Requirements: [`SupportIQ – Product Requirements Document (PRD).md`](./SupportIQ%20–%20Product%20Requirements%20Document%20(PRD).md)
- Build plan and phase status: [`docs/ROADMAP.md`](docs/ROADMAP.md)

## Stack

Laravel 12 (PHP 8.4) · Inertia.js v2 · React 19 + TypeScript · Tailwind CSS 4 · shadcn/ui · Pest.
Database: SQLite for now; PostgreSQL 16 + pgvector from the knowledge-base phase (see roadmap).

## Local setup (Windows)

Prerequisites: PHP 8.4 (with `pdo_sqlite`, `pdo_pgsql`, `mbstring`, `intl`, `zip`, `fileinfo`), Composer, Node.js LTS, pnpm.

```powershell
composer install
pnpm install
Copy-Item .env.example .env
php artisan key:generate
New-Item -ItemType File database/database.sqlite
php artisan migrate --seed
```

Run the app (two terminals):

```powershell
php artisan serve
```

```powershell
pnpm run dev
```

Then open http://localhost:8000.

### Development accounts

`php artisan migrate --seed` (or `migrate:fresh --seed` to start over) creates 5 categories, demo data
(60 tickets, 15 KB articles, AI suggestions in mixed states) and three accounts per role:
`customer1@supportiq.test`, `agent1@supportiq.test`, `admin1@supportiq.test` (…`2`, `3`).
The dev-only password is in [`database/seeders/UserSeeder.php`](database/seeders/UserSeeder.php).
The user and demo seeders run only in the `local` and `testing` environments.

A queue worker (`php artisan queue:work --queue=ai,default`) is needed from the AI phase onward.

## Checks before every push

```powershell
php artisan test
```

```powershell
./vendor/bin/pint --test
```

```powershell
pnpm run lint; pnpm exec tsc --noEmit
```

## Acknowledgements

Scaffolded from [ferjal0/react-inertia-laravel](https://github.com/ferjal0/react-inertia-laravel)
(commit `7c11f08`, 11 Sep 2026). The upstream repository has no LICENSE file; its `composer.json` and
`package.json` declare `"license": "MIT"`. The starter's original README and docs are kept in [`docs/starter/`](docs/starter/).
