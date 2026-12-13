# Use case diagram

Mermaid has no native use case diagram, so actors are drawn as rounded nodes and use cases as stadium shapes inside the system boundary. Descriptions are in [use-case-descriptions.md](use-case-descriptions.md).

```mermaid
flowchart LR
    user([User])
    agent([AI agent])
    scheduler([Scheduler])
    worker([Queue worker])
    target[(Target database)]

    subgraph system[Agentic DB Monitor]
        uc01([UC-01 Sign in or register])
        uc02([UC-02 Manage projects])
        uc03([UC-03 View health dashboard])
        uc04([UC-04 Manage thresholds])
        uc05([UC-05 Ask the agent])
        uc06([UC-06 Run diagnostic tools])
        uc07([UC-07 Propose a change])
        uc08([UC-08 Approve or deny a change])
        uc09([UC-09 Scan the schema])
        uc10([UC-10 Configure the AI provider])
        uc11([UC-11 Review chat history])
        uc12([UC-12 Collect metrics])
        uc13([UC-13 Expire stale proposals])
    end

    user --- uc01
    user --- uc02
    user --- uc03
    user --- uc04
    user --- uc05
    user --- uc08
    user --- uc09
    user --- uc10
    user --- uc11

    uc05 -. includes .-> uc06
    uc05 -. extends .-> uc07
    agent --- uc06
    agent --- uc07

    scheduler --- uc12
    scheduler --- uc13
    worker --- uc09

    uc06 --- target
    uc08 --- target
    uc09 --- target
    uc12 --- target
```

## Actors

| Actor | Kind | Description |
|---|---|---|
| User | Person | A developer or DBA using the app. |
| AI agent | System | The LLM, through Prism, with the app's tools. Acts only within a chat. |
| Scheduler | System | Laravel's scheduler: runs timed tasks. |
| Queue worker | System | Runs queued jobs such as the schema scan. |
| Target database | External system | The MySQL or PostgreSQL database being monitored. |
