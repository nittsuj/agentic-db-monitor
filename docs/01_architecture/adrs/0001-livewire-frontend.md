# ADR 0001: Livewire + Blade Frontend

## Status
**Accepted**

## Context & Problem Statement
The app needs interactive pages: a chat whose reply streams in token by token, a dashboard that refreshes, a scan page that follows a background job, and forms with server-side validation. The same pages must also run inside a desktop window (ADR 0009). The UI handles secrets (database passwords, API keys) and triggers SQL on real databases, so every action has to be authorised on the server anyway. The team is one developer on a course timeline.

## Options Considered
1. **Vue.js SPA + JSON API:** Rich client-side state and a large ecosystem, but needs a full API for every screen, token handling in the browser, and a second build and test setup.
2. **Inertia.js + Vue:** Keeps Laravel routing and removes the separate API, but still splits logic across PHP and Vue, and streaming replies need extra plumbing.
3. **Livewire 3 + Blade:** Components render on the server and update the page over AJAX; Alpine.js handles small client-side behaviour. `wire:stream` streams text without a WebSocket server.

## Decision Outcome
**Chosen Option: Livewire 3 + Blade (with Alpine.js)**
Every page is a Livewire component (`app/Livewire/*`). Alpine.js is used only for local UI state such as dialogs, tabs and copy buttons. A small REST API (`/api/chat-ai`, ADR 0004) exists for non-browser clients, but the UI does not use it.

## Consequences
### Positive
- **One language, one codebase:** UI logic and authorisation stay in PHP, next to the data.
- **Streaming for free:** chat replies stream with `wire:stream`, no WebSocket server.
- **Testable UI:** `Livewire::test()` covers page behaviour in PHPUnit (ADR 0011).
- **Desktop-ready:** NativePHP serves the same pages unchanged.
### Negative
- **Round trip per interaction:** fine on localhost and a LAN, slower over high-latency links.
- **Root-element rules:** one root element per component, and Alpine state that uses `$wire` must not sit on that root.
