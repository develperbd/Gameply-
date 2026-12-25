# Game 59: Jigsaw Studio — Product and Engineering Specification

## Product intent
A jigsaw puzzle experience with piece rotation, snapping, image packs and progress saving.

## Rules and state transitions
Define image licensing/ownership, puzzle cuts, piece identity, rotation steps, snap tolerance, edge constraints, completion, difficulty and resume persistence. Include custom image import policy and storage quotas if enabled.

## UX and accessibility
- Complete onboarding, rules/help, puzzle play, hints, pause/resume, results and replay.
- Original polished visual design, responsive desktop/mobile layout and clear interaction feedback.
- Keyboard/touch support, focus visibility, readable contrast, screen-reader labels and non-color-only cues.
- Loading, validation, error/retry and completion states; no placeholder puzzles or content.

## Proposed data model
jigsaw_image_packs, jigsaw_puzzles, jigsaw_sessions, piece_states, placement_events

## Commercial standalone Laravel package
- Independent Composer package with namespaced service provider, routes, migrations, config, views/assets, translations, tests, README, changelog and license notices.
- Installable and functional in a clean supported Laravel host without Gameply Core; optional Gameply adapter only.
- Keep puzzle rules in framework-independent domain services. No external game API, Firebase or hosted game runtime.
- Document compatibility, install/update/rollback/uninstall, extension points, asset rights and reproducible release ZIP.

## Security and integrity
Verify asset rights and uploads; validate image MIME/size; isolate private images; server checks piece identity/placement and prevent path traversal.
- Enforce authentication, authorization, ownership, input validation, state/version checks and transactional writes.
- Idempotent commands, rate limits, safe serialization and audit/replay records.
- Points are non-cash entertainment scores only; no wagering, deposits, withdrawals, redemption or cash prizes.

## Acceptance tests
1. Unit tests for rules, puzzle generation/uniqueness, boundaries and terminal conditions.
2. Feature tests for routes, auth, authorization, ownership and malformed input.
3. Database migrations, rollback/reapply, constraints and transaction tests.
4. Clean Laravel host installation without Gameply Core.
5. Security tests for tampering, replay, duplicate requests, cross-user access and solution leakage.
6. Deterministic puzzle fixtures and regression tests.
7. Browser QA desktop/mobile, keyboard/touch, accessibility, save/resume and full completion.
8. Composer/package archive, asset publication and install/update/uninstall checks.

## Definition of done
No TODOs, stubs or placeholder puzzles; final-head CI green; independent security findings resolved; manual QA evidence recorded; docs and package release validation complete; merge only after all gates pass.

## Scope note
This PR specifies requirements only; implementation is tracked separately.
