# SupportIQ build roadmap

The PRD's four sprints, split into smaller phases. Each phase ends green: tests, Pint, ESLint, `tsc` and a browser check.
Requirement IDs (FR / NFR / T) refer to the PRD.

| Phase | Scope | PRD refs | Status |
| --- | --- | --- | --- |
| 0. Foundation | Toolchain, starter imported, baseline fixed and green | §12 | Done |
| 1. Roles and domain schema | `Role`, `TicketStatus`, `TicketPriority` enums; `role` middleware; migrations, models, relationships, scopes, factories and seeders for all PRD §9 tables; repository interfaces + service provider; policies for the §11 matrix; role-based sidebar; GitHub Actions CI | FR-02, FR-03, §9, NFR-13 | Done |
| 2. Customer tickets | `TicketService`, `CommentService`, FormRequests, SIQ references, attachments on a private disk; My tickets, New ticket, Ticket detail; reply, close, reopen | FR-10–14, NFR-04, T-01–T-03 | Done |
| 3. Agent desk and admin | Ticket queue (filters, search, pagination, eager loading), ticket workspace, assign/status/priority, internal notes, activity log observer, notifications + bell, user management, categories | FR-04, FR-20–23, FR-60–62, T-12, T-13 | Done |
| 4. Knowledge base + PostgreSQL | Switch to PostgreSQL 16 + pgvector; KB CRUD, publish/archive, help centre, full-text search; add `kb_articles.embedding vector(1024)` + HNSW and GIN indexes; pgvector service in CI | FR-50–51, NFR-07 | Done |
| 5. AI foundation and triage | `LlmClient`, `PromptBuilder`, `ai_usage_logs`, `TriageService`, `TriageTicketJob`, triage card (Accept/Edit), `AI_ENABLED` switch | FR-30–32, FR-45, NFR-11, T-04–T-07, T-11 | Next |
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

## Phase 1 notes (done 8 Dec 2026)

- **Enums** in `app/Enums`: the PRD's `Role`, `TicketStatus`, `TicketPriority`, plus `KbArticleStatus`, `AiSuggestionType`, `AiSuggestionStatus`, `AiUsageStatus` so no column stores free-form status strings.
- **Schema**: one migration per PRD §9 table, plus Laravel's `notifications` table. `role` and `is_active` were added to `users` in a new migration, not by editing the original one.
- **Foreign keys** (all indexed):
  - Ticket data (comments, attachments, suggestions, activity) cascades with its ticket.
  - "Who did it" columns are nullable with `nullOnDelete`: comment author, uploader, KB author, requester/reviewer, activity actor, usage-log user. The starter lets users delete their own account, and that must not delete their replies on other customers' tickets. This differs from PRD §9.1, where those columns look non-null.
  - `kb_articles.category_id` restricts delete. `tickets.category_id` sets null.
- **Model rules**: `Ticket` gets `SIQ-000123` references from its id. `AiUsageLog` throws on update (append-only). `Attachment::path` is hidden from serialisation. `role` and `is_active` are not mass-assignable.
- **Access**:
  - The `role:...` middleware guards route groups.
  - Policies cover Ticket, TicketComment, KbArticle, User, Category and AiSuggestion; gates cover `viewAnalytics`, `viewAiUsageLogs` and `viewActivityLog`.
  - Deactivated users can't log in and are signed out mid-session.
- **KB publishing (decided 8 Dec 2026)**: only admins publish, archive or delete KB articles (PRD §11). Agents create and edit drafts. This overrides the "publish, archive" wording in FR-50.
- **Routes**: every PRD §10 page is registered behind its role middleware and renders `Placeholder` until its phase replaces it. `/dashboard` redirects agents to `/agent` and admins to `/admin/analytics`. The sidebar hides links whose route isn't registered yet (e.g. Help centre).
- **Repositories**: Ticket, Category and User interfaces + Eloquent implementations, bound in `RepositoryServiceProvider`. Phase 2 adds services on top.
- **Tests**: 81 tests. They cover role middleware for every route, the whole §11 matrix, model relations/scopes/cascades, repositories and seeders.

## Phase 2 notes (done 8 Dec 2026)

