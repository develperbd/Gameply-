# Commercial Add-on 18: Virtual Currency Wallet (non-cash ledger only) — Product and Engineering Specification

## Product intent
A ledger for fictional, non-transferable game points used only inside the platform.

## Functional scope
Define point issuance, spending on approved non-cash features, balances as ledger projections, reversals, expiry, administrative adjustments and reconciliation. Explicitly prohibit cash conversion, transfers, withdrawal or redemption.

## Proposed domain model
wallet_accounts, wallet_transactions, wallet_holds, balance_snapshots, reconciliation_runs

## Standalone Laravel package requirements
- Independent Composer package with namespaced provider, routes, migrations, config, views/assets, translations, tests, README, changelog and license notices.
- Must work in a clean supported Laravel host without Gameply Core; optional Gameply adapter is isolated.
- Document APIs/events, permissions, configuration, compatibility, installation, upgrade, rollback, uninstall and reproducible release ZIP.
- No mandatory third-party runtime. External providers, if any, must be optional replaceable adapters with documented failure behavior.

## Security and reliability
Double-entry or append-only ledger, transactional balance updates, idempotency, strict non-cash policy, role separation and tamper-evident audit.
- Enforce authentication, authorization, ownership and branch/tenant isolation across HTTP, websocket, queue, scheduler and export paths.
- Transactions, idempotency, safe serialization, rate limits, audit logs, retries and failure recovery are required.
- Points/rewards are entertainment-only and non-cash. No deposits, withdrawals, cash prizes, redemption or real-money wagering.

## Acceptance tests
1. Unit tests for lifecycle, domain rules and edge cases.
2. Feature tests for routes, middleware, roles, ownership and tenant isolation.
3. Database migration/rollback/reapply, constraints, transactions and concurrency tests.
4. Clean Laravel host installation without Gameply Core.
5. Security tests for spoofing, replay, duplicate events, privilege escalation and cross-tenant access.
6. Integration tests with relevant game packages and provider adapters.
7. UI/browser tests for preferences, workflows, accessibility and failure states.
8. Failure tests for timeout, retry, duplicate webhook/message, partial failure and rollback.
9. Composer package archive, metadata, documentation and install/update/uninstall verification.

## Definition of done
No TODOs/stubs; final-head CI green; independent security review resolved; manual QA recorded; documentation and reproducible package complete; merge only after all gates pass.

## Scope note
Specification only; this PR does not claim the add-on is implemented.
