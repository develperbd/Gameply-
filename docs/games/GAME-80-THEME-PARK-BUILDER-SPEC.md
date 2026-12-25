# Game 80: Theme Park Builder — Product and Engineering Specification

## Product intent
A creative theme-park management simulation with rides, paths, guests and operations.

## Rules and state transitions
Define build grid, ride footprints, path connectivity, ride capacity/reliability, guest needs, queues, staff, maintenance, park rating and scenario goals. In-game prices only; no real purchases.

## Player experience
- Complete onboarding, rules, room/scenario setup, ready state, active play, pause/reconnect, results and rematch/replay.
- Original premium visuals, responsive desktop/mobile UI, accessible controls and clear live status.
- Explicit loading, disconnected, timeout, retry, empty and terminal states.
- No placeholder matches, fake players or simulated completion presented as real multiplayer.

## Proposed domain model
park_scenarios, park_tiles, ride_instances, guest_groups, staff_assignments, maintenance_events, park_ticks

## Standalone Laravel add-on architecture
- Independent Composer package with namespaced provider, routes, migrations, config, views/assets, translations, tests, README, changelog and license notices.
- Must work in a clean supported Laravel host without Gameply Core; optional integration adapter only.
- Framework-independent game rules; transport/realtime layer must be replaceable and documented. No external game API or Firebase runtime.
- Document install/update/rollback/uninstall, compatibility, extension points and reproducible release ZIP.

## Security, fairness and reliability
Validate placement and path graph; server calculates guest/economy outcomes; prevent duplicate revenue and invalid ride capacity; safe asset upload policy.
- Server-authoritative ownership, state transitions, deadlines, authorization and transactional persistence.
- Idempotency keys, safe serialization, rate limits, audit trail and reconnect-safe versioning.
- Non-cash points/ratings only; no deposits, withdrawals, redemption, cash prizes or real-money wagering.

## Acceptance tests
1. Unit tests for rules, deadlines, tie-breaks, reconnect and terminal states.
2. Feature tests for auth, authorization, room/league ownership, invites and validation.
3. Database migration/rollback/reapply, constraints, transaction and concurrency tests.
4. Clean Laravel host installation without Gameply Core.
5. Security tests for seat hijacking, tampering, replay, duplicate actions, cross-user access and answer leakage.
6. Deterministic fixtures and regression tests for reconnect/timeouts.
7. Browser QA desktop/mobile, multiple participants, latency, disconnect/reconnect and complete match flow.
8. Composer archive, asset publishing and install/update/uninstall verification.

## Definition of done
No TODOs, stubs, fake multiplayer or placeholder assets; final-head CI green; independent security review resolved; multi-client manual QA evidence recorded; docs and release package complete; merge only after all gates pass.

## Scope note
Specification only; no implementation completion is claimed.
