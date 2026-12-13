# ADR 0007: Laravel Migrations for Schema Management

## Status
**Accepted**

## Context & Problem Statement
The schema must build the same way on SQLite (desktop, tests) and MySQL (server), and change safely as features are added. Changes need to be reviewable in Git.

## Options Considered
1. **Hand-written SQL scripts:** Full control, but one script per engine and no record of which have run.
2. **External tool (Flyway, Atlas):** Strong versioning, but another runtime to ship and engine-specific SQL again.
3. **Laravel migrations + factories + seeders:** PHP schema builder that emits SQL for each engine, tracked in a `migrations` table.

## Decision Outcome
**Chosen Option: Laravel migrations, with factories and seeders**
Every table is created in `database/migrations`. Factories build test data; `DemoSeeder` fills a demo project. NativePHP runs pending migrations when the desktop app starts.

## Consequences
### Positive
- **One schema, two engines:** the same migrations run on SQLite and MySQL.
- **History in Git:** each change is a reviewed file.
- **Fast tests:** `RefreshDatabase` rebuilds the schema in memory.
### Negative
- **Lowest common denominator:** engine-specific features (check constraints, native enums) are avoided (ADR 0003).
- **Migrations never edited after release;** fixes need a new migration.
