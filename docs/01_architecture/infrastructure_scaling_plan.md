# Infrastructure and scaling plan

## Deployment modes today

| Mode | Used for | App database | Queue worker | Scheduler |
|---|---|---|---|---|
| Desktop (NativePHP) | Single user, the graded build | SQLite file in the user's app data folder | Started by NativePHP (`config/nativephp.php`, `queue_workers.default`) | NativePHP runs `schedule:run` |
| Docker (`compose.yaml`) | Shared server, demos | MySQL service in compose, or SQLite | `docker-entrypoint.sh` | `docker-entrypoint.sh` |
| Local dev | Development | SQLite (`database/database.sqlite`) | `php artisan queue:work` | `php artisan schedule:work` |

## Where load comes from

| Source | Scales with | Cost per unit |
|---|---|---|
| Metric collection | Number of active projects | One target connection and a few queries per project every 5 minutes |
| Chat | Number of chat messages | One LLM call with up to 6 tool steps, each tool a target query |
| Schema scan | Tables in the target database | One schema query per table, up to 600 s per scan |
| Metric storage | Projects × metric keys × samples | About 11 keys × 288 samples a day per project, pruned after 48 h |

## Limits of the current design

1. **SQLite allows one writer at a time.** The web request, the queue worker and the scheduler all write. This is fine for one user and fails under concurrent use.
2. **One queue worker, one queue.** A long scan delays metric collection. The worker timeout (660 s) is set just above the scan timeout (600 s).
3. **Collection runs in sequence.** `CollectMetrics` visits every active project in one job. With many projects, one run can take longer than 5 minutes; `withoutOverlapping()` then skips runs.
4. **Target connections are not pooled.** Every request opens and closes its own connection, plus an SSH tunnel when configured.
5. **Cache-based alert cooldown.** The 15-minute cooldown lives in the cache. With the file or database cache this works on one machine only.

## Scaling steps, in order

| Step | When | Change |
|---|---|---|
| 1 | More than one user, or a shared server | Use MySQL for the app database (`DB_CONNECTION=mysql`). No code change. |
| 2 | Scans delay monitoring | Put `ScanDatabase` on its own queue (`->onQueue('scans')`) and run a second worker for it. |
| 3 | More than about 50 active projects | Split `CollectMetrics` into one job per project, dispatched by a small scheduler job. |
| 4 | Several app servers | Use Redis for cache, queue and sessions, so cooldowns and locks are shared. |
| 5 | Heavy chat use | The API is already rate limited per user (`config('llm-hub.rate_limit')`). Add a per-provider budget and queue long chats. |
| 6 | Weeks of metrics needed | Move samples to a time-series store, or keep hourly roll-ups and prune raw samples sooner. |

## What does not need to change

- Desktop installs stay on SQLite with one worker. Steps 1 to 6 only matter for a shared server.
- The stateless request design (connect, use, close) already allows more app servers behind a load balancer once step 4 is done.
