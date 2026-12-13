# Schema reconciliation plan

Places where the schema has grown inconsistent, and how to bring it back in line. Each item is independent and can be its own migration and pull request.

## 1. Two ways to log a chat

| Table | Written by | Holds |
|---|---|---|
| `chat_sessions` + `chat_messages` + `tool_execution_logs` | Livewire chat (`/chat`) | Full conversations, tool calls per message |
| `ai_chat_logs` | REST API (`/api/chat-ai`) | One row per prompt: response, tokens, latency, status |

The two overlap: both store a prompt and a reply. Only `ai_chat_logs` stores tokens and latency; only `chat_messages` stores tool calls.

**Plan:** keep both for now, because they answer different questions (conversation history versus API usage). Add `prompt_tokens`, `completion_tokens` and `latency_ms` to the assistant message's `meta` in the Livewire chat, so usage can be reported for both paths from one query. Revisit merging when the API needs conversation history.

## 2. Mixed primary keys

Domain tables use UUIDs. `users`, the three agent tables, `ai_chat_logs` and `personal_access_tokens` use auto-increment integers. As a result, `tool_execution_logs.loggable_id` is an integer while every other id in the domain is a UUID, and `chat_sessions.user_id` and `scan_runs.user_id` are integers.

**Plan:** leave `users` and framework tables as they are; changing them breaks Laravel and Sanctum defaults. Keep integers for the agent tables; there are three fixed rows. Document the rule: *domain records use UUIDs; framework and lookup tables use integers.*

## 3. Projects have no owner

`chat_sessions` and `scan_runs` belong to a user, but `projects` does not (see assumption A1).

**Plan, if multi-user installs are needed:**
1. Add `projects.user_id`, nullable, with a foreign key to `users`.
2. Back-fill with the first user, the same way `ClaimOrphanChatSessions` gives old chats to the first account.
3. Scope `Project` queries in the sidebar, switch-project route, collector and chat.
4. Make the column required in a later migration.

## 4. `chat_sessions.user_id` is nullable

Sessions created before sign-in existed have no user. `ClaimOrphanChatSessions` gives them to the first account that is created; later accounts never get them.

**Plan:** once no rows have a null `user_id`, make the column required in a migration that refuses to run while orphans exist.

## 5. Status values are strings without constraints

`pending_actions.status`, `action_logs.decision`, `scan_runs.status`, `thresholds.operator` and `metric_samples.key` are plain strings checked only by PHP enums.

**Plan:** keep strings, because SQLite has no native enums. Add a test that every stored value maps to an enum case, and add `CHECK` constraints only for MySQL installs if needed.

## 6. `ActionStatus` and `ActionDecision` overlap

`pending_actions.status` has `approved`, `denied`, `executed`, `failed`, `expired`. `action_logs.decision` has `approved`, `denied`, `executed`, `failed`. An expired proposal never gets an action log row.

**Plan:** write an `action_logs` row with decision `expired` when `approvals:expire` runs, so the audit trail is complete. This needs a new `ActionDecision::Expired` case.

## 7. Docs say MySQL; the app uses SQLite

The README states the app's data lives in MySQL. Since the desktop build, the default is SQLite (`.env.example`).

**Plan:** done in the README's setup section. Check other docs when they are next edited.
