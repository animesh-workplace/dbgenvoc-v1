# #0004 Production docker compose up failed with: container dbgenvoc-app had unexpected health status "" when built with docker-container/OCI driver

- 2026-12-04T18:48:02Z `issue`: Production docker compose up failed with: container dbgenvoc-app had unexpected health status "" when built with docker-container/OCI driver [docker-compose.yml]
- 2026-12-04T18:48:02Z `fix`: Added explicit healthcheck: block to app service in docker-compose.yml so condition: service_healthy does not rely on Dockerfile HEALTHCHECK (which OCI/docker-container builders strip). [docker-compose.yml]
