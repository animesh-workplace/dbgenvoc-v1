# #0006 Rootless Podman nginx failed with chown('/var/cache/nginx/client_temp', 101) Operation not permitted when NGINX_UID=0 and Permission denied when NGINX_UID=1000 without keep-id

- 2026-12-04T19:04:29Z `issue`: Rootless Podman nginx failed with chown('/var/cache/nginx/client_temp', 101) Operation not permitted when NGINX_UID=0 and Permission denied when NGINX_UID=1000 without keep-id [docker-compose.podman.yml]
- 2026-12-04T19:04:29Z `fix`: Added docker-compose.podman.yml overlay (userns_mode: keep-id on nginx and nginx-init, matching parent infra pattern) so rootless Podman runs nginx as host UID:GID without UID 0 chown(101); also capped worker_processes at 4 in docker/nginx/nginx.conf to stay under pids_limit: 64 on high-core servers. [docker-compose.podman.yml]
