# Installing vigilo

From an empty server to a running install with HTTPS, plus updating, backups and production notes. Settings are listed in [CONFIGURATION.md](CONFIGURATION.md).

This sets vigilo up on a VPS with its own domain and HTTPS, either on a
server of its own or next to other apps such as lodgely. To only try it on
your own machine, see [Trying it locally](#trying-it-locally).

> **You need:** a server with at least 512 MB RAM and Docker with Compose v2
> (`docker compose version` should work), plus a DNS `A` record such as
> `vigilo.your-agency.example` pointing to the server's IP. Ports 80 and 443
> must be reachable (open them in `ufw` or your provider's firewall).

## 1. Get the code

The images are built from source, so you need a clone:

```bash
git clone https://github.com/vidual-labs/vigilo /opt/vigilo
```

```bash
cd /opt/vigilo
```

## 2. Configure `.env`

```bash
cp .env.example .env
```

Edit `.env` **before the first start**. These settings apply to every
install:

| Variable | Value |
|---|---|
| `APP_ENV` | `production` |
| `APP_URL` | `https://vigilo.your-agency.example` |
| `SESSION_SECURE_COOKIE` | `true` |
| `DB_PASSWORD` | a random value, e.g. from `openssl rand -hex 24` |
| `ADMIN_EMAIL` | your email |
| `ADMIN_PASSWORD` | empty = generated and printed once; otherwise ≥ 12 characters (vigilo refuses to start with a weak or default password). Wrap it in single quotes (`'…'`) if it contains `$` or `#` |
| `MAIL_*` | your SMTP server, otherwise digests only go to the log |

> **Passwords with `$`:** Docker Compose treats `$name` in `.env` as a
> variable and silently drops it (you will see `The "…" variable is not set`).
> Use single quotes around such values, e.g. `ADMIN_PASSWORD='Pa$s…'`.
> `ADMIN_*` is only read when no operator exists yet; changing it later has
> no effect; use `vigilo:user:password` (step 4) instead.

Then pick the case that matches your server. Only one program can listen on
ports 80/443, so vigilo either takes them itself or sits behind the reverse
proxy that already has them.

**A. vigilo is alone on the server.** vigilo's Caddy serves HTTPS and fetches
a Let's Encrypt certificate automatically:

| Variable | Value |
|---|---|
| `VIGILO_SITE_ADDRESS` | `vigilo.your-agency.example` |
| `VIGILO_HTTP_PORT` / `VIGILO_HTTPS_PORT` | `80` / `443` |

**B. The server is shared (e.g. with lodgely).** Another reverse proxy
(lodgely's Caddy, nginx, Traefik …) already owns 80/443 and handles HTTPS.
vigilo stays on plain HTTP on its own port:

| Variable | Value |
|---|---|
| `VIGILO_SITE_ADDRESS` | `:80` (the default) |
| `VIGILO_HTTP_PORT` | `8090` (the default) — or `127.0.0.1:8090` if the proxy runs directly on the host, so the port is not public (Docker bypasses `ufw`) |

Pick another `VIGILO_HTTP_PORT` if 8090 is taken. Then point the proxy's
`vigilo.your-agency.example` site at `localhost:8090`, for example in a
Caddyfile:

```caddyfile
vigilo.your-agency.example {
    reverse_proxy localhost:8090
}
```

or in nginx (inside a `server` block with your TLS settings):

```nginx
location / {
    proxy_pass http://127.0.0.1:8090;
    proxy_set_header Host $host;
    proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    proxy_set_header X-Forwarded-Proto $scheme;
}
```

If the proxy itself runs in a Docker container, `localhost` is that
container, not the host: use `host.docker.internal:8090` (add
`extra_hosts: ["host.docker.internal:host-gateway"]` to the proxy's service)
and keep `VIGILO_HTTP_PORT=8090` without `127.0.0.1`.

vigilo's Caddy keeps the proxy's `X-Forwarded-Proto: https` when the request
comes from a private address, which covers a proxy on the same host. If your
proxy reaches vigilo from a public address (another server), add that address
to `VIGILO_TRUSTED_PROXIES` and `TRUSTED_PROXIES`.

## 3. Start it

```bash
docker compose up -d --build
```

The first start builds the images, creates the database, generates an
application key, creates the first operator and loads seven demo clients on
simulated connections. This takes a few minutes. Wait until all five
services show *healthy*:

```bash
docker compose ps
```

## 4. Sign in

If you left `ADMIN_PASSWORD` empty, the generated password is printed once in
the app log:

```bash
docker compose logs app | grep -A2 "first operator"
```

Open `https://vigilo.your-agency.example` and sign in. You will be asked to
choose your own password.

Locked out, or the password from `.env` does not work? Set a new one (asked
for without echo, so `$` and other characters need no quoting):

```bash
docker compose exec app php artisan vigilo:user:password you@your-agency.example
```

## 5. Go live with real data

Add your Google/Meta credentials to `.env` (see
[Connecting Google Ads](AD-PLATFORMS.md#google-ads) and
[Connecting Meta Ads](AD-PLATFORMS.md#meta-ads)) and set
`VIGILO_MOCK_MODE=false`. Then remove the demo clients and restart so the
containers pick up the new environment:

```bash
docker compose exec app php artisan vigilo:demo:remove
```

```bash
docker compose up -d
```

## 6. Back up

Back up the database **and** the application key. Without the key, stored
tokens and webhook secrets cannot be decrypted.

```bash
docker compose exec -T postgres pg_dump -U vigilo vigilo > vigilo-$(date +%F).sql
```

```bash
docker compose cp app:/app/storage/app/.app-key ./app-key.backup
```

## Updating

```bash
cd /opt/vigilo && git pull && docker compose up -d --build
```

Migrations run on start.

## Trying it locally

Clone the repository, then start it with the defaults:

```bash
git clone https://github.com/vidual-labs/vigilo && cd vigilo
```

```bash
cp .env.example .env && docker compose up -d
```

Open **http://localhost:8090** and sign in as described in step 4.

## Services

`postgres` (PostgreSQL 16), `app` (PHP-FPM), `queue` (database queue worker),
`scheduler` (daily run, digests, retention) and `caddy` (web server,
automatic HTTPS when you set a domain). Data lives in the named volumes
`pgdata` and `storage`.

Run the test suite inside the running install (uses in-memory SQLite and
refuses to touch the live database):

```bash
docker compose exec app php artisan test
```

## Running in production

- Serve over HTTPS: set `VIGILO_SITE_ADDRESS=vigilo.your-agency.example`,
  map `VIGILO_HTTP_PORT=80` and `VIGILO_HTTPS_PORT=443`, then set
  `APP_URL=https://…`, `APP_ENV=production` and `SESSION_SECURE_COOKIE=true`.
  On a shared server, keep `:80` behind your reverse proxy (see
  case B under [Configure `.env`](#2-configure-env)).
- Configure SMTP so digests actually leave the server.
- Back up the `pgdata` volume (e.g. `docker compose exec postgres pg_dump -U vigilo vigilo`)
  **and** `storage/app/.app-key` from the `storage` volume.
- Memory: the idle stack uses ≈ 180 MB, ≈ 210 MB during a run with the demo
  data; it is tuned for a 512 MB VPS (PHP-FPM workers start on demand,
  Postgres with small buffers). Raise `PHP_FPM_MAX_CHILDREN` (default 4) on
  bigger machines.
- Updating: `git pull && docker compose up -d --build`. Migrations run on
  start.
- Smaller image: `docker compose build --build-arg VIGILO_DEV_DEPENDENCIES=false`
  drops the test tooling (then `php artisan test` is not available).

---

← Back to the [README](../README.md)
