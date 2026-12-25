# Game 34: Fruit Slice — Product and Engineering Specification

## Product intent
A reflex arcade game where players swipe through fruit targets while avoiding hazards.

## Rules and state model
Specify spawn lanes, object velocity, swipe-segment intersection, multi-target scoring, combo windows, hazard penalties, lives and round duration. Use original vector/sprite assets and optional accessibility-friendly reduced-motion mode.

## Player experience and visual quality
- Complete onboarding, rules/help, ready, active play, pause/resume, results and replay flows.
- Original premium art direction, responsive desktop/mobile layout, polished animations and controllable sound.
- Keyboard/touch/mouse support where appropriate; reduced-motion and readable contrast options.
- Explicit loading, offline/retry, validation, empty and terminal states. No demo screens or placeholder mechanics.

## Proposed domain records
fruit_sessions, spawn_events, swipe_events, hit_events, score_events

## Standalone commercial package requirements
- Independently installable Laravel Composer package with namespaced service provider, routes, migrations, config, views/assets, translations, tests, README, changelog and license notices.
- Must work in a clean supported Laravel host without Gameply Core; Gameply integration is an optional adapter.
- Keep gameplay rules in framework-independent domain services. No external game API, Firebase or hosted engine/runtime dependency.
- Document installation, updates, rollback, uninstall, compatibility, extension points and release ZIP contents.

## Security and reliability
Do not trust client score/hit claims; server validates timestamped input windows and replay; rate-limit actions; test false positives and latency tolerance.
- Authoritative server-side session ownership, state transitions, validation and version checks.
- Transactional state updates, idempotency keys, safe serialization, rate limits and audit/replay records.
- Entertainment-only non-transferable points. No deposits, withdrawals, cash prizes, redemption or real-money wagering.

## Required acceptance tests
1. Domain tests for rules, boundaries, collision/transition logic and terminal states.
2. Feature tests for routes, authentication, authorization, ownership and malformed requests.
3. Database migration, rollback/reapply, constraints and transaction-integrity tests.
4. Clean Laravel host install with no Gameply Core.
5. Security tests for tampering, replay, duplicate commands, cross-user access and information leakage.
6. Deterministic seed/replay and regression tests.
7. Browser QA on desktop and mobile, including controls, accessibility, latency/retry and full completion.
8. Composer/package archive, asset publication and install/update/uninstall validation.

## Definition of done
No TODOs, stubs, fake outcomes or placeholder assets; final-head CI green; security review findings resolved; manual QA evidence recorded; documentation complete; PR mergeable and merged only after all gates pass.

## Scope note
This PR defines requirements only. It does not claim implementation or completion.
