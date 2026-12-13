# Documentation

Project documentation for Agentic DB Monitor. New here? Read [00_context_summary.md](00_context_summary.md).

```
docs/
├── 00_context_summary.md            One-page overview
├── 01_architecture/
│   ├── adrs/                        Architecture decision records
│   ├── entity_relationship_diagram.md
│   ├── high_level_design.md         Components, agent, background work
│   ├── infrastructure_scaling_plan.md
│   ├── schema_reconciliation_plan.md
│   └── system_assumptions_and_scope.md
├── 02_business_rules/
│   ├── business_rules.md            Every enforced rule, with code and test
│   └── security_model.md            Threats, controls and known gaps
├── 03_product/
│   └── product_requirements_document.md
├── 04_sops/
│   ├── documentation_governance_sop.md
│   └── git_best_practice_sop.md
├── 05_evaluation/
│   ├── diagnosis_benchmark.md       DBPA benchmark: method and results
│   ├── llm_cost_model.md
│   └── alternatives_comparison.md   This app vs. existing tools
├── use-case/
│   ├── use-case-diagram.md
│   ├── use-case-descriptions.md
│   ├── activity-diagrams.md
│   ├── sequence-diagrams.md
│   └── high-level-ui.md
├── AGENTS.md                        Instructions for AI coding agents
└── CLAUDE.md                        Points Claude Code to AGENTS.md
```

Diagrams are written in [Mermaid](https://mermaid.js.org) and render on GitHub and in most Markdown previews.

Keeping these docs correct is part of every change; see [04_sops/documentation_governance_sop.md](04_sops/documentation_governance_sop.md).
