# SupportIQ – Product Requirements Document (PRD)

Nov 26, 2026 · @Arham

## 1. Document Control

This PRD is the team's single source of truth for what SupportIQ must do; changes are agreed in the team channel and logged below.

| Field | Value |
| --- | --- |
| Product | SupportIQ: AI-assisted helpdesk and support ticket system |
| Course | Web Engineering (group project) |
| Document type | Product Requirements Document (internal) |
| Version | 1.0 |
| Status | Draft for team review |
| Authors | Arham Mustafa (CSC-24S-038), Mohammad Sufyan (CSC-24S-016), Amrita Kumari (CSC-24S-051) |
| Audience | Project team only (not for submission) |

**Revision history**

| Version | Date | Author | Change |
| --- | --- | --- | --- |
| 1.0 | 26 Nov 2026 | All members | Initial draft |

**Owners by area**

| Member | Roll no. | Primary area | Secondary area |
| --- | --- | --- | --- |
| Arham Mustafa | CSC-24S-038 | Backend, database, testing and DevOps (services, policies, migrations, repositories, analytics queries, CI) | Notifications and activity log |
| Mohammad Sufyan | CSC-24S-016 | Frontend (React, Inertia pages, shadcn/ui) | UX and accessibility |
| Amrita Kumari | CSC-24S-051 | AI services (LlmClient, triage, reply agent and tools, AI jobs, usage logging) | AI test cases with Http::fake |

## 2. Product Overview and Problem Statement

SupportIQ is a Laravel 12 + React 19 web app where customers raise support tickets and agents resolve them faster with AI triage and AI-drafted replies that a human always approves.

**Problem.** Small and mid-sized support teams usually run on shared inboxes or basic ticket tools. Tickets arrive unlabelled, so agents spend time reading, categorising and prioritising before any real work starts. Answers to repeated questions already exist in internal articles, but agents retype them. Managers have no reliable view of response times or workload.

**Product idea.** SupportIQ combines a conventional ticketing workflow with three AI aids:

1. **Triage on creation**: a queued job suggests category, priority and a short summary for every new ticket.
2. **Reply drafting**: an agent loop searches the knowledge base and ticket history, then drafts a reply that the agent edits and approves before it is sent.
3. **Measurement**: every AI call is logged (prompt, response, tokens, latency), and the admin dashboard reports how often agents accept AI suggestions.

**Why it fits the course.** The project exercises the full Web Engineering stack: MVC, FormRequest validation, policies, Eloquent relationships, Query Builder aggregation, queues, events and observers, and a typed React front end over Inertia.js.

## 3. Goals, Non-Goals and Success Metrics

The release is a success if a demo user can go from a new ticket to an AI-assisted, human-approved reply in under five minutes, with every AI call logged and measured.

**Goals**

- G1. Deliver a complete ticket lifecycle (create, assign, comment, resolve, close) for three roles.
- G2. Reduce manual triage effort through AI suggestions for category, priority and summary.
- G3. Speed up replies with knowledge-base-grounded AI drafts, keeping a human in the loop.
- G4. Give admins measurable insight into workload, response times and AI usefulness.
- G5. Demonstrate clean layered architecture (Controller → FormRequest → Service → Repository → Model).

**Non-goals**

- Fully autonomous AI replies sent without agent approval.
- Multi-tenant SaaS, billing, or subscription plans.
- Live chat, phone, or social-media channels.
- Training or fine-tuning our own model, or any Python service.
- Native mobile apps (the web app will be responsive instead).

**Success metrics (measured on seeded demo data and team testing)**

| ID | Metric | Target | How measured |
| --- | --- | --- | --- |
| M1 | AI triage completes after ticket creation | ≥ 95% of tickets within 30 s | `ai_usage_logs` timestamps vs ticket `created_at` |
| M2 | AI category suggestion accepted unchanged | ≥ 70% | Accepted vs edited triage fields |
| M3 | AI reply draft acceptance rate | ≥ 50% approved (with or without edits) | `ai_suggestions.status` |
| M4 | Average first-response time shown on dashboard | Computed correctly for 100% of test cases | Pest feature test against known fixtures |
| M5 | Page response time for ticket list (25 per page) | < 500 ms locally | Laravel Debugbar / browser timing |
| M6 | Automated test coverage of services and policies | ≥ 70% line coverage | `php artisan test --coverage` |
| M7 | Must-have requirements delivered | 100% | Requirements table in section 5 |

## 4. Personas and User Stories

Three personas map one-to-one to the three system roles; every user story below traces to at least one functional requirement in section 5.

| Persona | Role | Context | Main need | Main frustration |
| --- | --- | --- | --- | --- |
| Sara, small-business owner | Customer | Uses the vendor's software and hits occasional issues | Raise a problem quickly and see its progress | No visibility after sending an email |
| Bilal, support agent | Support Agent | Handles 30–50 tickets per day | Find, prioritise and answer tickets fast | Re-reading and re-typing the same answers |
| Hina, support lead | Admin | Manages a team of agents and the knowledge base | See workload, response times and whether AI helps | No reliable numbers for decisions |

**User stories**

| ID | As a… | I want to… | So that… | Req. |
| --- | --- | --- | --- | --- |
| US-01 | Customer | register, log in and reset my password | my tickets are private to me | FR-01–03 |
| US-02 | Customer | create a ticket with subject, description, category and attachments | the team has everything needed to help | FR-10–12 |
| US-03 | Customer | see the status and conversation of my tickets | I know what is happening without emailing | FR-13–14 |
| US-04 | Customer | get notified when an agent replies | I can respond quickly | FR-60 |
| US-05 | Agent | filter, search and paginate tickets | I can focus on what matters now | FR-20 |
| US-06 | Agent | assign tickets and change status and priority | work is owned and tracked | FR-21–22 |
| US-07 | Agent | add internal notes customers cannot see | I can coordinate with colleagues | FR-23 |
| US-08 | Agent | see AI-suggested category, priority and summary | I triage in seconds | FR-30–32 |
| US-09 | Agent | generate an AI reply draft, edit it and approve it | I reply faster without losing control | FR-40–44 |
| US-10 | Admin | manage knowledge-base articles | agents and the AI use accurate answers | FR-50–52 |
| US-11 | Admin | manage users and their roles | access stays correct | FR-04 |
| US-12 | Admin | view analytics on tickets, response time and AI acceptance | I can judge team and AI performance | FR-70–73 |
| US-13 | Admin | review the AI usage log and activity log | I can audit cost, quality and actions | FR-45, FR-62 |

