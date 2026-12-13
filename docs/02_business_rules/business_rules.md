# Business rules

Every rule the code enforces, with where it is enforced and which test proves it. When you change a rule, change this file in the same pull request (see [../04_sops/documentation_governance_sop.md](../04_sops/documentation_governance_sop.md)).

Rule IDs are stable. Do not renumber; mark a removed rule as *Retired* instead.

## Access

| ID | Rule | Enforced in | Test |
|---|---|---|---|
| BR-AC-01 | Every page needs a signed-in user. Guests are sent to the login page. | `routes/web.php` (`auth` middleware) | `GuestRedirectTest` |
| BR-AC-02 | A user can only open their own chat sessions. | `ChatWindow`, `SessionList`, `ChatHistoryController` | `ChatSessionOwnershipTest` |
| BR-AC-03 | A user only sees their own schema scans. | `ScanProgress::run()` | `ScanProgressTest` |
| BR-AC-04 | Projects are shared: every signed-in user sees every project. | `Sidebar`, `switch-project` route | (assumption A1) |
| BR-AC-05 | Chats from before accounts existed go to the first account created, and to no later account. | `ClaimOrphanChatSessions` | `ClaimOrphanChatSessionsTest` |
| BR-AC-06 | The API needs a Sanctum token. Token login is limited to 5 attempts a minute per email and IP. | `routes/api.php`, `AppServiceProvider` | `ApiTokenTest` |
| BR-AC-07 | API chat calls are limited per user to `LLM_HUB_RATE_LIMIT` a minute (default 20). | `AppServiceProvider` | `ChatAiApiTest` |
| BR-AC-08 | The switch-project redirect only goes to known pages, never to an arbitrary URL. | `routes/web.php` | (manual) |

## The agent and database changes

| ID | Rule | Enforced in | Test |
|---|---|---|---|
| BR-AG-01 | The agent never runs a mutating statement. It can only propose one. | `ProposeMutationTool`, system prompt in `ChatWindow` | `ProposeMutationToolTest` |
| BR-AG-02 | A statement is mutating if it starts with a DDL keyword (`CREATE`, `ALTER`, `DROP`, `TRUNCATE`, `RENAME`), a maintenance keyword (`VACUUM`, `ANALYZE`, `OPTIMIZE`, `REPAIR`, `REINDEX`) or a DML keyword (`INSERT`, `UPDATE`, `DELETE`, `REPLACE`, `MERGE`, `GRANT`, `REVOKE`). Leading comments are ignored. | `StatementClassifier` | `StatementClassifierTest` |
| BR-AG-03 | A proposal holds exactly one statement. Semicolons inside strings, quoted identifiers, comments and PostgreSQL dollar quotes do not count. | `StatementClassifier::containsMultipleStatements` | `StatementClassifierTest`, `ProposeMutationToolTest` |
| BR-AG-04 | Read-only statements are refused as proposals; the agent must use a diagnostic tool instead. | `ProposeMutationTool` | `ProposeMutationToolTest` |
| BR-AG-05 | A proposal runs only after a person approves it, and only on the project it was proposed for. | `ApprovalQueue::approve`, `MutationExecutor` | `ApprovalQueueTest` |
| BR-AG-06 | Before running, the executor checks again that the command is a single statement. | `MutationExecutor::execute` | `MutationExecutorTest` |
| BR-AG-07 | A pending proposal expires 24 hours after it was proposed. Expired proposals cannot be approved. | `PendingAction::EXPIRES_AFTER_HOURS`, `approvals:expire` (every 10 minutes) | `ApprovalQueueTest` |
| BR-AG-08 | Every decision (approved and executed, approved and failed, denied) is written to `action_logs`, and the outcome is posted back into the chat it came from. | `ApprovalQueue` | `ApprovalQueueTest` |
| BR-AG-09 | The audit log survives deleting the project: it keeps a copy of the project name. | `action_logs.project_name`, `nullOnDelete` | `ActionLogPreservationTest` |
| BR-AG-10 | A reply may use at most 6 tool steps. | `ChatWindow::streamReply` (`withMaxSteps(6)`) | (config) |
| BR-AG-11 | If the provider does not support function calling, the chat answers without tools and tells the user. | `ChatWindow`, `ToolSupportVerifier` | `ChatWindowToolFallbackTest` |
| BR-AG-12 | Every tool call is logged with its agent, arguments, result, status and duration. A tool that no agent handles is an error. | `ToolExecutionRecorder`, `AgentRegistry` | `ChatToolLoggingTest`, `AgentRegistryTest` |

