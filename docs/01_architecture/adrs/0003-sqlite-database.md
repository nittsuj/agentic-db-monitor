# ADR 0003: SQLite as the Application Database

## Status
**Accepted**

## Context & Problem Statement
The app stores its own data (users, projects, chats, metrics, approvals). The course requires a desktop build a lecturer can install and run with nothing else installed, using a portable SQLite database. The app first used MySQL through Docker.

## Options Considered
1. **MySQL 8:** Good concurrency and the original choice, but needs a running server, which a desktop install cannot assume.
2. **PostgreSQL:** Same problem as MySQL for a desktop install.
3. **SQLite:** A single file, no server, bundled with PHP. Laravel supports it fully, and the test suite already ran on in-memory SQLite.

## Decision Outcome
**Chosen Option: SQLite by default, MySQL still supported**
`.env.example` sets `DB_CONNECTION=sqlite`. The MySQL settings stay in the file, commented out, and `compose.yaml` still runs a MySQL service for server installs. Cache, sessions and the queue use the `database` driver, so no other service is needed.

## Consequences
### Positive
- **Zero setup:** the desktop app's data is one file in the user's app data folder.
- **Portable tests:** the suite runs on in-memory SQLite.
### Negative
- **One writer at a time:** fine for one user; a shared server should switch to MySQL (see [../infrastructure_scaling_plan.md](../infrastructure_scaling_plan.md)).
- **No native enums or check constraints:** status values are checked by PHP enums only.