## 5. Functional Requirements

The release lists 37 requirements: Must-haves define the minimum demo, Should-haves are planned, Could-haves are stretch goals, and Won't-haves are deliberately excluded this term.

Priority key: **M** = Must, **S** = Should, **C** = Could, **W** = Won't (this release).

| ID | Area | Requirement | Priority |
| --- | --- | --- | --- |
| FR-01 | Auth | Users can register, log in, log out, verify email and reset password. | M |
| FR-02 | Auth | Each user has exactly one role: customer, agent or admin (stored as a PHP enum). | M |
| FR-03 | Auth | Access to every route and model action is enforced by Laravel Policies and Gates. | M |
| FR-04 | Users | Admin can list users, change roles and deactivate accounts. | M |
| FR-10 | Tickets | Customer can create a ticket with subject, description, category and up to 5 attachments (≤ 5 MB each; images, PDF, TXT). | M |
| FR-11 | Tickets | Ticket input is validated through a dedicated FormRequest class. | M |
| FR-12 | Tickets | Each ticket gets a readable reference (e.g. SIQ-000123). | S |
| FR-13 | Tickets | Customer can view own tickets with status, priority and full public conversation. | M |
| FR-14 | Tickets | Customer can reply to own ticket and close or reopen it. | M |
| FR-20 | Agent desk | Agents can filter (status, priority, category, assignee), search (subject, description, reference) and paginate the ticket list. | M |
| FR-21 | Agent desk | Agents can assign a ticket to themselves or another agent. | M |
| FR-22 | Agent desk | Agents can change status (open, in progress, waiting on customer, resolved, closed) and priority (low, medium, high, urgent). | M |
| FR-23 | Agent desk | Agents can add public comments and internal notes; internal notes are never shown to customers. | M |
| FR-24 | Agent desk | Agents can bulk-assign or bulk-change status for selected tickets. | C |
| FR-30 | AI triage | On ticket creation, a queued job suggests category, priority and a 1–2 sentence summary. | M |
| FR-31 | AI triage | Suggestions are shown to agents with Accept / Edit controls; accepting applies them to the ticket. | M |
| FR-32 | AI triage | If the AI call fails, the ticket is created normally and marked "triage unavailable". | M |
| FR-40 | AI reply | Agents can request an AI reply draft from the ticket page. | M |
| FR-41 | AI reply | The agent loop may call tools: search\_knowledge\_base, get\_ticket\_history, suggest\_reply. | M |
| FR-42 | AI reply | Drafts show which KB articles were used as sources. | S |
| FR-43 | AI reply | Agent must edit or approve a draft before it is posted; rejected drafts are kept with a reason. | M |
| FR-44 | AI reply | Drafts are never sent to the customer automatically. | M |
| FR-45 | AI log | Every LLM call is stored in ai\_usage\_logs with prompt, response, tokens, latency, status and user. | M |
| FR-50 | Knowledge base | Admins and agents can create, edit, publish and archive KB articles (title, body, category, tags). | M |
| FR-51 | Knowledge base | Customers can browse and search published articles. | S |
| FR-52 | Knowledge base | KB search used by the AI tool combines semantic (pgvector) and keyword matching and returns the top 3–5 published articles; it falls back to keyword search when embeddings are unavailable. | M |
| FR-53 | Knowledge base | When an article is published or edited, a queued job generates its embedding and stores it in PostgreSQL (pgvector). | S |
| FR-60 | Notifications | Email and in-app (database) notifications for new ticket, assignment, new reply and status change. | M |
| FR-61 | Notifications | Users can mark notifications as read; a bell icon shows the unread count. | S |
| FR-62 | Activity log | Every ticket change (status, priority, assignee, AI accept/reject) is recorded with actor and timestamp. | M |
| FR-70 | Analytics | Admin dashboard shows tickets by status and by category for a chosen date range. | M |
| FR-71 | Analytics | Dashboard shows average first-response time (ticket created → first agent public reply). | M |
| FR-72 | Analytics | Dashboard shows AI acceptance rate (approved drafts ÷ generated drafts) and triage acceptance rate. | M |
| FR-73 | Analytics | Analytics queries use Query Builder aggregation (COUNT, AVG, GROUP BY) and render as charts. | M |
| FR-74 | Analytics | Export dashboard data as CSV. | C |
| FR-80 | SLA | SLA timers and breach alerts per priority. | W |
| FR-81 | Channels | Create tickets from inbound email. | W |

## 6. AI Feature and Agent Design

All AI runs inside Laravel: a single `LlmClient` service calls DeepSeek-V4.1-Flash-1017 on DeepInfra through its OpenAI-compatible API, queued jobs do the slow work, and no AI output reaches a customer without an agent's approval.

### 6.1 Components

