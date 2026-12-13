# LLM cost model

How to work out what the agent costs to run. Prices change often, so this file gives the method and the data source, not fixed prices.

## Where the cost comes from

| Path | Calls per user action | Logged in |
|---|---|---|
| Chat (`/chat`, Livewire) | One reply = up to 6 tool steps (BR-AG-10). Every step sends the whole conversation so far, plus all tool results. | `chat_messages`, `tool_execution_logs` (no token counts, see below) |
| REST API (`/api/chat-ai`) | One call per request, rate limited per user (BR-AC-07) | `ai_chat_logs`: `prompt_tokens`, `completion_tokens`, `total_tokens`, `latency_ms`, `provider` |
| Benchmark (`dbpa:benchmark`) | One short call per case | `benchmark_reports` |
| Metric collection, schema scan | None. They query the target directly. | — |

The chat is the expensive path. Each tool step resends the earlier tool results, so the prompt size grows with every step.

## Estimating cost

```
cost per reply ≈ Σ over steps (prompt_tokens × input price + completion_tokens × output price)
```

To measure real usage from the API path:

```sql
SELECT provider,
       COUNT(*)                AS calls,
       AVG(prompt_tokens)      AS avg_prompt,
       AVG(completion_tokens)  AS avg_completion,
       AVG(latency_ms)         AS avg_latency_ms
FROM ai_chat_logs
WHERE status = 'success'
GROUP BY provider;
```

Multiply the averages by the provider's current price per token. Write the date you checked the price next to any figure you record.

## Default setup

The default provider is the ITS LLM gateway running `qwen3:14b` (see [../00_context_summary.md](../00_context_summary.md#stack)). A local Ollama has no per-token cost, only hardware cost. Hosted providers (Groq, OpenAI and others) charge per token.

## Known gaps

- The Livewire chat does not store token counts, so the most expensive path can't be measured. [schema_reconciliation_plan.md](../01_architecture/schema_reconciliation_plan.md) already plans to add `prompt_tokens`, `completion_tokens` and `latency_ms` to the assistant message's `meta`. When that lands, extend the query above to cover chats.
- There is no spending limit per provider. See step 5 of the [infrastructure scaling plan](../01_architecture/infrastructure_scaling_plan.md).
