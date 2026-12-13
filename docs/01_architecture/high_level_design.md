# High-level design

## System context

```mermaid
flowchart LR
    user([User])
    subgraph app[Agentic DB Monitor]
        ui[Livewire UI]
        api[REST API /api]
        jobs[Queue worker + scheduler]
        appdb[(App database<br/>SQLite)]
    end
    target[(Target databases<br/>MySQL / PostgreSQL)]
    llm[LLM provider<br/>ITS gateway, Groq, Ollama, OpenAI, Dahl]
    os[Desktop OS<br/>tray, notifications, autostart]

    user --> ui
    user -. token .-> api
    ui --> appdb
    jobs --> appdb
    ui -- read-only tools --> target
    jobs -- metrics, schema scan --> target
    ui -- approved SQL --> target
    ui -- prompts, tool calls --> llm
    api --> llm
    app --> os
```

The app has two kinds of database. The **app database** holds the app's own data: users, projects, chats, metrics, approvals. **Target databases** are the databases being monitored. The app connects to a target only while a request or job needs it, and closes the connection afterwards.

## Components

| Component | Code | Responsibility |
|---|---|---|
| Shell | `app/Livewire/Shell/Sidebar.php`, `components/layouts/app.blade.php` | Navigation, active project, provider status. |
| Dashboard | `app/Livewire/Dashboard/HealthDashboard.php` | Overall status, KPI cards, metric trends, pending approvals, recent actions. |
| Chat | `app/Livewire/Chat/ChatWindow.php`, `SessionList.php` | Conversation with the agent, streaming replies, code panel. |
| Approvals | `app/Livewire/Approvals/ApprovalQueue.php` | Approve or deny proposed SQL, decision history. |
| Thresholds | `app/Livewire/Projects/ThresholdManager.php` | Alert rules per metric. |
| Schema scan | `app/Livewire/Scan/ScanProgress.php`, `app/Jobs/ScanDatabase.php` | Queue a scan and follow its progress. |
| Projects | `app/Livewire/Projects/*` | Create, edit and delete target connections, with a preflight check. |
| AI settings | `app/Livewire/Settings/AiSettingsForm.php` | Provider, model, base URL, encrypted API key. |
| Connection layer | `app/Services/Database/TargetConnectionManager.php`, `Ssh/*`, `CaCertificateStore.php` | Builds a runtime connection per target, with SSH tunnel and SSL. |
| Diagnostic tools | `app/Services/Database/DiagnosticTools.php`, `Diagnostics/*` | Read-only tools per driver. |
| Mutation path | `ProposeMutationTool.php`, `StatementClassifier.php`, `MutationExecutor.php` | Classify, queue and, after approval, execute one statement. |
| Monitoring | `app/Jobs/CollectMetrics.php`, `Services/Monitoring/*` | Collect samples, evaluate thresholds, notify. |
| REST API | `app/Http/Controllers/Api/*` | Token login and chat for other clients, rate limited. |
| Desktop shell | `app/Providers/NativeAppServiceProvider.php`, `config/nativephp.php` | Window, tray menu, autostart, queue worker inside the desktop app. |

## The agent

The chat agent is one LLM conversation with tools. Tools are grouped into three agents, each a row in the database, so every tool call can be logged against the agent that owns it:

| Agent (slug) | Tools |
|---|---|
| `query-diagnostician` | `list_tables`, `get_table_schema`, `get_slow_queries`, `check_connection_pool`, `analyze_table_bloat` |
| `metric-analyzer` | `get_metric_summary` |
| `mutation-planner` | `propose_mutation` |

Read-only tools run automatically. `propose_mutation` never runs SQL: it stores a `pending_actions` row. A reply may take up to 6 tool steps. If the provider does not support function calling, the chat continues without tools and tells the user.

## Background work

| What | Trigger | Code |
|---|---|---|
| Collect metrics for every active project | Scheduler, every 5 minutes | `CollectMetrics` job |
| Expire pending approvals older than 24 hours | Scheduler, every 10 minutes | `approvals:expire` |
| Prune metric samples older than 48 hours | Scheduler, hourly | `model:prune` |
| Scan a project's schema | User clicks "Mulai scan" | `ScanDatabase` job (`ShouldQueue`) |

In the desktop app, NativePHP starts the queue worker when the app starts (`config/nativephp.php`, `queue_workers`). On a server, run `php artisan queue:work` and `php artisan schedule:work` (Docker does this in `docker-entrypoint.sh`).

## Key flows

The main flows are drawn in [../use-case/sequence-diagrams.md](../use-case/sequence-diagrams.md): asking the agent, approving a change, running a schema scan and collecting metrics.

## Decisions

Architecture decisions are recorded in [adrs/](adrs/).
