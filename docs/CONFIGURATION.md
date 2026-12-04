# Configuration and commands

Every setting is an environment variable in `.env`; [.env.example](../.env.example) documents each one inline.

All settings come from `.env` (fully commented in
[`.env.example`](../.env.example)). Changes take effect after
`docker compose up -d`.

## Application

| Variable | Default | Meaning |
|---|---|---|
| `APP_NAME` | `vigilo` | Name in the browser title and mails. |
| `APP_ENV` | `local` | `production` once served over HTTPS. |
| `APP_KEY` | *(empty)* | Encryption key. Empty = generated on first start and kept in the `storage` volume (`storage/app/.app-key`). **Back it up**: without it, stored tokens and webhook secrets cannot be decrypted. |
| `APP_DEBUG` | `false` | Never `true` on a live install. |
| `APP_URL` | `http://localhost:8090` | Public address; links in mails/webhooks use it. An `https://` URL makes vigilo generate https links. |
| `APP_LOCALE` / `APP_FALLBACK_LOCALE` | `en` | Default language (`en`, `de`) for guests and new users. |
| `LOG_CHANNEL`, `LOG_STACK`, `LOG_LEVEL` | `stack`, `single`, `warning` | Laravel logging; the log lives in `storage/logs/laravel.log`. |
| `TRUSTED_PROXIES` | private ranges | Proxies whose `X-Forwarded-*` headers are trusted. |

## First operator

| Variable | Default | Meaning |
|---|---|---|
| `ADMIN_NAME` | `Admin` | Name of the first operator. |
| `ADMIN_EMAIL` | `admin@example.com` | Email of the first operator (created only when no operator exists). |
| `ADMIN_PASSWORD` | *(empty)* | Empty = generated and printed once. Otherwise ≥ 12 characters, not a well-known/default password, not containing the email — or the app refuses to start. |

## Docker and web server

| Variable | Default | Meaning |
|---|---|---|
| `VIGILO_HTTP_PORT` / `VIGILO_HTTPS_PORT` | `8090` / `8453` | Host ports mapped to Caddy. |
| `VIGILO_SITE_ADDRESS` | `:80` | Caddy site address. A domain (e.g. `vigilo.agency.example`) enables automatic Let's Encrypt; map ports 80/443 for that. |
| `VIGILO_TRUSTED_PROXIES` | `private_ranges` | Addresses (space-separated CIDRs, or `private_ranges`) whose `X-Forwarded-*` headers Caddy keeps. Needed so vigilo sees https behind another reverse proxy. |
| `VIGILO_IMAGE_TAG` | `local` | Tag of the locally built images. |
| `PHP_FPM_MAX_CHILDREN` | `4` | PHP-FPM workers (each ~30–40 MB while busy). |

## Database, sessions, cache, queue

| Variable | Default | Meaning |
|---|---|---|
| `DB_CONNECTION` | `pgsql` | PostgreSQL is the only supported database. |
| `DB_HOST` / `DB_PORT` | `127.0.0.1` / `5432` | Compose overrides the host to `postgres`. |
| `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` | `vigilo` / `vigilo` / `vigilo-local-db` | Postgres is only reachable inside the compose network; change the password before the first start if you like. |
| `SESSION_DRIVER` / `SESSION_LIFETIME` | `database` / `480` | Sessions (minutes). |
| `SESSION_SECURE_COOKIE` | `false` | `true` once served over HTTPS. |
| `CACHE_STORE` | `database` | No Redis needed. |
| `QUEUE_CONNECTION` | `database` | The `queue` container works the queue. |

## Mail

| Variable | Default | Meaning |
|---|---|---|
| `MAIL_MAILER` | `log` | `log` writes mails to `storage/logs/mail.log`; use `smtp` for real delivery. |
| `MAIL_LOG_CHANNEL` | `mail` | Log channel for `MAIL_MAILER=log`. |
| `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_SCHEME` | — | SMTP settings. |
| `MAIL_FROM_ADDRESS` / `MAIL_FROM_NAME` | `vigilo@example.com` / `vigilo` | Sender. |

## vigilo

