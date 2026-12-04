# #0005 Rootless nginx failed with Permission denied on /var/cache/nginx/client_temp and /var/log/nginx/error.log on fresh/prod servers when bind mounts were root-owned or UID differed

- 2026-12-04T18:56:34Z `issue`: Rootless nginx failed with Permission denied on /var/cache/nginx/client_temp and /var/log/nginx/error.log on fresh/prod servers when bind mounts were root-owned or UID differed [docker-compose.yml]
- 2026-12-04T18:56:35Z `fix`: Added one-shot nginx-init service in docker-compose.yml (depends_on: service_completed_successfully) to create all nginx cache/temp/log subdirs and chown them to NGINX_UID:NGINX_GID before rootless dbgenvoc-nginx starts; documented NGINX_UID/NGINX_GID in .env.example. [docker-compose.yml]
