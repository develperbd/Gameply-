# Game 93: Sky Islands — Product and Engineering Specification

## Product intent
A floating-island exploration and platform puzzle with bridges, collectibles and environmental hazards.

## Rules and state model
Define island graph, traversal physics, jump windows, bridge construction constraints, collectible objectives, wind zones, checkpoints and stage completion. Level geometry and physics constants are versioned.

## Experience and content
- Complete tutorial, objectives, active gameplay, pause/resume, results, replay and progression.
- Original premium visual world, responsive desktop/mobile controls, polished motion and optional sound.
- Accessible controls, clear objective/status feedback, readable contrast and reduced-motion support.
- No placeholder levels, fake outcomes or incomplete game loops.

## Proposed domain model
sky_levels, island_nodes, bridge_edges, sky_sessions, traversal_events, collectible_events

## Standalone Laravel add-on architecture
- Independent Composer package with namespaced provider, routes, migrations, config, views/assets, translations, tests, README, changelog and license notices.
- Must run in a clean supported Laravel host without Gameply Core; optional adapter isolated.
- Framework-independent domain/simulation services. No external game API, Firebase or hosted game runtime.
- Document compatibility, install/update/rollback/uninstall, content authoring, extension points and reproducible release ZIP.

## Security and reliability
Server validates reachable paths and bridge resources; deterministic level seeds; anti-teleport checks; prevent duplicate collectibles.
- Server-side authorization, ownership, state/version validation and transactional mutations.
- Idempotent actions, safe serialization, rate limits, audit/replay history and secure randomization.
- Non-cash entertainment points only; no deposits, withdrawals, cash prizes, redemption or wagering.

## Acceptance tests
1. Unit tests for rules, movement, combat/puzzle logic, boundaries and terminal states.
2. Feature tests for routes, authentication, authorization, ownership and validation.
3. Database migration/rollback/reapply, constraints and transaction tests.
4. Clean Laravel host install without Gameply Core.
5. Security tests for tampering, replay, duplicate actions, cross-user access and hidden-state leakage.
6. Deterministic seed/replay fixtures and regression coverage.
7. Browser QA desktop/mobile, accessibility, controls, save/resume and complete scenario.
8. Composer archive, asset publishing and install/update/uninstall verification.

## Definition of done
No TODOs, stubs or placeholder content; final-head CI green; independent security review resolved; manual QA evidence recorded; documentation and release package complete; merge only after all gates pass.

## Scope note
Specification only; implementation is not claimed complete.
