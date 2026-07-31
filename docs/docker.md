# Docker deployment

How this application runs on the company VPS, and why each decision was made.

CorePath is the **pilot**: it is still in testing, so it proves the pattern at
low risk. TX-CMA — live, 52 GB, on the same box — follows once this is bedded
in, reusing these files unchanged.

## Shape

Phase 1, as deployed:

```
internet :443
     │
  host nginx ───────── certbot, also serves TX-CMA; untouched
     │ proxy_pass 127.0.0.1:8080
   web (nginx)         serves public/, proxies PHP over FastCGI
     │ internal network
   app (php-fpm) ──┐
   queue           ├── host.docker.internal ── MySQL  (on the VPS host)
   scheduler       ┴────────────────────────── Redis  (on the VPS host)
```

Phase 2 swaps host nginx for Traefik once every app on the box is
containerised; see [Phase 2](#phase-2--traefik). The Traefik labels are already
in `docker-compose.yml` and inert until then.

Four services per app, one image. `app`, `queue`, and `scheduler` are the same
image running different commands; `web` is a separate nginx image with `public/`
baked in.

## Decisions

**MySQL is not containerised.** It runs on the VPS host and already holds live
production data. Containerising it would mean migrating that data — real risk,
no benefit. Containers connect out via `host.docker.internal`. This also means
the old bare-metal deployment can run alongside the containers during cutover,
so rollback is free.

**Redis is not containerised either.** Redis 7.0.15 already runs on the VPS and
serves TX-CMA on `db0`/`db1`. A second instance would be pure duplication, so
apps share the host one and are isolated by `REDIS_DB` number and cache prefix.
CorePath takes `db2`.

**Traefik over nginx-proxy or Caddy — but not yet.** Label-based discovery makes
onboarding an app a compose file plus a DNS record, with no proxy config to edit.
Caddy's auto-HTTPS is simpler but its Docker discovery needs a third-party
module; `nginx-proxy` + `acme-companion` is two coupled containers doing what
Traefik does in one. It waits for phase 2 only because it needs ports 80/443,
which nginx holds for TX-CMA.

**`public/` is baked into the web image, not a shared volume.** A named volume
is populated once from whichever image first mounts it and is never refreshed,
which would pin the site to the assets of the very first deploy.

**Alpine runtime, Debian build stage.** The build stage needs PHP *and* Node
because the Wayfinder Vite plugin shells out to `php artisan`, and Debian's
toolchain for that is the least surprising. Nothing compiled there ships
forward — `vendor/` is pure PHP, `public/build` is static — so the runtime can
be Alpine. 1.3 GB → 257 MB.

**`opcache.validate_timestamps=0`.** The single biggest opcache win, and only
safe because the application tree is immutable inside the image. A code change
means a new image, never an edit in place.

**Caches are built per container, in the entrypoint.** `bootstrap/cache` is
inside the container, not a volume, so each replica caches its own copy from
its own code. `docker compose exec app php artisan optimize` would only reach
one replica and would leave the others stale.

**Only user data is persisted, not all of `storage/`.** See
[Persistent storage](#persistent-storage).

## Persistent storage

The application tree is immutable inside the image — a code change means a new
image, never an edit in place. Everything that must outlive a container is a
named volume:

| Volume | Mount | Holds |
|---|---|---|
| `storage-app` | `storage/app` | Uploaded photos, logos, banners, resumes, 201 File attachments, signatures |
| `storage-logs` | `storage/logs` | Laravel logs, separate so they can be rotated or dropped without touching data |

`storage/app/public` sits inside `storage/app`, so one volume covers both the
private and public trees.

**`storage/framework` is deliberately *not* persisted.** Compiled views and
per-replica caches are derived from the image. Persisting them would carry a
previous deploy's compiled Blade forward and share per-replica state between
replicas — the opposite of what you want during a rolling deploy. Sessions,
cache, and queue use the `database` driver (matching current production), so
nothing there needs a disk either.

**The `public/storage` symlink survives deploys** because it is baked into the
web image at build time pointing at `../storage/app/public`, and the
`storage-app` volume is mounted at `storage/app` in both the app and web
containers. The app's entrypoint also re-runs `storage:link --force` after
mount. nginx gets it read-only: it serves uploaded files, only the app writes
them.

**Back up `storage-app` alongside the database.** It is the only application
state not in MySQL, and it is not reconstructible.

```bash
docker run --rm -v corepath_storage-app:/data -v "$PWD:/backup" alpine \
    tar czf /backup/storage-app-$(date +%F).tar.gz -C /data .
```

### Migrating existing uploads

The bare-metal deployment keeps these at `/var/www/corepath/storage/app`. Copy
them into the volume once, before the first container deploy:

```bash
docker run --rm -v corepath_storage-app:/data \
    -v /var/www/corepath/storage/app:/src:ro alpine \
    sh -c 'cp -a /src/. /data/ && chown -R 82:82 /data'
```

`82` is `www-data` in Alpine — note it differs from Debian's `33`.

### Object storage later (S3 / R2 / Azure Blob)

A named volume is the right call now: one VPS, one writer, no egress cost, and
nginx serves files directly. It stops being right when you want more than one
VPS, off-box durability, or a CDN in front of user content — a volume is
attached to one host and is only as durable as that host's disk.

Laravel's filesystem abstraction makes the storage side a config change: add an
`s3` disk and point `FILESYSTEM_DISK` at it. The seam that would need work is
`app/Support/ImageStorage.php`, which returns `'/storage/'.$path` — a URL shape
that assumes the local public disk. To become driver-agnostic it should store
the disk-relative path and resolve URLs through `Storage::disk(...)->url()`,
which also means converting the existing `/storage/...` values in
`users.photo_path`, `partner_logos.logo_path`, and `job_postings.banner_path`.

That is a contained refactor — one class, one migration — not an architectural
change, which is the point of keeping all image writes behind `ImageStorage`
rather than scattering `->store()` calls through the controllers.

## Migrating the running production deployment

CorePath is live at `/var/www/corepath`, served by the VPS's own nginx
(`corepathbpo.com` + `www`) against a 2 MB MySQL database that is not moving.

**TX-CMA is on the same box** — `cma.texasrenters.com`, its own vhost, its own
supervisor worker, and a 52 GB database. It is not in scope and must not be
disturbed. That single fact drives the strategy below.

### Why nginx stays in front (phase 1)

Traefik needs ports 80 and 443, which nginx holds while serving TX-CMA.
Handing those ports over would take a 52 GB production app offline to migrate a
2 MB one. So phase 1 changes **only the CorePath vhost**, pointing it at the
container:

```
internet :443 → host nginx (certbot, untouched)
                   ├── cma.texasrenters.com → /var/www/tx-cma   (untouched)
                   └── corepathbpo.com      → 127.0.0.1:8080
                                                 └── web container → app
```

TX-CMA never notices. Certbot renewals keep working for both. Rollback is one
file and a reload. Traefik arrives in phase 2, once TX-CMA is containerised too
and the port handover can be planned as a single event.

### The VPS as it stands

| | |
|---|---|
| Ubuntu 24.04, **x86_64**, 4 cores, 15 GB RAM, 110 GB free | |
| Docker 29.4.0 + Compose v5.1.2 | already installed |
| MySQL 8.0.46 | `bind-address = 127.0.0.1` — needs widening |
| Redis 7.0.15 | **on the host**, TX-CMA uses `db0`/`db1`; CorePath takes `db2` |
| `storage/app` | 204 KB — the copy is instant |

**Images must be built on the server.** It is x86_64; images built on an Apple
Silicon machine will not run. `docker compose build` on the box is fine.

### 1. Prepare the host — no downtime, nothing restarted

```bash
docker network create edge        # unused until phase 2, harmless
docker network create platform
```

That is the entire host preparation. **MySQL is not touched.**

The container connects to MySQL over its Unix socket, which compose bind-mounts
by mounting the **directory** `/var/run/mysqld`. The socket is already
world-accessible (`srwxrwxrwx`), so this needs no restart, no configuration
change, and no new grant — socket connections authenticate as
`'user'@'localhost'`, which the existing credentials already are.

Mount the directory, never `mysqld.sock` itself. Docker resolves a bind mount to
its target inode at container start, so a socket-file mount pins the inode that
existed then. When `mysqld` restarts it unlinks that socket and creates a new
one, and every container is left connecting to an orphan: the site 500s with
`SQLSTATE[HY000] [2002] Connection refused` while `mysqld` is healthy and every
container still reports `healthy`, because the FPM health check never touches
the database. Diagnose by comparing `stat -c %i /var/run/mysqld/mysqld.sock` on
the host against the same command inside the container — differing inodes are
this bug, matching inodes rule it out. Recovery is
`docker compose up -d --force-recreate`. `unattended-upgrades` restarts
`mysql.service`, so a socket-file mount makes this a recurring outage; it took
the site down on 2026-07-28 and again on 2026-07-31 before the directory mount
went in.

Do **not** switch MySQL to TCP for this. `bind-address` is not dynamic in
MySQL 8.0, so widening it requires restarting `mysqld` — and that same instance
holds TX-CMA's 52 GB database. A socket mount avoids the restart entirely and
keeps 3306 on loopback.

### 2. Clone separately and build the env files

The containers get their **own checkout**, so the live bare-metal tree at
`/var/www/corepath` is never touched and stays a working rollback target:

```bash
git clone --branch main https://github.com/Corepath-BPO/corepath-website.git /opt/corepath
cd /opt/corepath
```

Two env files, with different jobs — this trips people up:

| File | Read by | Contains |
|---|---|---|
| `.env` | Docker Compose itself, for `${...}` interpolation | `APP_SLUG`, `APP_HOST`, `HTTP_PORT`, `APP_VERSION` |
| `.env.docker` | the containers, via `env_file:` | the Laravel environment |

Compose only interpolates from a file literally named `.env` in the project
directory, never from `env_file`, so `APP_HOST` has to live there.

```bash
cat > .env <<'VARS'
APP_SLUG=corepath
APP_HOST=corepathbpo.com
HTTP_PORT=8080
APP_VERSION=latest
VARS
```

The app env is the live one **verbatim**, plus the socket. Copying rather than
hand-writing carries `APP_KEY` across unchanged — a new key logs every user out
and breaks outstanding password-reset links and signed URLs. There are no
encrypted model casts, so stored data is never at risk.

```bash
cp /var/www/corepath/.env .env.docker
chmod 600 .env.docker
echo 'DB_SOCKET=/var/run/mysqld/mysqld.sock' >> .env.docker
```

`.env.docker` is gitignored. Nothing else needs changing: same database, same
credentials, same `database` session/queue/cache drivers as production.

### 3. Copy uploads into the volume — no downtime

```bash
docker volume create corepath_storage-app
docker run --rm -v corepath_storage-app:/data \
    -v /var/www/corepath/storage/app:/src:ro alpine \
    sh -c 'cp -a /src/. /data/ && chown -R 82:82 /data'
```

`82` is `www-data` in Alpine, not Debian's 33. At 204 KB this is instant; re-run
it just before step 5 to catch anything uploaded in between.

### 4. Build and verify against live data — still serving from bare metal

```bash
docker compose build                 # on the server; x86_64
docker compose up -d app web
docker compose ps                    # both must report healthy
curl -sS -o /dev/null -w '%{http_code}\n' -H 'Host: corepathbpo.com' http://127.0.0.1:8080/up
curl -sS -H 'Host: corepathbpo.com' http://127.0.0.1:8080/ | head -20
```

The container is on loopback only, so the public site is still bare metal.
Confirm `/up` returns 200, the homepage renders, login works, and an uploaded
image loads from `/storage/...`. This runs against **production data** — do not
exercise writes you are unwilling to keep.

### 5. Cut over — one file, one reload

In `/etc/nginx/sites-available/corepath`, replace the `root`, `index`, and the
`location ~ \.php$` block with a single proxy. Keep the certbot `listen 443
ssl` lines and the `:80` redirect exactly as they are:

```nginx
    location / {
        proxy_pass http://127.0.0.1:8080;
        proxy_set_header Host              $host;
        proxy_set_header X-Real-IP         $remote_addr;
        proxy_set_header X-Forwarded-For   $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
        proxy_read_timeout 120s;
    }
```

```bash
nginx -t && systemctl reload nginx      # reload, not restart -- TX-CMA keeps serving
docker compose up -d                    # queue + scheduler join
systemctl stop corepath-worker 2>/dev/null || supervisorctl stop corepath-worker
```

Stop the old supervisor worker or you will have two workers consuming the same
jobs. Leave `supervisor` itself running — it still owns `tx-cma-worker`.

`reload` keeps existing connections alive and never drops the listening socket,
so the cutover is not user-visible.

### 6. Rollback

Nothing was migrated away, so reverting is one file:

```bash
git checkout /etc/nginx/sites-available/corepath   # or restore your backup
nginx -t && systemctl reload nginx
docker compose down
supervisorctl start corepath-worker
```

The bare-metal code and database are untouched throughout. The only thing that
lives solely in the container world is anything uploaded while it served, so
copy that back first:

```bash
docker run --rm -v corepath_storage-app:/data \
    -v /var/www/corepath/storage/app:/dest alpine \
    sh -c 'cp -a /data/. /dest/ && chown -R 33:33 /dest'
```

### Phase 2 — Traefik

Once TX-CMA is also containerised: bring up `platform/`, delete the `ports:`
block from the `web` service in each app, and let the Traefik labels take over.
The labels are already present and inert until then.

## Zero-downtime deployment

```bash
./bin/deploy.sh
```

Compose has no rolling update: `up -d` stops a container before starting its
replacement, which is a visible outage. `bin/deploy.sh` does what an
orchestrator would — scale the service to double, wait for the new containers
to report **healthy**, then stop and remove the old ones.

Three things make that actually gapless:

1. **Health checks gate the cutover.** `app` pings PHP-FPM over FastCGI
   (`/ping`); `web` requests Laravel's `/up` route, which exercises the whole
   nginx → FPM → framework chain. Old containers are not touched until the new
   ones pass. A process check would report healthy while every worker was
   wedged, which is exactly the failure this must catch.

2. **nginx resolves its upstream at request time.** nginx caches an upstream
   given as a literal hostname for the life of the process, so it would keep
   sending traffic to a replaced container's dead IP. `docker/nginx/default.conf`
   passes the upstream through a variable with `resolver 127.0.0.11 valid=10s`,
   forcing re-resolution against Docker's DNS.

3. **Traefik load-balances across replicas automatically** while both
   generations are up, then drops the old ones when their containers disappear.

**`web` is recreated, not rolled — phase 1 only.** It publishes a fixed host
port for the VPS's nginx to proxy to, and a second replica cannot bind a port
the first already holds; Docker fails with `port is already allocated`. So
`web` costs a second or two of 502s per deploy. `app` — the slow-booting part,
where config caching and framework boot happen — still rolls with a real health
gate. In phase 2 Traefik routes by container instead of published port, the
`ports:` block disappears, and `web` rolls exactly like `app`.

There is also a brief window after the app roll where the new `app` renders
HTML referencing asset hashes only the new `web` image contains. The recreate
runs immediately afterwards to keep it short.

`queue` and `scheduler` are recreated normally rather than rolled: two
schedulers running at once would double-fire scheduled commands, and a few
seconds without a background worker is not user-visible. `queue` gets
`stop_grace_period: 60s` so `queue:work` can finish its current job on SIGTERM
— raise it if you add longer jobs.

## Migrations must be backward-compatible

Migrations run **once, before** the new containers take traffic, from a
dedicated one-shot `migrate` service. During the rollout both old and new code
are live against the same schema, so a migration that the old code cannot
tolerate causes errors for real users even though the deploy "succeeded".

Use expand/contract, across two deploys:

| | Deploy 1 (expand) | Deploy 2 (contract) |
|---|---|---|
| Add a column | Add it nullable, or with a default | Backfill, then add constraints |
| Rename a column | Add the new one, write to both | Drop the old one |
| Drop a column | Stop reading and writing it | Drop it |
| Change a type | Add a new column alongside | Migrate data, drop the old |

The rule: **deploy N's schema must work with deploy N−1's code.** Never rename
or drop in the same deploy that stops using the column.

Long-running migrations on large tables lock rows and will stall requests
regardless of container strategy. Do those in a maintenance window, or with an
online schema-change tool.

## Rollback

```bash
APP_VERSION=<previous-tag> ./bin/deploy.sh
```

This only works if `APP_VERSION` is set to a real tag (a git SHA) rather than
`latest`. Note that rollback does **not** undo migrations — another reason the
expand/contract discipline matters.

## Onboarding another app

Covered in [`platform/README.md`](../platform/README.md). In short: copy
`Dockerfile`, `docker-compose.yml`, `docker/`, and `bin/deploy.sh`; set
`APP_SLUG`, `APP_HOST`, `DB_*`, and an unused `REDIS_DB`; create the database
and user on the host; point DNS at the VPS.
