# vigilo Roadmap

vigilo's job: watch every client's ad accounts once a day and tell the
agency what is broken (**watchdog**) and what is wasting money (**miner**),
in one findings inbox and one daily digest. It is not a reporting
dashboard, not a CRM and not an automation engine (see CLAUDE.md →
*Product north star*). It stays **read-only towards ad platforms** until a
phase explicitly decides otherwise.

Target use: B2B lead generation for clients in the DACH region, self-hosted
and GDPR-sensitive. Sibling of lodgely (lead intake), OpenFlow (forms) and
calon (booking).

Effort: **S** ≈ days, **M** ≈ 1–2 weeks, **L** ≈ several weeks.

| Phase | Theme | Items | Status |
|---|---|---|---|
| 1 | Watchdog | VG-1 – VG-6 | shipped in 0.1.0 |
| 2 | Lead-quality miner | VG-7 – VG-12 | planned |
| 3 | Operator comfort | VG-13 – VG-17, VG-20 | VG-20 shipped (unreleased), rest planned |
| 4 | Client portal | VG-18, VG-19 | later |

Cross-repo dependency: **X-V1** (the lodgely lead-metadata API, contract in
[docs/LODGELY-CONTRACT.md](docs/LODGELY-CONTRACT.md)) unlocks real lead data
for *spend without leads*, lead-based CPL and all of Phase 2. lodgely ships
it as **LG-15** in 0.59.0. The interface has its own mirrored section at the
end of this file,
[Shared with vigilo](#shared-with-vigilo-lead-metadata-interface); the
remaining cross-repo tasks are in [docs/OPEN-ITEMS.md](docs/OPEN-ITEMS.md).

---

## Phase 1 — Watchdog (shipped in 0.1.0)

### VG-1 · Foundation and zero-step Docker install
**Status:** done · **Effort:** M
**Acceptance criteria**
- `cp .env.example .env && docker compose up -d` on a fresh clone gives a
  working install: app, caddy, postgres, queue, scheduler, all healthy.
- The entrypoint generates `APP_KEY`, waits for Postgres, migrates and seeds
  the first operator from `ADMIN_EMAIL` / `ADMIN_PASSWORD` (weak/default
  passwords refused; empty = generated and printed once, forced change).
- `docker compose exec app php artisan test` is green and cannot touch the
  live database.
- Runs on ~512 MB; EN + DE, dark/light mode, per-user language.

### VG-2 · Read-only ad platform adapters
**Status:** done · **Effort:** M
**Acceptance criteria**
- `AdPlatform` contract with mock and live adapters for Google Ads (REST +
  GAQL, pinned API version) and Meta Marketing API (system-user token,
  pinned Graph version).
- Retries with backoff, rate-limit handling, a fetch log row for every
  fetch; credentials encrypted at rest.
- Tests prove the adapters only read (no mutate, GET only).

### VG-3 · Lead source contract
**Status:** done (lodgely side shipped as LG-15 in lodgely 0.59.0) · **Effort:** M
**Acceptance criteria**
- `docs/LODGELY-CONTRACT.md` defines a read-only, PII-free change feed per
  client with cursor paging and tombstones.
- `LodgelyLeadSource` (on once URL and token are set), covered by contract
  tests on fixtures; the importer is an allow-list.

### VG-4 · Watchdog checks
**Status:** done · **Effort:** L
**Acceptance criteria**
- Conversion drop, spend without leads, connection health, budget pacing,
  disapproved/limited ads, CPL spike, landing-page health — each with unit
  tests on fixture data and thresholds per install and per client.
- Findings dedupe, escalate, auto-resolve and reopen; missing data never
  resolves a finding.

### VG-5 · Findings inbox and settings UI
**Status:** done · **Effort:** M
**Acceptance criteria**
- Inbox with filters (client, severity, status, check), acknowledge, snooze,
  resolve, history; client list and settings; connections with *Test* and
  *Fetch now*; check settings; users; profile. Viewers are read-only
  server-side.

### VG-6 · Digest, critical alerts and webhooks
**Status:** done · **Effort:** S
**Acceptance criteria**
- Daily digest per user after the scheduled run (critical first, reader's
  language), immediate mail for new critical findings outside it,
  HMAC-signed webhooks usable from n8n/Slack.

---

## Phase 2 — Lead-quality miner

All Phase 2 items are **suggestions**: vigilo raises findings with evidence;
people make the change in the ad platform. Seams already in place:
`LeadMetadata` carries status/outcome, Meta ids, `has_gclid` and the Google
ValueTrack ids (campaign, ad group, keyword criterion);
`LeadStatus::outcome()` buckets outcomes (won / lost / junk / in progress /
open); `AdPlatforms\Contracts\ProvidesSearchTerms` is declared.

### VG-7 · Live lodgely lead feed
**Status:** unblocked (lodgely 0.59.0 ships LG-15); run against a live lodgely on 2026-11-05, fixtures recorded; the rest of the end-to-end test (Docker, real ad accounts) is T-L4 · **Effort:** S · **Depends on:** lodgely LG-15
**Why:** everything in this phase needs real outcomes.
**Acceptance criteria**
- Setting `VIGILO_LODGELY_URL` and `VIGILO_LODGELY_API_TOKEN` against a
  lodgely that ships contract v1 fills lead metadata for every mapped
  client (there is no separate on/off flag); contract fixtures are
  refreshed from real (anonymised) responses and both repos' contract
  tests pass.
- Optional `GET /api/v1/clients` powers a client-key dropdown.

### VG-8 · Lead quality per Meta ad and ad set
**Status:** planned · **Effort:** M · **Depends on:** VG-7
**Why:** Meta optimises for form fills; agencies need to know which ads
produce *qualified* leads.
**Acceptance criteria**
- Per ad / ad set over a configurable window: leads, qualified share,
  junk share (duplicate, spam, incomplete), won share, cost per qualified
  lead.
- Findings for ads/ad sets whose qualified share is far below the account
  average with enough volume (thresholds like Phase 1), listing the
  evidence; suggestion text ("reduce budget / review targeting"), no
  automatic change.

### VG-9 · Lead quality per Google keyword
**Status:** planned · **Effort:** L · **Depends on:** VG-7, lodgely LG-6 (stores the ValueTrack ids per lead)
**Why:** the same question for Search: which keywords bring junk.
**Acceptance criteria**
- Leads are attributed to keywords by the ValueTrack ids lodgely sends
  (`google_ad_group_id` + `google_criterion_id`; decision Q-4 / shared V5),
  joined with the keyword data vigilo fetches. No click id is ever stored;
  vigilo already accepts and stores the ids (contract v1, optional fields).
- Per keyword: leads, qualified/junk/won share, cost per qualified lead;
  findings for outliers with enough volume.
- A finding when a Google account spends while its leads arrive in lodgely
  without ValueTrack ids (suffix missing or form drops the parameters), with
  the suffix to set in the advice.

### VG-10 · Junk-lead share spikes
**Status:** planned · **Effort:** S · **Depends on:** VG-7
**Acceptance criteria**
- Junk share (duplicate / spam / incomplete) over the last 7 days vs. the
  28 days before, per client and platform; warning/critical by factor, with
  the top contributing ads/campaigns in the evidence.

### VG-11 · Negative-keyword and expansion suggestions
**Status:** planned · **Effort:** M
**Acceptance criteria**
- Implement `ProvidesSearchTerms` for Google (`search_term_view`, read-only).
- Suggest negatives: search terms with spend above a threshold and no
  conversions (and, with VG-9, no qualified leads); suggest expansions:
  converting search terms not yet covered by a keyword.
- Suggestions are findings with an exportable list (CSV) — vigilo never
  adds keywords itself.

### VG-12 · Miner section in inbox and digest
**Status:** planned · **Effort:** S
**Acceptance criteria**
- Watchdog vs. miner findings are distinguishable (filter, digest section);
  miner findings default to a weekly cadence so the daily digest stays
  short.

---

## Phase 3 — Operator comfort

### VG-13 · "Connect with Google" OAuth button
**Status:** planned · **Effort:** S
**Acceptance criteria**
- Operators connect a Google user via OAuth consent (adwords scope) instead
  of pasting a refresh token; the token is stored encrypted on the
  connection; works with a public `APP_URL` and documents the redirect URI.

### VG-14 · Intraday light run
**Status:** planned · **Effort:** S
**Acceptance criteria**
- Optional run every N hours for connection health and spend without leads
  only, off by default; critical findings alert immediately.

### VG-15 · Two-factor authentication
**Status:** planned · **Effort:** S
**Acceptance criteria**
- TOTP 2FA for operators with recovery codes (same approach as lodgely).

### VG-16 · SMTP and webhook settings in the UI
**Status:** planned · **Effort:** S
**Acceptance criteria**
- SMTP configured on a settings page (encrypted), overriding `.env`, with a
  test-mail button; picked up by the queue worker without a restart.

### VG-17 · Backups
**Status:** planned · **Effort:** S
**Acceptance criteria**
- Scheduled `pg_dump` into the storage volume with retention, plus restore
  docs; the app key is included (encrypted with a passphrase).

### VG-20 · AI agents work through the findings · shipped (unreleased)
An external LLM agent reads findings over MCP (`POST /mcp`) or REST
(`/api/v1`), writes an analysis per finding and a briefing per client, and
may acknowledge or snooze within fixed limits. vigilo itself calls no AI.
Guide and rules: [docs/AGENTS.md](docs/AGENTS.md). Follow-ups are in
[docs/OPEN-ITEMS.md](docs/OPEN-ITEMS.md) (§3 → AI agents).

---

## Phase 4 — Client portal

### VG-18 · Client logins
**Status:** later · **Effort:** M
**Acceptance criteria**
- A `client` role scoped to one or more clients through
  `Client::scopeVisibleTo()` (the seam already used by every query); clients
  see their findings, cannot change settings.

### VG-19 · Per-client digest
**Status:** later · **Effort:** S · **Depends on:** VG-18
**Acceptance criteria**
- Optional weekly digest per client login, in plain language, without
  internal notes.

---

## Shared with vigilo: lead-metadata interface

> This section is **duplicated verbatim** in `vidual-labs/lodgely/ROADMAP.md`
> and `vidual-labs/vigilo/ROADMAP.md`. Change it in both, in the same
> release pair. It is separate from the OpenFlow ↔ lodgely section on
> purpose: OpenFlow is not part of this interface.

### Who owns what

| Concern | Owner | Never in |
|---|---|---|
| Lead intake, lead content (PII), evaluation, outreach state, attribution (LG-6), reporting charts, client reports, quality conversions sent to ad platforms (LG-7) | **lodgely** | vigilo |
| Daily ad-account checks, findings ("broken", later "wasting money"), digests and alerts, suggestions without charts | **vigilo** | lodgely |
| Ad-platform data each tool needs | each tool fetches its own (V7) | the API |
| Ad-platform credentials | each tool keeps its own copy (lodgely: *Settings → Ad platforms* or `LODGELY_*`; vigilo: `VIGILO_*`) | the API |

vigilo reads lead **metadata** from lodgely and nothing else. It never
receives or stores a name, contact detail, message, answer, raw payload,
note, AI output or click id.

**Tie-break for new features:** if it has a chart or the client sees it, it
belongs in lodgely. If it fires when a threshold is crossed and someone has
to act, it belongs in vigilo.

**Countable lead** (V6), the one definition both tools use for lead totals
and cost per lead: not a duplicate (by status, or by lodgely's duplicate
flag) and not incomplete (partials, LG-8), dated by the submission time
(`created_at` until LG-3). lodgely: `Lead::scopeCountable()`; vigilo:
`Lead::isCountable()`.

### Decisions (V1–V4 confirmed 2026-10-20, V5–V7 on 2026-11-04)

| # | Decision | Consequence |
|---|---|---|
| V1 | **Own section, mirrored in both roadmaps** (vigilo OPEN-ITEMS Q-1 b). | The OpenFlow ↔ lodgely section stays untouched. |
| V2 | **Client key = slug of lodgely's `client_name`** until LG-4 ships (Q-2 a). | Renaming a client breaks the key; vigilo raises a *connection health* finding until the key is updated there. |
| V3 | **`has_gclid` is `false` until LG-6** stores click ids per lead (Q-3 b). | vigilo's Google CPL falls back to platform conversions until then. |
| V4 | **No click ids, ever.** The feed carries `has_gclid` only (decided with vigilo 0.1.0). | Keyword-level attribution comes from V5 instead. |
| V5 | **Google keyword attribution comes from ValueTrack parameters, not `click_view`** (Q-4). An account-wide final URL suffix `vg_cid={campaignid}&vg_agid={adgroupid}&vg_tid={targetid}` (plus `utm_term={keyword}` if wanted) carries the ids through the form (OpenFlow hidden fields, OF-6) into lodgely (LG-6). The feed sends them as `attribution.google_campaign_id` / `google_ad_group_id` / `google_criterion_id`: numeric ids only (`kwd-` stripped), never keyword text or a click id. | Works for gclid, gbraid and wbraid clicks, needs no API calls and no 90-day window. Performance Max clicks carry no keyword. `click_view` stays a possible fallback only. The fields are in contract v1 (optional, additive) and `null` until LG-6. |
| V6 | **Boundary (Q-5): lodgely *reports* and *sends* quality conversions; vigilo *alerts* and *suggests*, without charts.** Both count leads the same way (see *Countable lead* above). | lodgely 0.60.0 counts only countable leads in reporting; vigilo also drops leads flagged as duplicates. |
| V7 | **vigilo keeps fetching its own ad data** (Q-6). | No spend endpoint in lodgely. Revisit only if vigilo's fetch logs show Meta throttling. |

### X-V1 · Lead-metadata contract v1
**Repo:** both (spec in vigilo `docs/LODGELY-CONTRACT.md`) · **Status:** done
`GET /api/v1/lead-metadata?client=&cursor=&updated_since=&limit=`: a change
feed per client ordered by `(updated_at, id)`, opaque cursor, `has_more`,
`deleted: true` tombstones, bearer token with scope `lead-metadata:read`.
New optional fields may be added at any time; removing or changing one is a
new contract version.

### LG-15 · Lead-metadata read API for vigilo
**Repo:** lodgely · **Status:** done in lodgely 0.59.0 · **Effort:** M · **Depends on:** X-V1
- Operators create and revoke read-only tokens under *Settings → API
  tokens*; tokens are stored as SHA-256 hashes and shown once.
- The feed is built from an explicit column allow-list
  (`LeadMetadataFeed`); `LeadMetadataApiTest` fails if a PII key or value
  appears.
- Soft-deleted leads go out once as tombstones; status changes on old leads
  reappear after the cursor because every lead write bumps `updated_at`.
- Rate limited at 60/min per token with `Retry-After`; every request is
  logged with token id, client key and row count only.
- `submitted_at` is `created_at` until LG-3; `has_gclid` is `false` and the
  UTM and `google_*` fields are `null` until LG-6 (the `google_*` fields
  were added in lodgely 0.60.0).

### Follow-ups that touch this interface

| Item | Repo | What changes for vigilo |
|---|---|---|
| LG-3 submission time | lodgely | `submitted_at` switches from `created_at` to the real submission time. No contract change. |
| LG-4 Client model | lodgely | `client` accepts the Client's stable slug; old slugs stay valid as aliases, so keys entered in vigilo keep working after a merge or rename; a lead that moves to another client goes out once as a tombstone in the old client's feed; optional `GET /api/v1/clients` for a dropdown in vigilo's `ClientEdit` (T-L3). |
| LG-6 per-lead attribution | lodgely | `has_gclid`, `utm_*` and the `google_*` ids (V5) are filled from stored attribution. No contract change. |
| LG-11 real erasure | lodgely | A hard-deleted lead must still go out once as a tombstone (e.g. an id-only tombstone row), or vigilo keeps it. |
| LG-12 data-subject erasure | lodgely | Erased leads reach vigilo as tombstones; vigilo already deletes on them. Nothing to call. |
| VG-7 live lead feed | vigilo | The integration is on once `VIGILO_LODGELY_URL` and `VIGILO_LODGELY_API_TOKEN` are set (vigilo 0.2.0, T-L6); end-to-end test with both stacks (T-L4). |
| VG-9 keyword lead quality | vigilo | Joins leads to keywords by `google_ad_group_id` + `google_criterion_id`; raises a finding when a Google account has no ValueTrack suffix while lodgely receives its leads (V5). |

### Open questions

None at the moment. Q-1 – Q-6 are decided (V1 – V7).
