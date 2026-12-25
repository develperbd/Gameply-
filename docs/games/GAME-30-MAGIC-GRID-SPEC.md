# Game 30: Magic Grid — Product and Engineering Specification

## Product intent
A number-placement puzzle based on arithmetic constraints and magic-square patterns.

## Rules and state model
Define default 3x3 magic-square mode, number range, row/column/diagonal target sums, uniqueness, hint penalties, notes, timer and completion verification. Additional grid sizes are separate versioned modes.

## Player experience
- Complete rules/help, onboarding, ready state, active play, pause/resume, results and replay.
- Original premium visual design, responsive desktop/mobile layout, keyboard/touch support and reduced-motion option.
- Clear loading, validation, error/retry and terminal states. No demo mechanics or placeholder puzzles.

## Proposed domain model
magic_grid_templates, magic_grid_sessions, magic_grid_moves, hint_events, puzzle_results

## Standalone Laravel add-on contract
- Independent Composer package with namespaced provider, routes, migrations, config, views/assets, translations, tests, README, changelog and license notices.
- Must run in a clean supported Laravel host without Gameply Core; optional Gameply adapter is isolated.
- Framework-independent puzzle rules; no external game API, Firebase or hosted game runtime.
- Document compatibility, install, update, rollback, uninstall, extension points and reproducible release ZIP.

## Security and reliability
Validate template uniqueness/solvability at publish time; hide solution until allowed; server-side completion; accessibility and boundary tests.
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
