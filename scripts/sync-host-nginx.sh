#!/usr/bin/env bash
set -euo pipefail

# Render docker/nginx/host-nginx-snippet.conf using HTTP_PORT from .env
# and copy maintenance.html into the shared maintenance directory.
#
# Usage:
#   ./scripts/sync-host-nginx.sh [PORTALS_D_DIR] [MAINTENANCE_DIR]

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PORTALS_D_DIR="${1:-${PORTALS_D_DIR:-/etc/nginx/portals.d}}"
MAINTENANCE_DIR="${2:-${MAINTENANCE_DIR:-/var/www/maintenance}}"

if [[ -f "$ROOT_DIR/.env" ]]; then
    set -a
    # shellcheck disable=SC1091
    . "$ROOT_DIR/.env"
    set +a
fi

export HTTP_PORT="${HTTP_PORT:-8080}"

mkdir -p "$PORTALS_D_DIR" "$MAINTENANCE_DIR"

envsubst '${HTTP_PORT}' \
    < "$ROOT_DIR/docker/nginx/host-nginx-snippet.conf" \
    > "$PORTALS_D_DIR/dbgenvoc.conf"

cp "$ROOT_DIR/docker/nginx/maintenance.html" "$MAINTENANCE_DIR/dbgenvoc.html"

echo "Synced dbgenvoc.conf (HTTP_PORT=$HTTP_PORT) -> $PORTALS_D_DIR/dbgenvoc.conf"
echo "Synced maintenance.html -> $MAINTENANCE_DIR/dbgenvoc.html"
