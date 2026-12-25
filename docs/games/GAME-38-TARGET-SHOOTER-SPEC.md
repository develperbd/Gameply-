# Game 38: Target Shooter — Product and Engineering Specification

## Product intent
A target-practice arcade game with accuracy, moving targets and timed rounds.

## Rules and state transitions
Specify target spawn patterns, hit zones, projectile/click input, ammo or shot limits, target armor, combo windows, round timer and score formula. Include aim-assist accessibility settings that do not inflate competitive scores.

## Experience and accessibility
- Complete rules/help, onboarding, ready, active, pause/resume, results and replay flows.
- Original polished graphics, responsive mobile/desktop presentation, optional sound and reduced-motion support.
- Clear controls, feedback, empty/loading/retry/error states and keyboard/touch support where appropriate.
- No placeholder art, fake results or incomplete gameplay.

## Proposed domain model
target_sessions, target_waves, shot_events, hit_results, score_events

## Standalone Laravel add-on contract
- Independent Composer package with namespaced provider, routes, config, migrations, views/assets, translations, tests, README, changelog and license notices.
- Must install and run in a clean supported Laravel application without Gameply Core. Gameply adapter remains optional.
- Framework-independent domain rules; no external game APIs, Firebase or hosted game runtime.
- Document compatibility, install, update, rollback, uninstall, extension points and reproducible release ZIP.

## Security and fairness
Server validates shot timing/position against target snapshots; action rate limits; anti-automation heuristics and replay audit.
- Enforce server-side ownership, authorization, state/version checks, validation and transactional updates.
- Idempotent commands, safe serialization, rate limiting, audit/replay evidence and secure randomization where relevant.
- Points are entertainment-only and non-transferable. No wagering, deposits, withdrawals, redemption or cash prizes.

## Acceptance gates
1. Unit tests for game rules, edge cases and state transitions.
2. Feature tests for routes, authentication, authorization, ownership and validation.
3. Database migration, rollback/reapply, constraints and transaction tests.
4. Clean Laravel host install without Gameply Core.
5. Security tests for tampering, replay, duplicate commands, cross-user access and hidden-state leakage.
6. Deterministic seed/replay and regression coverage.
7. Browser QA on desktop/mobile, controls, accessibility, retries and complete gameplay.
8. Composer archive, asset publishing and install/update/uninstall verification.

## Definition of done
All gameplay implemented without stubs/TODOs; final-head CI green; independent security findings resolved; manual QA evidence recorded; docs and package release checks complete; merge only after all gates pass.

## Scope note
Specification only. This PR is not evidence of implemented or completed gameplay.
