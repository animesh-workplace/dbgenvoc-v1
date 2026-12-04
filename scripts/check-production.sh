#!/usr/bin/env bash
set -euo pipefail

# dbGENVOC production readiness & setup checklist.
# Usage:
#   ./scripts/check-production.sh [--strict]

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
STRICT=false
if [[ "${1:-}" == "--strict" ]]; then
    STRICT=true
fi

PASS=0
WARN=0
FAIL=0

pass() { echo "[PASS] $1"; PASS=$((PASS + 1)); }
warn() { echo "[WARN] $1"; WARN=$((WARN + 1)); }
fail() { echo "[FAIL] $1"; FAIL=$((FAIL + 1)); }
hint() { echo "       -> $1"; }

echo "=== dbGENVOC Production & Setup Checklist ==="
echo "Project root: $ROOT_DIR"
echo ""

# 1. .env presence and parsing
if [[ ! -f "$ROOT_DIR/.env" ]]; then
    fail ".env file is missing."
    hint "Run: cp .env.example .env  (then fill in GMAIL_* and Anubis production keys)"
else
    pass ".env file exists."
    set -a
    # shellcheck disable=SC1091
    . "$ROOT_DIR/.env"
    set +a
fi

HTTP_PORT="${HTTP_PORT:-8080}"
DB_DRIVER="${DB_DRIVER:-sqlite}"
ANUBIS_COOKIE_SECURE="${ANUBIS_COOKIE_SECURE:-true}"
ANUBIS_COOKIE_PARTITIONED="${ANUBIS_COOKIE_PARTITIONED:-true}"
ANUBIS_ED25519_PRIVATE_KEY_HEX="${ANUBIS_ED25519_PRIVATE_KEY_HEX:-}"

# 2. Port reminder
echo ""
echo "--- Port & Outer Nginx Sync ---"
echo "[INFO] Configured Anubis loopback port: 127.0.0.1:${HTTP_PORT} (-> container :8923)"
hint "To change it: edit HTTP_PORT= in .env, then run:"
hint "  docker compose up -d anubis"
hint "  ./scripts/sync-host-nginx.sh <PORTALS_D_DIR> <MAINTENANCE_DIR>   (or: pixi run infra-sync-portals)"

# 3. Environment & Security checks
echo ""
echo "--- Environment & Security ---"
if [[ "$DB_DRIVER" == "sqlite" ]]; then
    pass "DB_DRIVER=sqlite"
else
    warn "DB_DRIVER=$DB_DRIVER (docker-compose.yml is configured for SQLite-only deployment)"
fi

if [[ -z "${GMAIL_USERNAME:-}" || "${GMAIL_USERNAME:-}" == "your.mail@gmail.com" ]]; then
    warn "GMAIL_USERNAME is unset or still placeholder."
    hint "Set GMAIL_USERNAME in .env for DAC registration & contact emails."
else
    pass "GMAIL_USERNAME is set (${GMAIL_USERNAME})."
fi

if [[ -z "${GMAIL_APP_PASSWORD:-}" || "${GMAIL_APP_PASSWORD:-}" == "xxxxxxxxxxxxxxxx" ]]; then
    warn "GMAIL_APP_PASSWORD is unset or still placeholder."
    hint "Create a Google App Password (2-Step Verification -> App passwords) and set it in .env."
else
    pass "GMAIL_APP_PASSWORD is set."
fi

if [[ "$ANUBIS_COOKIE_SECURE" == "true" && "$ANUBIS_COOKIE_PARTITIONED" == "true" ]]; then
    pass "Anubis cookies configured for HTTPS (SECURE=true, PARTITIONED=true)."
else
    warn "Anubis cookies set for plain HTTP (SECURE=$ANUBIS_COOKIE_SECURE, PARTITIONED=$ANUBIS_COOKIE_PARTITIONED)."
    hint "Switch ANUBIS_COOKIE_SECURE=true and ANUBIS_COOKIE_PARTITIONED=true in .env behind HTTPS, then: docker compose up -d anubis"
