# Game 13 — Solitaire Classic: Product & Technical Specification

**Module ID:** `gameply.solitaire-classic`  
**Catalog slot:** 13 — Classic solo card games  
**Status:** Implementation in progress; not approved for release or merge.  
**Mode:** Free single-player Klondike practice. No payments, wagering, cash prizes, wallets, withdrawals, or redeemable points.

## 1. Product objective

Deliver an original, polished Klondike Solitaire game as an independently installable Laravel add-on. It must run in a clean supported Laravel host without Gameply Core. V1 supports Draw 1 and Draw 3, server-authoritative rules, replayable moves, undo, hints, statistics, and responsive accessible UI.

No opponent, multiplayer, external game API, Firebase, paid API, telemetry, or remote code dependency.

## 2. Rules and initial deal

- Use one standard 52-card deck: four suits, thirteen ranks, no jokers.
- Card identity is unique within a game: stable server-generated ID plus suit/rank.
- Shuffle server-side using a cryptographically secure Fisher–Yates implementation backed by PHP `random_int`.
- Deal seven tableau columns with 1, 2, 3, 4, 5, 6, and 7 cards respectively. Only the final card in each column is face-up. This consumes 28 cards.
- Remaining 24 cards form the face-down stock.
- Waste and four suit foundations start empty.
- Rank order is Ace=1 through King=13.
- Red suits are hearts/diamonds; black suits are clubs/spades.

## 3. Legal moves

### Tableau
- Build downward by exactly one rank and alternate colors.
- A valid face-up run may move as a unit if every adjacent pair follows the descending alternating-color rule.
- Only a King (or a valid run beginning with a King) may be placed into an empty tableau column.
- After moving the exposed top card away, automatically turn the newly exposed face-down card face-up.
- A move must preserve exactly one occurrence of every card across stock, waste, tableau, and foundations.

### Waste and stock
- Draw mode is selected before starting a game: Draw 1 or Draw 3.
- Draw 1 moves one stock card to waste; Draw 3 moves up to three cards in order, exposing only the final waste card for play.
- When stock is empty, recycle the waste pile into stock using the defined reverse order so the next draw matches Klondike rules; no card may be lost or duplicated.
- Disallow drawing from stock when both stock and waste are empty.
- Only the exposed waste card can be moved to tableau or foundation.

### Foundations
- Each foundation accepts only its suit's Ace as the first card.
- Build upward in the same suit, one rank at a time, through King.
- Foundation cards cannot be moved back to tableau in V1 unless a separately documented rule toggle is enabled; default is disabled.

### Win and completion
- Win only when all 52 cards are in the four foundations.
- The server, not the browser, decides win state.
- Resolved games are immutable except for read-only review/replay.
- A user may start a new game after a win or abandon the current game explicitly.

## 4. Game modes and user features

- Draw 1 and Draw 3, stored per game and immutable after first move.
- Undo last action, with bounded history and clear behavior for draw/recycle/auto-flip/multi-card moves.
- Hint suggests one legal move without mutating game state; if no legal move exists, say so clearly.
- Optional auto-foundation for safe exposed cards; every auto-move is a normal validated action in history.
- Move counter, elapsed-time tracking, win state, and personal statistics.
- New game, restart same deal, abandon game, and review completed game.
- No forced move or automatic win; no fake statistics.
- Accessibility options: keyboard navigation, visible focus, semantic card labels, touch targets, reduced motion, and clear status announcements.

## 5. Server-authoritative architecture

- Browser submits intent only: source card ID, destination, action type, idempotency key, and expected state version.
- Server loads the owned game, validates current state and legal move, applies one atomic transition, records history, and returns sanitized state.
- Never accept a client-provided deck, card face, ownership, full tableau, stock order, score, move count, timer, or win flag as authoritative input.
- Every card ID must belong to exactly one current pile and to the authenticated player's game.
- Use deterministic replay records to verify state transitions and reconstruct the final state.
- Use optimistic state versioning plus row locks/transactions for concurrent requests. Duplicate idempotency keys return the original result; stale versions are rejected.
- Undo restores a validated previous snapshot or reverses a recorded action transactionally; it must not permit card duplication or bypass move validation.

## 6. Persistence model

Suggested tables, namespaced with `solitaire_classic_`:
- `games`: UUID, user ID, status, draw mode, encrypted deck/piles, state version, move count, elapsed seconds, started/resolved timestamps, commitment, nonce, created/updated timestamps.
- `moves`: game ID, sequence number, action type, source/destination, card IDs, before/after state hashes, idempotency key, created timestamp.
- `snapshots`: game ID, sequence number, encrypted state snapshot, created timestamp.
- `statistics`: user ID, mode, games started/won/abandoned, total moves/time, best time, updated timestamp.

