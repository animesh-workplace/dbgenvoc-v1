# dbGENVOC (maintained) - Changelog

All notable changes to the maintained codebase. The UI never changes between
versions; every entry is server-side only.

Format: `vX.Y` - date - summary. Zips: `dbgenvoc-maintained-vX.Y.zip` (live
app) and `dbgenvoc-maintained-with-old-vX.Y.zip` (app + `old/` archive).

## v1.3 - 2026-11-18 - importer: column-order remapping (data mismatch fix)

- scripts/import_from_mysql.py now parses each table's `CREATE TABLE`
  statement from the MySQL dump and uses its column order for positional
  `INSERT INTO t VALUES (...)` rows, remapping values into the SQLite
  schema's column order.
- Why: when the original MySQL table's column order differs from the SQLite
  schema, positional inserts silently put values in the wrong columns
  (e.g. `variant_class` empty, SNV-class charts blank for genes like FAT1).
- Column-list inserts (`INSERT INTO t (a,b) VALUES ...`) are unaffected.

## v1.2 - 2026-11-18 - session warnings, error display, importer fixes

- Fixed PHP 8 "Undefined array key" warnings that printed into pages:
  - `isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] == true` replaced
    with `!empty($_SESSION["loggedin"])` in 9 pages (home, index, login,
    register, registration, contact, help, reset-password1, result).
  - `$_SESSION['pathway']` read inside a JS comment in home.php/index.php (the
    PHP block executed even though the JS was commented out) - now `?? ''`.
  - `$_SESSION["load"]` reads in result.php before first set - now `?? 0`.
  - `$_SESSION['code']` (captcha) reads in login/register/contact - now `?? ''`.
- Dockerfile: added production php.ini (`display_errors=Off`, `log_errors=On`,
  error_log to container stdout) so warnings go to `docker compose logs app`,
  never to the browser.
- scripts/import_from_mysql.py:
  - Tables in the MySQL dump that are not in the SQLite schema are now skipped
    with a summary (previously crashed with `near ")": syntax error`).
  - `INSERT INTO t (col1,col2) VALUES ...` (column-list form) is now parsed;
    unknown columns are dropped with a note and values reordered to match.

## v1.1 - 2026-11-18 - nginx sub-route fix

- Fixed container nginx 404 on every request:
  - `try_files` inside nested locations ignored the parent `alias`, so PHP
    requests 404ed.
  - `/app` existed only in the php-fpm container, so static files could never
    be served.
- New approach: code is bind-mounted into BOTH containers
  (`./dbgenvoc:/app`), and the nginx docroot gets a symlink
  `/var/www/html/dbgenvoc -> /app` created by the nginx container command.
  No alias, no nested-location traps.
- docker-compose.yml: app and nginx services updated accordingly.

## v1.0 - 2026-11-18 - initial maintained release

- Cleanup: 213 -> 81 live files; everything else preserved under `old/`
  (dated page variants, unused D3 scripts, unused local Bootstrap copies,
  debug scripts, outer dbCARES landing page, unreferenced AJAX endpoints).
- Database layer: single shared PDO connection per request (`app/db.php`),
  env-based config (`app/config.php`), duplicate `COUNT(*)` queries removed,
  per-gene uniprot N+1 loop replaced with single `IN (...)` queries,
  case-insensitive lookups on both drivers (`DB_CI` + NOCASE indexes).
- Index DDL: `schema/indexes_mysql.sql` (existing MySQL) and
  `schema/dbgenvoc_sqlite.sql` (SQLite, auto-created on first run).
- SQL hardening: prepared statements in autocomplete endpoints, login,
  password reset, registration, verify, contact.
- Gmail SMTP: PHPMailer (bundled under `vendor/`), `app/mailer.php`;
  DAC committee notified on new registrations and contact feedback;
  applicants get a confirmation. Replaces `shell_exec(python ...)` and
  `mail()`. Credentials via `.env` (GMAIL_USERNAME, GMAIL_APP_PASSWORD,
  DAC_EMAIL). Mail failures log and never break pages.
- Docker: php:8.3-fpm + nginx (no Apache), docker-compose with SQLite default
  and optional MySQL profile; host-nginx snippet for the /dbgenvoc sub-route.
- captcha.php: watermark block no longer crashes when the old server's
  sample.png/temp.png are absent (login captcha rendered 500 before).
- scripts/import_from_mysql.py: MySQL dump/CSV -> SQLite importer.
