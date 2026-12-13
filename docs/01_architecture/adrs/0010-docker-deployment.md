# ADR 0010: Docker Compose for Server Deployment

## Status
**Proposed** (CI pipeline not yet in place)

## Context & Problem Statement
Besides the desktop app, the app can run on a shared machine for a team. That install needs PHP 8.4, built front-end assets and a MySQL database, set up the same way every time.

## Options Considered
1. **Manual install on the host:** No container overhead, but PHP extensions and Node versions drift between machines.
2. **Laravel Sail:** Good for development, not meant for deployment.
3. **Multi-stage Dockerfile + `compose.yaml`:** A Composer stage, a `node:22-alpine` asset stage and a slim `php:8.4-cli` runtime, plus a MySQL service.

## Decision Outcome
**Chosen Option: Multi-stage Dockerfile with Docker Compose**
`compose.yaml` runs `app` and `mysql`. The app port is bound to `127.0.0.1:8000`, so it is not exposed to the network without a reverse proxy. A CI workflow (tests, Pint, image build) is proposed but there is no `.github/workflows` yet.

## Consequences
### Positive
- **Reproducible:** same PHP, extensions and assets everywhere.
- **Small runtime image:** build tools stay in earlier stages.
- **Safe default:** localhost-only binding.
### Negative
- **No CI yet:** tests and style checks run only on developer machines.
- **Single container runs everything;** scaling out needs separate worker and scheduler containers (see [../infrastructure_scaling_plan.md](../infrastructure_scaling_plan.md)).
