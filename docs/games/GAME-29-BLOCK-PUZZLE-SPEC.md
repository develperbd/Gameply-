# Game 29: Block Puzzle — Product and Engineering Specification

## Product intent
A spatial placement puzzle with a 10x10 board, piece sets and row/column clears.

## Rules and state model
Define piece generation, rotation policy, legal placement, simultaneous row/column clearing, score, combo, no-legal-move detection and daily challenge seed. No random outcome is accepted from client.

## Player experience
- Complete rules/help, onboarding, ready state, active play, pause/resume, results and replay.
- Original premium visual design, responsive desktop/mobile layout, keyboard/touch support and reduced-motion option.
- Clear loading, validation, error/retry and terminal states. No demo mechanics or placeholder puzzles.

## Proposed domain model
block_sessions, block_placements, block_clears, piece_sets, score_events

## Standalone Laravel add-on contract
- Independent Composer package with namespaced provider, routes, migrations, config, views/assets, translations, tests, README, changelog and license notices.
- Must run in a clean supported Laravel host without Gameply Core; optional Gameply adapter is isolated.
- Framework-independent puzzle rules; no external game API, Firebase or hosted game runtime.
- Document compatibility, install, update, rollback, uninstall, extension points and reproducible release ZIP.

## Security and reliability
Server validates placements and score transitions; deterministic daily seeds; idempotent move IDs; keyboard/touch controls and replay tests.
- Enforce authentication, ownership, validation, state/version checks and transactional mutations.
- Idempotent actions, safe serialization, rate limits and auditable event history.
- Entertainment-only non-cash points; no wagering, deposits, withdrawals, redemption or cash prizes.

## Acceptance tests
1. Unit tests for rules, edge cases, puzzle validity and terminal states.
2. Feature tests for routes, authentication, authorization, ownership and validation.
3. Database migration/rollback/reapply, constraints and transaction tests.
4. Clean Laravel host installation without Gameply Core.
5. Security tests for tampering, replay, duplicate requests, cross-user access and hidden-solution leakage.
6. Deterministic seed/replay and regression tests.
7. Browser QA desktop/mobile, accessibility, keyboard/touch and complete gameplay.
8. Composer archive, asset publishing and install/update/uninstall verification.

## Definition of done
No TODOs, stubs or placeholder assets; final-head CI green; independent security findings resolved; manual QA evidence recorded; docs and release packaging complete; merge only after all gates pass.

## Scope note
Specification only; this PR does not claim implementation is complete.
