# Remaining Gameply Delivery Backlog

This document tracks every remaining product item from the controlled 100-game catalog and the commercial add-on catalog. It is a delivery register, not a claim that unimplemented items are complete.

## Delivery policy

- Keep one game implementation active at a time. Finish, test, review, and merge it before starting the next game's implementation.
- Each game receives its own requirements/specification PR and a separate implementation PR.
- Each commercial add-on receives its own implementation PR and must pass a clean Laravel host install without Gameply Core.
- Do not create empty or placeholder PRs merely to inflate PR count. A PR must contain reviewable work and evidence.
- No Firebase, external game-runtime APIs, hosted game engines, demo mechanics, or production placeholders.
- No real-money wagering, deposits, withdrawals, cash prizes, or redeemable points.
- Do not deploy to cPanel until all planned work and release gates are accepted.

## Current active work

| Item | Current reference | Status | Next acceptance action |
|---|---|---|---|
| Game 13 — Solitaire Classic | [PR #28](https://github.com/develperbd/Gameply-/pull/28) | Implementation PR open; latest head has follow-up fixes not yet CI-verified | Run CI on latest head, resolve review feedback, complete browser/accessibility QA and independent security review |
| Game 12 — Rummy Arena | [PR #25](https://github.com/develperbd/Gameply-/pull/25) | Implementation merged; README says initial package is in progress, while PR #25 reports CI evidence | Reconcile main-branch code, CI evidence, and status wording; do not claim complete until current main is verified |
| Core authentication | [PR #4](https://github.com/develperbd/Gameply-/pull/4), [Issue #3](https://github.com/develperbd/Gameply-/issues/3) | Login, registration and password reset merged; email verification remains a launch-policy decision | Decide whether verification is mandatory; if enabled, create a dedicated implementation PR and tests |
| Tournament Management | packages/gameply/tournament-management/ | Core lifecycle exists; repository catalog explicitly says not marketplace-ready | Perform package audit and create a separate hardening PR with clean-host install, migration/rollback, authorization, upgrade and ZIP checks |
| Module runtime lifecycle | docs/MODULE-MANIFEST.md | Metadata registry/validation exists; trusted code install, signed release verification, upgrade orchestration, rollback and uninstall are future work | Separate PRs for signed package verification and safe lifecycle orchestration; never execute arbitrary uploaded PHP |

## Remaining game implementation register

The game master list is authoritative. Statuses below are planned unless an active reference is shown.

| Game | Title | Status / next PR |
|---:|---|---|
| 13 | Solitaire Classic | Active implementation: PR #28 |
| 14 | Speed Cards | Spec PR and implementation PR after Game 13 acceptance |
| 15 | Memory Cards | Spec PR and implementation PR |
| 16 | Poker Duel | Spec PR and implementation PR |
| 17 | Blackjack Tournament | Spec PR and implementation PR |
| 18 | Color Card Challenge | Spec PR and implementation PR |
| 19 | Sequence Master | Spec PR and implementation PR |
| 20 | Royal Deck Challenge | Spec PR and implementation PR |
| 21 | Dice Master | Spec PR and implementation PR |
| 22 | Ludo Arena | Spec PR and implementation PR |
| 23 | Snake & Ladder | Spec PR and implementation PR |
| 24 | Number Prediction | Spec PR and implementation PR |
| 25 | Sudoku Master | Spec PR and implementation PR |
| 26 | 2048 Challenge | Spec PR and implementation PR |
| 27 | Minefield Puzzle | Spec PR and implementation PR |
| 28 | Match 3 Puzzle | Spec PR and implementation PR |
| 29 | Block Puzzle | Spec PR and implementation PR |
| 30 | Magic Grid | Spec PR and implementation PR |
| 31 | Space Shooter | Spec PR and implementation PR |
| 32 | Brick Breaker | Spec PR and implementation PR |
| 33 | Bubble Shooter | Spec PR and implementation PR |
| 34 | Fruit Slice | Spec PR and implementation PR |
| 35 | Endless Runner | Spec PR and implementation PR |
| 36 | Racing Challenge | Spec PR and implementation PR |
| 37 | Tower Builder | Spec PR and implementation PR |
| 38 | Target Shooter | Spec PR and implementation PR |
| 39 | Fishing Master | Spec PR and implementation PR |
| 40 | Jump Master | Spec PR and implementation PR |
| 41 | Treasure Hunt | Spec PR and implementation PR |
| 42 | Crystal Quest | Spec PR and implementation PR |
| 43 | Kingdom Defense | Spec PR and implementation PR |
| 44 | Battle Arena | Spec PR and implementation PR |
| 45 | Zombie Survival | Spec PR and implementation PR |
| 46 | Monster Quest | Spec PR and implementation PR |
| 47 | Gold Miner | Spec PR and implementation PR |
| 48 | Spin & Match | Spec PR and implementation PR |
| 49 | Treasure Slots | Spec PR and implementation PR |
| 50 | Mega Jackpot Challenge | Spec PR and implementation PR |
| 51 | Chess Master | Spec PR and implementation PR |
| 52 | Checkers Arena | Spec PR and implementation PR |
| 53 | Crossword Builder | Spec PR and implementation PR |
| 54 | Word Search | Spec PR and implementation PR |
| 55 | Word Connect | Spec PR and implementation PR |
| 56 | Quiz Master | Spec PR and implementation PR |
| 57 | Logic Detective | Spec PR and implementation PR |
| 58 | Pattern Matrix | Spec PR and implementation PR |
| 59 | Jigsaw Studio | Spec PR and implementation PR |
| 60 | Tower of Hanoi | Spec PR and implementation PR |
| 61 | Football Challenge | Spec PR and implementation PR |
| 62 | Cricket Challenge | Spec PR and implementation PR |
| 63 | Basketball Shootout | Spec PR and implementation PR |
| 64 | Tennis Rally | Spec PR and implementation PR |
| 65 | Pool Master | Spec PR and implementation PR |
| 66 | Bowling Pro | Spec PR and implementation PR |
| 67 | Table Tennis Rally | Spec PR and implementation PR |
| 68 | Golf Precision | Spec PR and implementation PR |
| 69 | Car Racing Pro | Spec PR and implementation PR |
| 70 | Bike Racing Challenge | Spec PR and implementation PR |
| 71 | City Builder | Spec PR and implementation PR |
| 72 | Farm Manager | Spec PR and implementation PR |
| 73 | Restaurant Manager | Spec PR and implementation PR |
| 74 | Business Tycoon | Spec PR and implementation PR |
| 75 | Airport Manager | Spec PR and implementation PR |
| 76 | Zoo Manager | Spec PR and implementation PR |
| 77 | Hotel Manager | Spec PR and implementation PR |
| 78 | Train Network | Spec PR and implementation PR |
| 79 | Space Colony | Spec PR and implementation PR |
| 80 | Theme Park Builder | Spec PR and implementation PR |
| 81 | Multiplayer Ludo | Spec PR and implementation PR |
| 82 | Chess Arena | Spec PR and implementation PR |
| 83 | Checkers League | Spec PR and implementation PR |
| 84 | Quiz Battle | Spec PR and implementation PR |
| 85 | Team Challenge | Spec PR and implementation PR |
| 86 | Word Battle | Spec PR and implementation PR |
| 87 | Drawing & Guess | Spec PR and implementation PR |
| 88 | Connect Four Arena | Spec PR and implementation PR |
| 89 | Tic-Tac-Toe League | Spec PR and implementation PR |
| 90 | Mini Game Party | Spec PR and implementation PR |
| 91 | Dragon Arena | Spec PR and implementation PR |
| 92 | Phantom Maze | Spec PR and implementation PR |
| 93 | Sky Islands | Spec PR and implementation PR |
| 94 | Cyber Heist | Spec PR and implementation PR |
| 95 | Elemental Clash | Spec PR and implementation PR |
| 96 | Deep Sea Explorer | Spec PR and implementation PR |
| 97 | Time Rift | Spec PR and implementation PR |
| 98 | Robot Factory | Spec PR and implementation PR |
| 99 | Ancient Temple | Spec PR and implementation PR |
| 100 | Galaxy Conquest | Spec PR and implementation PR |

## Commercial add-on backlog

All products below are separate standalone packages. Tournament Management is the only product currently described as implemented-but-not-marketplace-ready; the rest remain planned.

| # | Add-on | Status / required PR |
|---:|---|---|
| 01 | Tournament Management | Hardening PR: clean-host install, full authorization/ownership review, upgrade/rollback, docs, release ZIP |
| 02 | Leaderboard Pro | New standalone implementation PR |
| 03 | Achievement & Badge | New standalone implementation PR |
| 04 | Daily Challenge | New standalone implementation PR |
| 05 | Reward Management | New standalone implementation PR; non-cash only |
| 06 | Game Analytics | New standalone implementation PR with privacy-safe aggregation |
| 07 | Player Statistics | New standalone implementation PR |
| 08 | Anti-Cheat Monitor | New standalone implementation PR |
| 09 | Game Theme Builder | New standalone implementation PR |
| 10 | Sound & Animation Manager | New standalone implementation PR |
| 11 | Game Module Manager | New standalone implementation PR |
| 12 | Game Update Manager | New standalone implementation PR; signed artifacts and rollback |
| 13 | Multiplayer Engine | New standalone implementation PR |
| 14 | Matchmaking System | New standalone implementation PR |
| 15 | Notification Center | New standalone implementation PR |
| 16 | Referral & Affiliate | New standalone implementation PR; fraud controls and non-cash scope |
| 17 | Subscription Manager | New standalone implementation PR; provider-neutral hooks, no cash wagering |
| 18 | Virtual Currency Wallet | New standalone implementation PR; non-cash ledger only |
| 19 | Audit & Activity Logger | New standalone implementation PR |
| 20 | API Access Manager | New standalone implementation PR |

## Cross-cutting core feature backlog

1. **Authentication policy:** decide email verification policy; if required, implement verification, resend throttling, verified-only access policy, expiry and recovery tests.
2. **Module package trust:** signed release metadata and artifact verification before trusted installation; reject arbitrary uploads and provider execution.
3. **Module lifecycle:** safe install/enable/disable/upgrade/rollback/uninstall orchestration, compatibility checks, migration recovery and audit records.
4. **Admin operations:** verify settings, player profile/preferences, module catalog, category management, maintenance mode, health checks and backup/restore workflows against the requirements.
5. **Observability:** structured operational logs, privacy-safe event retention, actionable health reporting and failure recovery.
6. **Packaging:** reproducible standalone ZIPs, clean Laravel host matrix, dependency/license review and install/update/uninstall documentation.

## Release QA register

The following are release gates for implemented games and add-ons, not substitutes for implementation PRs:

- Desktop, tablet and mobile browser gameplay QA.
- Keyboard navigation and screen-reader verification.
- Independent security review: authorization/IDOR, hidden-state exposure, replay, CSRF, rate limits, concurrency, idempotency and disabled-module behavior.
- MySQL integration and clean-host Laravel install/rollback on the exact candidate commit.
- Reconcile every README/catalog status with merged source and current CI evidence.
- Confirm every PR is reviewed, conflict-free, required checks green and merged before calling the item accepted.

## Definition of completion

A backlog row is complete only when its implementation PR is merged after required CI, security, integration, manual QA and documentation gates pass. A specification PR, branch, draft PR, or green run on an older commit is not completion evidence.
