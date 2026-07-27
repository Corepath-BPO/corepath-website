# Docker deployment

How this application runs on the shared company VPS, and why each decision was
made. Platform-level setup (Traefik, Redis, host MySQL) lives in
[`platform/README.md`](../platform/README.md).

## Shape

```
internet :443
     │
  Traefik ──────────── shared, routes by hostname, terminates TLS
     │ edge network
   web (nginx)         serves public/, proxies PHP over FastCGI
     │ internal network
   app (php-fpm) ──┐
   queue           ├── platform network ── Redis (shared container)
   scheduler       │
                   └── host.docker.internal ── MySQL (on the VPS host)
```

Four services per app, one image. `app`, `queue`, and `scheduler` are the same
image running different commands; `web` is a separate nginx image with `public/`
baked in.

## Decisions

**MySQL is not containerised.** It runs on the VPS host and already holds live
production data. Containerising it would mean migrating that data — real risk,
no benefit. Containers connect out via `host.docker.internal`. This also means
the old bare-metal deployment can run alongside the containers during cutover,
so rollback is free.

**Traefik over nginx-proxy or Caddy.** Label-based discovery means onboarding
an app is a compose file plus a DNS record, with no proxy config to edit and no
proxy restart. Caddy's auto-HTTPS is simpler but its Docker discovery needs a
third-party module; `nginx-proxy` + `acme-companion` is two coupled containers
doing what Traefik does in one.

**Redis is shared, MySQL is not.** Both are "shared" in the sense of one server
for all apps, but Redis is a container because it holds derived state — losing
it costs a cache warm-up, not data.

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
replicas — the opposite of what you want during a rolling deploy. Sessions and
cache live in Redis, so nothing there needs a disk.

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
