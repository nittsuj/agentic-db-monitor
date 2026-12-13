# ADR 0008: Database Queue and Scheduler for Background Work

## Status
**Accepted**

## Context & Problem Statement
A schema scan can take minutes, metrics must be collected every 5 minutes, old samples and expired proposals must be cleaned up, and none of it may block a page. The course requires at least one `ShouldQueue` job. The desktop app cannot rely on Redis.

## Options Considered
1. **Run inline (sync):** Simple, but a long scan freezes the page and hits PHP time limits.
2. **Redis + Horizon:** Fast with a good dashboard, but needs a Redis server.
3. **Database queue driver + Laravel scheduler:** Jobs are rows in the app database; one worker and the scheduler run alongside the app.

## Decision Outcome
**Chosen Option: Database queue + Laravel scheduler**
`ScanDatabase` and `CollectMetrics` implement `ShouldQueue`. Timing: metrics every 5 minutes, scan timeout 600 s (NativePHP worker timeout 660 s so the job ends first), samples pruned after 48 h, proposals expire after 24 h, alert cooldown 15 min. When a scan ends, `ScanFinished` fires a native notification in the desktop app.

## Consequences
### Positive
- **No extra service:** the queue lives in SQLite or MySQL.
- **Responsive UI:** the scan page polls a `scan_runs` row instead of waiting.
- **Desktop worker built in:** NativePHP starts the worker and scheduler.
### Negative
- **Polling cost:** the worker polls the jobs table; fine at this volume.
- **Must keep timeouts in step:** the worker timeout has to stay above the job timeout.
