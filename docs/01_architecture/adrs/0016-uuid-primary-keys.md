# ADR 0016: UUID Keys for Domain Records

## Status
**Accepted**


## Context & Problem Statement
Domain records (projects, chats, proposals, scans, metrics) appear in URLs and Livewire payloads. Sequential ids leak counts and make guessing other users' records easy. Framework tables expect integer ids.

## Options Considered
1. **Auto-increment everywhere:** Smallest and fastest, but guessable.
2. **UUIDs everywhere:** Uniform, but fights framework defaults for users and jobs.
3. **UUIDs for domain tables, integers for framework tables:** `HasUuids` on domain models; users, agents, jobs, cache and sessions keep integer ids.

## Decision Outcome
**Chosen Option: UUIDs for domain tables only**
Queries are always scoped by `project_id` (or `user_id`) as well as the key, and those columns are indexed, so a known UUID alone does not grant access.

## Consequences
### Positive
- **Ids are not guessable** in URLs and payloads.
- **Framework stays default** for its own tables.
### Negative
- **Larger indexes** than integers; negligible at this data size.
- **Two key styles** to remember when writing foreign keys.
