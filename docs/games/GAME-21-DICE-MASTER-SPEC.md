# Game 21: Dice Master — Product and Engineering Specification

## Product intent
A precision dice strategy game with solo challenges and deterministic challenge seeds.

## Game rules and state transitions
Players choose a risk tier, commit a roll action, and score combinations across a fixed round budget. Server-authoritative dice generation; never trust client-provided faces. Include straight, triples, full-house and exact-target objectives; tie-break by objective completion then turns used.

## Player experience
- Provide a complete playable flow: entry, rules/help, ready state, active play, pause/resume where appropriate, completion, results and replay.
- Responsive desktop and mobile layout; touch, mouse and keyboard input where practical.
- Original visual identity, polished motion and sound controls; all assets must be original, properly licensed or generated for this project.
- Clear empty, loading, validation, network-retry and terminal states. No demo mode or placeholder screens.

## Domain model proposal
dice_rounds, dice_rolls, challenge_seed, score_events

## Architecture and standalone packaging
- Deliver as an independently installable Laravel add-on with its own Composer package identity, service provider, routes, migrations, config, views/assets, translations, tests, README, CHANGELOG and license notices.
- The package must run in a clean compatible Laravel host without Gameply Core. Any Gameply-specific adapter is optional and isolated.
- Keep game rules in framework-independent domain services; Laravel controllers/resources are thin transport layers.
- Publish only namespaced routes, config keys, migrations and assets. Support install, update, rollback and uninstall without damaging unrelated host data.
- No external game API, Firebase, hosted game engine or mandatory third-party runtime service.

## Security, fairness and reliability
Seeded reproducibility, cryptographically secure server RNG for live play, idempotent roll commands, replay log, rate limits, accessible high-contrast dice.
- Server-authoritative state transitions; validate ownership, session status, turn/order and optimistic version on every mutation.
- Use database transactions for multi-record moves and append-only event history for replay/audit where applicable.
- Apply request validation, authorization, CSRF protection for web flows, rate limits and safe serialization.
- Points are entertainment-only and non-transferable: no deposits, withdrawals, cash prizes, redemption or real-money wagering.

## Acceptance tests (required before merge)
1. Domain unit tests for all rules, boundaries, invalid actions and terminal states.
2. Laravel feature tests for routes, authentication, authorization, ownership and validation.
3. Database tests for migrations, constraints, rollback/reapply and transaction integrity.
4. Clean-host installation test with no Gameply Core installed.
5. Security tests for tampering, replay/duplicate requests, cross-user access and information leakage.
6. Deterministic replay/seed tests and regression tests for every discovered defect.
7. UI/browser QA for desktop/mobile, keyboard/touch, loading/error/retry and completion flows.
8. Package build test: Composer metadata, archive contents, asset publication and documented install/update/uninstall.

## Definition of done
- All gameplay paths are implemented; no TODOs, stubs, fake outcomes or placeholder assets.
- Tests pass on supported PHP/Laravel matrix and MySQL; CI is green on the final PR head.
- Independent code/security review findings are resolved; manual QA evidence is recorded.
- README documents rules, configuration, extension points, compatibility, installation, upgrade, rollback and uninstall.
- PR is mergeable and merged only after all quality gates pass.

## Scope note
This PR defines requirements only. It is not evidence that the game is implemented or complete. Implementation must be tracked and verified separately.
