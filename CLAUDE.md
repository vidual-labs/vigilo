# Working notes for Claude / future maintainers

A concise orientation. The README is a short overview; the full reference
is split into guides under `docs/` (INSTALL, CONFIGURATION, AD-PLATFORMS,
CHECKS, LODGELY, WEBHOOKS, AGENTS, PRIVACY, DEVELOPMENT). It exists to keep
contributors — human or AI — on the architectural rails, and to record the
gotchas that already cost time once.

**Starting a new session? Read [docs/OPEN-ITEMS.md](docs/OPEN-ITEMS.md)
first.** It lists the decisions already made, the open tasks (including
the cross-repo work with lodgely) and the unanswered questions.

## Product north star

vigilo watches every client's ad accounts once a day and tells the agency
**what is broken** (watchdog) and **what is wasting money** (miner, Phase 2),
in one findings inbox and one daily digest.

**Non-goals** — push back on requests that drift here:

- **Not a reporting dashboard.** lodgely does reporting. No charts of spend
  over time, no client-facing reports.
- **Not a CRM.** Leads live in lodgely. vigilo reads lead *metadata* only.
- **Not an AI product.** vigilo calls no LLM. An external agent may read
  findings and write about them through `AgentToolbox` (MCP / REST); it gets
  no tool that reaches an ad platform, and never resolves a finding.
- **Not a bid manager or automation engine.** v1 is **strictly read-only**
  towards ad platforms: it suggests, it never changes campaigns, budgets or
  keywords, and it requests read-only access only.

Personas: **operator** (agency person, sees and changes everything) and
**viewer** (sees everything, changes nothing). Client portal logins are a
later phase.

## Tech stack

PHP 8.4 · Laravel 12 · Livewire 3 + Alpine (bundled with Livewire) ·
Blade-first · Tailwind CSS 4 · PostgreSQL 16 (only supported DB; tests use
in-memory SQLite) · database queue (no Redis) · Caddy 2 · Pest · Pint ·
Larastan (level 5). No dependencies beyond Laravel's ecosystem; Google Ads
and Meta are called with Laravel's HTTP client (no vendor SDKs).

## Architecture map

| Concern | Where |
|---|---|
| Ad platform contract + DTOs | `app/Domain/AdPlatforms/Contracts`, `Data` |
| Google Ads (REST + GAQL) / Meta (Graph) adapters | `app/Domain/AdPlatforms/Google`, `Meta` |
| Mock adapters + scenarios | `app/Domain/AdPlatforms/Mock` |
| Adapter registry (mock vs live) | `AdPlatformRegistry::ADAPTERS` |
| HTTP retries / backoff / rate limits | `AdPlatforms/Http/ResilientHttp` |
| Persisting fetched data + fetch logs | `AdPlatforms/Services/AdDataSync`, `FetchLogger` |
| Lead source contract, allow-list DTO | `app/Domain/Leads/Contracts/LeadSource`, `Data/LeadMetadata` |
| lodgely client (contract v1) / mock | `Leads/Lodgely`, `Leads/Mock`, spec in `docs/LODGELY-CONTRACT.md` |
| Checks + registry | `app/Domain/Checks/Checks/*`, `CheckRegistry::CHECKS` |
| What checks read | `Checks/Snapshot/ClientSnapshot` (built by `SnapshotFactory`) |
| Thresholds (client → install → config) | `Checks/Services/ThresholdResolver`, defaults in `config/vigilo.php` |
| Landing-page probing (GET only) | `Checks/LandingPages/*` |
| Finding lifecycle (dedupe, escalate, resolve, reopen) | `Findings/Services/FindingReconciler` |
| User actions on findings | `Findings/Services/FindingActions` |
| Digest, critical mails, webhooks | `app/Domain/Notifications`, `app/Mail`, `Jobs/DeliverWebhook` |
| What an AI agent may do (the only place) | `app/Domain/Agent/AgentToolbox` |
| MCP endpoint (JSON-RPC, hand-written) / REST v1 | `Agent/Mcp/McpServer`, `Http/Controllers/Agent/*`, `routes/agent.php` |
| API tokens (hashed, scoped) | `Models/ApiToken`, `Agent/Enums/ApiTokenScope`, `Http/Middleware/AuthenticateApiToken` |
| Agent output | `Models/FindingAnalysis`, `Models/ClientBriefing`; actor on `finding_events.api_token_id` |
| Daily run orchestration | `Runs/RunManager` + `Jobs/SyncClientData`, `Jobs/RunClientChecks` |
| Schedule | `routes/console.php` |
| UI | `app/Livewire/*`, `resources/views/livewire/*` |
| Design tokens + building blocks | `resources/css/app.css` (`brand-*`, `v-*` utilities), `resources/views/components/*` |
| Translations | `lang/de.json` (UI strings, English source), `lang/{en,de}/{checks,findings,evidence,mock}.php` |
| Visibility seam | `Client::scopeVisibleTo()`, `Finding::scopeVisibleTo()` |
| Docker | `Dockerfile`, `docker-compose.yml`, `docker/` |