| Variable | Default | Meaning |
|---|---|---|
| `VIGILO_MOCK_MODE` | `true` | Simulate every integration (ad platforms, lead source, landing pages). Turn off to go live. |
| `VIGILO_DEMO_DATA` | `true` | Load demo clients on first start (mock mode only, once). |
| `VIGILO_TIMEZONE` | `Europe/Berlin` | Timezone of the schedule and default for new clients. |
| `VIGILO_DAILY_RUN_AT` | `06:00` | Daily run (fetch → checks → digest), in `VIGILO_TIMEZONE`. |
| `VIGILO_NOTIFY_CRITICAL_IMMEDIATELY` | `true` | Mail new critical findings found outside the daily run right away. |
| `VIGILO_DIGEST_WHEN_EMPTY` | `true` | Send an "all clear" digest when nothing is open. |
| `VIGILO_FETCH_METRICS_DAYS` | `40` | Days of metrics fetched per run. |
| `VIGILO_HTTP_TIMEOUT` / `VIGILO_HTTP_RETRIES` | `30` / `3` | Outbound HTTP timeout (s) and retries for Google, Meta and lodgely. |
| `VIGILO_RETENTION_FETCH_LOGS_DAYS` | `90` | Fetch logs older than this are deleted daily. |
| `VIGILO_RETENTION_METRICS_DAYS` | `400` | Daily ad metrics. |
| `VIGILO_RETENTION_LEADS_DAYS` | `400` | Lead metadata. |
| `VIGILO_RETENTION_RESOLVED_FINDINGS_DAYS` | `365` | Resolved findings. |
| `VIGILO_AGENT_API_ENABLED` | `true` | The MCP endpoint and REST API for AI agents. Off = both answer 404. Nothing can connect without a token either way. |
| `VIGILO_AGENT_LANGUAGE` | `APP_LOCALE` | Language agents are asked to write in. |
| `VIGILO_AGENT_MAX_SNOOZE_DAYS` | `7` | Longest snooze an agent may set. |
| `VIGILO_AGENT_SNOOZE_CRITICAL` | `false` | Let agents snooze critical findings (they can always acknowledge them). |
| `VIGILO_AGENT_RATE_LIMIT` | `120` | Agent requests per minute and token. |
| `VIGILO_AGENT_DIGEST_DELAY_MINUTES` | `0` | Wait this long after the scheduled run before sending the digest, so an agent can write its briefings first. |

## Google Ads

| Variable | Meaning |
|---|---|
| `VIGILO_GOOGLE_ADS_DEVELOPER_TOKEN` | Developer token from your manager account's API Center. |
| `VIGILO_GOOGLE_ADS_CLIENT_ID` / `VIGILO_GOOGLE_ADS_CLIENT_SECRET` | OAuth client from Google Cloud. |
| `VIGILO_GOOGLE_ADS_REFRESH_TOKEN` | Agency-wide refresh token (a connection can override it). |
| `VIGILO_GOOGLE_ADS_LOGIN_CUSTOMER_ID` | Manager (MCC) id sent as `login-customer-id` (a connection can override it). |
| `VIGILO_GOOGLE_ADS_API_VERSION` | Pinned API version, default `v26`. |

These are the same values as lodgely's `LODGELY_GOOGLE_ADS_*` — copy them over.

## Meta Ads

| Variable | Meaning |
|---|---|
| `VIGILO_META_ADS_ACCESS_TOKEN` | Agency-wide system-user token with `ads_read` (a connection can override it). Same value as lodgely's `LODGELY_META_ADS_ACCESS_TOKEN`. |
| `VIGILO_META_APP_SECRET` | Optional app secret; every call then carries an `appsecret_proof`. |
| `VIGILO_META_ADS_API_VERSION` | Pinned Graph/Marketing API version, default `v26.0`. |
| `VIGILO_META_CONVERSION_ACTION_TYPES` | Which action counts as a conversion; the first type present wins. Default `lead,onsite_conversion.lead_grouped,offsite_conversion.fb_pixel_lead`. A Meta connection can override it (*Connections* → edit → *Conversion action types*), e.g. for an account optimising for `offsite_conversion.custom.<id>`. |

## lodgely

| Variable | Meaning |
|---|---|
| `VIGILO_LODGELY_URL` | Base URL of your lodgely install. The integration is on once this and the token are set (see [lodgely integration](LODGELY.md)). |
| `VIGILO_LODGELY_API_TOKEN` | Read-only lodgely API token (scope `lead-metadata:read`). |

## Commands

Always run them inside the container: `docker compose exec app php artisan …`

| Command | What it does |
|---|---|
| `vigilo:run [--client=ID] [--no-fetch] [--digest] [--sync]` | Fetch + checks now (queued; `--sync` inline). Digest only with `--digest` (the scheduled run sends it itself). |
| `vigilo:digest` | Send the digest to everyone who receives it. |
| `vigilo:user:create EMAIL [--role=operator\|viewer] [--name=] [--password=]` | Create a user; prints a generated password. |
| `vigilo:user:password EMAIL [--generate]` | Set a user's password: asked for without echo, or generated and printed once (then changed at the next sign-in). |
| `vigilo:admin:ensure` | Create the first operator from `ADMIN_*` (run by the entrypoint). |
| `vigilo:demo:seed` / `vigilo:demo:remove` | Load / remove the demo clients (mock mode). |
| `vigilo:prune` | Apply the retention windows (runs daily). |
| `vigilo:health:queue` | Queue healthcheck (used by Docker). |
| `vigilo:db:wait` | Wait for the database (used by the entrypoint). |

---

← Back to the [README](../README.md)
