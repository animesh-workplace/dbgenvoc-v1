# projectmem - dbgenvoc-v1

_Last updated: 2026-12-12_

## Project purpose
Add your description here

## Recent issues
- [DONE] #0012 Clicking Return to previous page or browser Back on results.php triggered Confirm Form Resubmission because Exome/Whole Genome tab buttons used POST [app/public/results.php] (fixed)
- [DONE] #0011 Whole Genome Somatic (POST wsm) on results.php returned empty when user had no prior PHPSESSID session, and wf_som() read undefined $row['tumor_sample_barcode'] instead of sample_id [app/public/results.php] (fixed)
- [DONE] #0010 Registration/contact forms could mail-bomb DAC/applicants after solving Anubis PoW; CAPTCHA used str_shuffle without rotation/noise; legacy plaintext passwords in users_request [app/src/ratelimit.php] (fixed)
- [DONE] #0009 chr10/chr20 region searches failed due to chr[1-9XY]+ regex; 12 hand-pasted SQL queries duplicated in results.php [app/src/search_parser.php] (fixed)
- [DONE] #0008 Gatus health check for dbGENVOC failed in prod HTTPS mode: probing http://host.docker.internal/dbgenvoc/api/health.php redirected to https://host.docker.internal/... and failed TLS cert verification (cert is for research.nibmg.ac.in, not host.docker.internal) [../infra/gatus-config.yaml] (fixed)
- [DONE] #0007 dbGENVOC v1 was not running and failed to link via outer nibmg-nginx: containers were stopped (raw docker CLI fails with API v1.41 vs min v1.44 against Podman 4.9.3) and outer Nginx dbgenvoc.conf still pointed to stale port 127.0.0.1:8080 instead of .env HTTP_PORT=8000 [.env] (fixed)
- [DONE] #0006 Rootless Podman nginx failed with chown('/var/cache/nginx/client_temp', 101) Operation not permitted when NGINX_UID=0 and Permission denied when NGINX_UID=1000 without keep-id [docker-compose.podman.yml] (fixed)
- [DONE] #0005 Rootless nginx failed with Permission denied on /var/cache/nginx/client_temp and /var/log/nginx/error.log on fresh/prod servers when bind mounts were root-owned or UID differed [docker-compose.yml] (fixed)
- [DONE] #0004 Production docker compose up failed with: container dbgenvoc-app had unexpected health status "" when built with docker-container/OCI driver [docker-compose.yml] (fixed)
- [DONE] #0003 Semgrep + Trivy security audit findings: unescaped form/banner outputs, unescaped json_encode() script embeds, missing exit after redirects, and root PHP-FPM container [app/public/results.php] (fixed)
- ...and 2 older fixed issues not shown (`pjm search`, or `get_issue(issue_id)` via MCP)

