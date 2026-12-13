# ADR 0015: Per-Request Connections to Target Databases

## Status
**Accepted**


## Context & Problem Statement
Each project points at a user's MySQL or PostgreSQL server, sometimes behind an SSH tunnel. Credentials are stored encrypted. A slow or dead server must not hang the app, and one project's connection must never be reused for another.

## Options Considered
1. **Static connections in `config/database.php`:** Simple, but needs a deploy per database and keeps secrets in config.
2. **Long-lived pool:** Fast, but PHP does not keep state between requests (ADR 0002).
3. **Build, use and purge per request:** `TargetConnectionManager` registers a named connection from the project's decrypted settings, runs the work, then purges it.

## Decision Outcome
**Chosen Option: Per-request connections via `TargetConnectionManager`**
Connections use a 5 s connect timeout and open an SSH tunnel when the project needs one. The connection is purged after use, so credentials never outlive the request.

## Consequences
### Positive
- **Isolation:** no connection is shared across projects.
- **Fails fast** on unreachable servers.
### Negative
- **Connect cost every time,** worse with SSH; acceptable for interactive use and 5-minute collection.
