# SupportIQ

AI-assisted helpdesk and support ticket system (Web Engineering group project).
Customers raise tickets; agents resolve them faster with AI triage and AI-drafted replies that a human always approves.

- Requirements: [`SupportIQ – Product Requirements Document (PRD).md`](./SupportIQ%20–%20Product%20Requirements%20Document%20(PRD).md)
- Build plan and phase status: [`docs/ROADMAP.md`](docs/ROADMAP.md)

## Stack

Laravel 12 (PHP 8.4) · Inertia.js v2 · React 19 + TypeScript · Tailwind CSS 4 · shadcn/ui · Pest.
Database: PostgreSQL 16 + pgvector, run in Docker ([`compose.yaml`](compose.yaml)).

## Local setup (Windows)

Prerequisites: PHP 8.4 (with `pdo_pgsql`, `mbstring`, `intl`, `zip`, `fileinfo`), Composer, Node.js LTS, pnpm, Docker Desktop.

```powershell
composer install
pnpm install
Copy-Item .env.example .env
php artisan key:generate
docker compose up -d
php artisan migrate --seed
```

`docker compose up -d` starts PostgreSQL 16 with pgvector on `127.0.0.1:5432` and creates the
`supportiq` database and `supportiq_test` for the tests. Data lives in the `supportiq-db` volume.
Coming from the SQLite setup (before Phase 4)? Pull, copy the `DB_*` lines from `.env.example`
into `.env`, then run `docker compose up -d` and `php artisan migrate:fresh --seed`.

Run the app (three terminals). The queue worker sends the queued notifications and runs AI jobs
(the `ai` queue first, then `default`):

```powershell
php artisan serve
```

```powershell
pnpm run dev
```

```powershell
php artisan queue:listen --queue=ai,default --tries=1
```

`composer dev` starts all three plus `pail` on macOS and Linux; on Windows `pail` stops with
"The [pcntl] extension is required", which is harmless.

Then open http://localhost:8000.

### AI features

AI is off by default and the helpdesk works fully without it (NFR-11). To turn on triage, reply
drafts and semantic KB search, set these in `.env`, then restart the queue worker:

```dotenv
AI_ENABLED=true
DEEPINFRA_API_KEY=your-deepinfra-key
```

AI runs only when both are set. Then:

- each new ticket gets a triage suggestion (category, priority and summary) that agents accept,
  edit or dismiss on the ticket page;
- agents can click **Draft with AI** on a ticket. The AI searches the knowledge base and drafts a
  reply, which the agent edits and sends, regenerates or discards. Nothing is sent without them;
- published KB articles are embedded so the AI finds them by meaning, not only by keyword.
  Articles are embedded when published or edited. For articles that existed before AI was on
  (for example the seeded ones), queue them once:

```powershell
php artisan kb:embed
```

Every call to the model is recorded in `ai_usage_logs`; admins read them under **AI usage log**.
The tests never call DeepInfra: they fake the HTTP responses.

If every AI call fails with `cURL error 60: unable to get local issuer certificate`, your PHP has no
list of trusted certificates (common with a hand-installed PHP on Windows). Point `curl.cainfo` and
`openssl.cafile` in `php.ini` at a CA bundle, such as the `ca-bundle.crt` that ships with Git for
Windows, then restart the queue worker. Don't turn certificate checks off.

### Admin pages

Admins get **Analytics** (tickets by status, category and day, first-response time, AI acceptance
rates, CSV export), the **AI usage log** (every AI call with tokens, latency, prompt and response)
and the **Activity log** (every ticket change by anyone). All three are admin only.

### Development accounts

`php artisan migrate --seed` (or `migrate:fresh --seed` to start over) creates 5 categories, demo data
(60 tickets, 15 KB articles, AI suggestions in mixed states) and three accounts per role:
`customer1@supportiq.test`, `agent1@supportiq.test`, `admin1@supportiq.test` (…`2`, `3`).
The dev-only password is in [`database/seeders/UserSeeder.php`](database/seeders/UserSeeder.php).
The user and demo seeders run only in the `local` and `testing` environments.

## Checks before every push

The tests run against `supportiq_test`, so the database container must be running.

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