**Data flow of a run:** `RunManager::start()` → one batch, per client a chain
`SyncClientData` (ads via `AdDataSync`, leads via `LeadSync`, landing pages
via `LandingPageProbeService`) → `RunClientChecks` (`CheckRunner` builds a
`ClientSnapshot`, runs every check, `FindingReconciler` applies the result,
`Notifier::critical()` alerts) → batch `finally` → `RunManager::finish()` →
`SendDigests` for the scheduled run.

## How to add a check

1. **Class.** `app/Domain/Checks/Checks/FooCheck.php` extending `BaseCheck`:
   `key()` (stable, snake_case), `fields()` (threshold name → `int|float|ratio|severity|int_list`),
   `run(ClientSnapshot $snapshot, array $thresholds): CheckResult`.
   - Checks are **pure**: read only the snapshot. If you need new data, add
     it to `ClientSnapshot` + `SnapshotFactory` (and to the sync, if it has to
     be fetched).
   - Build findings with `$this->draft($snapshot, $subject, Severity, 'title', params, evidence, platform)`.
     `$subject` makes the dedupe key `<check>:<client>:<subject>` — the same
     problem must always produce the same subject.
   - Params and evidence values that are money/percent/factor/dates/translations
     use the typed helpers in `App\Support\Format` (`m()`, `p()`, `x()`,
     `n()`, `d()`, `t()`), so they render in the reader's language.
   - If you cannot evaluate a subject (stale data: `! $snapshot->isFresh(...)`),
     call `$result->keep($dedupeKeyPrefix)` so open findings are not
     auto-resolved.
2. **Register** it in `CheckRegistry::CHECKS`.
3. **Defaults** in `config/vigilo.php` under `checks.<key>` (with `enabled`).
4. **Strings** in `lang/en/checks.php` and `lang/de/checks.php` (`name`,
   `description`, `advice`, `fields.*`) and the titles in
   `lang/{en,de}/findings.php`. Plural titles use `{1} …|[2,*] …` with a
   `count`, `days` or `hours` param.
5. **Tests** in `tests/Unit/Checks/FooCheckTest.php` using
   `Tests\Support\SnapshotBuilder` (fluent or a JSON fixture in
   `tests/Fixtures/snapshots/`): at least one firing case per severity, one
   quiet case, and the stale-data case. `TranslationsTest` will fail if a
   title or label is missing in either language.
6. **Demo** (optional but nice): a mock scenario in `MockScenarios` and a
   demo client in `DemoSeeder` that triggers it.
7. **Docs:** the table in `docs/CHECKS.md`, the check list in the README,
   CHANGELOG under *Unreleased*.

## Conventions

- Domain code in `app/Domain/<Area>`; Eloquent models in `app/Models`;
  enums, never raw strings, in the domain layer.
- Adapters are fetch-and-map classes returning DTOs; persistence is the
  sync service's job.
- Every user-facing query goes through `visibleTo($user)`; every mutating
  Livewire action calls `$this->authorizeOperator()` (viewers get 403
  server-side, not just hidden buttons).
- Finding titles/evidence are stored as translation keys + typed params,
  never as rendered text.
- English source strings in `__('…')`; the German translation goes into
  `lang/de.json` in the same change. German uses the formal "Sie", like
  lodgely.
- Money columns are `decimal`; dates for "yesterday" / month-to-date are
  computed in the client's timezone (`Client::now()`, `ClientSnapshot::today()`).
- **Design system = lodgely's, with a teal accent.** Slate surfaces,
  `rounded-xl` cards with `shadow-sm`, ring-inset pills, sticky blurred top
  bar, `max-w-[1400px]`. Build pages from the `v-*` utilities (`v-card`,
  `v-btn-*`, `v-input`, `v-table`, `v-badge` + one `v-tone-*`, `v-menu`,
  `v-note-*`) and the Blade components; accent colour is `brand-*`, never a
  raw `teal-*`. A pill always needs a tone (`v-badge` alone has a
  currentColor ring).
- **Keep it plain.** No KPI/stat-card rows with big numbers and no cards
  or rows with a coloured side or top stripe (owner, 2026-11-30: reads as
  generic AI design). Counts are inline text; severity is the pill.
- **Agent rules live in `AgentToolbox`, not in the doors.** MCP and REST
  only translate. New agent abilities need: a scope, a method there, a tool
  definition in `McpServer::tools()`, a REST route, tests for the refusals,
  and a line in `docs/AGENTS.md`. Agent text is free text in the agent's
  language and is always rendered with `<x-ai-label>`.
