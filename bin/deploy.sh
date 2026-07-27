#!/usr/bin/env bash
# Zero-downtime deployment.
#
# Docker Compose has no rolling update of its own: `up -d` stops a container
# before starting its replacement, which is a visible outage. This script does
# what Swarm/Kubernetes would -- start replacements alongside the old
# containers, wait for them to report healthy, and only then retire the old
# ones. Traefik and nginx both pick up the change from Docker's DNS, so
# traffic moves over without a gap.
#
# Rolled this way:   web, app   (user-facing)
# Plainly recreated: queue, scheduler
#   Two schedulers running at once would double-fire scheduled commands, and a
#   few seconds without a background worker is not user-visible.
set -euo pipefail

cd "$(dirname "$0")/.."

COMPOSE="docker compose"
ROLLING_SERVICES=(app web)
HEALTH_TIMEOUT=120

log() { printf '\n\033[1m==> %s\033[0m\n' "$1"; }

# Wait until every container id passed in reports healthy.
wait_for_health() {
    local deadline=$((SECONDS + HEALTH_TIMEOUT))
    local ids=("$@")

    while (( SECONDS < deadline )); do
        local pending=0
        for id in "${ids[@]}"; do
            local state
            state=$(docker inspect -f '{{if .State.Health}}{{.State.Health.Status}}{{else}}none{{end}}' "$id")
            case "$state" in
                healthy) ;;
                none)    ;;   # no health check defined; treat as ready
                *)       pending=1 ;;
            esac
        done
        (( pending == 0 )) && return 0
        sleep 2
    done

    echo "Timed out after ${HEALTH_TIMEOUT}s waiting for containers to become healthy." >&2
    return 1
}

log "Pulling latest changes"
# Deploys whichever branch this checkout is on, rather than assuming main.
# During the Docker migration /opt/corepath tracks a feature branch, and
# hardcoding main would merge it into that branch instead of deploying it.
BRANCH=$(git rev-parse --abbrev-ref HEAD)
echo "branch: $BRANCH"
git pull --ff-only origin "$BRANCH"

log "Building images"
$COMPOSE build

# Migrations run once, before the new code is serving, and must be
# backward-compatible so the still-running old containers keep working.
# See docs/docker.md -- expand/contract.
log "Running migrations"
$COMPOSE run --rm migrate

for service in "${ROLLING_SERVICES[@]}"; do
    log "Rolling $service"

    old_ids=$($COMPOSE ps -q "$service" || true)
    old_count=$(echo "$old_ids" | grep -c . || true)

    if [[ "$old_count" -eq 0 ]]; then
        # Nothing running yet (first deploy): just bring it up.
        $COMPOSE up -d --no-deps "$service"
        continue
    fi

    # --no-recreate leaves the existing containers alone, so scaling to double
    # adds new ones built from the new image while the old ones keep serving.
    $COMPOSE up -d --no-deps --no-recreate --scale "$service=$((old_count * 2))" "$service"

    all_ids=$($COMPOSE ps -q "$service")
    new_ids=$(comm -13 <(echo "$old_ids" | sort) <(echo "$all_ids" | sort))

    echo "Waiting for replacements to become healthy..."
    # shellcheck disable=SC2086
    wait_for_health $new_ids

    echo "Retiring old containers..."
    # shellcheck disable=SC2086
    docker stop $old_ids >/dev/null
    # shellcheck disable=SC2086
    docker rm $old_ids >/dev/null

    # Return the service to its normal replica count.
    $COMPOSE up -d --no-deps --no-recreate --scale "$service=$old_count" "$service"
done

log "Recreating background services"
$COMPOSE up -d --no-deps queue scheduler

log "Pruning superseded images"
docker image prune -f

$COMPOSE ps
log "Deployment complete"
