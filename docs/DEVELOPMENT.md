# Development

Architecture and local setup. The maintainer guide with conventions and hard rules is [CLAUDE.md](../CLAUDE.md).

## Architecture at a glance

```text
app/
  Domain/
    AdPlatforms/   AdPlatform contract, Google (REST+GAQL), Meta (Graph), mocks,
                   ResilientHttp (retry/backoff/rate limits), AdDataSync, FetchLogger
    Leads/         LeadSource contract, LeadMetadata allow-list, lodgely client, mock, LeadSync
    Checks/        Check contract, CheckRegistry, the 7 checks, ClientSnapshot,
                   ThresholdResolver, CheckRunner, LandingPages/ (probers)
    Findings/      FindingReconciler (dedupe/escalate/resolve/reopen), FindingActions
    Notifications/ Notifier, DigestBuilder, WebhookDispatcher (HMAC)
    Agent/         AgentToolbox (what an AI agent may do), Mcp/McpServer (JSON-RPC)
    Runs/          RunManager: batch of [SyncClientData → RunClientChecks] per client, then digests
    Demo/          DemoSeeder
  Jobs/            queue jobs (sync, checks, digests, webhook delivery)
  Livewire/        UI pages
config/vigilo.php  every vigilo setting and the check defaults
docs/              guides (INSTALL, CONFIGURATION, AGENTS, …), LODGELY-CONTRACT.md, screenshots/
routes/agent.php   /mcp and /api/v1 (token auth, stateless)
docker/            entrypoint, PHP/FPM config, Caddyfile
```

See [CLAUDE.md](../CLAUDE.md) for the maintainer guide (conventions, how to add
a check).

## Local setup

```bash
composer install && npm ci && npm run build
cp .env.example .env            # point DB_* at a local Postgres 16
php artisan key:generate
php artisan migrate
php artisan vigilo:admin:ensure && php artisan vigilo:demo:seed
php artisan serve               # plus: php artisan queue:work / schedule:work

php artisan test                # Pest (in-memory SQLite)
vendor/bin/pint                 # code style
vendor/bin/phpstan analyse      # Larastan
```

CI runs Pint, Larastan, Pest and a full `docker compose` install with the
test suite inside the container.

---

← Back to the [README](../README.md)
