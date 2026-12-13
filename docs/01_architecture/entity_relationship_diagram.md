# Entity relationship diagram

The app database's tables, from `database/migrations/`. Framework tables (`cache`, `jobs`, `job_batches`, `failed_jobs`, `sessions`, `password_reset_tokens`) are left out.

```mermaid
erDiagram
    users ||--o{ chat_sessions : owns
    users ||--o{ scan_runs : starts
    users ||--o{ ai_chat_logs : "calls API"
    users ||--o{ personal_access_tokens : holds
    users ||--o{ notifications : receives

    projects ||--o{ chat_sessions : "is asked about"
    projects ||--o{ metric_samples : "is measured by"
    projects ||--o{ thresholds : "is watched by"
    projects ||--o{ pending_actions : "receives proposals"
    projects |o--o{ action_logs : "is audited in"
    projects ||--o{ scan_runs : "is scanned by"
    projects |o--o{ benchmark_reports : "is benchmarked in"

    chat_sessions ||--o{ chat_messages : contains
    chat_sessions |o--o{ pending_actions : "proposed in"
    chat_sessions |o--o{ action_logs : "decided for"
    chat_messages ||--o{ tool_execution_logs : records
    pending_actions |o--o{ action_logs : "is decided in"

    query_diagnosticians ||--o{ tool_execution_logs : "ran (morph)"
    metric_analyzers ||--o{ tool_execution_logs : "ran (morph)"
    mutation_planners ||--o{ tool_execution_logs : "ran (morph)"

    users {
        bigint id PK
        string name
        string email UK
        string password
    }
    projects {
        uuid id PK
        string name
        string driver "mysql | pgsql"
        string host
        smallint port
        string database
        string username
        text password "encrypted"
        json options "ssl, ssh"
        bool is_active
    }
    ai_settings {
        uuid id PK
        string provider
        string model
        string base_url
        text api_key "encrypted"
        bool is_active
    }
    chat_sessions {
        uuid id PK
        uuid project_id FK
        bigint user_id FK "nullable"
        string title
    }
    chat_messages {
        uuid id PK
        uuid chat_session_id FK
        string role "user | assistant | system | tool"
        longtext content
        json meta
    }
    tool_execution_logs {
        uuid id PK
        uuid chat_message_id FK
        string loggable_type "agent class"
        bigint loggable_id
        string tool_name
        json arguments
        longtext result
        string status "success | error"
        uint duration_ms
    }
    pending_actions {
        uuid id PK
        uuid project_id FK
        uuid chat_session_id FK "nullable"
        string engine
        string category "ddl | dml | maintenance"
        text command
        string status "pending | approved | denied | executed | failed | expired"
        timestamp proposed_at
        timestamp decided_at
        timestamp executed_at
    }
    action_logs {
        uuid id PK
        uuid project_id FK "nullable, kept on delete"
        string project_name "copy, survives delete"
        uuid pending_action_id FK "nullable"
        uuid chat_session_id FK "nullable"
        string decision "approved | denied | executed | failed"
        text command
        string actor
        text result
        text error
    }
    metric_samples {
        uuid id PK
        uuid project_id FK
        string key "MetricKey"
        double value
        timestamp captured_at
        json meta "source: collector | dbpa"
    }
    thresholds {
        uuid id PK
        uuid project_id FK
        string key "MetricKey"
        string operator "gt | gte | lt | lte | eq | ne"
        double value
        bool enabled
    }
    scan_runs {
        uuid id PK
        bigint user_id FK
        uuid project_id FK
        string status "queued | running | done | failed"
        uint total
        uint processed
        string current_table
        json findings
        text error
    }
    benchmark_reports {
        uuid id PK
        uuid project_id FK "nullable"
        string engine
        string config
        string scenario
        uint cases
        uint correct
        double accuracy
        json details
    }
    ai_chat_logs {
        bigint id PK
        bigint user_id FK
        text prompt
        longtext ai_response
        string provider
        string model_used
        uint total_tokens
        bool is_streamed
        uint latency_ms
        string status
    }
    query_diagnosticians {
        bigint id PK
        string slug UK
        json handles "tool names"
    }
    metric_analyzers {
        bigint id PK
        string slug UK
        json handles
    }
    mutation_planners {
        bigint id PK
        string slug UK
        json handles
    }
```

## Delete behaviour

| When this is deleted | These go with it | These stay |
|---|---|---|
| A project | Its chat sessions and messages, metric samples, thresholds, pending actions, scan runs | `action_logs` (the audit trail keeps `project_name`), `benchmark_reports` (project set to null) |
| A user | Their chat sessions, scan runs, API chat logs | Projects (they are shared, see below) |
| A chat session | Its messages and tool logs | Pending actions and action logs (link set to null) |

## Notes

- **Projects are shared.** `projects` has no `user_id`. Every signed-in user sees every project; only chat sessions and scan runs are per user. See [system_assumptions_and_scope.md](system_assumptions_and_scope.md).
- **Two kinds of primary key.** Domain tables use UUIDs; `users`, the agent tables and `ai_chat_logs` use auto-increment integers. See [schema_reconciliation_plan.md](schema_reconciliation_plan.md).
- **Secrets are encrypted** with `APP_KEY`: `projects.password`, SSH secrets inside `projects.options`, `ai_settings.api_key`.
