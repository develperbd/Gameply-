# Game 98: Robot Factory — Product and Engineering Specification

## Product intent
A factory automation puzzle where players assemble robots using production machines and logic circuits.

## Rules and state model
Define machine inputs/outputs, conveyor routing, recipe dependencies, power budgets, robot assembly validation, throughput, bottlenecks and level goals. Simulation is tick-based and deterministic; player designs are versioned.

## Player experience
- Complete onboarding, tutorial, objectives, active play, pause/resume, results, replay and progression.
- Original premium art direction, responsive desktop/mobile layout, accessible controls and optional sound.
- Clear loading, save/resume, error/retry and terminal states; no placeholder levels or fake results.

## Proposed domain model
factory_levels, machine_definitions, factory_sessions, machine_instances, conveyor_edges, production_ticks

## Standalone Laravel package architecture
- Independent Composer package with namespaced provider, routes, migrations, config, views/assets, translations, tests, README, changelog and license notices.
- Must install and run in a clean supported Laravel host without Gameply Core; optional adapter isolated.
- Framework-independent domain/simulation services; no external game API, Firebase or hosted runtime.
- Document compatibility, installation, update, rollback, uninstall, content authoring, extension points and reproducible ZIP.

## Security and integrity
Server validates graph connections and recipes; prevent cyclic unbounded processing; bounded ticks; transactional inventory and idempotent production.
- Enforce server-side authorization, ownership, state/version validation and transactional changes.
- Idempotent commands, bounded processing, safe serialization, rate limits and audit/replay history.
- Entertainment-only non-cash points; no deposits, withdrawals, redemption, cash prizes or wagering.

## Acceptance tests
1. Unit tests for rules, simulation, edge cases, boundaries and terminal states.
2. Feature tests for routes, authentication, authorization, ownership and validation.
3. Database migration/rollback/reapply, constraints, transactions and concurrency tests.
4. Clean Laravel host install without Gameply Core.
5. Security tests for tampering, replay, duplicate actions, cross-user access and hidden-state leakage.
6. Deterministic seed/replay and regression tests.
7. Browser QA desktop/mobile, accessibility, save/resume and complete game flow.
8. Composer archive, asset publishing and install/update/uninstall verification.

## Definition of done
No TODOs, stubs or placeholder assets; final-head CI green; independent security findings resolved; manual QA evidence recorded; documentation and release package complete; merge only after all gates pass.

## Scope note
Specification only; implementation is not claimed complete.