## Decisions
- ...18 earlier decisions not shown (`pjm search`, or `search_events(query)` via MCP)
- SEO & Analytics Cleanup: Removed deprecated Umami JS from all 7 PHP pages; disabled Anubis SERVE_ROBOTS_TXT and added allow-robots-and-sitemap + Googlebot/Bingbot public-page rules in botPolicies.yaml; added app/public/robots.txt and app/public/sitemap.xml with explicit Nginx locations; added... [app/public/index.php]
- Centralized <head> SEO, Open Graph, og:image, Twitter Card, and Rybbit analytics (RYBBIT_SITE_ID / RYBBIT_SCRIPT_URL) in app/src/partials/seo-head.php; standardized page titles across index.php ('dbGENVOC - Database of Genomic Variants of Oral Cancer | BRIC-NIBMG'), results.php ('Results |... [app/src/partials/seo-head.php]
- Tightened results.php rate limit in docker/nginx/default.conf from 60r/m (burst=30) to 12r/m (burst=6 nodelay, ~5s/token, ~30s full drain) and added custom self-contained HTTP 429 page at app/public/429.html with Retry-After: 30. [docker/nginx/default.conf]
- Allowed /dbgenvoc/api/search-genes.php and search-pathways.php in docker/anubis/botPolicies.yaml (after deny-ai-crawlers-and-cli, before challenge-auth-api) so browser jQuery $.get() autocomplete does not receive Anubis PoW challenge HTML. [docker/anubis/botPolicies.yaml]
- Updated dev mode (docker-compose.dev.yml, docker/nginx/dev-nocache.inc, docker/nginx/default.conf, scripts/manage.sh --dev) to bypass Nginx FastCGI cache and 30d static asset browser cache, set Anubis plain-HTTP cookie flags in dev, and revalidate PHP OPcache on every request so edits appear... [docker-compose.dev.yml]
- Fixed 0700->0644 permissions on newly added favicon/manifest/og-image files in app/public/assets/img/, fixed icon paths in site.webmanifest to /dbgenvoc/assets/img/..., added ico|webp|webmanifest to docker/nginx/default.conf static regex, and wired light/dark favicons (favicon.png +... [app/src/partials/seo-head.php]
- Upgraded Schema.org JSON-LD in app/public/index.php to a @graph of WebSite (with SearchAction EntryPoint), Organization (BRIC-NIBMG), and Dataset (DOI sameAs/identifier, keywords, measurementTechnique, variableMeasured, and ScholarlyArticle citation).
- Allow exact base redirect ^/dbgenvoc$ after deny-ai-crawlers-and-cli and expand allow-social-preview-bots (opengraph, facebot, meta-externalfetcher, redditbot, vkshare, viber, iframely, snapchat). Reason: Anubis OG_PASSTHROUGH does not follow/extract OG tags from Nginx 301 on /dbgenvoc (no... [docker/anubis/botPolicies.yaml]
- Set absolute_redirect off in internal Nginx server block. Reason: default absolute_redirect on caused 301 on /dbgenvoc to emit Location: http://research.nibmg.ac.in:8080/dbgenvoc/ leaking internal port 8080; relative Location: /dbgenvoc/ preserves HTTPS and port 443. [docker/nginx/default.conf]
- Add og:image:type (image/png), og:image:width (1200), og:image:height (630), og:locale (en_US), theme-color (#5DADE2 matching navbar), and twitter:image:alt in seo-head.php; tighten index.php meta description from 165 to 140 chars to resolve OG/SEO audit warnings. [app/src/partials/seo-head.php]
- Add allow-captcha-image (^/dbgenvoc/auth/captcha.php$ -> ALLOW after deny-ai-crawlers-and-cli) and include contact.php in challenge-auth-api. Reason: contact.php matched challenge-all-default-deny while captcha.php matched challenge-auth-api (different policyRuleHash), so Anubis returned an HTML... [docker/anubis/botPolicies.yaml]
- Make db_close(&$pdo = null) optional and pass $user_db in contact.php and auth/register.php; render $feedbackErr in contact.php. Reason: 0-arg db_close() threw PHP 8.3 ArgumentCountError (HTTP 500) whenever contact/register validation failed. [app/src/db.php]
- Set PHPMailer Timeout=10 and flush HTTP redirect via fastcgi_finish_request() before sending emails in contact.php (?sent=1 banner) and auth/register.php. Reason: PHPMailer defaulted to 300s timeout, hanging form submits when outbound SMTP is blocked. [app/src/mailer.php]
- Added 301 legacy subpath redirect (/dbcares/dbgenvoc and /dbcares/dbgenvoc/* -> /dbgenvoc/*, preserving subpaths and query strings) to docker/nginx/host-nginx-snippet.conf for outer Nginx.
- Add shared responsive.css (loaded via seo-head.php), convert navbar.php to navbar-expand-lg with fluid logo sizing, deduplicate inline navbars across index/contact/login/register/reset-password, make .wrapper/.search-box* fluid, and update results.php D3 chart grid columns to col-12 col-md-6... [app/public/assets/css/responsive.css]

## Notes
- v1.0 (2026-11-18): Initial maintained release — cleaned 213->81 files (old/ archived), added PDO layer, prepared statements, PHPMailer Gmail SMTP, Docker + SQLite [CHANGELOG.md]
- v1.1 (2026-11-18): Fixed nginx sub-route 404 by bind-mounting code into both containers and symlinking /var/www/html/dbgenvoc -> /app [CHANGELOG.md]
- v1.2 (2026-11-18): Fixed PHP 8.3 undefined array key session warnings, added production php.ini (display_errors=Off), skipped unknown tables in import_from_mysql.py [CHANGELOG.md]
- v1.3 (2026-11-18): Fixed import_from_mysql.py positional INSERT column-order mismatch by parsing CREATE TABLE column order from MySQL dump [scripts/import_from_mysql.py]
- ANUBIS_COOKIE_SECURE=false and ANUBIS_COOKIE_PARTITIONED=false are currently set in .env for plain-HTTP LAN testing; switch both back to true behind HTTPS in production. [.env]
- Operational gotcha: On hosts with Docker CLI 29+ (min API 1.44) and Podman 4.9.x (API 1.41), raw docker commands fail; always use ./scripts/manage.sh. Whenever HTTP_PORT changes in .env, re-run parent infra/manage.sh sync-portals so nibmg-nginx does not keep proxying to a stale port. [scripts/manage.sh]
- Production cache-flush gotcha: after PHP/SEO template edits, restart dbgenvoc-app (OPcache validate_timestamps=0), restart dbgenvoc-nginx (refreshes app:9000 container IP), clear data/nginx-cache/fastcgi/* (30d persistent FastCGI cache), and restart dbgenvoc-anubis (flushes 24h in-memory... [data/nginx-cache/fastcgi]
- Network gotcha: outbound SMTP (ports 25/465/587 to smtp.gmail.com) is blocked/timed out at the institute firewall for both host and dbgenvoc-app, while outbound HTTPS (port 443) works. Forms save to users.sqlite and respond immediately, but DAC/applicant emails require either an IT firewall rule... [app/src/mailer.php]
- Merge: fix(contact,auth,anubis): fix CAPTCHA loading, db_close 500, and SMTP hang

## Key files
- `docker-compose.yml`
- `results.php`
- `app/public/results.php`
- `docker/nginx/default.conf`
- `contact.php`
- `app/src/mailer.php`
- `docker-compose.podman.yml`
- `scripts/manage.sh`
- `docker/anubis/botPolicies.yaml`
- `app/src/db.php`
- `CHANGELOG.md`
- `app/public/index.php`
- `docker/nginx/host-nginx-snippet.conf`
- `dbgenvoc.conf`
- `infra/manage.sh`
- `app/src/partials/seo-head.php`
- `import_from_mysql.py`
- `login.php`
- `register.php`
- `app/public/contact.php`

## Open questions
- None logged yet.
