# ADR 0012: Human Approval Gate for Every Write

## Status
**Accepted**

## Context & Problem Statement
The agents can suggest fixes such as `CREATE INDEX` or `OPTIMIZE TABLE`. An LLM can be wrong or be steered by text in the data it reads. A wrong write on a production database can lose data, so the agent must never change a target database on its own.

## Options Considered
1. **Read-only agent:** Safest, but the user has to copy every fix by hand.
2. **Auto-run "safe" categories:** Convenient, but "safe" is decided by the same model that may be wrong.
3. **Propose, then a human approves:** The agent's only write tool stores a proposal; a person approves or rejects it, and only then does the app run it.

## Decision Outcome
**Chosen Option: Propose, then a human approves**
`ProposeMutationTool` creates a `pending_actions` row and never runs SQL. The approval queue shows the statement and asks for confirmation in a dialog. `MutationExecutor` runs only `pending` actions and writes an `action_logs` entry for every decision. Proposals expire after 24 h.

## Consequences
### Positive
- **No write without a person:** the model has no path to execute SQL.
- **Full audit trail** in `action_logs`.
### Negative
- **Slower fixes:** every change waits for a person.
- **Approval fatigue** if the agent proposes too often.
