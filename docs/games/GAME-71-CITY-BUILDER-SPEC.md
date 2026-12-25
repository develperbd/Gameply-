# Game 71: City Builder — Product and Engineering Specification

## Product intent
A grid-based city management simulation with zoning, roads, utilities and budgets.

## Rules and simulation model
Define tile grid, road connectivity, residential/commercial/industrial zones, service coverage, population growth, tax income, upkeep, demand, pollution and milestone goals. Simulation advances in bounded ticks.

## UX and content requirements
- Complete onboarding, rules, mode selection, gameplay, pause/resume, results and replay.
- Original commercial-quality art and UI, responsive desktop/mobile controls, polished animation and optional sound.
- Clear tutorials, accessible controls, reduced-motion setting and readable status feedback.
- No demo mechanics, placeholder assets or fake progression.

## Proposed domain model
city_maps, city_sessions, city_tiles, building_instances, simulation_ticks, budget_ledger

## Standalone Laravel package contract
- Independent Composer add-on with namespaced provider, routes, migrations, config, views/assets, translations, tests, README, changelog and license notices.
- Must run in a clean supported Laravel application without Gameply Core; optional adapter is isolated.
- Framework-independent simulation/domain services; no external game API, Firebase or hosted runtime.
- Document compatibility, install/update/rollback/uninstall, configuration, extension points and reproducible release ZIP.

## Security and integrity
Server owns economy and tick resolution; validate placement and resource balance; bound simulation complexity; prevent negative/forged budgets and duplicate tick processing.
- Authoritative server-side ownership, simulation, validation, version checks and transactional state changes.
- Idempotent commands/ticks, safe serialization, rate limits and auditable event history.
- In-game currency/points are non-cash and non-transferable. No deposits, withdrawals, redemption, cash prizes or wagering.

## Acceptance tests
1. Unit tests for simulation rules, physics/economy boundaries and scoring.
2. Feature tests for routes, authentication, authorization, ownership and validation.
3. Database migrations, rollback/reapply, constraints, transactions and tick idempotency.
4. Clean Laravel host install without Gameply Core.
5. Security tests for tampering, replay, duplicate actions, cross-user access and economy/inventory exploits.
6. Deterministic simulation fixtures and regression coverage.
7. Browser QA desktop/mobile, controls, accessibility, save/resume and full session completion.
8. Composer archive, asset publishing and install/update/uninstall checks.

## Definition of done
No TODOs/stubs/placeholders; final-head CI green; independent security review resolved; manual QA evidence recorded; docs and release package complete; merge only after all gates pass.

## Scope note
Specification only; this PR does not claim implementation is complete.