| Component | Location | Responsibility |
| --- | --- | --- |
| `LlmClient` | `app/Services/Ai/LlmClient.php` | Wraps Laravel `Http` client: base URL, API key from `config/services.php`, timeout (30 s), retries (2 with backoff), JSON parsing, logging to `ai_usage_logs`. Provider-agnostic interface `LlmClientInterface` bound in a service provider. |
| `PromptBuilder` | `app/Services/Ai/PromptBuilder.php` | Builds system and user prompts from Blade-like templates stored in `resources/prompts/`. |
| `TriageService` | `app/Services/Ai/TriageService.php` | Asks the LLM for strict JSON `{category, priority, summary}`; validates against allowed enums. |
| `ReplyAgent` | `app/Services/Ai/ReplyAgent.php` | Runs the tool-calling loop and returns a draft plus the sources used. |
| Tools | `app/Services/Ai/Tools/*` | `SearchKnowledgeBaseTool`, `GetTicketHistoryTool`, `SuggestReplyTool`, each implementing an `AiTool` interface (`name()`, `schema()`, `handle(array $args)`). |
| `TriageTicketJob` | `app/Jobs/` | Dispatched by the `TicketCreated` event listener; calls `TriageService`. |
| `GenerateReplyDraftJob` | `app/Jobs/` | Dispatched when the agent clicks "Draft with AI"; calls `ReplyAgent`. |
| `EmbeddingService` | `app/Services/Ai/EmbeddingService.php` | Calls the provider's embeddings endpoint and returns a vector for article text or a search query; dimension and model come from config; every call is logged in ai\_usage\_logs. |
| `EmbedKbArticleJob` | `app/Jobs/` | Dispatched when a KB article is published or edited; stores the embedding in kb\_articles.embedding and sets embedded\_at. |

### 6.2 Triage flow

1. Customer submits a ticket; `TicketService::create()` saves it and fires `TicketCreated`.
2. A queued listener dispatches `TriageTicketJob` on the `ai` queue.
3. The job sends subject + description (no attachments) to the LLM and requests JSON only.
4. Output is validated: category must exist in `categories`, priority must be a valid enum value, summary ≤ 300 characters. Invalid output → one retry, then status `failed`.
5. Result is stored as an `ai_suggestions` row (type `triage`, status `pending`); the agent sees it with Accept / Edit.

### 6.3 Reply agent loop

The agent is a bounded loop. Each iteration sends the conversation and tool schemas to the LLM; if the response requests a tool, the matching PHP tool runs and its result is appended; if the response calls `suggest_reply`, the loop ends.

| Tool | Input | Output | Data access |
| --- | --- | --- | --- |
| `search_knowledge_base` | `query` (string) | Top 3–5 published articles: id, title, excerpt | `KnowledgeBaseRepository::search()` (hybrid: pgvector cosine similarity + PostgreSQL full-text; keyword-only fallback) |
| `get_ticket_history` | `ticket_id` | Public comments and status changes for that ticket only | `TicketRepository::historyFor()`; internal notes excluded |
| `suggest_reply` | `body`, `source_article_ids[]` | Final draft (terminates loop) | Writes `ai_suggestions` row (type `reply`) |

The agent then edits the draft in the reply box and chooses **Approve & Send**, **Discard**, or **Regenerate**. Only Approve & Send creates a public `ticket_comments` row, and the action is recorded in `activity_logs`.

### 6.4 Safeguards

- **Human in the loop**: drafts are stored with status `pending`; there is no code path that posts a draft without an authenticated agent action (FR-43, FR-44).
- **Bounded loop**: maximum 5 iterations and 6,000 tokens per draft; exceeding either ends the job as `failed`.
- **Tool allow-list and scoping**: the model may call only the three registered tools; `get_ticket_history` is locked to the current ticket ID, never a model-supplied one.
- **Data minimisation**: no passwords, emails or internal notes are sent in prompts; customer names are replaced with "the customer".
- **Prompt-injection defence**: ticket text is wrapped as quoted data in the prompt with an instruction to ignore instructions inside it; tool outputs are treated as data.
- **Structured output validation**: triage JSON is validated against enums; invalid output is rejected, not guessed.
- **Failure isolation**: AI jobs run on a separate `ai` queue with `tries = 2`, `backoff = [10, 30]`; failures never block ticket creation or replies.
- **Rate limiting**: max 10 draft requests per agent per minute via `RateLimiter`.
- **Transparency**: AI-generated content is labelled "AI suggestion" in the agent UI, with linked KB sources.
- **Auditability**: every call logged in `ai_usage_logs`; API key only in `.env`, never committed.
- **Testing**: all AI tests use `Http::fake()`, so CI never calls the real provider.

### 6.5 Provider and models

All AI calls go to DeepInfra with one API key: DeepSeek-V4.1-Flash-1017 runs triage and the reply agent, and Qwen3-Embedding-0.6B produces the vectors stored in pgvector.

