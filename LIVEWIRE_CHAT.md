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
| Challenge 2, syntax highlighting | `resources/js/highlight.js` |
| Challenge 3, `wire:poll` progress | `resources/views/livewire/scan/scan-progress.blade.php` |

## Screenshots

<!-- Save the screenshots in screenshots/ with these names. -->
![Chat workspace](screenshots/chat-workspace.png)
![Loading state while the AI answers](screenshots/chat-loading.png)
![Scan progress bar](screenshots/scan-progress.png)
