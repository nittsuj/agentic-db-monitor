# ADR 0004: Session Auth for the UI, Sanctum Tokens for the API

## Status
**Accepted**

## Context & Problem Statement
The app holds database credentials and can run approved SQL, so every page needs a signed-in user. Other clients (scripts, a future mobile app) also need to call the chat over HTTP, with rate limits because every call costs provider quota.

## Options Considered
1. **JWT (custom or `tymon/jwt-auth`):** Stateless, but revocation needs a deny list, and the browser UI would have to store tokens.
2. **Laravel Passport (OAuth2):** Full OAuth server; far more than a single first-party API needs.
3. **Session auth + Laravel Sanctum:** Cookie sessions for the Livewire UI; Sanctum personal access tokens for the API, stored hashed and revocable.

## Decision Outcome
**Chosen Option: Session auth for the UI, Sanctum tokens for the API**
`routes/web.php` wraps every page in the `auth` middleware; login, registration and password reset live in `routes/auth.php`. The API issues a token at `POST /api/login` and protects `/api/chat-ai` with `auth:sanctum`. Rate limits: token login 5 per minute per email and IP; chat `LLM_HUB_RATE_LIMIT` per minute per user (default 20).

## Consequences
### Positive
- **No tokens in the browser:** the UI uses an HTTP-only session cookie.
- **Revocable tokens:** `POST /api/logout` deletes the token.
- **Quota protection:** per-user rate limits on the paid endpoint.
### Negative
- **Two auth mechanisms** to understand and test (`AuthenticationTest`, `ApiTokenTest`).
