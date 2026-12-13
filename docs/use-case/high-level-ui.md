# High-level UI

## Layout

Every signed-in page shares one shell: a sidebar on the left and the page on the right. On screens narrower than 1024 px the sidebar becomes a drawer opened by the menu button.

```
┌───────────────┬──────────────────────────────────────────────┐
│ ■ Nicodemus   │  Page title                     [Action]     │
│               │  One-line description                        │
│               │                                              │
│ Project aktif │  ┌─ status / alert ───────────────────────┐  │
│ [project   ▾] │  └────────────────────────────────────────┘  │
│ + Tambah ✎ Kelola                                            │
│               │  page content                                │
│ ▌Dashboard    │                                              │
│  Chat         │                                              │
│  Persetujuan 1│                                              │
│  Threshold    │                                              │
│  Scan skema   │                                              │
│  Pengaturan AI│                                              │
│ ───────────── │                                              │
│ ● qwen3:14b   │                                  ┌ toast ┐   │
│ Name   Keluar │                                  └───────┘   │
│ ☾ Tema  Data demo                                            │
└───────────────┴──────────────────────────────────────────────┘
```

## Pages

| Page | Route | Purpose | Main elements |
|---|---|---|---|
| Masuk / Daftar | `/login`, `/register` | Sign in or create an account | Brand panel, form |
| Dashboard | `/dashboard` | Is the database healthy? | Status line, last sample time, KPI cards, trends, pending approvals, thresholds, recent actions, time range control |
| Chat diagnostik | `/chat` | Ask the agent | Chat list, conversation, input, model picker, code panel |
| Riwayat chat | `/chat/history` | Review past chats | Table of conversations; detail page with tool calls |
| Persetujuan | `/approvals` | Decide on proposed SQL | Pending proposals with the command, confirmation dialog, decision history |
| Threshold | `/thresholds` | Set alert rules | Rules table, add or edit form |
| Scan skema | `/scan` | Find schema problems | Start button, progress bar, findings |
| Pengaturan AI | `/settings/ai` | Choose the model | Provider form, connection test, provider list |

## Design system

| Token | Value | Use |
|---|---|---|
| Mint | `#3DDBB0` | Primary buttons, active page marker, healthy state |
| Pine | `#0E2B27` | Text on mint |
| Accent text | `#087A5D` | Links and green text (meets 4.5:1 on white) |
| Canvas | `#EEF2F1` | Page background |
| Panel | `#FFFFFF` | Cards, sidebar |
| Danger | `#C92F37` | Breaches, errors, deny |
| Warning | `#A85F00` | Warnings |
| Display font | Space Grotesk | Page titles, metric numbers |
| Body font | IBM Plex Sans | All other text |
| Mono font | IBM Plex Mono | SQL, table and model names only |

Fonts are bundled (`@fontsource`), so the desktop app looks the same offline. Dark mode uses neutral greys with the same mint accent.

## Patterns

| Pattern | Rule |
|---|---|
| Page header | Page name only, one plain sentence below, actions on the right. |
| Status first | Pages that show health lead with one status line before details. |
| Empty state | `<x-empty>`: an icon, one sentence, and the action that fixes it. |
| Feedback | Every action confirms with a toast: success, info or error. |
| Risky actions | Confirm in a dialog that shows exactly what will happen and where. Button text names the action and target. |
| Copy | Indonesian, sentence case, no em dashes, no raw enum values such as `gt` or `mysql`. |