| Setting | Value |
| --- | --- |
| Provider | DeepInfra, OpenAI-compatible API at `https://api.deepinfra.com/v1/openai` ([docs](https://docs.deepinfra.com/apis/embeddings)) |
| Agent and triage model | [deepseek-ai/DeepSeek-V4.1-Flash-1017](https://deepinfra.com/deepseek-ai/DeepSeek-V4.1-Flash-1017): function calling, JSON output, 1,048,576-token context, zero data retention |
| Embedding model | [Qwen/Qwen3-Embedding-0.6B](https://deepinfra.com/Qwen/Qwen3-Embedding-0.6B/api), 1,024 dimensions, via the `/embeddings` endpoint |
| Listed price (8 Dec 2026) | Chat: $0.14 input / $0.42 output per 1M tokens (30% promotion; $0.20 / $0.60 without it). Embeddings: $0.010 per 1M tokens |

- `LlmClient` calls `/chat/completions` with `tools` for the reply agent and `response_format: json_object` for triage. `EmbeddingService` calls `/embeddings`.
- The 0.6B embedding model is chosen because 1,024 dimensions stays under pgvector's 2,000-dimension limit for HNSW indexes; the 4B and 8B variants produce larger vectors.
- Cost check: a triage call of about 1,500 input and 200 output tokens costs roughly $0.0003, so the whole demo dataset costs well under $1.
- The model, base URL and embedding dimension live in `.env`, so switching provider or model needs no code change (re-embed articles if the embedding model changes).

## 7. Non-Functional Requirements

Each non-functional requirement has a measurable check so it can be verified before the demo.

| ID | Category | Requirement | Verification |
| --- | --- | --- | --- |
| NFR-01 | Security | All routes except login, register and public KB require authentication; authorisation via Policies for Ticket, Comment, KbArticle, User. | Feature tests for 403 on each role/action |
| NFR-02 | Security | All input validated by FormRequests; Eloquent / Query Builder bindings only (no raw string SQL). | Code review checklist |
| NFR-03 | Security | CSRF protection (Inertia default), password hashing (bcrypt), rate-limited login (5 attempts/min). | Manual + feature test |
| NFR-04 | Security | Attachments stored on a private disk, served through an authorised download route; MIME and size validated. | Feature test |
| NFR-05 | Security | LLM API key in `.env` only; `.env` in `.gitignore`. | Repo check |
| NFR-06 | Performance | Ticket list paginated (25/page) with eager loading to avoid N+1 queries. | Debugbar query count ≤ 10 per page |
| NFR-07 | Performance | Indexes on `tickets(status, priority, assigned_to, created_at)` and foreign keys; HNSW index on the KB article embedding column. | Migration review |
| NFR-08 | Performance | AI calls never run inside a web request; queued with database queue driver. | Code review |
| NFR-09 | Usability | Responsive layout from 360 px to desktop; keyboard-accessible forms; visible focus states (shadcn/ui defaults). | Manual test on phone + desktop |
| NFR-10 | Usability | Clear status badges, empty states, toasts for success and error, loading indicator while AI runs. | UI review |
| NFR-11 | Reliability | AI failures degrade gracefully: ticket workflow fully usable with AI disabled (`AI_ENABLED=false`). | Feature test with AI off |
| NFR-12 | Reliability | Failed jobs recorded in `failed_jobs` and retryable via `php artisan queue:retry`. | Manual test |
| NFR-13 | Maintainability | Layered architecture enforced: controllers contain no queries; repositories behind interfaces; PSR-12 via Laravel Pint. | Pint in CI, code review |
| NFR-14 | Maintainability | TypeScript strict mode; shared prop types for Inertia pages in `resources/js/types`. | `tsc --noEmit` in CI |
| NFR-15 | Auditability | Ticket changes and AI actions logged with actor and time. | Activity log visible on ticket page |

## 8. Architecture and Tech Stack

Every request follows one path, Controller → FormRequest → Service → Repository → Eloquent Model, and slow AI work leaves that path through events and queued jobs.

### 8.1 Tech stack

| Layer | Technology | Use in SupportIQ |
| --- | --- | --- |
| Backend framework | PHP 8.4, Laravel 12 | Routing, MVC, validation, auth, policies, queues, notifications |
| Front end | React 19 + TypeScript | Page components and UI logic |
| Glue | Inertia.js v2 | Server-driven SPA: controllers return `Inertia::render()` with typed props; no separate REST API |
| Styling / UI | Tailwind CSS 4, shadcn/ui | Layout, forms, tables, dialogs, badges, toasts |
| Charts | Recharts (via shadcn/ui chart components) | Analytics dashboard |
| Data | Eloquent ORM, Query Builder; PostgreSQL 16+ with the pgvector extension (dev, test and demo) | CRUD via Eloquent; analytics via Query Builder aggregation; vector similarity search for KB articles |
| Async | Laravel Queue (database driver), Events, Listeners, Observers | AI jobs, notifications, activity logging |
| AI | DeepSeek-V4.1-Flash-1017 and Qwen3-Embedding-0.6B on DeepInfra, via `LlmClient` (Laravel `Http`) | Triage and reply agent with tool calling; text embeddings for semantic KB search |
| Testing | Pest (on PHPUnit), `Http::fake`, `Queue::fake`, `Notification::fake` | Feature and unit tests |
| Tooling | Composer, pnpm, Vite, Laravel Pint, ESLint, Prettier, GitHub Actions | Build, format, CI |

### 8.2 Layer responsibilities

| Layer | Example class | Does | Does not |
| --- | --- | --- | --- |
| Route + Middleware | `routes/web.php`, `auth`, `role:agent` | Authenticate, route | Business logic |
| Controller | `Agent\TicketController` | Authorise (`$this->authorize`), call service, return `Inertia::render` / redirect | Queries, validation rules |
| FormRequest | `StoreTicketRequest` | Validation rules, `authorize()` | Persistence |
| Service | `TicketService` | Business rules, transactions, fire events | Direct SQL |
| Repository | `EloquentTicketRepository` (implements `TicketRepositoryInterface`) | Queries, filters, pagination, eager loading | Business rules |
| Model | `Ticket` | Relationships, casts, scopes | Workflow logic |
| Observer / Event | `TicketObserver`, `TicketCreated` | Activity logging, dispatch jobs and notifications | Synchronous AI calls |
| Job | `TriageTicketJob` | Call AI services off the request | UI |

### 8.3 Request flow

The diagram below traces "customer creates a ticket"; the agent "Draft with AI" flow uses the same path, with `GenerateReplyDraftJob` in place of the triage job.

&#91;embedded content: ticket creation request flow · 7 synchronous layers, 4 queued steps\]

The customer gets a response as soon as the ticket is saved (the loop back to the browser); triage arrives seconds later from the queue and is stored as a pending suggestion for the agent.

## 9. Data Model

The schema has 10 application tables plus Laravel's standard `notifications`, `jobs`, `failed_jobs`, `sessions` and `cache` tables; every foreign key is indexed and cascades are set as noted.

### 9.1 Tables and key columns

| Table | Key columns | Notes |
| --- | --- | --- |
| `users` | id, name, email (unique), password, role (enum: customer, agent, admin), is\_active, email\_verified\_at, timestamps | Role cast to `App\Enums\Role` |
| `categories` | id, name, slug (unique), description | Seeded: Billing, Technical, Account, Feature request, Other |
| `tickets` | id, reference (unique), customer\_id → users, assigned\_to → users (nullable), category\_id → categories (nullable), subject, description, status (enum), priority (enum), ai\_summary (nullable), first\_response\_at (nullable), resolved\_at, closed\_at, timestamps, soft deletes | Indexes on status, priority, assigned\_to, created\_at |
| `ticket_comments` | id, ticket\_id → tickets (cascade), user\_id → users, body, is\_internal (bool), is\_ai\_assisted (bool), timestamps | `is_internal = true` hidden from customers |
| `attachments` | id, ticket\_id → tickets (cascade), comment\_id → ticket\_comments (nullable), uploaded\_by → users, path, original\_name, mime\_type, size\_bytes, timestamps | Private disk |
| `kb_articles` | id, author\_id → users, category\_id → categories, title, slug (unique), body, tags (json), status (draft, published, archived), published\_at, embedding (vector(1024), nullable), embedded\_at (nullable), timestamps | Full-text (GIN) index on title + body; HNSW index on embedding |
| `ai_suggestions` | id, ticket\_id → tickets, requested\_by → users (nullable), type (triage, reply), payload (json), status (pending, accepted, edited, rejected, failed), reviewed\_by → users (nullable), reviewed\_at, reject\_reason, timestamps | Source for AI acceptance rate |
| `ai_suggestion_sources` | id, ai\_suggestion\_id → ai\_suggestions, kb\_article\_id → kb\_articles | Pivot: KB articles used by a draft |
| `ai_usage_logs` | id, user\_id (nullable), ticket\_id (nullable), ai\_suggestion\_id (nullable), operation, model, prompt (text), response (text), prompt\_tokens, completion\_tokens, total\_tokens, latency\_ms, status (success, error), error\_message, created\_at | Append-only |
| `activity_logs` | id, ticket\_id → tickets, user\_id → users (nullable for system), action, old\_values (json), new\_values (json), created\_at | Written by `TicketObserver` and services |
| `notifications` | Laravel default (uuid id, type, notifiable morph, data json, read\_at) | In-app notifications |

### 9.2 Eloquent relationships

| Model | Relationship | Method |
| --- | --- | --- |
| User | hasMany Ticket (as customer) | `tickets()` |
| User | hasMany Ticket (as assignee) | `assignedTickets()` |
| User | hasMany TicketComment, KbArticle | `comments()`, `articles()` |
| Ticket | belongsTo User (customer), User (assignee), Category | `customer()`, `assignee()`, `category()` |
| Ticket | hasMany TicketComment, Attachment, AiSuggestion, ActivityLog | `comments()`, `attachments()`, `aiSuggestions()`, `activities()` |
| Ticket | hasMany TicketComment (public only, scoped) | `publicComments()` |
| Ticket | hasOne latest AiSuggestion of type triage | `latestTriage()` via `latestOfMany()` |
| TicketComment | belongsTo Ticket, User; hasMany Attachment | `ticket()`, `author()`, `attachments()` |
| KbArticle | belongsTo User, Category; belongsToMany AiSuggestion | `author()`, `category()`, `suggestions()` |
| AiSuggestion | belongsTo Ticket, User (reviewer); belongsToMany KbArticle; hasMany AiUsageLog | `ticket()`, `reviewer()`, `sources()`, `usageLogs()` |
| Category | hasMany Ticket, KbArticle | `tickets()`, `articles()` |

### 9.3 Enums and scopes

- `TicketStatus`: open, in\_progress, waiting\_on\_customer, resolved, closed.
- `TicketPriority`: low, medium, high, urgent.
- Local scopes on `Ticket`: `open()`, `assignedTo($user)`, `forCustomer($user)`, `search($term)`; repositories compose these for filters.

## 10. UI/UX Page List

The app has 20 page groups (Inertia pages) under `resources/js/pages`, grouped by role, all sharing one sidebar layout whose menu items depend on the user's role.

| # | Page | Route | Roles | Key components | Req. |
| --- | --- | --- | --- | --- | --- |
| 1 | Login / Register / Forgot / Reset / Verify | `/login`, `/register`, … | Guest | Auth forms | FR-01 |
| 2 | Profile and settings | `/settings/*` | All | Profile, password, appearance | FR-01 |
| 3 | Customer dashboard | `/dashboard` | Customer | Open-ticket cards, recent activity | FR-13 |
| 4 | My tickets | `/tickets` | Customer | DataTable, status badges, pagination | FR-13 |
| 5 | New ticket | `/tickets/create` | Customer | Form, category Select, file dropzone | FR-10–11 |
| 6 | Ticket detail (customer) | `/tickets/{ticket}` | Customer | Conversation thread, reply box, close/reopen | FR-13–14 |
| 7 | Help centre | `/help`, `/help/{slug}` | Guest, Customer | Search input, article cards, article view | FR-51 |
| 8 | Agent dashboard | `/agent` | Agent | My queue counts, unassigned list | FR-20 |
| 9 | Ticket queue | `/agent/tickets` | Agent, Admin | Filter bar, search, DataTable, bulk actions | FR-20, FR-24 |
| 10 | Ticket workspace | `/agent/tickets/{ticket}` | Agent, Admin | Thread, internal notes tab, AI triage card, AI draft panel, assignee/status/priority selects, activity timeline | FR-21–23, FR-31, FR-40–43 |
| 11 | KB article list | `/kb` | Agent, Admin | DataTable, status filter | FR-50 |
| 12 | KB article editor | `/kb/create`, `/kb/{article}/edit` | Agent, Admin | Markdown editor, preview, tags | FR-50 |
| 13 | Admin analytics | `/admin/analytics` | Admin | Date-range picker, stat cards, bar/line/pie charts | FR-70–73 |
| 14 | User management | `/admin/users` | Admin | DataTable, role Select, deactivate dialog | FR-04 |
| 15 | Categories | `/admin/categories` | Admin | Inline CRUD table | FR-10 |
| 16 | AI usage log | `/admin/ai-logs` | Admin | Table with tokens, latency, status; detail drawer | FR-45 |
| 17 | Activity log | `/admin/activity` | Admin | Filterable timeline | FR-62 |
| 18 | Notifications | `/notifications` + bell dropdown | All | Notification list, mark-as-read | FR-60–61 |
| 19 | Error pages | 403, 404, 500 | All | Friendly message + back link | NFR-10 |
| 20 | Empty / loading states | (within pages) | All | Skeletons, empty illustrations, AI spinner | NFR-10 |

**UX principles**: one primary action per page; AI content always labelled and visually distinct; destructive actions use confirmation dialogs; forms show inline validation errors from FormRequests; light and dark mode from shadcn/ui theme tokens.

## 11. Roles and Permissions Matrix

Permissions are enforced server-side by Policies (`TicketPolicy`, `TicketCommentPolicy`, `KbArticlePolicy`, `UserPolicy`, `AiSuggestionPolicy`) and mirrored in the UI only to hide unavailable buttons.

Key: ✓ = allowed · Own = only own records · — = denied

| Action | Customer | Agent | Admin |
| --- | --- | --- | --- |
| Register / log in / edit own profile | ✓ | ✓ | ✓ |
| Create ticket | ✓ | ✓ (on behalf of customer) | ✓ |
| View ticket | Own | ✓ | ✓ |
| Reply publicly on ticket | Own | ✓ | ✓ |
| Close / reopen ticket | Own | ✓ | ✓ |
| View internal notes | — | ✓ | ✓ |
| Add internal note | — | ✓ | ✓ |
| Assign / reassign ticket | — | ✓ | ✓ |
| Change status / priority / category | — | ✓ | ✓ |
| Delete ticket (soft) | — | — | ✓ |
| View AI triage suggestion | — | ✓ | ✓ |
| Accept / edit AI triage | — | ✓ | ✓ |
| Generate AI reply draft | — | ✓ | ✓ |
| Approve and send AI draft | — | ✓ | ✓ |
| Browse published KB articles | ✓ | ✓ | ✓ |
| Create / edit KB articles | — | ✓ | ✓ |
| Publish / archive / delete KB articles | — | — | ✓ |
| Manage categories | — | — | ✓ |
| Manage users and roles | — | — | ✓ |
| View analytics dashboard | — | — | ✓ |
| View AI usage log | — | — | ✓ |
| View activity log | — | Ticket-level only | ✓ |
| Receive notifications | Own tickets | Assigned tickets | All admin events |

## 12. Development Foundation / Starter Code

We will bootstrap SupportIQ from the open-source starter [ferjal0/react-inertia-laravel](https://github.com/ferjal0/react-inertia-laravel) (Laravel 12, Inertia v2, React 19, TypeScript, Tailwind CSS 4, shadcn/ui, SQLite), so week 1 is spent on our domain, not on wiring the stack. This section is internal only and is not repeated in the proposal.

### 12.1 What the starter gives us vs what we build

| Area | Provided by the starter | We build |
| --- | --- | --- |
| Authentication | Login, register, password reset, email verification pages and backend | Role enum on `users`, `role` middleware, Policies, admin user management |
| Layout | Authenticated dashboard layout, sidebar, header | Role-based menu items, notification bell |
| UI components | shadcn/ui components, Lucide icons, Tailwind 4 theme, light/dark mode | Ticket table, filter bar, ticket workspace, AI triage card, AI draft panel, KB editor, chart cards |
| Settings | Profile, password and appearance settings pages | Nothing beyond small text changes |
| Data layer | Default users table and an initial seeded user, SQLite config | Switch from SQLite to PostgreSQL + pgvector; all migrations, models, factories and seeders in section 9 |
| Architecture | Standard Laravel MVC | Repository interfaces + Eloquent implementations, Service layer, FormRequests, Observers, Events, Listeners |
| Async / AI | None | Queue setup, `LlmClient`, triage service, reply agent and tools, AI jobs, usage logging |
| Analytics | None | Query Builder aggregation repository, admin dashboard and charts |
| Tooling | Pint (PSR-12), ESLint, Prettier, Vite build | Pest test suite, GitHub Actions CI |

### 12.2 Setup steps

The starter's README lists PHP 8.4, Composer, Node.js LTS, SQLite and Laravel Herd as prerequisites ([README](https://github.com/ferjal0/react-inertia-laravel)). We add PostgreSQL 16+ with the pgvector extension to that list. Every member should be able to run these steps on a clean machine by the end of week 1.

1. Clone the starter into our team repo and reset history: `git clone https://github.com/ferjal0/react-inertia-laravel supportiq && cd supportiq`, then point `origin` at our GitHub organisation repo.
2. Install PHP dependencies: `composer install` (the `pdo_pgsql` PHP extension must be enabled).
3. Install JavaScript dependencies: `pnpm install`
4. Start PostgreSQL with pgvector, for example `docker run -d --name supportiq-db -e POSTGRES_PASSWORD=secret -p 5432:5432 pgvector/pgvector:pg16`, and create a `supportiq` database.
5. Create environment file: `cp .env.example .env` and `php artisan key:generate`; set `DB_CONNECTION=pgsql` with `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`; add `LLM_BASE_URL`, `LLM_API_KEY`, `LLM_MODEL`, `EMBEDDING_MODEL`, `EMBEDDING_DIMENSIONS`, `AI_ENABLED`, and set `QUEUE_CONNECTION=database`.
6. Run migrations: `php artisan migrate --seed` (the first migration runs `CREATE EXTENSION IF NOT EXISTS vector`).
7. Start the dev servers: `pnpm run dev` (with Herd serving the site), or `php artisan serve` plus `pnpm run dev` without Herd.
8. Start a queue worker in a second terminal: `php artisan queue:work --queue=ai,default`.
9. Run checks before every push: `php artisan test`, `./vendor/bin/pint`, `pnpm run lint`.

AI values for step 5 (each member uses their own DeepInfra token; never commit it):

```
LLM_BASE_URL=https://api.deepinfra.com/v1/openai
LLM_API_KEY=your-deepinfra-token
LLM_MODEL=deepseek-ai/DeepSeek-V4.1-Flash-1017
EMBEDDING_MODEL=Qwen/Qwen3-Embedding-0.6B
EMBEDDING_DIMENSIONS=1024
AI_ENABLED=true
```

### 12.3 Adding Repository and Service layers

We keep the starter's structure and add these folders; interfaces are bound to implementations in `app/Providers/RepositoryServiceProvider.php`.

```
app/
├── Enums/                 Role, TicketStatus, TicketPriority
├── Http/
│   ├── Controllers/       Customer/, Agent/, Admin/ (thin controllers)
│   ├── Requests/          StoreTicketRequest, UpdateTicketRequest, StoreCommentRequest, ...
│   └── Middleware/        EnsureUserHasRole
├── Models/                User, Ticket, TicketComment, Attachment, KbArticle, AiSuggestion, ...
├── Policies/              TicketPolicy, KbArticlePolicy, UserPolicy, AiSuggestionPolicy
├── Repositories/
│   ├── Contracts/         TicketRepositoryInterface, KbArticleRepositoryInterface, ...
│   └── Eloquent/          EloquentTicketRepository, EloquentKbArticleRepository (hybrid search), AnalyticsRepository
├── Services/
│   ├── TicketService.php, CommentService.php, KnowledgeBaseService.php, AnalyticsService.php
│   └── Ai/
│       ├── LlmClient.php, LlmClientInterface.php, PromptBuilder.php
│       ├── TriageService.php, ReplyAgent.php, EmbeddingService.php
│       └── Tools/         SearchKnowledgeBaseTool, GetTicketHistoryTool, SuggestReplyTool
├── Events/ + Listeners/   TicketCreated, CommentPosted, TicketAssigned, KbArticlePublished
├── Observers/             TicketObserver (activity log)
├── Jobs/                  TriageTicketJob, GenerateReplyDraftJob, EmbedKbArticleJob
└── Notifications/         NewReplyNotification, TicketAssignedNotification, ...
```

Rule of thumb: if a controller needs data, it asks a service; if a service needs data, it asks a repository; only repositories touch Eloquent query methods.

### 12.4 License and attribution

- [ ] Check the starter's LICENSE file before the first commit; its README page does not state the license in the summary we reviewed. If no license is present, ask the author or choose another base, because unlicensed code is not free to reuse.
- [ ] Keep the starter's LICENSE file (renamed to `LICENSE-starter` if we add our own) and its copyright notice in our repo.
- [ ] Add an "Acknowledgements" line in our README crediting ferjal0/react-inertia-laravel with a link.
- [ ] Confirm with the instructor that using an open-source base for scaffolding is acceptable under course rules.

## 13. Testing Plan

All Must-have requirements get at least one automated Pest test, and no test ever calls the real LLM: AI responses are faked with `Http::fake()`.

### 13.1 Test levels

| Level | Tool | Scope | Owner |
| --- | --- | --- | --- |
| Unit (core) | Pest | TicketService, CommentService, AnalyticsService, enums | Arham |
| Unit (AI) | Pest + `Http::fake` | TriageService, ReplyAgent loop, tools, embedding service, prompt builder, JSON validation | Amrita |
| Feature | Pest (Laravel HTTP tests) | Routes, FormRequests, Policies, Inertia responses (`assertInertia`), notifications, jobs | Arham |
| Repository | Pest + `RefreshDatabase` (PostgreSQL + pgvector test database) | Filters, search, pagination, analytics aggregates against known fixtures | Arham |
| Front end | TypeScript (`tsc --noEmit`), ESLint; manual UI checklist | Type safety, page rendering, responsive layout | Sufyan |
| Acceptance | Manual demo script | End-to-end user stories US-01 to US-13 | All |

### 13.2 Key test cases

| ID | Test | Technique | Req. |
| --- | --- | --- | --- |
| T-01 | Customer cannot view another customer's ticket (403) | `actingAs`, Policy | FR-03, FR-13 |
| T-02 | Customer never sees internal notes in Inertia props | `assertInertia` prop check | FR-23 |
| T-03 | Invalid ticket input returns validation errors | FormRequest test | FR-11 |
| T-04 | Creating a ticket dispatches `TriageTicketJob` | `Queue::fake()`, `Queue::assertPushed` | FR-30 |
| T-05 | Triage job stores valid suggestion from faked LLM JSON | `Http::fake([...'*' => Http::response([...])])` | FR-30 |
| T-06 | Triage job rejects invalid category/priority | `Http::fake` with bad JSON | FR-30, §6.4 |
| T-07 | LLM timeout or 500 marks triage failed, ticket still created | `Http::fake` returning 500 / `ConnectionException` | FR-32, NFR-11 |
| T-08 | Reply agent calls `search_knowledge_base` then `suggest_reply` | `Http::fakeSequence()` with tool-call responses | FR-41 |
| T-09 | Agent loop stops after 5 iterations | `Http::fakeSequence()` returning endless tool calls | §6.4 |
| T-10 | Draft is not posted until agent approves | Assert no public comment before approve action | FR-43, FR-44 |
| T-11 | Every LLM call writes one `ai_usage_logs` row with tokens and latency | `Http::fake`, `assertDatabaseHas` | FR-45 |
| T-12 | Status change notifies customer | `Notification::fake()` | FR-60 |
| T-13 | Status change writes activity log | `assertDatabaseHas('activity_logs')` | FR-62 |
| T-14 | Average first-response time matches hand-computed fixture | Factory data with fixed timestamps (`travelTo`) | FR-71 |
| T-15 | AI acceptance rate matches fixture counts | Factory data | FR-72 |
| T-16 | Non-admin cannot open analytics or AI logs (403) | Policy / middleware test | FR-70, FR-45 |
| T-17 | Hybrid KB search ranks a semantically related article first even with no shared keywords | Fixed fake embeddings via Http::fake, PostgreSQL test database | FR-52 |
| T-18 | KB search falls back to keyword results when the embeddings call fails | Http::fake returning 500 | FR-52, NFR-11 |
| T-19 | Publishing an article dispatches EmbedKbArticleJob, and the job stores a vector | Queue::fake, then run the job with Http::fake | FR-53 |

### 13.3 Practices

- `Http::preventStrayRequests()` in the base `TestCase`, so any unfaked HTTP call fails the test.
- Factories for every model; a `DemoSeeder` with 3 users per role, 60 tickets, 15 KB articles and AI suggestions in mixed states.
- GitHub Actions runs `composer install`, `pnpm install`, `php artisan test --coverage --min=70`, Pint and ESLint on every pull request, with a pgvector-enabled PostgreSQL service container as the test database.
- Bugs found in manual testing become a failing test before they are fixed.

## 14. Milestones and Timeline

The build runs 8 weeks in four 2-week sprints; each sprint ends with a working demo on the `main` branch, and Week 1 dates are set once the instructor confirms the submission calendar.

| Sprint | Weeks | Milestone (exit criteria) | Arham Mustafa (backend / DB / testing / DevOps) | Mohammad Sufyan (frontend / UI) | Amrita Kumari (AI services) |
| --- | --- | --- | --- | --- | --- |
| S1: Foundation | 1–2 | M1: Starter running for all; roles, schema and ticket CRUD working | Role enum, middleware, Policies; all migrations, models, factories, seeders; `TicketService`, `CommentService`; repository interfaces; PostgreSQL + pgvector setup; CI pipeline and Pest setup | Role-based sidebar; New ticket, My tickets, Ticket detail pages | DeepInfra account and API access; `LlmClientInterface` + `LlmClient` with `Http::fake` tests; first prompt templates |
| S2: Agent desk + KB | 3–4 | M2: Agents can filter, assign, comment, add notes; KB CRUD live | Assignment, status/priority logic; Ticket and KB repositories (filters, search, eager loading); KB service; events, observer, activity log; policy feature tests | Ticket queue with filters and pagination; Ticket workspace; KB list and editor | `AiTool` interface; KB search tool on top of the KB repository; `ai_suggestions` and `ai_usage_logs` design with Arham |
| S3: AI features | 5–6 | M3: AI triage and reply drafts working end to end with approval | Queue config and failed-job handling; notifications (mail + database) | AI triage card, AI draft panel (edit / approve / discard), loading and error states | `TriageService`, `ReplyAgent`, tools, AI jobs, embeddings and hybrid KB search, usage logging, safeguards; tests T-04 to T-11 |
| S4: Analytics + polish | 7–8 | M4: Analytics, notifications and full test pass; demo ready | `AnalyticsRepository` (Query Builder aggregates), tests T-14 to T-16, PostgreSQL deployment, demo data, coverage check | Admin analytics charts, notifications bell, user management, responsive and accessibility pass | Rate limiting, AI acceptance metrics, prompt tuning, AI bug fixes |

**Shared every sprint**: sprint planning (Monday), two short stand-ups a week, pull-request reviews by a second member, and a sprint review/demo at the end. Final week also includes the report, README and presentation, split equally.

**Definition of done**: code merged via reviewed PR, tests passing in CI, Pint and ESLint clean, feature checked against its requirement ID.

## 15. Risks, Assumptions and Out of Scope

The biggest risks are LLM cost and reliability and the AI sprint overrunning; both are contained by faking AI in tests and keeping the app fully usable with AI switched off.

### 15.1 Risks

| ID | Risk | Likelihood | Impact | Mitigation | Owner |
| --- | --- | --- | --- | --- | --- |
| R1 | LLM API cost or free-tier limits run out | Medium | High | Low-cost Flash model on DeepInfra, token caps per call, `Http::fake` in tests, `AI_ENABLED` switch | Amrita |
| R2 | LLM returns malformed JSON or wrong tool calls | High | Medium | Strict validation, one retry, then `failed` status; loop cap of 5 | Amrita |
| R3 | AI sprint (S3) overruns | Medium | High | Build triage first (simpler), reply agent second; reply agent can ship with KB search tool only | Amrita |
| R4 | Prompt injection through ticket text | Medium | Medium | Data wrapping, tool allow-list, human approval, no auto-send | Amrita |
| R5 | Inertia/React learning curve slows UI work | Medium | Medium | Reuse starter components; pair programming in S1 | Sufyan |
| R6 | Starter license unclear or restrictive | Low | High | Check LICENSE in week 1; fall back to Laravel's official React starter kit | Arham |
| R7 | pgvector missing or misconfigured on a member's machine or in CI | Medium | Low | One shared Docker image (pgvector/pgvector) for everyone and for CI; setup check in week 1 | Arham |
| R8 | Uneven workload or member unavailable | Low | High | Shared board, PR reviews across areas, documented setup so anyone can pick up a task | All |
| R9 | API key leaked to GitHub | Low | High | `.env` git-ignored, secret scanning on, rotate key if exposed | Arham |
| R10 | Embedding provider unavailable, or the embedding model or its dimension changes | Low | Medium | Keyword-only fallback for KB search; model and dimension in config; an artisan command re-embeds all articles | Amrita |

### 15.2 Assumptions

- The team uses a DeepInfra account with credit; DeepSeek-V4.1-Flash-1017 supports function calling and JSON output, and Qwen3-Embedding-0.6B on the same account serves semantic KB search.
- The course accepts a third-party hosted LLM and does not require a self-hosted model.
- Demo runs locally or on a single small server; no high-availability requirements.
- English-only UI and AI prompts for this release.
- Email is demonstrated with Laravel's `log` mailer or Mailpit, not a production mail provider.

### 15.3 Out of scope (this release)

- Autonomous AI responses without human approval.
- SLA timers, escalation rules and business-hours calendars (FR-80).
- Inbound email, live chat, WhatsApp or social channels (FR-81).
- Multi-tenant organisations, billing and subscriptions.
- Native mobile apps and offline mode.
- Fine-tuning or hosting our own model; any Python code.
