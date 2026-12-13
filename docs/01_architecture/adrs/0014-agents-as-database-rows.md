# ADR 0014: Agents as Database Rows with a Tool Registry

## Status
**Accepted**


## Context & Problem Statement
The chat uses three specialised agents (`query-diagnostician`, `metric-analyzer`, `mutation-planner`). Their prompts get tuned often, and each agent should only see the tools it needs.

## Options Considered
1. **Hard-coded PHP classes:** Type-safe, but every prompt tweak is a code change.
2. **Prompt files on disk:** Easy to edit, but not editable inside the packaged desktop app.
3. **Agent rows + `AgentRegistry`:** Name, prompt and settings in an `agents` table; the registry maps each agent to its PHP tools.

## Decision Outcome
**Chosen Option: Agent rows with `AgentRegistry`**
Prompts live in the database and are seeded. Tools stay in PHP and are handed out only by `AgentRegistry`, so editing a row can change what an agent says but not what it can do.

## Consequences
### Positive
- **Tune prompts without a release.**
- **Capabilities stay in code review:** a row cannot grant itself a tool.
### Negative
- **Prompt changes are not versioned in Git** unless the seeder is updated too.
