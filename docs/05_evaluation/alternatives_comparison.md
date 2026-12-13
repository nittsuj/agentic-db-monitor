# Alternatives comparison

Why build this app instead of using an existing database monitoring tool. Unlike the rest of `docs/`, the claims about other products can't be checked in this repository. Each one was checked against the vendor's public site on the date in the **Checked** column. Check again before you rely on it.

## Options

| Option | Type | Engines | Hosting | Checked |
|---|---|---|---|---|
| Agentic DB Monitor (this app) | Desktop app, open code | MySQL, PostgreSQL | Runs on the user's machine; only the LLM call leaves it | — |
| pganalyze | Commercial SaaS | PostgreSQL | Vendor cloud (self-hosted option for enterprise) | *(fill in)* |
| Datadog Database Monitoring | Commercial SaaS, part of Datadog | MySQL, PostgreSQL, SQL Server, others | Vendor cloud, with an agent near the database | *(fill in)* |
| Percona Monitoring and Management (PMM) | Open source | MySQL, PostgreSQL, MongoDB | Self-hosted server | *(fill in)* |
| Manual: `EXPLAIN`, `pg_stat_statements`, `performance_schema` | Built into the engines | Any | None | — |

## Comparison against this project's needs

| Need | Why it matters here | This app | Hosted SaaS | PMM | Manual |
|---|---|---|---|---|---|
| Works offline as a desktop installer | Course constraint ([scope](../01_architecture/system_assumptions_and_scope.md#constraints)) | Yes (NativePHP) | No | No, needs a server | Yes |
| Plain-language diagnosis | The [PRD](../03_product/product_requirements_document.md#goal) targets developers without DBA experience | Yes, chat agent | Check each vendor | Check | No |
| Every write needs human approval | Core design decision (ADR 0012) | Yes, enforced (BR-AG-01) | Most only show suggestions and don't run writes | Shows advice; doesn't run writes | The person runs everything |
| Choice of LLM provider, including a local one | Lets the user keep data local | Yes (Prism, ADR 0006) | Vendor's choice | — | — |
| Long-term metric history | Not needed (assumption A7) | No, 48 hours | Yes | Yes | No |
| Cost for one developer | Student project | LLM tokens only ([cost model](llm_cost_model.md)) | Subscription | Free software, plus a server | Free |

## Conclusion

Existing tools are stronger at long-term monitoring and cover more engines. This app is built for a narrower case: one developer, on their own machine, who wants an explanation in plain language and a fix that never runs without their approval. If long-term history or team dashboards become requirements, use PMM or a SaaS tool for monitoring and keep this app for diagnosis.
