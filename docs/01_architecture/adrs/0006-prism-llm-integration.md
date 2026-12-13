# ADR 0006: Prism as the LLM Integration Layer

## Status
**Accepted**

## Context & Problem Statement
The default model is served by the ITS LLM gateway (OpenAI Chat Completions format, `qwen3:14b`). Users also want Groq, Dahl, OpenAI and a local Ollama. The agent needs tool calling with a step limit and streamed replies. Some providers do not support tool calling at all.

## Options Considered
1. **Direct HTTP calls per provider:** Full control, but tool calling and streaming would be re-implemented for each provider's format.
2. **OpenAI PHP SDK only:** Covers OpenAI-compatible endpoints, but not Ollama's native API, and has no agent loop.
3. **A Python sidecar (LangChain):** Rich agent tooling, but a second runtime to ship inside the desktop app.
4. **Prism (`prism-php/prism`):** One PHP API for many providers with tools, multi-step tool loops and streaming.

## Decision Outcome
**Chosen Option: Prism**
`AiProviderConfig` turns the stored `ai_settings` row into a Prism request. OpenAI-compatible endpoints use Prism's DeepSeek driver, which speaks plain `/chat/completions`. A reply may take up to 6 tool steps. When a provider rejects tools, `ToolSupportVerifier` caches that verdict and the chat answers without tools, telling the user.

## Consequences
### Positive
- **One code path** for tools, streaming and step limits across all providers.
- **Provider is a setting,** not a code change.
- **Tools are plain PHP** (`DiagnosticTools`, `ProposeMutationTool`, `MetricSummaryTool`).
### Negative
- **Pre-1.0 dependency** (`^0.102`): breaking changes are possible on upgrade.
- **Non-obvious mapping:** "OpenAI-compatible" through the DeepSeek driver is explained only in `AiProviderConfig`.
