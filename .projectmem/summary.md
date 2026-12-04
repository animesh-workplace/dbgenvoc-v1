# projectmem - dbgenvoc-v1

_Last updated: 2026-12-04_

## Project purpose
Add your description here

## Recent issues
- [DONE] #0008 Gatus health check for dbGENVOC failed in prod HTTPS mode: probing http://host.docker.internal/dbgenvoc/api/health.php redirected to https://host.docker.internal/... and failed TLS cert verification (cert is for research.nibmg.ac.in, not host.docker.internal) [../infra/gatus-config.yaml] (fixed)
- [DONE] #0007 dbGENVOC v1 was not running and failed to link via outer nibmg-nginx: containers were stopped (raw docker CLI fails with API v1.41 vs min v1.44 against Podman 4.9.3) and outer Nginx dbgenvoc.conf still pointed to stale port 127.0.0.1:8080 instead of .env HTTP_PORT=8000 [.env] (fixed)
- [DONE] #0006 Rootless Podman nginx failed with chown('/var/cache/nginx/client_temp', 101) Operation not permitted when NGINX_UID=0 and Permission denied when NGINX_UID=1000 without keep-id [docker-compose.podman.yml] (fixed)
- [DONE] #0005 Rootless nginx failed with Permission denied on /var/cache/nginx/client_temp and /var/log/nginx/error.log on fresh/prod servers when bind mounts were root-owned or UID differed [docker-compose.yml] (fixed)
- [DONE] #0004 Production docker compose up failed with: container dbgenvoc-app had unexpected health status "" when built with docker-container/OCI driver [docker-compose.yml] (fixed)
- [DONE] #0003 Semgrep + Trivy security audit findings: unescaped form/banner outputs, unescaped json_encode() script embeds, missing exit after redirects, and root PHP-FPM container [app/public/results.php] (fixed)
- [DONE] #0002 Broken ../../dbcares form actions, session_start() after output, and dead temp.png write in captcha [app/public/contact.php] (fixed)
- [DONE] #0001 Missing PHPMailer require_once, missing Throwable catch, and legacy verification URL in registration [app/src/mailer.php] (fixed)

