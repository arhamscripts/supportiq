# SupportIQ build roadmap

The PRD's four sprints, split into smaller phases. Each phase ends green: tests, Pint, ESLint, `tsc` and a browser check.
Requirement IDs (FR / NFR / T) refer to the PRD.

| Phase | Scope | PRD refs | Status |
| --- | --- | --- | --- |
| 0. Foundation | Toolchain, starter imported, baseline fixed and green | §12 | Done |
| 1. Roles and domain schema | `Role`, `TicketStatus`, `TicketPriority` enums; `role` middleware; migrations, models, relationships, scopes, factories and seeders for all PRD §9 tables; repository interfaces + service provider; policy skeletons; role-based sidebar; GitHub Actions CI | FR-02, FR-03, §9, NFR-13 | Next |
| 2. Customer tickets | `TicketService`, `CommentService`, FormRequests, SIQ references, attachments on a private disk; My tickets, New ticket, Ticket detail; reply, close, reopen | FR-10–14, NFR-04, T-01–T-03 | |
| 3. Agent desk and admin | Ticket queue (filters, search, pagination, eager loading), ticket workspace, assign/status/priority, internal notes, activity log observer, notifications + bell, user management, categories | FR-04, FR-20–23, FR-60–62, T-12, T-13 | |
| 4. Knowledge base + PostgreSQL | Switch to PostgreSQL 16 + pgvector; KB CRUD, publish/archive, help centre, full-text search | FR-50–51, NFR-07 | |
| 5. AI foundation and triage | `LlmClient`, `PromptBuilder`, `ai_usage_logs`, `TriageService`, `TriageTicketJob`, triage card (Accept/Edit), `AI_ENABLED` switch | FR-30–32, FR-45, NFR-11, T-04–T-07, T-11 | |
| 6. Reply agent and semantic search | Tools, bounded `ReplyAgent` loop, draft panel (approve/discard/regenerate), embeddings, hybrid KB search, rate limiting | FR-40–44, FR-52–53, §6.4, T-08–T-10, T-17–T-19 | |
| 7. Analytics and polish | `AnalyticsRepository`, admin dashboard charts, AI usage log and activity log pages, error pages, demo seeder, responsive/a11y pass, coverage ≥ 70% | FR-70–74, M1–M7, T-14–T-16 | |

## Phase 0 notes (done 8 Dec 2026)

- PHP 8.4.28 (official windows.php.net build) in `%USERPROFILE%\.config\php84`, on the user PATH. php.new's PHP 8.4.0 build was too old for the lockfile (Symfony 8.1 needs ≥ 8.4.1) and lacks `pdo_pgsql`.
- Starter fixes:
  - `@inertiajs/react` pinned back to 2.x to match `inertiajs/inertia-laravel` 2.x (the starter had a v3 client on a v2 server).
  - `ssr.tsx` looked for `./pages/` while the folder is `./Pages/`.
  - ESLint `tsconfigRootDir` must be absolute; removed a duplicate `use-mobile.tsx` hook.
  - Shared Inertia props typed through `InertiaConfig.sharedPageProps`.
  - Pint applied to 9 starter files; one file reformatted with Prettier.
  - Removed the `pnpm` field from `package.json` (ignored by pnpm 12); esbuild builds are allowed in `pnpm-workspace.yaml`.
- Inertia SSR is off by default (`INERTIA_SSR_ENABLED=false`). We don't run an SSR server, and leaving it on made every render try `127.0.0.1:13714`.
- `tests/TestCase.php` calls `withoutVite()` and `Http::preventStrayRequests()` (PRD §13.3).

## Open items

- **PostgreSQL + pgvector** (needed by Phase 4): Docker Desktop or a native install. SQLite until then.
- **Coverage driver** (needed by M6 / CI `--coverage`): add PCOV or Xdebug to local PHP; CI can use `shivammathur/setup-php` with PCOV.
- **PRD §12.4 checklist**: confirm the starter's licence with its author and that the instructor accepts an open-source base.