- **Layering** (PRD §8.2): controllers call `TicketService`, `CommentService` and `AttachmentService`; only services touch repositories. The ticket is the aggregate root, so `TicketRepository` also writes its comments and attachments.
- **Ticket rules**:
  - A customer reply on a `waiting_on_customer` or `resolved` ticket sets it back to `open` and clears `resolved_at`.
  - The first public staff reply sets `first_response_at` (for FR-71).
  - Closing sets `closed_at`, and `resolved_at` if it was empty. Reopening sets `open` and clears both.
  - A closed ticket takes no public replies until it is reopened (`TicketCommentPolicy`).
- **Attachments** (FR-10, NFR-04):
  - Files are stored on the private `local` disk under `attachments/{ticket_id}/` with random names, and served only through `attachments.show` behind `AttachmentPolicy`. Files on internal notes are staff-only.
  - Downloads send `Content-Disposition: attachment` and `X-Content-Type-Options: nosniff`.
  - `AppRulesAllowedAttachment` checks the extension and that the sniffed contents match it (`config/supportiq.php` `attachments.types`).
  - `.txt` accepts any plain text, including logs that sniff as CSV or JSON. Laravel's `mimes:txt` rejected those; the browser check caught it.
  - If saving fails part-way, the transaction rolls back and every file already written is deleted.
