# AI agents: letting an LLM work through the findings

vigilo finds problems; an AI agent can read them, explain each one,
recommend next steps, write a briefing per client and — if you allow it —
acknowledge or snooze. **vigilo calls no AI itself.** The agent connects from
outside, with a token, to one of two doors onto the same operations:

| Door | URL | For |
|---|---|---|
| **MCP** (Model Context Protocol) | `POST https://<your vigilo>/mcp` | Claude Code, Claude Desktop, any MCP client |
| **REST API v1** | `https://<your vigilo>/api/v1/…` | n8n, Make, scripts |

Both are implemented in `App\Domain\Agent\AgentToolbox`, so they follow the
same rules.

## The rules

1. **Read-only towards ad platforms stays true.** No tool reaches Google Ads
   or Meta. An agent reads findings and writes text about them.
2. **No lead PII.** vigilo stores none, so there is none to hand out.
3. **A person's decision wins.** An agent cannot change the status of a
   finding an operator acknowledged, snoozed, reopened or resolved.
4. **An agent never resolves.** vigilo resolves a finding itself when the
   problem is gone. An agent may acknowledge, snooze (at most
   `VIGILO_AGENT_MAX_SNOOZE_DAYS`, default 7; never a critical finding
   unless `VIGILO_AGENT_SNOOZE_CRITICAL=true`) and undo its own decision —
   always with a written reason that lands in the finding's history.
5. **Everything an agent writes is marked "AI agent"** in the UI and the
   digest, sits next to vigilo's own description (never replaces it), and an
   operator can discard it.

**What leaves your server:** finding titles, evidence (spend, conversion
counts, campaign and ad names, landing-page URLs) and client names go to
whichever AI provider runs the agent. Choose one you may share client data
with, and cover it in your processing records. To switch the doors off
entirely, set `VIGILO_AGENT_API_ENABLED=false`.

**Prompt injection:** ad names and URLs come from ad accounts and websites.
The server instructions tell the agent to treat them as data; the limits
above hold even if an agent is talked into misbehaving (the worst it can do
is write a wrong text, or acknowledge / briefly snooze a non-critical
finding an operator has not touched — every step in the history).

## 1. Create a token

*Settings → AI agents & API → Create a token.* Scopes:

| Scope | Allows |
|---|---|
| `findings:read` | clients, findings, evidence, history (always included) |
| `findings:analyze` | save an analysis per finding and a briefing per client |
| `findings:triage` | acknowledge / snooze / reopen, within the rules above |

The token (`vgl_…`) is shown once; only its SHA-256 hash is stored. Start
without `findings:triage`, read what the agent writes for a few days, then
decide.

## 2. Connect

**Claude Code**

```bash
claude mcp add --transport http vigilo https://vigilo.example.com/mcp \
  --header "Authorization: Bearer vgl_…"
```

**Any MCP client (JSON config)**

```json
{ "mcpServers": { "vigilo": {
    "type": "http",
    "url": "https://vigilo.example.com/mcp",
    "headers": { "Authorization": "Bearer vgl_…" } } } }
```

The endpoint is stateless Streamable HTTP: one JSON-RPC message per `POST`,
a JSON response, no SSE stream, no session. Clients that can only connect
with OAuth (no custom header) cannot use it yet.

## 3. Let it work

The server offers the prompt **`work_through_findings`** (optional argument
`client_id`). In Claude Code: `/mcp__vigilo__work_through_findings`. The
same text is on the settings page, to paste into any other agent.

To run it every morning, start the agent a few minutes after the daily run
(`VIGILO_DAILY_RUN_AT`, default 06:00), for example from cron:

```bash
20 6 * * *  claude -p "/mcp__vigilo__work_through_findings" \
              --allowedTools "mcp__vigilo__*" >> /var/log/vigilo-agent.log 2>&1
```

Set `VIGILO_AGENT_DIGEST_DELAY_MINUTES` (e.g. `30`) so the digest waits for
the agent: it then carries the briefings and a one-line AI summary per
finding. Briefings older than 30 hours are left out of the digest.

## Tools

| Tool | Scope | What it does |
|---|---|---|
| `list_clients` | read | active clients, active findings per severity, current briefing |
| `list_findings` | read | findings with their analysis; filters `status`, `severity`, `client_id`, `check`, `needs_analysis`; pages with `after_id` |
| `get_finding` | read | check description and advice, labelled evidence, history, the client's other active findings |
| `save_finding_analysis` | analyze | `summary`, `likely_cause`, `recommended_steps[]`, `confidence` (`low`/`medium`/`high`), `model` |
| `save_client_briefing` | analyze | `headline`, `summary`, `priorities[]` (`title`, `why`, `finding_ids[]`, `steps[]`) |
| `set_finding_status` | triage | `action` (`acknowledge`/`snooze`/`reopen`), `days`, `reason` |

A finding **needs analysis** when it has none, or when it came back or
changed severity after the analysis was written. Content is returned in
English with formatted values (like webhook payloads); the agent is asked to
write in `VIGILO_AGENT_LANGUAGE` (default: `APP_LOCALE`).

## REST API v1

`Authorization: Bearer vgl_…` on every request. Errors are
`{"message": "…"}` with 401 (token), 403 (scope), 404, 409 (rule above) or
422 (validation). 120 requests per minute and token
(`VIGILO_AGENT_RATE_LIMIT`).

| Request | Same as |
|---|---|
| `GET /api/v1/clients` | `list_clients` |
| `GET /api/v1/findings?status=&severity=&client_id=&check=&needs_analysis=1&limit=&after_id=` | `list_findings` |
| `GET /api/v1/findings/{id}` | `get_finding` |
| `PUT /api/v1/findings/{id}/analysis` | `save_finding_analysis` |
| `POST /api/v1/findings/{id}/status` | `set_finding_status` |
| `PUT /api/v1/clients/{id}/briefing` | `save_client_briefing` |

```bash
curl -H "Authorization: Bearer vgl_…" \
  "https://vigilo.example.com/api/v1/findings?needs_analysis=1"

curl -X PUT -H "Authorization: Bearer vgl_…" -H "Content-Type: application/json" \
  https://vigilo.example.com/api/v1/findings/42/analysis \
  -d '{"summary":"…","likely_cause":"…","recommended_steps":["…"],"confidence":"medium"}'
```
