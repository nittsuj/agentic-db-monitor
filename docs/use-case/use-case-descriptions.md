# Use case descriptions

Rule IDs (BR-...) refer to [../02_business_rules/business_rules.md](../02_business_rules/business_rules.md).

## UC-01 Sign in or register

| | |
|---|---|
| Actor | User |
| Precondition | None |
| Main flow | 1. User opens the app. 2. The app shows the sign-in page. 3. User enters email and password. 4. The app opens the dashboard. |
| Alternatives | 3a. No account: user registers with name, email and password, and is signed in. 3b. Forgot password: user requests a reset link. |
| Postcondition | User is signed in. |
| Rules | BR-AC-01, BR-AC-05 |

## UC-02 Manage projects

| | |
|---|---|
| Actor | User |
| Precondition | Signed in |
| Main flow | 1. User clicks "Tambah" in the sidebar. 2. User enters driver, host, port, database, username and password, and optionally SSH and SSL. 3. User runs the preflight check. 4. The app connects and shows the privilege level and any warnings. 5. User saves. 6. The project becomes the active project. |
| Alternatives | 4a. Connection fails: the app shows the reason; the user corrects the input. 4b. Write or admin privileges: the app warns; the user may still save. 5a. Duplicate connection: the app refuses and names the existing project. Edit: "Kelola", change fields; an empty password keeps the stored one. Delete: "Kelola", delete; related data goes, the audit log stays. |
| Postcondition | Project saved with encrypted secrets. |
| Rules | BR-PR-01 to BR-PR-07 |

## UC-03 View health dashboard

| | |
|---|---|
| Actor | User |
| Precondition | Signed in, a project is active |
| Main flow | 1. User opens the dashboard. 2. The app shows overall status: "Semua metrik normal" or the metrics that breach. 3. The app shows when the last sample was taken, KPI cards for metrics with data, trends, pending approvals, thresholds and recent actions. 4. User picks a time range. |
| Alternatives | 2a. A metric breaches: the alert offers "Tanya agen", which opens the chat with a question prefilled. 2b. No samples yet: the app says no metrics are collected yet. No project: the app offers to add one. |
| Rules | BR-MO-02, BR-MO-06 |

## UC-04 Manage thresholds

| | |
|---|---|
| Actor | User |
| Precondition | Signed in, a project is active |
| Main flow | 1. User opens Threshold. 2. User picks a metric, a condition ("lebih dari", ...) and a value. 3. User adds the threshold. 4. The app confirms with a toast. |
| Alternatives | Edit, toggle on or off, or delete an existing threshold; each is confirmed with a toast. |
| Rules | BR-MO-02, BR-MO-05 |

## UC-05 Ask the agent

| | |
|---|---|
| Actor | User, AI agent |
| Precondition | Signed in, a project is active, an AI provider is configured |
| Main flow | 1. User types a question and sends it. 2. The app connects to the target database. 3. The agent decides which tools to call (UC-06), up to 6 steps. 4. The reply streams into the chat. 5. The app stores the message and its tool calls. 6. Code in the reply appears in the code panel. |
| Alternatives | 1a. No project: the app asks which database to use. 2a. Target unreachable: the app shows a readable error. 3a. Provider does not support tools: the agent answers without tools and says so. 3b. The user asks for a change: the agent proposes it (UC-07). |
| Rules | BR-AC-02, BR-AG-10, BR-AG-11, BR-AG-12 |

## UC-06 Run diagnostic tools

| | |
|---|---|
| Actor | AI agent |
| Precondition | Within UC-05 |
| Main flow | 1. The agent calls a tool: `list_tables`, `get_table_schema`, `get_slow_queries`, `check_connection_pool`, `analyze_table_bloat` or `get_metric_summary`. 2. The tool runs a read-only query. 3. The result goes back to the agent as JSON and is logged. |
| Rules | BR-AG-12 |

## UC-07 Propose a change

| | |
|---|---|
| Actor | AI agent |
| Precondition | Within UC-05, the user asked for a change |
| Main flow | 1. The agent calls `propose_mutation` with one SQL statement. 2. The app classifies it as DDL, DML or maintenance. 3. The app stores a pending action. 4. The agent tells the user it waits for approval. |
| Alternatives | 2a. More than one statement: rejected. 2b. Read-only statement: rejected; the agent should use a diagnostic tool. |
| Rules | BR-AG-01 to BR-AG-04 |

## UC-08 Approve or deny a change

| | |
|---|---|
| Actor | User |
| Precondition | A pending proposal exists for the active project |
| Main flow | 1. User opens Persetujuan. 2. User clicks "Setujui". 3. A dialog shows the command and the target database. 4. User confirms "Jalankan di" followed by the project name. 5. The app runs the statement. 6. The app logs the result, posts it to the original chat and confirms with a toast. |
| Alternatives | 2a. User clicks "Tolak": the dialog confirms; the app logs the denial and posts it to the chat. 5a. Execution fails: the app logs the error and shows it in an error toast. 2b. The proposal expired: it is no longer listed. |
| Rules | BR-AG-05 to BR-AG-09 |

## UC-09 Scan the schema

| | |
|---|---|
| Actor | User, Queue worker |
| Precondition | Signed in, a project is active, no scan of it is running for this user |
| Main flow | 1. User clicks "Mulai scan". 2. The app queues a scan and confirms with a toast. 3. The worker lists tables and checks each one. 4. The page polls once a second and shows progress and the current table. 5. When done, the page shows the findings and polling stops. 6. In the desktop app, an OS notification with sound appears. |
| Alternatives | 3a. Connection fails or 600 s pass: the scan is marked failed with a reason. |
| Rules | BR-SC-01 to BR-SC-05 |

## UC-10 Configure the AI provider

| | |
|---|---|
| Actor | User |
| Main flow | 1. User opens Pengaturan AI. 2. User picks a provider; base URL and model fill in. 3. User enters an API key. 4. User tests the connection; the app reports whether function calling works. 5. User saves; the app confirms with a toast. |
| Rules | BR-PR-03 |

## UC-11 Review chat history

| | |
|---|---|
| Actor | User |
| Main flow | 1. User opens Riwayat from the chat. 2. The app lists the user's conversations. 3. User opens one and sees every message with the tools each used: agent, tool, status, duration, arguments and result. |
| Rules | BR-AC-02 |

## UC-12 Collect metrics

| | |
|---|---|
| Actor | Scheduler |
| Main flow | 1. Every 5 minutes, the `CollectMetrics` job runs. 2. For each active project, it connects and reads the metrics. 3. It stores samples. 4. It evaluates enabled thresholds and notifies on breach, at most every 15 minutes per threshold. |
| Rules | BR-MO-01 to BR-MO-04 |

## UC-13 Expire stale proposals

| | |
|---|---|
| Actor | Scheduler |
| Main flow | 1. Every 10 minutes, `approvals:expire` runs. 2. Pending proposals older than 24 hours become expired. |
| Rules | BR-AG-07 |
