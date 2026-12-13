# Documentation governance SOP

How the files in `docs/` are kept correct.

## Principles

1. **Docs describe the code as it is.** If the code and a doc disagree, the doc is wrong until proven otherwise. Fix it.
2. **One fact, one place.** Link to the place that owns a fact rather than copying it. For example, rule details live in `business_rules.md`; other docs link to the rule ID.
3. **Written for the reader.** Plain language, short sentences, tables for anything that has columns. No marketing tone.

## Who owns what

| Folder | Owns | Update when |
|---|---|---|
| `00_context_summary.md` | The one-page overview | The product's purpose, users, stack or main capabilities change |
| `01_architecture/` | How the system is built | A component, table, job, deployment mode or major dependency changes |
| `01_architecture/adrs/` | Decisions and their reasons | A significant technical decision is made or reversed |
| `02_business_rules/` | Rules the code enforces, and the security model | A validation, limit, permission, timeout or retention rule changes, or a new threat or control appears |
| `03_product/` | What the product must do | A requirement is added, dropped, or its status changes |
| `04_sops/` | How we work | The team agrees on a new way of working |
| `05_evaluation/` | Benchmark results, cost and alternatives | A release is made, the provider changes, or an alternative is re-checked |
| `use-case/` | How users move through the app | A page, flow or actor changes |

## Rules

- **Same pull request.** A code change that makes a doc wrong updates that doc in the same pull request. Reviewers check this.
- **ADRs are append-only.** Do not edit an accepted ADR. Supersede it with a new one.
- **Business rule IDs are stable.** Never renumber. Retire a rule by marking it *Retired*, with the date and the reason.
- **Requirement status is honest.** Mark a requirement Done only when it is merged and tested.
- **Diagrams are text.** Use Mermaid in Markdown so diagrams are diffable and reviewable. No binary images of diagrams.
- **File names** use `snake_case.md` in numbered folders and `kebab-case.md` in `use-case/` and `adrs/`, matching what is there.

## Review checklist

- [ ] Every claim can be checked in the code, config or tests.
- [ ] Links resolve.
- [ ] Mermaid diagrams render (paste them into a Mermaid preview if unsure).
- [ ] New rules have an ID, an enforcement location and a test.
- [ ] Nothing secret: no real hosts, passwords, keys or personal data.

## Periodic check

Before each release, read `00_context_summary.md`, `business_rules.md` and the PRD's status column against the code, and fix what has drifted.