- **Privacy**: internal notes are never loaded for customers, and `is_ai_assisted` is only sent to staff (T-02).
- **Events**: `TicketCreated` and `CommentPosted` dispatch after commit. They have no listeners yet; Phase 3 (notifications) and Phase 5 (triage) attach them.
- **UI**: customer dashboard (status counts and recent tickets), My tickets (paginated table), New ticket (drag-and-drop files, upload progress), and Ticket detail (thread, reply, close with confirmation, reopen). Flash messages show as toasts, and pages pass breadcrumbs to the layout.
- **Tests**: 137 tests, coverage 99.2%. They cover T-01 (403 on another customer's ticket), T-02 (no internal notes in props), T-03 (validation), status transitions, downloads, rollback and the N+1 guard on the ticket list.

## Phase 3 notes (done 8 Dec 2026)

- **Staff queue** (FR-20, FR-21): `TicketFilters` turns the query string into a readonly value object. Unknown values fall back to the defaults, so a bad link never errors. It filters by status (active, all or one status), priority, category and assignee (me, unassigned or a person). Search covers reference, subject and description. There are three sorts: updated, oldest and priority. The list is eager loaded and stays within 10 queries (T-13).
- **Workspace** (FR-22, FR-23):
  - The status, priority, category and assignee selects save on change.
  - Agents can post a reply or an internal note.
  - The customer card, with the customer's email, is shown to staff only.
  - Admins also get a delete dialog (soft delete).
- **Assignment**: only active agents and admins can be assigned. Deactivating a user, or changing a staff member to customer, sends their open tickets back to the queue.
- **Activity log** (FR-60–62):
  - `TicketObserver` records ticket creation, status, priority, category and assignment changes, deletion and restore, through `ActivityLogger`.
  - Names are stored as snapshots, so history still reads correctly after a rename.
  - Force deletes are not logged.
  - `ActivityResource` builds each sentence on the server, e.g. "assigned the ticket to themselves".
- **Notifications** (FR-04):
  - `SendTicketNotifications` decides who is notified:
    - New ticket: admins.
    - Assignment: the new assignee.
    - Staff reply: the customer.
    - Customer reply: the assignee.
    - Internal note: the assignee.
    - Status change: the customer and the assignee.
  - The person who made the change is never notified, and neither are inactive users. Internal notes never reach the customer.
  - Notifications are queued with `afterCommit` and sent to the database and by mail. Locally that needs a queue worker (see the README).
  - The bell's unread count comes from a shared prop, and its preview loads lazily (`Inertia::optional`). The notifications page names its prop `items` so it can't overwrite the bell's `notifications`.
- **Admin**:
  - Users page: search, role filter, role change, deactivate and activate. Admins can't change their own role or deactivate themselves.
  - Categories page: add, rename and delete. A category that is in use, trashed tickets included, can't be deleted, and the page shows an error instead.
- **Browser check** found four problems, all fixed:
  - Clear filters could re-apply the old search.
  - The workspace's side column squeezed the thread at `lg`, so it now starts at `xl`.
  - Self-assignment read "to Bilal" instead of "to themselves".
  - The slug error didn't clear when the name was edited.
- **Not done yet**: bulk actions (FR-24); the admin activity log page (Phase 7); agents creating tickets for customers.
- **Tests**: 149 tests. They cover the queue filters and query count (T-13), the workspace and §11 rules (T-12), assignment, who gets notified, the bell, users, categories and deletion.

## Phase 4 notes (done 8 Dec 2026)

- **PostgreSQL 16 + pgvector** everywhere (PRD §8, R7):
  - Local: `compose.yaml` runs `pgvector/pgvector:pg16` on `127.0.0.1:5432`. An init script also creates `supportiq_test`.
  - Tests: `phpunit.xml` and `.env.testing` point at `supportiq_test`. SQLite is no longer used.
  - CI: the same image runs as a service container.
  - All 149 earlier tests passed on PostgreSQL unchanged.
- **Schema** (§9.1, NFR-07): a new migration enables the `vector` extension and adds:
  - `kb_articles.embedding vector(1024)` with an HNSW index (cosine distance);
  - a GIN full-text index on `to_tsvector('english', title) || to_tsvector('english', body)`.

  All of it uses Laravel's own helpers (`vector()`, `vectorIndex()`, `fullText()`). The embedding stays empty until Phase 6 (FR-53).
- **Keyword search**: `KbArticle::scopeSearch` uses `whereFullText(..., mode: websearch)`, which builds the same expression as the index, so the index is used.
  - It stems words: "reset passwords" finds "How to reset your password".
  - A title `ILIKE` also catches partial words while typing.
  - Results are ranked with `ts_rank`, title matches above body matches.
  - "money back" finds nothing, because no article shares a word with it. Phase 6's semantic search fills that gap (T-17).
- **Staff KB** (FR-50, pages 11–12):
  - The list has status tabs with counts, search and a category filter.
  - The editor has Markdown Write/Preview, tags (chips, lower-cased, at most 10) and a category.
  - Agents save drafts and may edit published articles (§11); saved changes go live straight away.
  - Admins can also save and publish, archive, and delete (with a confirmation that suggests archiving instead).
  - The standalone publish endpoint was dropped: "Save and publish" covers it.
- **Slugs**: generated from the title (`-2`, `-3` when taken). The slug follows title changes until the article is first published, then stays fixed so links keep working. Republishing an archived article keeps its first `published_at`.
- **Help centre** (FR-51, page 7):
  - Public routes `/help` and `/help/{slug}`. Guests get a simple header layout; signed-in users keep their sidebar.
  - Category chips with counts, ranked search, article page, and up to 3 related articles from the same category.
  - Drafts and archived articles are a 404 for everyone, staff included (staff preview drafts in the editor).
  - "Contact support" is shown to guests (via login) and customers, not to staff.
  - The Welcome page links to it.
- **Markdown safety**: `AppSupportMarkdown` renders GitHub-flavoured Markdown for both the editor preview and the help centre. It strips raw HTML and drops `javascript:` links.
- **Demo data**: `KbArticleSeeder` writes 15 short, realistic articles, replacing the lorem-ipsum factory ones: 12 published, 2 drafts, 1 archived, dated over the last two months. They give Phase 6 real text to embed.
- **Browser check** found three problems, all fixed:
  - Seeded articles all showed today's date as "Updated".
  - The KB table overflowed at 1024 px, so the Author column now starts at `xl`.
  - When the editor's side panel stacked under the body, Save came before the Category and Tags fields. Details now comes first.
- **Tests**: 169 tests, coverage 96.9%. The new ones cover the schema and indexes, the list and its filters, relevance ranking, create and update rules, the admin-only publish/archive/delete (§11), validation, preview sanitising, the help centre's visibility rules and its query count.

## Open items

- **Coverage**: 96.9% (169 tests) after Phase 4. It is measured in a php:8.4-cli container with PCOV and `pdo_pgsql`, on the compose network (`DB_HOST=db`), to match CI. Phase 3 wasn't measured locally because Docker Desktop wasn't running; CI's 70% gate passed on the "phase 3" commit. 99.2% (137 tests) after Phase 2, measured in a php:8.4-cli + PCOV container to match CI. The first Phase 1 CI run failed at 65.1%: the starter had dead code (SessionController, LoginRequest, ProfileUpdateRequest, Session model, unused SecurityController update/destroy), and it is now removed.
- **PRD §12.4 checklist**: confirm the starter's licence with its author and that the instructor accepts an open-source base.
