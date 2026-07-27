# Shared platform

> **Phase 2 — not deployed yet.** Traefik needs ports 80 and 443, which the
> VPS's own nginx currently holds while serving TX-CMA. Until every app on the
> box is containerised, each app publishes on loopback and the existing nginx
> proxies to it. See [`docs/docker.md`](../docs/docker.md) for the phase-1
> cutover actually in use.

One-time infrastructure for the company VPS. Deployed **once**, then every
Laravel application joins it. Nothing here is specific to any application.

| Service | Purpose | Shared because |
|---|---|---|
| Traefik | TLS termination, Let's Encrypt, host-based routing | Only one process can bind ports 80/443 |

**MySQL and Redis are not here.** Both already run on the VPS host — MySQL
holds live production data, and Redis 7.0.15 already serves TX-CMA on `db0`/
`db1`. Containerising either would mean migrating live state for no benefit, so
applications reach both at `host.docker.internal`. Redis isolation is by
`REDIS_DB` number and cache prefix. See [Host MySQL](#host-mysql).

## First-time setup

This lives outside any app repo — put it in `/opt/platform` on the VPS.

```bash
# 1. Networks. Created once, by hand, because both the platform and every app
#    declare them as `external` -- that is what stops compose from creating a
#    per-project copy and leaving apps unable to see each other.
docker network create edge
docker network create platform

# 2. Configure
cp .env.example .env
$EDITOR .env            # ACME_EMAIL is required

# 3. Start
docker compose up -d
docker compose ps       # all services should report healthy
```

Traefik obtains certificates on first request to a hostname, so DNS must
already point at the VPS. Set `TRAEFIK_LOG_LEVEL=DEBUG` while bringing it up —
ACME failures are otherwise silent, and Let's Encrypt rate-limits repeated
failures for an hour.

## Host MySQL

MySQL listens on `127.0.0.1` by default, which containers cannot reach. Both
steps are additive — existing bare-metal connections keep working, so the old
deployment can run alongside the containers during cutover.

```ini
# /etc/mysql/mysql.conf.d/mysqld.cnf
bind-address = 172.17.0.1
```

Use the `docker0` bridge address, **not** `0.0.0.0`, unless the firewall
blocks 3306 from the internet.

```sql
CREATE DATABASE IF NOT EXISTS corepath CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'corepath'@'172.%' IDENTIFIED BY 'a-strong-password';
GRANT ALL PRIVILEGES ON corepath.* TO 'corepath'@'172.%';
FLUSH PRIVILEGES;
```

Repeat per application, one database and one user each. No application should
use `root`.

## Onboarding a new application

1. Copy `Dockerfile`, `docker-compose.yml`, and `docker/` from an existing app.
   Only the PHP extension list in the Dockerfile should ever need changing.
2. `cp .env.docker.example .env`, then set `APP_SLUG`, `APP_HOST`, the `DB_*`
   credentials, and a `REDIS_DB` not already in use.
3. Create the database and user on the host (above).
4. Point a DNS A record at the VPS.
5. Deploy.

Nothing in the platform project needs touching — Traefik discovers the new app
from its container labels.

### Redis database allocation

Keep this table current; two apps sharing a number will collide.

| App | `REDIS_DB` |
|---|---|
| tx-cma | 0 and 1 (in use today) |
| corepath | 2 |
| scoreboards | 3 |

## Operations

```bash
docker compose logs -f traefik      # routing and ACME problems
docker compose ps                   # health status
docker compose pull && docker compose up -d   # update Traefik
```

Certificates live in the `letsencrypt` named volume. Back it up, or a rebuild
means re-issuing every certificate and risking the rate limit.
