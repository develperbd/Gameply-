# Commercial Add-on 7: Player Statistics — Product and Engineering Specification

## Product intent
Player profile statistics, game history, personal bests, streaks and comparisons.

## Functional scope and lifecycle
Define authoritative stats ingestion, per-game schemas, aggregation windows, privacy controls, profile visibility, export and recalculation. Preserve source event provenance and distinguish verified from provisional metrics.

## Proposed data model
player_stat_definitions, player_stat_values, game_history, personal_bests, stat_snapshots

## Standalone package and commercial release contract
- Independent Composer package with namespaced provider, routes, migrations, config, views/assets, translations, tests, README, changelog and license notices.
- Compatible with clean supported Laravel hosts without Gameply Core. Optional Gameply adapter must be isolated.
- Document APIs/events, permissions, configuration, compatibility, installation, upgrade, rollback, uninstall and release ZIP.
- No mandatory external runtime dependency; reproducible builds and asset/license inventory are required.

## Security and reliability
Player data access controls, branch isolation, no client writes to authoritative stats, privacy/export/delete workflows, aggregation idempotency.
- Enforce authorization and branch/tenant isolation in controllers, APIs, exports, queues and scheduled jobs.
- Use transactions, idempotency, safe serialization, rate limits, failure recovery and audit logs.
- Never trust client-provided permissions, stats, package manifests or release checksums.

## Acceptance tests
1. Unit tests for validation, lifecycle and domain rules.
2. Feature tests for routes, middleware, roles, ownership and tenant isolation.
3. Database migration/rollback/reapply, constraints and transaction tests.
4. Clean-host installation and disabled/uninstalled behavior.
5. Security tests for tampering, injection, path traversal, privilege escalation and cross-tenant access.
6. Integration tests with game packages and optional adapters.
7. UI/browser tests for workflows, accessibility, validation and error/retry states.
8. Failure tests for timeout, partial failure, retry, rollback and audit logging.
9. Reproducible Composer ZIP, signature/checksum, asset and install/update/uninstall validation.

## Definition of done
No TODOs/stubs; final-head CI green; independent security review resolved; manual QA recorded; docs and release artifact complete; merge only after all gates pass.

## Scope note
Specification only. This PR does not claim the add-on is implemented.
