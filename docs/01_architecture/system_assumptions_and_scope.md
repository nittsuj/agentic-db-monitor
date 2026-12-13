# System assumptions and scope

## In scope

- Monitoring **MySQL 8** and **PostgreSQL** databases that the user can reach, directly or through an SSH bastion.
- Diagnosis through a fixed set of read-only tools (see [high_level_design.md](high_level_design.md#the-agent)).
- Proposing a single SQL statement for a person to approve; running it only after approval.
- Metrics: connection pool use, slow queries per minute, and the other keys in `App\Enums\MetricKey`, kept for 48 hours.
- A schema scan for missing primary keys and unindexed foreign keys.
- A desktop app for Linux, Windows and macOS, and a Docker image for server use.
- A token-authenticated REST API for the chat (`/api/chat-ai`).

## Out of scope

- Other engines (SQL Server, Oracle, MongoDB, and so on).
- Running any SQL without a person's approval, including "safe" writes.
- Multi-statement changes, migrations or rollback plans. One proposal is exactly one statement.
- Long-term metric storage, dashboards over weeks, or exporting metrics to Prometheus or Grafana.
- Per-project permissions or teams (see the first assumption).
- Hosting the LLM. The app calls a provider; it does not run a model itself, except through a local Ollama the user installs.

## Assumptions

| # | Assumption | Consequence if wrong |
|---|---|---|
| A1 | Everyone who can sign in may see and use every project. Projects have no owner. | A shared server install would expose all connections to all users. Adding project ownership is a schema change. |
| A2 | The monitoring user on a target database should be read-only. The preflight check warns about write or admin privileges but does not block them. | An approved statement runs with whatever privileges the stored user has. |
| A3 | One person uses the desktop app at a time, so SQLite with one queue worker is enough. | Concurrent writers on SQLite would lock; a server install should use MySQL. |
| A4 | The LLM provider may not support function calling. | Handled: the chat continues without tools and says so. |
| A5 | Target databases are reachable within 5 seconds. Connections fail fast after that. | Slow networks show connection errors rather than hanging. |
| A6 | A threshold breach notifies all users, at most once per 15 minutes per threshold. | In a team install everyone gets every alert. |
| A7 | Metrics older than 48 hours have no value for diagnosis. | Older trends cannot be shown. |
| A8 | The app's own data is not sensitive beyond the encrypted secrets. Chat content is stored in plain text. | Anything pasted into chat is readable in the app database. |

## Constraints

- Must build with `php artisan native:build` into a standalone installer (course requirement).
- Must use SQLite as the portable local database (course requirement).
- Must run at least one heavy task through a `ShouldQueue` job and a queue worker (course requirement; done by `ScanDatabase`).
- Must keep at least 5 active Feature/Database tests (course requirement; there are about 500).
