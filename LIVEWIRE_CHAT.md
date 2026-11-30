# Livewire Chat Workspace

How the reactive chat at `/chat` is built: two Livewire components that talk only through events, saving every prompt and reply to MySQL.

## Components

| Component | File | Role |
|---|---|---|
| `SessionList` | `app/Livewire/Chat/SessionList.php` | The user's chats on the active project; **Chat baru** starts one. |
| `ChatWindow` | `app/Livewire/Chat/ChatWindow.php` | Chat bubbles, prompt box, streamed AI reply. |
| `ScanProgress` | `app/Livewire/Scan/ScanProgress.php` | Background scan progress bar, refreshed with `wire:poll.1s`. |

## Event flow

```mermaid
sequenceDiagram
    actor U as User (logged in)
    participant SL as SessionList
    participant CW as ChatWindow
    participant DB as MySQL (chat_sessions, chat_messages)
    participant AI as LLM provider

    U->>SL: click a chat / "Chat baru"
    SL->>DB: find or create ChatSession (user_id = auth)
    SL-->>CW: dispatch('session-selected', sessionId)
    CW->>DB: load session, checked against user_id and project
    CW-->>U: render chat bubbles

    U->>CW: type prompt, press Kirim
    Note over CW: wire:loading disables the button
    CW->>DB: ChatMessage (role = user)
    CW->>AI: send prompt + history
    AI-->>CW: reply chunks
    CW-->>U: wire:stream (typing effect)
    CW->>DB: ChatMessage (role = assistant)
    CW-->>SL: dispatch('message-sent', sessionId)
    SL-->>U: list re-sorted, chat titled after its first prompt
```

## Requirements covered

| Requirement | Where |
|---|---|
| Two components talking through events (`dispatch` + `#[On]`) | `SessionList::select()` / `newChat()` → `ChatWindow::openSession()`; `ChatWindow::send()` → `SessionList::refreshSessions()` |
| Logged-in users only, chats bound to `user_id` | `auth` middleware in `routes/web.php`; every session query filters `user_id = auth()->id()` |
| `wire:loading` locks the submit button | `resources/views/livewire/chat/chat-window.blade.php` (`wire:loading.attr="disabled"`, `wire:target="send"`) |
| Prompts and replies stored in order via `ChatMessage` | `ChatWindow::send()` |
| Challenge 1, typing simulation | `wire:stream="assistantContent"` |
| Challenge 2, split-panel code visualizer | "Kode" panel beside the chat (`chat-window.blade.php`), highlighted by `resources/js/highlight.js` |
| Challenge 3, `wire:poll` progress | `resources/views/livewire/scan/scan-progress.blade.php` |

## Demo script (Pertemuan 13, max 5 minutes)

### Before class

1. `.env` points to MySQL (`DB_CONNECTION=mysql`), then `php artisan migrate` and `php artisan db:seed` (demo user `admin@example.com` / `password`).
2. `composer dev` (server + queue + Vite), open `http://localhost:8000`.
3. In **Pengaturan AI**, the active provider answers (send one test prompt). Ollama or the ITS gateway, as the rubric asks.
4. Register a second account (`/register`) to show that chats do not leak between users.
5. Open a MySQL client (phpMyAdmin / `mysql` CLI) on the `chat_messages` table, ready to show.

### On stage

| # | Show | Say (requirement) |
|---|---|---|
| 1 | Open `/chat` while logged out: it redirects to login. Log in as `admin@example.com`. | Requirement 2: only logged-in users reach the chat (Breeze `auth` middleware). |
| 2 | Pick the demo database, press **Chat baru**: a new chat appears in the left list and the right window opens it. | Requirement 1: `SessionList` dispatches `session-selected`, `ChatWindow` listens with `#[On]`. |
| 3 | Send *"Buatkan query SQL untuk 5 tabel terbesar"* and press **Kirim** twice quickly. | Requirement 3: `wire:loading` disables the button, only one message is sent. |
| 4 | Watch the reply appear word by word. | Challenge 1: `wire:stream` typing effect. |
| 5 | The **Kode** panel opens beside the chat with the highlighted SQL. | Challenge 2: split-panel code visualizer. |
| 6 | The chat in the left list gets its title from the prompt and moves to the top. | Requirement 1, the other way: `ChatWindow` dispatches `message-sent` to `SessionList`. |
| 7 | Refresh the browser: the chat is still there. Show `chat_messages` in MySQL: the user prompt then the assistant reply, in order. | Requirement 4: stored in MySQL through `ChatMessage`, not in memory. |
| 8 | Log in as the second account: the admin's chats are not listed. | Requirement 2: every chat query is filtered by `user_id`. |
| 9 | Open `/scan`, press start: the progress bar fills on its own. | Challenge 3: `wire:poll.1s`. |
| 10 | (If asked) Turn off the network or set a wrong API key and send a prompt: a readable error appears, the app does not crash. | Rubric "Konektivitas API LLM": `try/catch` plus `AiErrorTranslator`. |

### Likely questions

- **Why two components?** Each re-renders on its own; they share nothing but events, so the list does not reload while the AI streams.
- **How is double submit blocked?** On the client by `wire:loading.attr="disabled"`, on the server by `$isSending`.
- **Is streamed text safe?** Every chunk is rendered with `Str::markdown` and `html_input => escape`, so model output cannot inject HTML.

## Screenshots

<!-- Save the screenshots in screenshots/ with these names. -->
![Chat workspace](screenshots/chat-workspace.png)
![Loading state while the AI answers](screenshots/chat-loading.png)
![Scan progress bar](screenshots/scan-progress.png)
