# dbGENVOC — Database of Genomic Variants of Oral Cancer

Maintained, Dockerized, hardened **PHP-FPM + Nginx + Anubis + SQLite** upgrade of **dbGENVOC** (NIBMG).

## Architecture

```text
Host Nginx (/dbgenvoc)
   │  sets X-Real-IP, X-Forwarded-For, X-Forwarded-Proto
   ▼
Anubis (127.0.0.1:8080 -> :8923, Proof-of-Work bot protection)
   ▼
Internal Nginx (:80, webroot -> /app/public)
   ▼
PHP-FPM (:9000, read-only rootfs, no file uploads)
   ├── /data-ro/dbgenvoc.sqlite  (read-only genomic reference DB)
   └── /data-rw/users.sqlite     (isolated writable volume for users & feedback)
```

Key improvements over the legacy deployment:
- **Strict webroot boundary:** `app/public/` is the only directory exposed to Nginx; `app/src/` and `app/vendor/` are unreachable over HTTP.
- **Generalized D3 visualizations:** 20 legacy cohort-duplicated D3 scripts consolidated into 5 parameterized modules (`dom-helpers.js`, `variant-class.js`, `variant-type.js`, `snv-class.js`, `lollipop.js`).
- **Hardened containers:** read-only PHP-FPM and Nginx filesystems, dropped Linux capabilities, `no-new-privileges`, disabled PHP file uploads/shell functions, and Anubis PoW bot protection.
- **Zero-config database:** split read-only genomic + writable users/feedback **SQLite** setup.

---

## Prerequisites

- Docker & Docker Compose (`docker compose`)
- Host Nginx (for reverse-proxying `/dbgenvoc` and passing `X-Real-IP` to Anubis)
- Python (only if importing a SQL dump into SQLite)

---

## Quick Start

### 1. Configure Environment Variables
```bash
cp .env.example .env
# Edit .env with your Gmail SMTP credentials and Anubis settings
```

### 2. Provide the Genomic SQLite Database
Place the immutable genomic reference database at `data/dbgenvoc.sqlite` (mounted read-only at `/data-ro/dbgenvoc.sqlite`).

If you are migrating from an existing MySQL dump (`userdb.sql`):
```bash
# Convert MySQL dump -> SQLite
python3 scripts/import_from_mysql.py --dump userdb.sql --db data/dbgenvoc.sqlite

# Split writable user/feedback tables into a separate SQLite file
python3 scripts/split_sqlite_db.py --source data/dbgenvoc.sqlite --users-db data/users.sqlite
```

### 3. Build & Start the Stack
```bash
docker compose up -d --build
```

Verify all 3 containers (`app`, `nginx`, `anubis`) are running:
```bash
docker compose ps
```

### 4. Configure Host Nginx Reverse Proxy
Add the `location /dbgenvoc` block from [docker/nginx/host-nginx-snippet.conf](docker/nginx/host-nginx-snippet.conf) inside your host Nginx `server { ... }` block:

```nginx
location /dbgenvoc {
    proxy_pass http://127.0.0.1:8080;
    proxy_http_version 1.1;

    proxy_set_header Host $host;
    proxy_set_header X-Real-IP $remote_addr;
    proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    proxy_set_header X-Forwarded-Proto $scheme;

    proxy_read_timeout 300s;
    proxy_send_timeout 300s;
    proxy_buffering on;
    proxy_buffers 16 32k;
    proxy_buffer_size 64k;
    client_max_body_size 32m;
}
```

Validate and reload host Nginx:
```bash
sudo nginx -t && sudo systemctl reload nginx
```

Open `https://your-domain/dbgenvoc/` (or `http://localhost/dbgenvoc/` locally).

---

## Environment Variables Reference

All configuration lives in `.env` (copied from `.env.example`).

### Database
| Variable | Required | Default | Description & How to Get |
|---|---|---|---|
| `DB_DRIVER` | Yes | `sqlite` | Database driver (`sqlite`). |
| `DB_PATH` | Yes | `/data-ro/dbgenvoc.sqlite` | Container path to the read-only genomic SQLite DB. Keep default for Docker. |
| `DB_USERS_PATH` | Yes | `/data-rw/users.sqlite` | Container path to the writable users/feedback SQLite DB. Keep default for Docker. |

### Gmail SMTP (Registration & Contact Emails)
Used by `app/src/mailer.php` (PHPMailer) to notify the Data Access Committee (DACO) and send registration confirmations. If left blank, the portal still runs and logs a soft warning instead of failing requests.

