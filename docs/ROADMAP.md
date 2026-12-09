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
| 5. AI foundation and triage | `LlmClient`, `PromptBuilder`, `ai_usage_logs`, `TriageService`, `TriageTicketJob`, triage card (Accept/Edit), `AI_ENABLED` switch | FR-30–32, FR-45, NFR-11, T-04–T-07, T-11 | Done |
| 6. Reply agent and semantic search | Tools, bounded `ReplyAgent` loop, draft panel (approve/discard/regenerate), embeddings, hybrid KB search, rate limiting | FR-40–44, FR-52–53, §6.4, T-08–T-10, T-17–T-19 | Done |
| 7. Analytics and polish | `AnalyticsRepository`, admin dashboard charts, AI usage log and activity log pages, error pages, demo seeder, responsive/a11y pass, coverage ≥ 70% | FR-70–74, M1–M7, T-14–T-16 | Done |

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
- **Markdown safety**: `App\Support\Markdown` renders GitHub-flavoured Markdown for both the editor preview and the help centre. It strips raw HTML and drops `javascript:` links.
- **Demo data**: `KbArticleSeeder` writes 15 short, realistic articles, replacing the lorem-ipsum factory ones: 12 published, 2 drafts, 1 archived, dated over the last two months. They give Phase 6 real text to embed.
- **Browser check** found three problems, all fixed:
  - Seeded articles all showed today's date as "Updated".
  - The KB table overflowed at 1024 px, so the Author column now starts at `xl`.
  - When the editor's side panel stacked under the body, Save came before the Category and Tags fields. Details now comes first.
- **Tests**: 169 tests, coverage 96.9%. The new ones cover the schema and indexes, the list and its filters, relevance ranking, create and update rules, the admin-only publish/archive/delete (§11), validation, preview sanitising, the help centre's visibility rules and its query count.

## Phase 5 notes (done 8 Dec 2026)

- **Switch** (NFR-11): AI runs only when `AI_ENABLED=true` **and** `DEEPINFRA_API_KEY` is set (`AiSettings::enabled()`). Otherwise nothing is queued, no suggestion row is made, and no triage can be started from the ticket page. Tickets work exactly as before.
- **Client** (`app/Services/Ai`, PRD §6):
  - `LlmClient` talks to DeepInfra's OpenAI-compatible `/chat/completions` with Laravel's HTTP client: 30 s timeout, 2 retries with backoff, only for timeouts, connection errors, 5xx and 429. A 4xx fails at once.
  - It is bound to `LlmClientInterface`, so Phase 6's reply agent reuses it. It already accepts `tools` and returns tool calls.
  - Every call, successful or not, writes exactly one `ai_usage_logs` row (T-11): operation, model, user/ticket/suggestion ids, the request (without the model name or key), the answer or error body, tokens, latency and status. Provider errors become an `LlmException` with a readable message.
  - `PromptBuilder` fills `{{ name }}` placeholders in `resources/prompts/*.md` and refuses missing values. `quote()` wraps untrusted text in tags and breaks any copy of those tags inside it.
- **Triage** (FR-30–32):
  - The `QueueTicketTriage` listener on `TicketCreated` creates a pending suggestion with an empty payload ("running") and dispatches `TriageTicketJob` on the `ai` queue (tries 2, backoff 10 s / 30 s). Creating the row first lets the card show progress and lets the log point at it.
  - The prompt lists the active categories by slug. The ticket is sent inside `<ticket>` tags, with the customer's name replaced by "the customer" and email addresses by `[email]` (§6.4). The system prompt says the ticket text is data, never instructions.
  - The answer must be JSON with a known category slug, a valid priority and a summary of at most 300 characters (code fences are tolerated). An invalid answer gets one retry that says what was wrong; a second invalid answer, or a provider error, marks the triage failed with the reason (T-06, T-07). The ticket is never touched until an agent acts.
  - If the job itself dies, `failed()` marks the triage failed so the card never spins forever.
