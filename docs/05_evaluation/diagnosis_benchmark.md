# Diagnosis benchmark

How the agent's ability to diagnose database problems is measured. This is the first success measure in the [PRD](../03_product/product_requirements_document.md#success-measures).

## What is measured

Given a summary of a workload's metrics, can the model name the root cause? Each case comes from the DBPA dataset, which labels each workload with the fault that was injected into it. The benchmark asks the configured LLM provider to pick one label for each case and counts how many it gets right.

This tests **reasoning over metrics only**. It does not call the diagnostic tools and does not connect to a target database. A good score does not prove that the chat agent uses its tools well.

## Scenarios

`database/dbpa/convert_dbpa.py` maps DBPA file names to these scenario IDs:

| Scenario | Injected fault |
|---|---|
| `concurrent_inserts` | Many sessions inserting at once |
| `missing_indexes` | Queries on columns without an index |
| `heavy_workload` | General overload |
| `vacuum` | Vacuum activity |
| `concurrent_commits` | Many small commits at once |
| `lock_waits` | Sessions waiting on locks |
| `too_many_indexes` | Write cost from excess indexes |
| `small_shared_buffer` | Buffer pool set too small |
| `io_saturation` | Disk I/O at its limit |
| `normal` | No fault; used only as the baseline |

## How a case is scored

1. `CaseSummary` compares each metric in the anomaly window with the `normal` baseline, as a log2 ratio, and keeps the 8 largest deviations.
2. `LlmScenarioPredictor` sends those deviations and the list of candidate labels to the active provider (`ai_settings.is_active`). It asks for exactly one label.
3. `DiagnosisBenchmark` matches the reply against the labels, case-insensitive and longest label first. The case is correct only if the match equals the true scenario.
4. A provider error counts as wrong. The command prints how many cases failed this way.

Each scenario's result is saved as a row in `benchmark_reports` (engine, config, scenario, cases, correct, accuracy, per-case details).

## Running it

```bash
python database/dbpa/convert_dbpa.py   # once, converts DBPA_dataset to database/dbpa/csv
php artisan dbpa:benchmark --engine=pgsql --config=32_128 --cases=3
```

| Option | Default | Meaning |
|---|---|---|
| `--engine` | `pgsql` | `pgsql` or `mysql` |
| `--config` | `32_128` | DBPA hardware configuration folder |
| `--cases` | `3` | Cases per scenario |
| `--scenarios` | every scenario except `normal` | Comma-separated list |
| `--project` | none | Project to attach the report to |

Random guessing among 9 labels scores about 11%. Use that as the floor when you read results.

## Results

No results are committed yet. The converted CSVs (`database/dbpa/csv/`) are not in the repository, so record results here after each release:

| Date | Provider / model | Engine / config | Cases per scenario | Overall accuracy | Notes |
|---|---|---|---|---|---|

Under the PRD's success measure, a release must not score lower than the previous one with the same provider, model and options.

## Limits

- With the default 3 cases per scenario, one case changes a scenario's accuracy by 33 points. Use `--cases=10` or more before comparing releases.
- The model sees the candidate list, so this is a multiple-choice test, not open diagnosis.
- Results depend on the provider and model. Compare only runs that used the same ones.
