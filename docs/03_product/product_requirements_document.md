# Product requirements document

## Problem

When a database slows down, finding the cause means knowing which system views to query, running them by hand, and reading raw output. A wrong fix (a dropped index, a long `ALTER`) can make things worse. Developers without DBA experience either guess or wait for help.

## Goal

Let a developer find out whether a database is healthy, and why it is not, in plain language, and apply a fix without the risk of the tool changing anything on its own.

## Success measures

| Measure | Target |
|---|---|
| Diagnostic accuracy on the DBPA benchmark (`php artisan dbpa:benchmark`) | Reported per scenario; no regression between releases |
| Writes executed without approval | 0 (enforced, see BR-AG-01 and BR-AG-05) |
| Time from opening the app to seeing overall health | One page load: the dashboard status line |
| Installer builds with `php artisan native:build` | Every release |

## Users

See [../00_context_summary.md](../00_context_summary.md#who-uses-it).

## Requirements

Priority: **Must** is needed for the course submission; **Should** is expected; **Could** is a later improvement.

### Monitoring

| ID | Requirement | Priority | Status |
|---|---|---|---|
| FR-01 | Save connections to MySQL and PostgreSQL databases, with optional SSH bastion and SSL. | Must | Done |
| FR-02 | Check a connection before saving, and warn when the user has write or admin privileges. | Should | Done |
| FR-03 | Collect key metrics every 5 minutes for each active project. | Must | Done |
| FR-04 | Let the user set thresholds per metric and show breaches on the dashboard. | Must | Done |
| FR-05 | Show overall status first on the dashboard: all normal, or which metrics breach. | Should | Done |
| FR-06 | Notify when a threshold is breached, at most once per 15 minutes. | Should | Done (database notification) |
| FR-07 | Show metric trends over 5 minutes to 48 hours. | Should | Done |

### Diagnosis

| ID | Requirement | Priority | Status |
|---|---|---|---|
| FR-10 | Chat with an agent about the active project's database. | Must | Done |
| FR-11 | The agent runs read-only diagnostic tools on its own. | Must | Done |
| FR-12 | Replies stream in as they are written. | Should | Done |
| FR-13 | Show code from the reply in a highlighted side panel. | Could | Done |
| FR-14 | Keep chat history per user and per project, with the tools each reply used. | Should | Done |
| FR-15 | Keep working, without tools, on providers that do not support function calling. | Should | Done |
| FR-16 | Show each tool call live in the chat: name, running state, result. | Could | Planned |

### Changes

| ID | Requirement | Priority | Status |
|---|---|---|---|
| FR-20 | The agent can propose one SQL statement; it never runs it. | Must | Done |
| FR-21 | A person approves or denies each proposal, seeing the exact command and target database. | Must | Done |
| FR-22 | Proposals expire after 24 hours. | Should | Done |
| FR-23 | Every decision is kept in an audit log that survives deleting the project. | Must | Done |
| FR-24 | Approve or deny a proposal from inside the chat. | Could | Planned |

### Background work and desktop

| ID | Requirement | Priority | Status |
|---|---|---|---|
| FR-30 | Run the schema scan as a queued job and show its progress. | Must | Done |
| FR-31 | Build a standalone installer with `php artisan native:build`. | Must | Done (Linux AppImage verified) |
| FR-32 | Use SQLite as the portable app database. | Must | Done |
| FR-33 | Tray menu with shortcuts to the main pages. | Could (A+) | Done |
| FR-34 | OS notification with sound when a background scan finishes. | Could (A+) | Done |
| FR-35 | Start the app automatically after login. | Could (A+) | Done (macOS and Windows through Electron, Linux through an XDG autostart file) |
| FR-36 | Syntax highlighting in the code panel. | Could (A+) | Done |

### Access and API

| ID | Requirement | Priority | Status |
|---|---|---|---|
| FR-40 | Sign in, register and reset password. | Must | Done |
| FR-41 | REST API for chat with token login and rate limits. | Should | Done |

## Non-functional requirements

| ID | Requirement |
|---|---|
| NFR-01 | Secrets (database passwords, SSH keys, API keys) are encrypted at rest. |
| NFR-02 | A target that does not answer within 5 seconds fails fast with a readable error. |
| NFR-03 | The UI meets WCAG 2.2 AA contrast (4.5:1 for text) and has visible keyboard focus. |
| NFR-04 | The desktop app works offline, apart from the LLM provider: fonts and assets are bundled. |
| NFR-05 | At least 5 active Feature/Database tests; the suite passes before every merge. |

## Out of scope

See [../01_architecture/system_assumptions_and_scope.md](../01_architecture/system_assumptions_and_scope.md#out-of-scope).
