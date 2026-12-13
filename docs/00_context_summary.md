# Context summary

Read this first. It is the one-page version of everything else in `docs/`.

## What the product is

Agentic DB Monitor is a desktop app for watching the health of MySQL and PostgreSQL databases and asking an AI agent why something is slow. The agent reads the database on its own through a fixed set of diagnostic tools. It can never change the database by itself: it can only propose a change, and a person approves or denies it.

## Who uses it

| User | What they need |
|---|---|
| Developer or DBA | See whether a database is healthy, find the cause of slow queries or connection pile-ups, apply a fix safely. |
| Lecturer or reviewer | Install the app on their own computer and check that it works without a server. |

## Main capabilities

1. **Projects**: saved connections to target databases, optionally through SSH and with SSL.
2. **Dashboard**: metrics collected every 5 minutes, compared against thresholds.
3. **Chat**: an agent that calls read-only diagnostic tools and streams its answer.
4. **Approvals**: every write the agent proposes waits here until a person decides.
5. **Schema scan**: a background job that finds tables without a primary key and foreign keys without an index.
6. **Desktop app**: NativePHP wraps the app as an installer with a tray menu, start at login and OS notifications.

## Stack

| Layer | Choice |
|---|---|
| Framework | Laravel 13, PHP 8.3+ |
| UI | Livewire 3, Flux, Blade, Tailwind 4 |
| AI | Prism (provider-agnostic), default provider: ITS LLM gateway, `qwen3:14b` |
| App database | SQLite (portable file); MySQL supported |
| Background work | Laravel queue, database driver, `ShouldQueue` jobs |
| Desktop | NativePHP Desktop (Electron) |
| Tests | PHPUnit, about 500 tests |

## Where to go next

| If you want to... | Read |
|---|---|
| Understand the system's parts | [01_architecture/high_level_design.md](01_architecture/high_level_design.md) |
| See the tables | [01_architecture/entity_relationship_diagram.md](01_architecture/entity_relationship_diagram.md) |
| Know what is in and out of scope | [01_architecture/system_assumptions_and_scope.md](01_architecture/system_assumptions_and_scope.md) |
| Know the rules the code enforces | [02_business_rules/business_rules.md](02_business_rules/business_rules.md) |
| Know what keeps the agent from damaging a database | [02_business_rules/security_model.md](02_business_rules/security_model.md) |
| Know how well the agent diagnoses, what it costs, and the alternatives | [05_evaluation/](05_evaluation/) |
| Know what the product must do | [03_product/product_requirements_document.md](03_product/product_requirements_document.md) |
| See how users move through it | [use-case/](use-case/) |
| Change these docs or the code | [04_sops/](04_sops/) |
