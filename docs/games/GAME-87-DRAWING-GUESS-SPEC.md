# Game 87: Drawing & Guess — Product and Engineering Specification

## Product intent
A multiplayer drawing and guessing party game with rotating artists and timed rounds.

## Rules and state transitions
Define room lifecycle, artist rotation, prompt selection, drawing event protocol, guess normalization, hints, scoring by time, moderation/reporting and reconnect. Drawing events use bounded vector strokes; no external whiteboard runtime required.

## Player experience
- Complete onboarding, rules, room/mode setup, ready, active play, results, rematch and replay.
- Original polished visuals, responsive desktop/mobile interface, accessible controls and clear round status.
- Explicit loading, timeout, reconnect, moderation, error/retry and terminal states.
- No fake players or placeholder interactions presented as live multiplayer.

## Proposed domain model
draw_rooms, room_members, prompt_sets, drawing_strokes, guesses, round_scores, moderation_reports

## Standalone Laravel add-on contract
- Independent Composer package with namespaced provider, routes, migrations, config, views/assets, translations, tests, README, changelog and license notices.
- Must run in a clean supported Laravel host without Gameply Core; optional adapter only.
- Framework-independent game rules; documented replaceable realtime transport. No external game API/Firebase runtime.
- Document install/update/rollback/uninstall, compatibility, extension points and reproducible release ZIP.

## Security, fairness and moderation
Sanitize and bound stroke payloads; authorize artist-only drawing; prevent prompt leakage; rate-limit guesses/events; moderation and retention controls.
- Enforce authentication, membership, ownership, roles, state/version checks and transactional updates.
- Idempotent events, bounded payloads, rate limits, safe serialization and audit logs.
- Non-cash entertainment points only. No deposits, withdrawals, redemption, cash prizes or wagering.

## Acceptance tests
1. Unit tests for game rules, scoring, deadlines, moderation and terminal states.
2. Feature tests for routes, auth, roles, membership, ownership and validation.
3. Database migration/rollback/reapply, constraints, transactions and concurrency tests.
4. Clean Laravel host installation without Gameply Core.
5. Security tests for tampering, replay, spoofed events, cross-room access and hidden-data leakage.
6. Deterministic fixtures and regression tests.
7. Multi-client browser QA desktop/mobile, latency, disconnect/reconnect and complete room lifecycle.
8. Composer archive, asset publication and install/update/uninstall checks.

## Definition of done
No TODOs, stubs or fake multiplayer; final-head CI green; independent security findings resolved; multi-client QA evidence recorded; docs and release package complete; merge only after all gates pass.

## Scope note
Specification only. Implementation is not claimed complete.