## Decisions
- Shared PDO DB layer in app/src/db.php and app/src/config.php; bind-mount ./app into both app and nginx containers with /var/www/html/dbgenvoc symlink [app/src/db.php]
- Database split into data/dbgenvoc.sqlite (genomic data) and data/users.sqlite (users/auth) with WAL mode and COLLATE NOCASE indexes [schema/dbgenvoc_sqlite.sql]
- Folder & Webroot Structure: Reorganized dbgenvoc/ into app/public/ (Nginx webroot) and app/src/ + app/vendor/ (outside webroot); removed old/ archive, duplicate jQuery/lodash copies, and legacy config1.php/jscss.php/css-barplot.php; kept Patient ID search commented out in app/public/index.php... [app/public/index.php]
- D3 Chart Generalization: Consolidated 20 duplicated D3 chart scripts into 5 parameterized modules in app/public/assets/js/charts/ (dom-helpers.js, snv-class.js, variant-type.js, variant-class.js, lollipop.js) and removed all console.* debug calls. [app/public/assets/js/charts/]
- SQLite-Only Deployment: Removed the optional MySQL service/profile and MySQL env vars from .env, .env.example, docker-compose.yml, and README.md; kept read-only /data-ro/dbgenvoc.sqlite and writable /data-rw/users.sqlite. [docker-compose.yml]
- Multi-Layer Caching: Enabled PHP OPcache (validate_timestamps=0), SQLite read-only PRAGMAs (temp_store=MEMORY, 64 MB cache_size, 256 MB mmap_size) in app/src/db.php, and persistent Nginx FastCGI cache (nginx-cache volume, 30d TTL, bypassed for POST and PHPSESSID). [app/src/db.php]
- Security Hardening: Added moderate per-IP Nginx rate limiting (30r/m auth/contact, 60r/m results), CSP & Permissions-Policy headers, self-hosted jszip.min.js (no external CDN scripts), CSRF tokens (app/src/csrf.php) on all auth/contact forms, h() HTML escaping in app/public/results.php, pinned... [docker/nginx/default.conf]
- Containers, Monitoring & Legacy Redirects: Named containers dbgenvoc-app, dbgenvoc-nginx, dbgenvoc-anubis; added app/public/api/health.php for Gatus/Uptime Kuma; added 301 redirects in docker/nginx/default.conf for legacy URLs (home.php, result.php, login.php, register.php, reset-password1.php... [docker-compose.yml]
- Container & Query Hardening: Switched PHP-FPM in Dockerfile to non-root USER www-data with HEALTHCHECK probing 127.0.0.1:9000; capped multi-gene IN (...) queries in app/public/results.php at 600 genes. [Dockerfile]
- Host Nginx Maintenance Banner & Auto-Fallback: Added self-contained HTTP 503 docker/nginx/maintenance.html (dark/light toggle, inline SVG lollipop track) and configured docker/nginx/host-nginx-snippet.conf with proxy_intercept_errors on, error_page 502 503 504 =503 @dbgenvoc_maintenance... [docker/nginx/host-nginx-snippet.conf]
- Upgraded Nginx image from nginx:1.27-alpine to nginx:1.30-alpine (patched stable branch for November 2026 NGINX2Root CVEs including CVE-2026-123007/CVE-2026-123633), bind-mounted FastCGI cache and access/error logs to ./data/nginx-cache and ./data/nginx-logs, aligned host nginx... [docker-compose.yml]
- Named isolated Docker network dbgenvoc-network in docker-compose.yml and scoped PHP session.cookie_path=/dbgenvoc/ in Dockerfile to prevent cookie/network cross-talk with other portals on the same domain. [docker-compose.yml]
- Parameterized docker/nginx/host-nginx-snippet.conf with ${HTTP_PORT} and added scripts/sync-host-nginx.sh to render dbgenvoc.conf from .env via envsubst '${HTTP_PORT}' and copy maintenance.html. [scripts/sync-host-nginx.sh]
- Switched dbgenvoc-nginx to rootless Nginx (fibroscape pattern): user ${NGINX_UID:-1000}:${NGINX_GID:-1000}, listen 8080, cap_drop ALL with zero cap_add, custom docker/nginx/nginx.conf (pid /tmp/nginx.pid), and re-owned data/nginx-cache and data/nginx-logs to 1000:1000. [docker-compose.yml]
- Added scripts/manage.sh matching parent infra/manage.sh runtime auto-detection (Docker, Podman, podman-docker, podman.socket, Compose v2), automatically applying docker-compose.podman.yml on rootless Podman and resolving non-zero NGINX_UID/NGINX_GID. [scripts/manage.sh]

## Notes
- v1.0 (2026-11-18): Initial maintained release — cleaned 213->81 files (old/ archived), added PDO layer, prepared statements, PHPMailer Gmail SMTP, Docker + SQLite [CHANGELOG.md]
- v1.1 (2026-11-18): Fixed nginx sub-route 404 by bind-mounting code into both containers and symlinking /var/www/html/dbgenvoc -> /app [CHANGELOG.md]
- v1.2 (2026-11-18): Fixed PHP 8.3 undefined array key session warnings, added production php.ini (display_errors=Off), skipped unknown tables in import_from_mysql.py [CHANGELOG.md]
- v1.3 (2026-11-18): Fixed import_from_mysql.py positional INSERT column-order mismatch by parsing CREATE TABLE column order from MySQL dump [scripts/import_from_mysql.py]
- ANUBIS_COOKIE_SECURE=false and ANUBIS_COOKIE_PARTITIONED=false are currently set in .env for plain-HTTP LAN testing; switch both back to true behind HTTPS in production. [.env]
- Operational gotcha: On hosts with Docker CLI 29+ (min API 1.44) and Podman 4.9.x (API 1.41), raw docker commands fail; always use ./scripts/manage.sh. Whenever HTTP_PORT changes in .env, re-run parent infra/manage.sh sync-portals so nibmg-nginx does not keep proxying to a stale port. [scripts/manage.sh]

## Key files
- `docker-compose.yml`
- `app/public/results.php`
- `docker-compose.podman.yml`
- `CHANGELOG.md`
- `dbgenvoc.conf`
- `scripts/manage.sh`
- `infra/manage.sh`
- `app/src/db.php`
- `import_from_mysql.py`
- `docker/nginx/default.conf`
- `register.php`
- `login.php`
- `app/src/mailer.php`
- `app/public/contact.php`
- `results.php`
- `docker/nginx/host-nginx-snippet.conf`
- `docker/nginx/nginx.conf`
- `./scripts/manage.sh`
- `../infra/gatus-config.yaml`
- `app/src/config.php`

## Open questions
- None logged yet.
