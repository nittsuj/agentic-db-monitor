# ADR 0002: Laravel (PHP) Backend Framework

## Status
**Accepted**

## Context & Problem Statement
The backend must store encrypted connection secrets, open runtime connections to arbitrary MySQL and PostgreSQL servers, call LLM providers with tool calling, run long jobs in the background, run scheduled tasks every few minutes, and expose a small authenticated API. It must also be packageable as a desktop app.

## Options Considered
1. **Go + Echo:** Fast and light, but no batteries for queues, scheduling, ORM, encryption or auth; all would be assembled by hand.
2. **Python + Django/FastAPI:** Strong AI ecosystem, but background work needs Celery and a broker, and desktop packaging is awkward.
3. **Laravel 13 (PHP 8.3+):** Queues, scheduler, Eloquent, encryption casts, notifications, Sanctum and runtime database connections are built in. NativePHP packages it as a desktop app.

## Decision Outcome
**Chosen Option: Laravel 13 on PHP 8.3+**
Laravel is the single runtime for the UI (ADR 0001), the API, the queue worker and the scheduler.

## Consequences
### Positive
- **Batteries included:** queue, scheduler, encryption, notifications and auth need no extra services.
- **Runtime connections:** `config()` plus `DB::purge()` let the app build and drop a connection per target database (ADR 0015).
- **One deployable:** the same code runs in Docker, on a dev machine and in the desktop app.
### Negative
- **Process per request:** PHP keeps no state between requests, so connection pools and long-lived tunnels are not an option (ADR 0015).
- **Heavier footprint than Go:** acceptable for a single-user desktop app.
