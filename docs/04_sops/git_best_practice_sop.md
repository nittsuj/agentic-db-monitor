# Git best practice SOP

How changes get into this repository.

## Branches

- Never commit to `main` directly. Every change starts on its own branch from an up-to-date `main`.
- Name the branch after the kind of change and what it does:

| Prefix | For | Example |
|---|---|---|
| `feat/` | A new feature | `feat/nativephp-desktop` |
| `fix/` | A bug fix | `fix/approval-dialog-root` |
| `style/` | Visual or copy changes, no behaviour change | `style/ui-consistency` |
| `docs/` | Documentation only | `docs/requirements-gathering` |
| `chore/` | Tooling, config, dependencies | `chore/sqlite-env-example` |
| `refactor/` | Code structure, no behaviour change | `refactor/split-collect-metrics` |

- One branch covers one concern. If a change is unrelated to the branch, it goes on its own branch.

## Commits

- **Atomic.** One logical change per commit. A reviewer should be able to read, revert or cherry-pick it on its own.
- **Small.** As a guide, about 5 files. More is fine when the files really are one change (a migration, its model and its test).
- **Green.** The test suite passes after every commit, not only at the end of the branch. Commit code together with the test that covers it.
- **One-line message.** A single sentence in the imperative that says what the commit does: `Add display labels for database drivers and threshold operators`. No body.
- **Split mixed files** with `git add -p`, so each commit only holds its own hunks.
- **Never commit** `.env`, credentials, `database/*.sqlite`, `nativephp/` build output, or `public/build`.

## Before opening a pull request

```bash
php artisan test          # whole suite passes
vendor/bin/pint --test    # code style
npm run build             # assets compile
git log --oneline main..  # every commit is atomic and has a one-line message
```

## Pull requests

- One pull request per branch.
- The description says what changed, why, and how to test it. Use the repository's PR template.
- Update the docs affected by the change in the same pull request (see [documentation_governance_sop.md](documentation_governance_sop.md)).
- Merge only when the checks pass and a reviewer has approved.

## AI assistants

AI coding assistants edit the working tree only. A person stages, writes the commit message and commits. The assistant may propose the commit split and the messages.