fi

if [[ -z "$ANUBIS_ED25519_PRIVATE_KEY_HEX" ]]; then
    warn "ANUBIS_ED25519_PRIVATE_KEY_HEX is empty (users will be re-challenged on container restart)."
    hint "Generate one with: openssl rand -hex 32  -> set ANUBIS_ED25519_PRIVATE_KEY_HEX in .env"
else
    pass "ANUBIS_ED25519_PRIVATE_KEY_HEX is set."
fi

# 4. Data, directories & permissions
echo ""
echo "--- Data & Permissions ---"
if [[ -s "$ROOT_DIR/data/dbgenvoc.sqlite" ]]; then
    pass "data/dbgenvoc.sqlite exists and is non-empty."
else
    fail "data/dbgenvoc.sqlite is missing or empty."
    hint "Place or import the genomic SQLite database at data/dbgenvoc.sqlite before starting."
fi

for dir in data/nginx-cache data/nginx-logs; do
    if [[ -d "$ROOT_DIR/$dir" ]]; then
        mode="$(stat -c '%a' "$ROOT_DIR/$dir")"
        if [[ "$mode" == "777" ]]; then
            warn "$dir has permissions 777 (recommend 755)."
            hint "Run: chmod 755 $dir"
        else
            pass "$dir exists (mode $mode)."
        fi
    else
        warn "$dir does not exist yet."
        hint "Run: mkdir -p $dir && chmod 755 $dir"
    fi
done

if [[ -f "$ROOT_DIR/docker/nginx/maintenance.html" ]]; then
    pass "docker/nginx/maintenance.html exists."
else
    fail "docker/nginx/maintenance.html is missing."
fi

# 5. Docker Compose & live container checks
echo ""
echo "--- Docker & Runtime ---"
if command -v docker >/dev/null 2>&1; then
    if docker compose -f "$ROOT_DIR/docker-compose.yml" config -q >/dev/null 2>&1; then
        pass "docker-compose.yml syntax is valid."
    else
        fail "docker-compose.yml failed validation."
        hint "Run: docker compose config"
    fi

    if docker info >/dev/null 2>&1; then
        for cname in dbgenvoc-app dbgenvoc-nginx dbgenvoc-anubis; do
            state="$(docker inspect -f '{{.State.Status}}' "$cname" 2>/dev/null || echo 'missing')"
            if [[ "$state" == "running" ]]; then
                pass "Container $cname is running."
            else
                warn "Container $cname state: $state."
                hint "Start/rebuild stack with: docker compose up -d --build"
            fi
        done

        if command -v curl >/dev/null 2>&1; then
            code="$(curl -s -o /dev/null -w '%{http_code}' \
                -H 'Host: localhost' -H 'X-Real-IP: 127.0.0.1' -H 'User-Agent: Mozilla/5.0' \
                "http://127.0.0.1:${HTTP_PORT}/dbgenvoc/api/health.php" || echo '000')"
            if [[ "$code" == "200" ]]; then
                pass "Loopback endpoint http://127.0.0.1:${HTTP_PORT}/dbgenvoc/api/health.php returned HTTP 200."
            else
                warn "Loopback endpoint http://127.0.0.1:${HTTP_PORT}/dbgenvoc/api/health.php returned HTTP $code."
                hint "Check: docker compose logs anubis nginx app"
            fi
        fi
    else
        warn "Docker daemon not reachable from current shell (skipping live container checks)."
    fi
else
    warn "docker CLI not found in PATH (skipping Docker checks)."
fi

echo ""
echo "=== Summary: $PASS passed, $WARN warning(s), $FAIL failed ==="

if [[ "$FAIL" -gt 0 ]]; then
    exit 1
fi
if [[ "$STRICT" == true && "$WARN" -gt 0 ]]; then
    exit 2
fi