Use foreign keys, indexes, unique game UUID, unique move sequence per game, and unique idempotency key per game. Store private state encrypted at rest. Do not persist any payment, wallet, bet, stake, deposit, or withdrawal fields.

## 7. Fairness and verification

- Generate a cryptographic nonce per game and commit to a canonical ordered deck representation before the first move.
- Commitment uses SHA-256 over a documented, versioned canonical UTF-8 payload containing package version, game UUID, nonce, and all 52 ordered card identities.
- Reveal nonce and original ordered deck only after game completion or explicit abandonment; before that, never expose stock order.
- Provide a replay verifier that checks the commitment, initial deal, every move transition, card conservation, and final win condition.
- Explain that commitment verification proves consistency with the committed deck, not that a shuffle was independently audited or guaranteed unbiased.

## 8. Standalone package contract

Package: `gameply/solitaire-classic`. Namespace: `Gameply\\SolitaireClassic`.

Required package elements:
- Composer manifest with PHP/Laravel constraints and explicit dependencies.
- Service provider, config, publish tags, namespaced migrations, routes, controllers, request validation, domain rules, services, models, policies, views, translations/assets, tests, docs, changelog, and license notices.
- Install/upgrade/rollback/uninstall instructions; uninstall must not delete user data without explicit operator action.
- Clean-host installation test in Laravel 13 without Gameply Core.
- Optional Gameply integration must live in a separate adapter and may not leak core dependencies into the standalone package.
- No global helpers, generic table names, invasive framework modifications, hidden telemetry, arbitrary uploaded PHP execution, or copied/unlicensed artwork.

## 9. Security and abuse controls

- Authenticated session and CSRF protection on browser mutation routes.
- Ownership enforced on every read/write; foreign game IDs return 404.
- Strict request validation and allowlisted actions/destinations.
- Policies for game history and statistics.
- Rate limits for game creation and move/hint/undo endpoints.
- Encrypt deck, stock, waste, tableau, nonce, and snapshots at rest.
- No hidden deck order or nonce leakage before completion.
- Safe audit events; no sensitive card order in logs.
- Tests for IDOR, mass assignment, replay, stale state, duplicate requests, concurrent moves, card duplication/loss, XSS, CSRF, rate-limit bypass, and disabled-module behavior.

## 10. UI and visual quality

- Original premium felt/card-table visual design and custom card faces; do not copy branded game art.
- Distinct stock, waste, seven tableau columns, and four foundations.
- Clear legal-move highlights, drag/tap/click interactions, undo, hint, new game, mode selector, timer, move count, and accessible action controls.
- Desktop, tablet, and mobile layouts; no horizontal overflow at supported viewport widths.
- Keyboard operation without drag-only interactions; screen-reader labels include rank, suit, pile, and face-down state.
- Reduced-motion support and no essential information conveyed by color alone.
- Complete loading, empty, no-move, invalid-action, error, retry, abandoned, and won states.
- No demo-only buttons, placeholder cards, fake win states, or static mock gameplay.

## 11. Required tests

### Unit
- Deck contains exactly 52 unique identities and all 4×13 suit/rank combinations.
- Shuffle preserves card conservation and uses secure randomness.
- Initial tableau layout and stock count are exact.
- Legal/illegal tableau runs, alternating colors, empty-column King rule, and automatic reveal.
- Draw 1, Draw 3, waste exposure, stock recycle order.
- Foundation Ace start, suit/rank progression, and illegal moves.
- Card conservation across every transition.
- Win detection, restart, abandon, undo, hint, and replay verification.

### Feature / integration / security
- Create game → initial layout → draw → move → foundation → win → replay.
- Both draw modes and stock recycle.
- Forged IDs, duplicate card submissions, invalid destinations, client-supplied state/score/win ignored or rejected.
- Ownership/IDOR, CSRF, rate limits, disabled module, idempotent retries, stale version, concurrent requests.
- Undo cannot duplicate cards or reverse unrelated moves.
- Encrypted-at-rest checks and no pre-completion stock/nonce leakage.
- Migration fresh install, rollback/reapply, upgrade safety, MySQL integration, and clean Laravel host install without Gameply Core.
- Formatting and regression checks for all previously implemented games.

### Manual/browser release gates
- Desktop/tablet/mobile complete games in both draw modes.
- Keyboard-only and screen-reader workflows.
- Undo, hints, stock recycle, auto-foundation, restart, abandon, and replay.
- Reduced-motion and responsive layout checks.
- Independent security review.

## 12. Definition of done

Do not mark Solitaire Classic complete or merge its implementation until the standalone package, full legal gameplay, original UI, secure server-side state, replay verification, documentation, all unit/feature/security/MySQL tests, clean-host install/rollback, and CI checks pass. Manual browser QA and independent security review remain production-release gates.

This document remains the acceptance baseline. The current branch contains a partial implementation; it is not complete or release-approved until every definition-of-done gate above is verified.
