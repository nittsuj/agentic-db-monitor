# ADR 0013: One Statement per Proposal, Checked by a Classifier

## Status
**Accepted**


## Context & Problem Statement
A proposal shown as `CREATE INDEX ...;` could hide `; DROP TABLE users` after it. The diagnostic tools must also stay read-only. Both need a reliable way to tell what a SQL string does.

## Options Considered
1. **Trust the model's label:** No code, but the label can be wrong or manipulated.
2. **Full SQL parser per engine:** Exact, but heavy and engine-specific.
3. **Conservative classifier:** Strip comments and string literals, reject more than one statement, then classify by leading keyword; anything unknown is treated as a write.

## Decision Outcome
**Chosen Option: Conservative classifier (`StatementClassifier`)**
Diagnostic tools accept only statements classified as reads. `ProposeMutationTool` and `MutationExecutor` reject input with more than one statement, so what the user approves is exactly what runs.

## Consequences
### Positive
- **What you see is what runs.**
- **Fails closed:** unknown statements count as writes.
### Negative
- **False rejections:** some valid multi-step fixes must be split into several proposals.