## Monitoring and alerts

| ID | Rule | Enforced in | Test |
|---|---|---|---|
| BR-MO-01 | Metrics are collected for every active project every 5 minutes. A run is skipped if the previous one is still going. | `routes/console.php`, `CollectMetrics` | `CollectMetricsTest` |
| BR-MO-02 | A threshold is breached when it is enabled and the latest sample matches its operator and value. | `Threshold::isBreachedBy` | `ThresholdEvaluatorTest` |
| BR-MO-03 | A breaching threshold notifies all users at most once per 15 minutes. | `ThresholdEvaluator::COOLDOWN_MINUTES` | `ThresholdEvaluatorTest` |
| BR-MO-04 | Metric samples older than 48 hours are deleted hourly. | `MetricSample::prunable`, `model:prune` | `MetricSamplePrunableTest` |
| BR-MO-05 | Thresholds apply to the active project only. | `ThresholdManager` | `ThresholdManagerTest` |
| BR-MO-06 | The dashboard says "all normal" only when at least one metric has data and none breach a threshold. | `health-dashboard.blade.php` | `UiFeedbackTest` |

## Projects and connections

| ID | Rule | Enforced in | Test |
|---|---|---|---|
| BR-PR-01 | Only MySQL and PostgreSQL targets are supported. | `DbDriver` | `EnumsTest` |
| BR-PR-02 | A project is unique by driver, host, port, database, username and SSH bastion. | Unique index, `Project::findDuplicate` | `ProjectFindDuplicateTest` |
| BR-PR-03 | Passwords, SSH secrets and API keys are stored encrypted with `APP_KEY`. | Model casts | `DataModelSchemaTest` |
| BR-PR-04 | Leaving the password empty when editing keeps the stored password. | `ProjectManager` | `ProjectManagerTest` |
| BR-PR-05 | Connecting to a target gives up after 5 seconds. | `TargetConnectionManager::CONNECT_TIMEOUT` | `TargetConnectionManagerTest` |
| BR-PR-06 | Before saving, a preflight check connects and reports the user's privilege level. Write or admin privileges give a warning, not a block. | `ConnectionPreflight`, `PermissionChecker` | `PermissionCheckerClassificationTest` |
| BR-PR-07 | Deleting a project deletes its chats, metrics, thresholds, pending proposals and scans, but keeps the audit log. | Foreign keys | `ActionLogPreservationTest` |

## Schema scan

| ID | Rule | Enforced in | Test |
|---|---|---|---|
| BR-SC-01 | A scan runs on the queue, never in the web request. | `ScanProgress::start`, `ScanDatabase implements ShouldQueue` | `ScanProgressTest` |
| BR-SC-02 | A user cannot start a second scan of a project while one is queued or running. | `ScanProgress::start` | `ScanProgressTest` |
| BR-SC-03 | A scan reports tables without a primary key and foreign keys without an index. | `SchemaFindings` | `SchemaFindingsTest` |
| BR-SC-04 | A scan stops after 600 seconds and is marked failed, with the reason, never a stack trace. | `ScanDatabase::$timeout`, `failed()` | `ScanDatabaseTest` |
| BR-SC-05 | When a scan finishes or fails, the desktop app shows an OS notification. Outside the desktop app nothing is shown. | `ScanFinished`, `SendScanFinishedNotification` | `ScanFinishedNotificationTest` |
