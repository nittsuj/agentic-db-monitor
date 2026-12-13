# ADR 0011: PHPUnit Feature Tests with Faked LLM Calls

## Status
**Accepted**

## Context & Problem Statement
The app runs SQL on real databases and calls paid LLM APIs. Tests must prove the safety rules hold (no write without approval, one statement only, no cross-project data) without hitting a network or a real database server. The course requires at least 5 tests.

## Options Considered
1. **Pest:** Nicer syntax, but another layer over PHPUnit with no added coverage.
2. **Browser tests (Dusk/Playwright) as the main suite:** Close to real use, but slow and brittle.
3. **PHPUnit 12 feature and unit tests:** `Livewire::test()` for pages, `Prism::fake()` for LLM replies, `Queue::fake()` and `Event::fake()` for side effects, on in-memory SQLite.

## Decision Outcome
**Chosen Option: PHPUnit 12, feature-first**
Each business rule names its test in [../../02_business_rules/business_rules.md](../../02_business_rules/business_rules.md). Pint enforces code style. Playwright is used only for manual screenshots, not in the suite.

## Consequences
### Positive
- **Fast and offline:** the full suite (about 500 tests) needs no network.
- **Rules are traceable** from document to test.
### Negative
- **Fakes can drift** from real provider behaviour; provider quirks are only caught by hand.
- **No browser coverage** of Alpine-only behaviour such as dialogs.
