# Mounted into /etc/nginx/conf.d/dev-nocache.inc by docker-compose.dev.yml
# so dev refreshes never hit FastCGI cache or 30d browser asset cache.
set $force_skip_cache 1;
