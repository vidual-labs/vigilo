# vigilo

**A self-hosted ads watchdog for agencies.** Once a day vigilo looks at
every client's Google Ads and Meta Ads accounts and tells you what is broken
and what is wasting money — in one findings inbox and one daily digest.

*vigilo* is Latin for "I keep watch".

![version](https://img.shields.io/badge/version-0.2.0-0f766e) ![license](https://img.shields.io/badge/license-PolyForm%20Noncommercial-blue) ![php](https://img.shields.io/badge/PHP-8.4-777bb4)

![The findings inbox: open findings across all clients, critical first](docs/screenshots/findings.png)

Sibling of [lodgely](https://github.com/vidual-labs/lodgely) (lead intake),
[OpenFlow](https://github.com/vidual-labs/openflow) (forms) and calon (booking).

## What it is — and is not

vigilo is a **watchdog**. It fetches data once a day, runs a fixed set of
checks and raises *findings*: "conversions stopped yesterday", "no lead for
48 hours although €320 was spent", "this landing page returns 404". Each
problem is one finding, not one alert per day, and it resolves itself when
the problem goes away.

It is **not** a reporting dashboard (lodgely does that), **not** a CRM, and
**not** a bid manager: vigilo is strictly **read-only** towards ad
platforms. It suggests; it never changes a campaign, budget or keyword.

It is built for agencies running Google Ads and Meta Ads for B2B lead-gen
clients, typically in the DACH region and GDPR-sensitive. One install
serves the whole agency.

## Features

- **Seven checks**, thresholds adjustable per install and per client:
  conversion drop, spend without leads, connection health, budget pacing,
  disapproved / limited ads, CPL spike, landing-page health.
  → [docs/CHECKS.md](docs/CHECKS.md)
- **Findings inbox** — filter, acknowledge, snooze, resolve, bulk actions,
  full history. A problem stays one finding, escalates when it gets worse,
  resolves itself when it clears, and is never resolved by missing data.
- **Notifications** — a daily digest per user, immediate mails for new
  critical findings, and HMAC-signed webhooks for n8n, Make or Slack.
  → [docs/WEBHOOKS.md](docs/WEBHOOKS.md)
- **AI agents (optional)** — an external LLM agent can work through the
  findings over MCP or REST: explain each one, recommend next steps, brief
  you per client and, if you allow it, acknowledge or snooze. vigilo calls
  no AI itself, and an operator's decision always wins.
  → [docs/AGENTS.md](docs/AGENTS.md)
- **lodgely integration** — reads lead *metadata* (never names, emails or
  phone numbers) to tell when leads stop arriving.
  → [docs/LODGELY.md](docs/LODGELY.md)
- English and German, light and dark mode, operator and viewer roles, and a
  **mock mode with demo data**, so a fresh install shows realistic findings
  at once.

## Screenshots

| A finding, with an AI agent's analysis | An AI briefing for one client |
|---|---|
| ![A finding with evidence, history and an AI analysis](docs/screenshots/finding.png) | ![The inbox filtered by client, with the agent's briefing on top](docs/screenshots/client-briefing.png) |

| Connecting an AI agent | Dark mode |
|---|---|
| ![Settings → AI agents & API: tokens and connect commands](docs/screenshots/agents.png) | ![The findings inbox in dark mode](docs/screenshots/findings-dark.png) |

All screenshots show the built-in demo data.

## Quick start

You need Docker with Compose v2.

```bash
git clone https://github.com/vidual-labs/vigilo && cd vigilo
cp .env.example .env && docker compose up -d
docker compose logs app | grep -A2 "first operator"   # the generated password
```

Open **http://localhost:8090** and sign in as `admin@example.com`. Mock
mode is on, so you see demo clients and findings straight away.

For a server with its own domain and HTTPS, real ad accounts, backups and
updates, follow [docs/INSTALL.md](docs/INSTALL.md).

## Documentation

| | |
|---|---|
| [Install](docs/INSTALL.md) | VPS setup, HTTPS, going live, backups, updating, production notes |
| [Configuration](docs/CONFIGURATION.md) | every `.env` variable and the artisan commands |
| [Google Ads and Meta Ads](docs/AD-PLATFORMS.md) | which credentials vigilo needs and how to get them |
| [Checks](docs/CHECKS.md) | what each check catches, its defaults, how findings behave |
| [lodgely](docs/LODGELY.md) | the lead-metadata integration ([contract](docs/LODGELY-CONTRACT.md)) |
| [Webhooks](docs/WEBHOOKS.md) | payloads and signature verification |
| [AI agents](docs/AGENTS.md) | MCP endpoint, REST API, tokens, the rules agents work under |
| [Privacy](docs/PRIVACY.md) | what is stored, what never is, GDPR notes for self-hosters |
| [Development](docs/DEVELOPMENT.md) | architecture, local setup, tests ([maintainer guide](CLAUDE.md)) |
| [Roadmap](ROADMAP.md) · [Changelog](CHANGELOG.md) · [Open items](docs/OPEN-ITEMS.md) · [Security](SECURITY.md) | |

## Ethical use

vigilo is an advertising tool. We ask, as a non-binding ethical request,
that you do **not** use vigilo for clients in:

- **Weapons and armaments**
- **Fossil-fuel energy** (extraction, refining, distribution, generation)
- **Internal-combustion / fossil-fuel passenger vehicles** — electric
  vehicles, bicycles and public transit are explicitly fine.

This is a request from the maintainers, not a legal restriction and not
part of the license terms. See the preamble in [LICENSE](LICENSE) for the
full statement.

## License

vigilo is source available under the [PolyForm Noncommercial License
1.0.0](https://polyformproject.org/licenses/noncommercial/1.0.0)
([LICENSE](LICENSE)). You may run, study, change and share it for any
noncommercial purpose, including personal use, research, and use by
charities, schools and public bodies.

**Commercial use needs a license from vidual.** That includes running
vigilo for a business, agency or client work. Get in touch at
[vidual.org](https://vidual.org).

Versions up to and including 0.2.0 were published under the GNU
AGPL-3.0-or-later and remain available under those terms. Contributions
are accepted under a short license grant to vidual labs, so they can ship
under both licenses; see [LICENSE](LICENSE).
