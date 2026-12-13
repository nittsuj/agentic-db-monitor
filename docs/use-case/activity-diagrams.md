# Activity diagrams

## Ask the agent (UC-05, UC-06, UC-07)

```mermaid
flowchart TD
    start((Start)) --> send[User sends a question]
    send --> hasProject{Project active?}
    hasProject -- no --> pick[Ask which database] --> stop1((End))
    hasProject -- yes --> connect[Connect to target database]
    connect --> ok{Connected within 5 s?}
    ok -- no --> err[Show readable error] --> stop2((End))
    ok -- yes --> support{Provider supports tools?}
    support -- no --> plain[Answer without tools, say so]
    support -- yes --> think[Agent chooses next step]
    think --> kind{Step}
    kind -- read-only tool --> run[Run tool, log call] --> steps{Fewer than 6 steps?}
    steps -- yes --> think
    steps -- no --> answer
    kind -- propose_mutation --> classify[Classify statement]
    classify --> valid{One mutating statement?}
    valid -- no --> reject[Return rejection to agent] --> think
    valid -- yes --> queue[Store pending action] --> think
    kind -- answer --> answer[Stream reply to user]
    plain --> save
    answer --> save[Store message and tool logs]
    save --> close[Close target connection] --> stop3((End))
```

## Approve or deny a change (UC-08)

```mermaid
flowchart TD
    start((Start)) --> open[User opens Persetujuan]
    open --> choose{Decision}
    choose -- Setujui --> dlgA[Dialog shows command and target]
    choose -- Tolak --> dlgD[Dialog confirms denial]
    dlgA --> confA{Confirmed?}
    dlgD --> confD{Confirmed?}
    confA -- no --> open
    confD -- no --> open
    confD -- yes --> denied[Mark denied, write action log] --> tellD[Post outcome to chat] --> toastD[Info toast] --> stop1((End))
    confA -- yes --> still{Still pending?}
    still -- no --> gone[Not found, list refreshed] --> stop2((End))
    still -- yes --> approved[Mark approved]
    approved --> single{Single statement?}
    single -- no --> failed
    single -- yes --> exec[Run on target database]
    exec --> result{Succeeded?}
    result -- yes --> executed[Mark executed, log result] --> tellE[Post outcome to chat] --> toastE[Success toast] --> stop3((End))
    result -- no --> failed[Mark failed, log error] --> tellF[Post outcome to chat] --> toastF[Error toast] --> stop4((End))
```

## Scan the schema (UC-09)

```mermaid
flowchart TD
    start((Start)) --> click[User clicks Mulai scan]
    click --> busy{Scan already queued or running?}
    busy -- yes --> stop1((End))
    busy -- no --> create[Create scan run: queued] --> dispatch[Dispatch ScanDatabase job] --> toast[Toast: scan started]
    toast --> poll[Page polls every second]
    dispatch -. queue worker .-> job[Job connects to target]
    job --> conn{Connected?}
    conn -- no --> fail[Mark failed with reason]
    conn -- yes --> list[List tables, set total] --> next{More tables?}
    next -- yes --> check[Read schema, record findings, update progress] --> next
    next -- no --> done[Mark done]
    done --> event[Fire ScanFinished]
    fail --> event
    event --> desktop{Running as desktop app?}
    desktop -- yes --> notify[OS notification with sound]
    desktop -- no --> skip[Nothing]
    poll --> finished{Run finished?}
    finished -- no --> poll
    finished -- yes --> show[Show findings, stop polling] --> stop2((End))
```

## Collect metrics (UC-12)

```mermaid
flowchart TD
    start((Every 5 minutes)) --> overlap{Previous run still going?}
    overlap -- yes --> skip((Skip))
    overlap -- no --> each[For each active project]
    each --> connect[Connect and read metrics]
    connect --> reached{Readable?}
    reached -- no --> logfail[Log warning, skip project] --> more
    reached -- yes --> store[Store samples]
    store --> eval[Evaluate enabled thresholds]
    eval --> breach{Any breach?}
    breach -- no --> more
    breach -- yes --> cool{Notified in last 15 min?}
    cool -- yes --> more
    cool -- no --> notify[Notify all users] --> more{More projects?}
    more -- yes --> each
    more -- no --> stop((End))
```