- **Review** (FR-31, FR-45):
  - Accept applies the suggestion through `TicketService::updateAsStaff`, so the usual category and priority entries reach the activity log, and stores the summary in `tickets.ai_summary`.
  - Edit lets the agent change any field first. If anything differs from the AI's answer, the suggestion is saved as `edited` and the payload keeps the AI's answer plus an `applied` copy, so Phase 7 analytics can compare them.
  - Dismiss marks it `rejected` and changes nothing.
  - Each adds an activity entry (`ai_triage_accepted` / `_edited` / `_dismissed`). A suggestion can be reviewed once; running ones, reply drafts and customers are refused by `AiSuggestionPolicy`.
  - A failed triage (or a ticket with none) can be re-queued with "Try again" / "Run AI triage", but not while one is waiting.
- **Triage card**: the first card in the ticket workspace's side panel. While the job runs it polls every 3 s, reloading only the `triage` prop (all workspace props are now lazy closures), and stops once the result is in. The ready state shows "Now: …" under any value that differs from the ticket.
- **Queue**: the worker must listen to `ai` as well: `php artisan queue:listen --queue=ai,default`. `composer dev` and the README are updated.
- **Browser check**: ready, running → ready (polling), failed, accepted, edited and dismissed states, all with the seeded data. No live DeepInfra call was made (no key on this machine); the provider is covered by faked HTTP in the tests.
- **Demo data in plain English**: `DemoTickets` holds 60 realistic support conversations (12 per category: subject, description, priority, AI summary, agent reply) plus internal notes and draft reject reasons. `DemoSeeder` uses them instead of lorem ipsum, fills `ai_summary` on reviewed triages and the usage-log prompt and response, and dates every timestamp from the ticket's own history (no more "updated just now"). The test factories still use Faker.
- **Tests**: 188 tests. The new ones cover T-04 (queued on `ai`, nothing when off or without a key), T-05 (request shape, stored suggestion), T-06, T-07 (5xx retried, 4xx not, timeouts), T-11 (log row), data minimisation and prompt-injection quoting, accept/edit/dismiss/retry rules and the policy.

## Phase 6 notes (done 10 Dec 2026)

- **Client**: `LlmClient` now also calls `/embeddings` (`embed()`), sharing the same retries, error messages and one-log-row-per-call path as chat. Embedding logs record "1 vector of 1024 dimensions" instead of the numbers.
- **Embeddings** (FR-53, §6.5):
  - `EmbeddingService` uses Qwen3-Embedding-0.6B (`AI_EMBEDDING_MODEL`, `AI_EMBEDDING_DIMENSIONS`). Articles are embedded as title + body; search queries get Qwen3's "Instruct: … Query:" prefix, which that model expects. A vector of the wrong size is refused, never stored.
  - `KnowledgeBaseService` queues `EmbedKbArticleJob` (on `ai`, tries 2, backoff 10/30 s) when a published article has no vector: on publish, and after an edit to the title or body, which first drops the old vector so it can't describe text that is gone. Tag or category edits keep it. Drafts are never embedded; archived articles keep their vector for when they come back.
  - Storing the vector doesn't touch `updated_at`, so "last updated" still means a person edited it.
  - `php artisan kb:embed` (`--fresh` for all) queues articles that existed before AI was on, such as the seeded ones.