- Small, focused commits with a clear message.

## Hard rules

1. **v1 is read-only towards ad platforms.** No mutate calls, no write
   scopes, GET-only for Meta, `googleAds:search` only for Google. Tests
   assert this; do not weaken them.
   The same holds for AI agents: no agent tool may call an ad platform, and
   `resolve` stays a people-only action (`AgentApiTest` asserts the tool list).
2. **Never store lead PII.** No column for names, emails, phone numbers,
   free-text answers, IPs or click ids. New lead fields go through the
   `LeadMetadata` allow-list and must be metadata.
3. **Landing-page checks never submit forms** — GET requests only.
4. **Every user-facing change gets a CHANGELOG entry under "Unreleased".**
5. **Keep README.md, the guides in `docs/` and CLAUDE.md in sync with the
   code** (features in the README, env vars and commands in
   `docs/CONFIGURATION.md`, architecture in `docs/DEVELOPMENT.md`), and
   **docs/OPEN-ITEMS.md in sync with reality**: remove what is done, add
   what is newly open. Keep the README short: detail goes into a guide.
   Retake a screenshot (`docs/screenshots/`, demo data, 1280 px wide at 2×)
   when the screen it shows changes.
6. **EN + DE strings for all UI text** (`TranslationsTest` enforces it).
7. **Tests for every check** (unit tests on fixture data) and for every
   adapter (HTTP fakes + fixtures).
8. **Tests never touch a real database** — see the gotcha below.

## Commands

```bash
# Docker (production-like)
cp .env.example .env && docker compose up -d
docker compose logs app | grep -A2 "first operator"     # generated password
docker compose exec app php artisan test                # tests (in-memory SQLite)
docker compose exec app php artisan vigilo:run --sync   # fetch + checks now
docker compose exec app php artisan vigilo:digest       # send digests now
docker compose exec app php artisan vigilo:demo:remove  # drop demo clients
docker compose exec app php artisan vigilo:user:password EMAIL  # set a password (hidden prompt)
docker compose up -d --build                            # after code changes

# Local
php artisan test
vendor/bin/pint                 # format (CI runs --test)
vendor/bin/phpstan analyse      # Larastan, level 5
npm run build                   # assets
```

## Gotchas (learned the hard way)

- **`php artisan test` inside a container used to wipe the live database.**
  Docker passes `.env` as real environment variables, which PHP puts into
  `$_SERVER`; Laravel reads `$_SERVER` before `$_ENV`, so phpunit's
  `<env force="true">` alone lost and `RefreshDatabase` ran against
  Postgres. `phpunit.xml` therefore sets every value as `<server>` **and**
  `<env>`, and `Tests\TestCase::createApplication()` refuses to boot against
  anything but in-memory SQLite. Keep both.
- **Alpine's ICU is English-only.** Without `icu-data-full`, German money
  and percentages silently format the English way. The Dockerfile installs
  it; keep it.
- **Larastan needs `parseModelCastsMethod: true`** (phpstan.neon) to see
  `casts()` types; otherwise every cast attribute looks like a string.
- **Tailwind 4 cannot `@apply` a custom class.** Shared building blocks
  (`v-btn`, `v-input`, …) are `@utility` definitions in `resources/css/app.css`.
- **Enum-keyed `pluck()` breaks.** `pluck('n', 'severity')` on a model with
  an enum cast returns enum keys; use `->toBase()->pluck(...)` for counts.
- **Missing data is not "fixed".** A check that cannot evaluate must
  `keep()` the dedupe prefix; otherwise a failed fetch auto-resolves real
  problems.
- **The scheduled run suppresses immediate critical mails** (the digest
  follows minutes later); manual runs and *Fetch now* mail right away.
  Webhooks always fire.
- **Queue `retry_after` (1000 s) must stay above the longest job timeout**
  (`SyncClientData`, 900 s), or a slow fetch runs twice.
- **Count leads with `Lead::isCountable()`** (or `LeadFact::$countable`),
  never by status alone: lodgely's duplicate flag also excludes a lead.
  lodgely's reporting uses the same rule (`Lead::scopeCountable()` there;
  ROADMAP → *Shared with vigilo*, V6), so numbers agree across both tools.
- **A person's decision wins over an agent's.** `Finding::statusEvent()`
  (latest status-changing event) tells who set the current status;
  `AgentToolbox::statusChangeBlocked()` refuses when it was a user. Any new
  status-changing event type must be added to
  `FindingEventType::statusChangingValues()`, or that rule goes blind.
- **The demo flag survives removal** (`AppSetting demo.seeded_at`), so
  `vigilo:demo:remove` is not undone by the next container start.
