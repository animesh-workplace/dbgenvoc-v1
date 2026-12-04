# dbGENVOC application image: hardened PHP-FPM 8.3 with the extensions the app needs.
# Served by the nginx container (see docker-compose.yml) - no Apache.
# Build with `docker compose build --pull --no-cache` to ensure the latest
# patched PHP 8.3 release (>= 8.3.36, fixing PHP2Shell CVE-2026-109618/109619).
FROM php:8.3-fpm

# Fail the build if the base image is vulnerable to PHP2Shell (CVE-2026-109618/109619).
RUN php -r 'if (version_compare(PHP_VERSION, "8.3.36", "<")) { fwrite(STDERR, "ERROR: PHP " . PHP_VERSION . " is below 8.3.36 (PHP2Shell fix)\n"); exit(1); }'

# pdo_sqlite (default DB), pdo_mysql (optional MySQL profile),
# gd + freetype (CAPTCHA image generation), intl not required.
RUN apt-get update && apt-get install -y --no-install-recommends \
        libsqlite3-dev \
        libpng-dev \
        libfreetype6-dev \
        libjpeg62-turbo-dev \
        sqlite3 \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo pdo_mysql pdo_sqlite gd opcache \
    && rm -rf /var/lib/apt/lists/*

# Application code (read-only for www-data) and DB schemas.
COPY --chown=root:root app/ /app/
COPY --chown=root:root schema/ /app-schema/
RUN chmod -R a-w /app /app-schema

# /data-ro holds the immutable 5.5 GB genomic SQLite DB (mounted :ro).
# /data-rw holds only the small writable users/feedback SQLite DB.
RUN mkdir -p /data-ro /data-rw \
    && chown root:root /data-ro && chmod 0555 /data-ro \
    && chown www-data:www-data /data-rw && chmod 0750 /data-rw

# Hardened production php.ini:
# - Disables file_uploads & session.upload_progress (blocks PHP2Shell vector)
# - Restricts filesystem access via open_basedir and disables shell exec functions
# - Hardens session cookies and caps memory/POST sizes
RUN printf '%s\n' \
        'display_errors=Off' \
        'log_errors=On' \
        'error_log=/proc/self/fd/2' \
        'error_reporting=E_ALL & ~E_DEPRECATED & ~E_STRICT' \
        'date.timezone=UTC' \
        'expose_php=Off' \
        'file_uploads=Off' \
        'session.upload_progress.enabled=Off' \
        'allow_url_fopen=Off' \
        'allow_url_include=Off' \
        'disable_functions=exec,passthru,shell_exec,system,proc_open,popen,pcntl_exec,dl,show_source,highlight_file,curl_exec,curl_multi_exec' \
        'open_basedir=/app:/app-schema:/data-ro:/data-rw:/tmp' \
        'memory_limit=256M' \
        'post_max_size=2M' \
        'max_input_vars=500' \
        'max_execution_time=120' \
        'session.save_path=/tmp' \
        'session.cookie_path=/dbgenvoc/' \
        'session.cookie_httponly=1' \
        'session.cookie_samesite=Lax' \
        'session.use_strict_mode=1' \
        'session.use_only_cookies=1' \
        'opcache.enable=1' \
        'opcache.memory_consumption=128' \
        'opcache.interned_strings_buffer=16' \
        'opcache.max_accelerated_files=4000' \
        'opcache.validate_timestamps=0' \
        > /usr/local/etc/php/conf.d/dbgenvoc.ini

# Hardened PHP-FPM pool: recycle workers frequently to limit cross-request
# state retention (CVE-2026-109619 defense-in-depth).
RUN printf '%s\n' \
        '[www]' \
        'pm.max_requests = 200' \
        'request_terminate_timeout = 180s' \
        'rlimit_files = 1024' \
        > /usr/local/etc/php-fpm.d/zz-dbgenvoc.conf

ENV DB_SCHEMA=/app-schema/dbgenvoc_sqlite.sql
ENV DB_USERS_SCHEMA=/app-schema/users_sqlite.sql

WORKDIR /app
EXPOSE 9000

USER www-data

HEALTHCHECK --interval=30s --timeout=5s --start-period=10s --retries=3 \
    CMD php -r '$s=@fsockopen("127.0.0.1",9000,$e,$m,2); if(!$s){exit(1);} fclose($s);'

CMD ["php-fpm"]