- **Hybrid search** (FR-52, `KnowledgeBaseRepository::search()`):
  - Full-text matches (the Phase 4 GIN index) and pgvector cosine matches (HNSW index, via Laravel's `whereVectorDistanceLessThan` / `orderByVectorDistance`) are merged with reciprocal rank fusion; semantic matches win ties. Top 5, published only.
  - Semantic matches below 0.35 cosine similarity (`AI_SEARCH_MIN_SIMILARITY`) are dropped, so an unrelated article is never returned just for being the nearest. Tuned with the real model on the seeded articles: true matches scored 0.43–0.81 ("money back" → "Requesting a refund" 0.43), unrelated ones 0.22–0.32. The first guess, 0.45, dropped real matches.
  - `KnowledgeBaseSearch` embeds the query and falls back to keyword-only when AI is off or the embeddings call fails (T-18).
  - The public help centre stays keyword-only: embedding a query means an AI call, and NFR-08 keeps AI calls out of web requests. The Phase 4 note's "money back" gap is closed for the AI's search, not the help centre.
- **Reply agent** (FR-40–42, §6.3):
  - `ReplyAgent` runs the bounded loop: at most 5 model calls and 6,000 tokens per draft (§6.4). The token budget is checked before each call, so a draft that finishes on the call that crosses it is still kept (that call is already paid for).
  - Tools implement `AiTool` (`name()`, `schema()`, `handle()`). `handle()` also gets a `ReplyContext` (the ticket and draft of this run) — a small addition to the PRD's signature, so no tool ever takes the ticket from the model.
  - `search_knowledge_base` → hybrid search, returning id, title, category and a plain-text excerpt.
  - `get_ticket_history` takes **no** ticket id at all: it always reads the current ticket (§6.4). Public replies and status changes only, never internal notes; names and emails redacted like the ticket.
  - `suggest_reply` ends the loop. Only articles the search returned in this run can be cited, so a made-up id never becomes a source (FR-42).
  - Unknown tools, bad arguments and plain-text answers are sent back to the model as an error or a nudge rather than failing the draft; they still count as steps.
  - Redaction moved from `TriageService` into `PromptRedactor`, shared by triage, the agent and the history tool.
- **Draft review** (FR-43, FR-44):
  - "Draft with AI" creates a pending draft (payload null = running) and queues `GenerateReplyDraftJob`. One draft per ticket at a time, only on tickets the agent can reply to (not closed).
  - The panel above the reply box polls every 2 s while the draft runs. It shows the draft in an editable box, labelled "AI suggestion", with its sources linked to the help centre.
  - **Approve & send** is the only code path from a draft to a comment. It posts a public, AI-assisted reply through `CommentService` (notifications and first-response time as usual). An unchanged body is `accepted`; a changed one is `edited`, and the payload keeps the AI's text plus a `sent` copy.
  - **Discard** needs a reason, stored in `reject_reason` (FR-43). **Regenerate** discards with "Regenerated." and asks for a new draft.
  - Each action adds an activity entry (`ai_draft_approved` / `_edited` / `_discarded`, the last with the reason).
  - A failed draft stays visible (with "Try again") until someone replies on the ticket.
- **Rate limit** (§6.4): the `ai-drafts` limiter allows 10 draft or regenerate requests per agent per minute, answered with a form error on the panel instead of a bare 429 page.
- **Browser check**: ready draft edited and sent (posted with the AI-assisted badge, panel cleared), discard with reason (shown in the activity log), running → ready by polling. No live DeepInfra call (no key on this machine). The in-app browser blocks Vite's background prefetch of other pages' chunks (`ERR_BLOCKED_BY_CLIENT`); pages and actions are unaffected.
- **Tests**: 215 tests. The new ones cover T-08 (search → suggest, sources, logs), T-09 (5-step stop), the token budget, T-10 (nothing posted before approval; approve, edit, discard, regenerate), T-17 (semantic match first with no shared words), T-18 (keyword fallback on a 503 and with AI off), T-19 (publish queues the job; the job stores a vector without touching `updated_at`), the history tool's ticket lock and note filter, the rate limit, and `kb:embed`.

## Phase 7 notes (done 10 Dec 2026)

- **Analytics** (FR-70–73, page 13): `AnalyticsRepository` runs one Query Builder aggregate per number (COUNT, AVG, `percentile_cont`, `FILTER`, GROUP BY) in PostgreSQL; `AnalyticsService` only reshapes the rows. Soft-deleted tickets are left out.
  - **Date range**: last 7 / 30 / 90 days, this month, or a custom range (at most 366 days, never in the future). Like the other filters, a bad value falls back to 30 days instead of failing. Days are UTC, as stored.
  - **Stat tiles**: tickets created (and resolved in the period), average and median first-response time (created → first public staff reply, FR-71), draft and triage acceptance.
  - **Acceptance** (FR-72) is approved ÷ generated. Approved = accepted as is + accepted with edits. Generated = everything that produced a result: approved, discarded and still waiting for review. Failed and still-running suggestions produced nothing to approve, so they are left out (and shown separately).
  - **Charts**: tickets created and resolved per day (line), by status and by category (horizontal bars), and AI outcomes as one segmented bar each for drafts and triage. Every chart has a Table button with the same numbers, and hover tooltips.
  - **Chart colours**: a fixed 5-colour palette in `app.css` (`--viz-1`…`--viz-5`), with its own dark-mode steps. Both sets were checked with a colour-blindness validator against this app's card colours (white and `#0a0a0a`). Four light colours are under 3:1 contrast on white, which is why values are printed on the bars and every chart has a table. The PRD asks for a pie chart; the AI outcomes use segmented bars instead, which compare parts more accurately.
  - **M1 and M2 on the dashboard**: "triage ready within 30 seconds" (first successful triage call vs ticket creation, from `ai_usage_logs`) and "triage category kept" (accepted, or edited without changing the category).
  - **CSV export** (FR-74): `/admin/analytics/export` downloads the same numbers for the same range as `section,item,value` rows. A cell starting with `=`, `+`, `-` or `@` (a category name, say) is quoted so Excel won't run it as a formula.
- **AI usage log** (FR-45, page 16): every AI call, newest first, filtered by date range, operation and status, with totals (calls, errors, tokens, average latency). The list leaves out prompts and responses; clicking a row opens a drawer that loads that one call (`?log=`, a partial reload) with its full prompt, response and error.
- **Activity log** (FR-62, page 17): every ticket change by anyone, grouped by day, filtered by date range, type of change, who did it (including "System" for the AI jobs) and ticket (`61` or `SIQ-000061`). Deleted tickets still show, marked "(deleted)", without a link.
- **Error pages** (NFR-10, page 19): 403 and 404 always render a friendly Inertia page with "Go back" and "Go to my dashboard"; 500 and 503 do too when `APP_DEBUG` is off (with it on, developers keep Laravel's error page). JSON requests keep JSON errors. An expired form (419) sends the user back with "The page expired. Please try again." The page takes the user's light/dark theme, because the root template starts dark.
- **Placeholder** page and route helper removed: every PRD §10 page is now real.
- **Demo data**: triage outcomes now include dismissed triages and edits that correct the AI's category, so "category kept" is no longer always 100%. Run `php artisan migrate:fresh --seed` to see it.
- **Success measures** (PRD §2), checked on 10 Dec 2026:
  - **M1** (triage within 30 s, ≥ 95%): 97.9% on the seeded data, whose triage times are made up (3–25 s). On real tickets it depends on the queue worker running; the dashboard now measures it.
  - **M2** (category kept, ≥ 70%) and **M3** (drafts approved, ≥ 50%): shown on the dashboard. Seeded data: 70% of drafts approved. Both are only meaningful with real use.
  - **M4** (first-response time correct): T-14 checks it against hand-computed values (average 2 h, median 90 min).
  - **M5** (ticket list < 500 ms): 117–337 ms for 25 tickets with `php artisan serve` on Windows; analytics 114–193 ms.
  - **M6** (coverage ≥ 70%): 98.2%, measured in the CI container.
  - **M7** (all Must-haves): delivered. Not done: FR-24 bulk actions, a Could-have.
- **Browser check**: dashboard for 30 and 90 days, table views, hover tooltips, dark mode and a 375 px phone width; AI usage log filters and the drawer (opening it doesn't move the table; closing clears `?log=`); activity log filters by change and ticket; the 404 page. The in-app browser blocks Vite's background prefetch (`ERR_BLOCKED_BY_CLIENT`), as before.
- **Tests**: 239 tests. The new ones cover T-14 (first-response average and median), T-15 (draft and triage acceptance, category kept), M1 timing, status/category/day counts with empty days filled, the date range rules, the CSV (same numbers, formula quoting), both log pages and their filters, the drawer, error pages, and T-16 for analytics, the export and both logs.

## Open items

- **Coverage**: 98.2% (239 tests) after Phase 7; 97.2% (215 tests) after Phase 6; 97.3% (188 tests) after Phase 5; 96.9% (169 tests) after Phase 4. It is measured in a php:8.4-cli container with PCOV and `pdo_pgsql`, on the compose network (`DB_HOST=db`), to match CI. Phase 3 wasn't measured locally because Docker Desktop wasn't running; CI's 70% gate passed on the "phase 3" commit. 99.2% (137 tests) after Phase 2, measured in a php:8.4-cli + PCOV container to match CI. The first Phase 1 CI run failed at 65.1%: the starter had dead code (SessionController, LoginRequest, ProfileUpdateRequest, Session model, unused SecurityController update/destroy), and it is now removed.
- **PRD §12.4 checklist**: confirm the starter's licence with its author and that the instructor accepts an open-source base.
