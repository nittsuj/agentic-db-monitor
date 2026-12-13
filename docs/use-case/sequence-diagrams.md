# Sequence diagrams

## Ask the agent

```mermaid
sequenceDiagram
    actor U as User
    participant CW as ChatWindow (Livewire)
    participant TCM as TargetConnectionManager
    participant P as Prism
    participant LLM as LLM provider
    participant T as Diagnostic tool
    participant DB as Target database
    participant AppDB as App database

    U->>CW: send(question)
    CW->>AppDB: store user message
    CW->>TCM: connect(project)
    TCM-->>CW: connection (via SSH tunnel if set)
    CW->>P: stream(history, tools, max 6 steps)
    loop up to 6 tool steps
        P->>LLM: messages + tool definitions
        LLM-->>P: tool call (e.g. get_slow_queries)
        P->>T: run(arguments)
        T->>DB: read-only query
        DB-->>T: rows
        T-->>P: JSON result
    end
    P->>LLM: messages + tool results
    LLM-->>P: answer tokens
    P-->>CW: text deltas
    CW-->>U: wire:stream reply
    CW->>AppDB: store reply + tool_execution_logs
    CW->>TCM: purge(connection)
```

## Propose and approve a change

```mermaid
sequenceDiagram
    actor U as User
    participant CW as ChatWindow
    participant PMT as propose_mutation
    participant SC as StatementClassifier
    participant AQ as ApprovalQueue (Livewire)
    participant ME as MutationExecutor
    participant DB as Target database
    participant AppDB as App database

    U->>CW: "add an index on events.created_at"
    CW->>PMT: command = "CREATE INDEX ..."
    PMT->>SC: containsMultipleStatements / classify
    SC-->>PMT: one statement, DDL
    PMT->>AppDB: insert pending_actions (pending)
    PMT-->>CW: pending_approval
    CW-->>U: "Queued for your approval"

    U->>AQ: Setujui
    AQ-->>U: dialog: command + target
    U->>AQ: Jalankan di project
    AQ->>AppDB: status = approved
    AQ->>ME: execute(action)
    ME->>SC: containsMultipleStatements
    ME->>DB: statement(command)
    DB-->>ME: ok
    ME-->>AQ: success
    AQ->>AppDB: status = executed, insert action_logs
    AQ->>AppDB: post outcome to original chat
    AQ-->>U: toast "Perintah dijalankan."
```

## Schema scan

```mermaid
sequenceDiagram
    actor U as User
    participant SP as ScanProgress (Livewire)
    participant Q as Queue
    participant W as ScanDatabase job
    participant DB as Target database
    participant AppDB as App database
    participant N as SendScanFinishedNotification
    participant OS as Desktop OS

    U->>SP: Mulai scan
    SP->>AppDB: insert scan_runs (queued)
    SP->>Q: dispatch ScanDatabase(runId)
    SP-->>U: toast "Scan dimulai"
    Q->>W: handle()
    W->>DB: list tables
    W->>AppDB: running, total = n
    loop every table
        W->>DB: table schema
        W->>AppDB: processed++, findings
        SP->>AppDB: wire:poll every 1 s
        SP-->>U: progress bar
    end
    W->>AppDB: done
    W->>N: ScanFinished event
    N->>OS: native notification (desktop only)
```

## Metric collection

```mermaid
sequenceDiagram
    participant S as Scheduler
    participant J as CollectMetrics job
    participant MC as MetricCollector
    participant DB as Target database
    participant AppDB as App database
    participant TE as ThresholdEvaluator
    participant C as Cache
    actor Users

    S->>J: every 5 minutes (without overlapping)
    loop every active project
        J->>MC: collect(project)
        MC->>DB: metric queries
        DB-->>MC: values
        MC-->>J: samples
        J->>AppDB: insert metric_samples (source: collector)
        J->>TE: evaluate(project, samples)
        alt breach and no cooldown
            TE->>C: put cooldown 15 min
            TE->>Users: ThresholdBreached notification
        end
    end
```