| Variable | Required | Default | Description & How to Get |
|---|---|---|---|
| `GMAIL_USERNAME` | For email | *(empty)* | Full Gmail address used to send notifications (e.g. `portal@gmail.com`). |
| `GMAIL_APP_PASSWORD` | For email | *(empty)* | 16-character **Google App Password** (not your normal Gmail password). **How to get:** Go to [Google Account → Security](https://myaccount.google.com/security) → enable **2-Step Verification** → open **App passwords** → create a password for "Mail" and paste the 16-character code without spaces. |
| `GMAIL_FROM_NAME` | Optional | `dbGENVOC` | Display name in outgoing emails. |
| `DAC_EMAIL` | Optional | `dbgenvoc-daco@nibmg.ac.in` | Comma-separated recipient emails for DAC notifications and contact form feedback. |

### Serving & Anubis (Bot Protection)
| Variable | Required | Default | Description & How to Get |
|---|---|---|---|
| `HTTP_PORT` | Optional | `8080` | Loopback port (`127.0.0.1:<HTTP_PORT>`) Anubis binds to. Must match `proxy_pass` in host Nginx. |
| `ANUBIS_BASE_PREFIX` | Yes | `/dbgenvoc` | Sub-route prefix so Anubis assets stay under `/dbgenvoc/.within.website/`. |
| `ANUBIS_DIFFICULTY` | Optional | `4` | Proof-of-work difficulty (`4` = ~1–2s in browser; increase to `5` under heavy bot load). |
| `ANUBIS_SERVE_ROBOTS_TXT` | Optional | `true` | Serves a `robots.txt` blocking AI scrapers. |
| `ANUBIS_OG_PASSTHROUGH` | Optional | `true` | Allows social/OpenGraph metadata previews through. |
| `ANUBIS_COOKIE_EXPIRATION_TIME` | Optional | `168h` | How long a solved PoW cookie remains valid (`168h` = 7 days). |
| `ANUBIS_COOKIE_DOMAIN` | Optional | *(empty)* | Production hostname (e.g. `research.nibmg.ac.in`). Leave empty for automatic host matching. |
| `ANUBIS_COOKIE_SECURE` | Optional | `true` | Keep `true` in production behind HTTPS. Set to `false` **only** when testing over plain HTTP on a LAN IP (e.g. `http://10.x.x.x/dbgenvoc/`). |
| `ANUBIS_COOKIE_PARTITIONED` | Optional | `true` | CHIPS partitioned cookie flag. Keep `true` behind HTTPS; set to `false` for plain-HTTP LAN testing. |
| `ANUBIS_ED25519_PRIVATE_KEY_HEX` | Recommended (prod) | *(random)* | 64-character hex Ed25519 key so Anubis JWT cookies survive container restarts. **How to generate:** run `openssl rand -hex 32` and paste the output. |

---

## Project Layout

```text
dbgenvoc_v1/
├── Dockerfile                        # Hardened PHP-FPM image
├── docker-compose.yml                # app + nginx + anubis
├── .env.example                      # Environment template
├── docker/nginx/
│   ├── default.conf                  # Internal container Nginx config + 301 legacy redirects
│   └── host-nginx-snippet.conf       # Reverse proxy snippet for host Nginx
├── data/                             # SQLite database files (gitignored)
├── schema/                           # SQLite DDL schemas
├── scripts/                          # DB import/split utilities & codebase memory indexer
└── app/
    ├── src/                          # Private PHP backend (outside webroot)
    │   ├── config.php
    │   ├── db.php
    │   ├── mailer.php
    │   └── partials/
    │       ├── head-assets.php       # Shared CSS/JS head bundle for results.php
    │       └── navbar.php            # Shared top navigation bar
    ├── vendor/                       # Bundled PHPMailer
    └── public/                       # Nginx webroot (/dbgenvoc -> /app/public)
        ├── index.php                 # Home & search page
        ├── results.php               # Variant tables & D3 visualizations
        ├── help.php
        ├── contact.php
        ├── auth/                     # login, logout, register, register-success, verify, reset-password, captcha
        ├── api/                      # search-genes, search-pathways, search-samples
        └── assets/
            ├── img/                  # dbgenvoc.png, nibmg.png
            ├── fonts/                # BRADHITC.TTF (CAPTCHA font)
            ├── css/                  # barplot.css + vendor/
            └── js/
                ├── charts/           # 5 generalized D3 modules (dom-helpers, snv-class, variant-type, variant-class, lollipop)
                └── vendor/           # jQuery, Bootstrap, DataTables, Lodash, D3, Chart.js, pdfmake
```

---

## Troubleshooting

- **Anubis `500 Internal Server Error` (`X-Real-IP header is not set`):**
  You are hitting port `8080` directly instead of going through host Nginx. Access the site through host Nginx (`http://localhost/dbgenvoc/` or `https://your-domain/dbgenvoc/`), which injects `X-Real-IP`.
- **Anubis says "Your browser is configured to disable cookies":**
  Happens when accessing over plain `http://` on a LAN IP (e.g. `http://<LAN-IP>/dbgenvoc/`) while `ANUBIS_COOKIE_SECURE=true`. Either use `http://localhost/dbgenvoc/`, enable HTTPS, or temporarily set `ANUBIS_COOKIE_SECURE=false` and `ANUBIS_COOKIE_PARTITIONED=false` in `.env` and run `docker compose up -d anubis`.
- **Verify container health & PHP syntax:**
  ```bash
  docker compose logs --tail=50 app nginx anubis
  docker compose exec -T app sh -c 'find /app/public /app/src -name "*.php" -exec php -l {} +'
  ```
