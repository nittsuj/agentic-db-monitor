# Architecture Decision Records

This folder records the main technical decisions behind Agentic DB Monitor: the tech stack (0001–0011) and the core software design (0012–0016).

> **What is an ADR?** A short document that captures one important decision, the options that were weighed, and the consequences of the choice. ADRs are not edited once accepted; a new ADR supersedes an old one.

## Index

| ADR | Title | Status | Depends On |
|---|---|---|---|
| [0001](0001-livewire-frontend.md) | Livewire + Blade Frontend | Accepted | 0002 |
| [0002](0002-laravel-backend.md) | Laravel (PHP) Backend Framework | Accepted | – |
| [0003](0003-sqlite-database.md) | SQLite as the Application Database | Accepted | 0002 |
| [0004](0004-session-auth-and-sanctum.md) | Session Auth for the UI, Sanctum Tokens for the API | Accepted | 0002 |
| [0005](0005-tailwind-flux-ui.md) | Tailwind CSS + Flux UI with Custom Design Tokens | Accepted | 0001 |
| [0006](0006-prism-llm-integration.md) | Prism as the LLM Integration Layer | Accepted | 0002 |
| [0007](0007-laravel-migrations.md) | Laravel Migrations for Schema Management | Accepted | 0003 |
| [0008](0008-database-queue-and-scheduler.md) | Database Queue and Scheduler for Background Work | Accepted | 0003 |
| [0009](0009-nativephp-desktop.md) | NativePHP (Electron) for Desktop Distribution | Accepted | 0002, 0008 |
| [0010](0010-docker-deployment.md) | Docker Compose for Server Deployment | Proposed | 0002 |
| [0011](0011-phpunit-testing.md) | PHPUnit Feature Tests with Faked LLM Calls | Accepted | 0001, 0006 |
| [0012](0012-human-approval-gate.md) | Human Approval Gate for Every Write | Accepted | 0006 |
| [0013](0013-single-statement-classifier.md) | One Statement per Proposal, Checked by a Classifier | Accepted | 0012 |
| [0014](0014-agents-as-database-rows.md) | Agents as Database Rows with a Tool Registry | Accepted | 0006 |
| [0015](0015-per-request-target-connections.md) | Per-Request Connections to Target Databases | Accepted | 0002 |
| [0016](0016-uuid-primary-keys.md) | UUID Keys for Domain Records | Accepted | 0007 |

## Dependency Graph

```mermaid
graph TD
    A2[0002 Laravel] --> A1[0001 Livewire]
    A2 --> A3[0003 SQLite]
    A2 --> A4[0004 Auth]
    A2 --> A6[0006 Prism]
    A2 --> A10[0010 Docker]
    A2 --> A15[0015 Target connections]
    A1 --> A5[0005 Tailwind + Flux]
    A3 --> A7[0007 Migrations]
    A3 --> A8[0008 Queue]
    A2 --> A9[0009 NativePHP]
    A8 --> A9
    A1 --> A11[0011 Testing]
    A6 --> A11
    A6 --> A12[0012 Approval gate]
    A12 --> A13[0013 Classifier]
    A6 --> A14[0014 Agent registry]
    A7 --> A16[0016 UUIDs]
```

## Glossary

| Term | Meaning |
|---|---|
| Target database | A user's MySQL or PostgreSQL server that the app monitors. |
| App database | The app's own SQLite (or MySQL) database. |
| Project | A saved connection profile for one target database. |
| Proposal | A `pending_actions` row: one SQL write waiting for a human decision. |
| Agent | A seeded row with a prompt; its tools come from `AgentRegistry`. |
| Tool | A PHP class the LLM may call (read-only diagnostics or `ProposeMutationTool`). |

## Related Documents

- [High-level design](../high_level_design.md)
- [Entity relationship diagram](../entity_relationship_diagram.md)
- [Infrastructure scaling plan](../infrastructure_scaling_plan.md)
- [Business rules](../../02_business_rules/business_rules.md)
