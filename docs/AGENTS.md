# docs/ for agents

These docs describe the code as it is. The code is the source of truth; when a doc disagrees with it, fix the doc.

## Reading

Start at [00_context_summary.md](00_context_summary.md), then follow its table to the one doc your task needs.

- **Changing behaviour** (a limit, permission, timeout, retention or validation): look up the rule's ID in [02_business_rules/business_rules.md](02_business_rules/business_rules.md) first. Its row names the enforcing code and the test.
- **Changing a table**: [01_architecture/entity_relationship_diagram.md](01_architecture/entity_relationship_diagram.md), and [schema_reconciliation_plan.md](01_architecture/schema_reconciliation_plan.md) for known inconsistencies.
- **Making a technical decision**: [01_architecture/adrs/](01_architecture/adrs/).

## Writing

Update the affected doc in the same change as the code, following [04_sops/documentation_governance_sop.md](04_sops/documentation_governance_sop.md). Done means every claim you wrote can be found in the code, config or tests.

- Business rules: keep IDs stable; retire a rule by marking it *Retired*.
- ADRs: append-only; supersede with a new numbered ADR.
- Diagrams: Mermaid in Markdown.
- Requirement status in the PRD: *Done* only once merged and tested.

## Git

Edit the working tree only. The user stages and commits. Propose atomic commits, each with a one-line message, as described in [04_sops/git_best_practice_sop.md](04_sops/git_best_practice_sop.md).
