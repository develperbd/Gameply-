# Commercial Add-on 16: Referral & Affiliate (non-cash) — Product and Engineering Specification

## Product intent
A non-cash referral attribution system with campaign links, milestones and abuse controls.

## Functional scope
Define referral codes, attribution window, eligibility, invite acceptance, milestone tracking and non-cash cosmetic/points rewards. Exclude commissions, cash payouts, withdrawal and redeemable balances.

## Proposed domain model
referral_codes, referral_visits, referral_attributions, referral_milestones, referral_rewards

## Standalone Laravel package requirements
- Independent Composer package with namespaced provider, routes, migrations, config, views/assets, translations, tests, README, changelog and license notices.
- Must work in a clean supported Laravel host without Gameply Core; optional Gameply adapter is isolated.
- Document APIs/events, permissions, configuration, compatibility, installation, upgrade, rollback, uninstall and reproducible release ZIP.
- No mandatory third-party runtime. External providers, if any, must be optional replaceable adapters with documented failure behavior.

## Security and reliability
Anti-self-referral, rate limits, attribution integrity, privacy consent, non-cash-only enforcement and duplicate reward prevention.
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
