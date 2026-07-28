# CorePath BPO

The public website and internal staff portal for CorePath BPO, serving
[corepathbpo.com](https://corepathbpo.com).

A single Laravel application covering two audiences: a marketing site with a
careers section open to the public, and an authenticated portal where staff
clock in, file leave, and maintain their employment records, and where admins
run HR, recruitment, and inventory.

## Stack

| | |
|---|---|
| Backend | PHP 8.5, Laravel 13 |
| Frontend | Vue 3 + Inertia v3, TypeScript, Tailwind v4 |
| UI | shadcn-vue (`reka-nova`) |
| Auth | Laravel Fortify |
| Typed routes | Laravel Wayfinder |
| PDFs | barryvdh/laravel-dompdf |
| Tests | Pest 4 |
| Database | MySQL 8 |

Roughly 34 models, 53 controllers, 52 Inertia pages, 58 migrations, and 93 test
files.

## Modules

Portal access is gated per module by the `Module` enum and the
`EnsureModuleAccess` middleware, so an admin can be granted HR without
Inventory.

- **HR** — time clock and attendance, leave requests and credits, the 201 File
  (Employee Information Sheet), staff records, announcements, holidays
- **Recruitment** — job postings, public applications, resume screening
- **Inventory** — assets, issuances, accounts, asset requests
- **Company** — departments, positions, testimonials, partner logos

### Attendance, in brief

Two rules are easy to get wrong and are worth stating up front:

- **A time entry is a shift, not a day.** A staff member can work more than one
  shift in a calendar day — overtime, or an emergency call-in. Each punch-in
  opens a new row.
- **A shift may span two dates.** Punch in at 10 PM, out at 6 AM, and that is
  one shift with one set of hours. `work_date` is the date it *started*;
  `endDate()` exposes the second date when there is one.

Reports segment worked time at the meal break, so an itemised total reconciles
with net hours rather than counting break time as worked.

## Local development

There is no Docker locally — run everything natively against the host's PHP,
Node, and MySQL. (Docker is production-only; see below.)

```bash
composer setup        # install, .env, key, migrate, npm install, build
composer dev          # serve + queue + logs + vite, all at once
```

`composer dev` runs `php artisan serve`, `queue:listen`, `pail`, and
`npm run dev` together. If a frontend change does not appear, that last one is
usually why.

## Tests

```bash
php artisan test --compact                          # everything
php artisan test --compact --filter=TimeClockTest    # one file
composer ci:check                                    # lint + format + types + tests
```

**Tests run against MySQL, not SQLite.** They need a `corepath_testing` schema:

```bash
mysql -u root -e "CREATE DATABASE corepath_testing
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

`phpunit.xml` pins the connection to that schema explicitly, so a run can never
reach the `corepath` development database. `RefreshDatabase` drops and recreates
its tables on every run — never repoint `DB_DATABASE` at anything else.

The reason for MySQL over SQLite is concrete: a migration that dropped an index
the `user_id` foreign key relied on passed the entire SQLite suite and then
failed the production deploy with MySQL errno 1553. SQLite could not have
caught it.
Two behaviours it hides:

- An index cannot be dropped while a foreign key relies on it. Create the
  replacement **before** dropping the old one.
- The `JSON` column type normalises object key order, so `toBe()` against a
  decoded JSON array is order-fragile. Compare by content unless order is
  genuinely part of the contract.

## Conventions

- **All UI comes from shadcn-vue.** Reuse the primitives in
  `resources/js/components/ui/`, and install missing ones with
  `npx shadcn-vue@latest add <name>`. Do not hand-roll a button, input, select,
  dialog, or badge out of raw HTML and Tailwind.
- **Run Pint before finishing** any PHP change: `vendor/bin/pint --dirty`.
- **Use Wayfinder for URLs** — import from `@/actions/` or `@/routes/` rather
  than hardcoding paths.
- Every change should come with a test.

## Deployment

Push to `main`. GitHub Actions runs the suite, then SSHes to the VPS and runs
`/opt/corepath/bin/deploy.sh`, which pulls, rebuilds images, migrates, and rolls
containers. Images are built **on the server** — it is x86_64 while development
Macs are ARM.

Production runs Docker Compose (`app`, `web`, `queue`, `scheduler`) behind host
nginx. MySQL and Redis run on the host, not in containers.

Two things to know when a deploy looks wrong:

- **`git rev-parse HEAD` on the server is not proof of what is running.** The
  app serves from a built image, so the checkout can be ahead of the containers
  when a deploy fails partway. Compare `docker inspect -f '{{.Created}}'
  corepath/app:latest` against the push instead.
- **The runner intermittently cannot reach the host** (`dial tcp :22: i/o
  timeout`). The workflow retries three times and has still failed all three.
  Recovery is to run the same command by hand:
  `ssh root@<vps> 'cd /opt/corepath && ./bin/deploy.sh'`.

`deploy.sh` at the repository root is a legacy bare-metal path kept only for
rollback; it refuses to run by default. `docs/docker.md` holds the full runbook.

## Layout

```
app/
  Enums/          Module, statuses, leave and employment types
  Http/           Controllers, form requests, middleware
  Models/         34 Eloquent models
  Policies/       Authorisation
  Support/        Report builders and domain services
                  (Timesheet, PunchSummary, AttendanceReport, PunchDevice,
                   EmployeeFilePayload, LeaveAccrual, …)
resources/
  js/pages/       Inertia pages, mirroring the route tree
  js/components/  Shared components; ui/ holds shadcn-vue primitives
  views/reports/  Blade templates for PDFs
tests/Feature/Hr/ The bulk of the suite
docs/docker.md    Production architecture and deployment runbook
```

`CLAUDE.md` carries the working conventions in full.
