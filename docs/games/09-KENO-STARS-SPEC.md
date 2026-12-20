# Game 09 — Keno Stars: Product & Technical Specification

**Module ID:** `gameply.keno-stars`  
**Catalog slot:** 09 — Number draw and probability games  
**Status:** Initial standalone implementation is in progress on the Game 09 feature branch; not yet accepted or production-ready.  
**Product mode:** Free number-selection and probability-learning practice only. No deposits, wagers, stakes, cash prizes, cash-out, transferable balances, or redeemable points.

## 1. Product objective

Build an original number-draw game where a player selects exactly five distinct numbers from 1–80. The server draws twenty distinct numbers from the same pool without replacement. The result highlights matches, explains the exact hypergeometric probability distribution, and awards fixed non-cash practice points.

The V1 game uses a fixed five-number selection to keep rules and probability education transparent. It is not a wagering simulation.

## 2. V1 scope and exclusions

- Single player; exactly five unique selections from 1–80 per round.
- Server draws exactly twenty unique numbers from 1–80 without replacement.
- Pre-selection SHA-256 commitment; draw and nonce encrypted and hidden until the five picks are locked.
- Show the twenty drawn numbers, matching selections, match count, fixed practice score, and recent history after resolution.
- Exact match-count probabilities computed using combinations, not guessed percentages.
- Original 1–80 number grid, keyboard/touch selection, and clear selected/drawn/matched states.
- No multiplayer, cash, wallet, bet, stake, payout, or redeemable reward features.

## 3. Round workflow

1. Authenticated player creates a round.
2. Server creates UUID and 32-byte nonce, securely shuffles numbers 1–80, selects the first twenty, and calculates commitment.
3. API returns UUID and commitment only; draw and nonce remain encrypted and hidden.
4. Player selects exactly five unique numbers in the range 1–80.
5. Server validates ownership, exactly five distinct values, state version, idempotency key, and rate limits.
6. Server locks the selections and resolves the draw transactionally.
7. Server reveals the twenty drawn numbers, nonce, sorted player picks, match set/count, fixed score, and verification payload.
8. Browser recomputes the commitment and displays verification status.

Selections are immutable after lock. Same-key retries return the original result; changed picks or stale state versions are rejected.

## 4. Number and draw rules

- Pool: integers 1 through 80 inclusive.
- Player selection: exactly five distinct numbers.
- Draw: exactly twenty distinct numbers.
- Draw is without replacement.
- Order of player selections does not affect the result; canonicalize picks in ascending order before persistence and commitment-related audit.
- Order of drawn numbers is not meaningful to scoring; return a sorted draw list for consistent UI and verification.
- Match set is the intersection of player selections and drawn numbers.
- Match count is an integer from 0 through 5.
- All draw and match calculations are server-authoritative.

## 5. Practice scoring (fixed, non-cash)

| Matches (of five) | Practice score |
|---|---:|
| 0 | 0 |
| 1 | 0 |
| 2 | 5 |
| 3 | 15 |
| 4 | 30 |
| 5 | 50 |

Scores are educational feedback only. They are not currency, odds, multipliers, payouts, or wallet balances; they cannot be purchased, transferred, withdrawn, or redeemed.

## 6. Exact probability education

There are (inom{80}{20}) equally likely unordered draws of twenty numbers. For exactly (k) matches with five fixed player picks, the number of favorable draws is:

[
inom{5}{k}inom{75}{20-k}
]

The exact probability is that count divided by (inom{80}{20}), for (k=0,1,2,3,4,5).

Requirements:
- Compute combinations with integer-safe arithmetic (GMP/BCMath when available, or a tested overflow-safe combinatoric implementation).
- Do not use floating-point arithmetic to decide match outcomes.
- Display percentages rounded for presentation only, alongside exact match counts and the formula.
- The total of all six match-count probabilities must equal 1 within the documented display precision.
- Explain that each draw is independent; previous rounds do not influence the next draw.

## 7. State machine

- `selection_open`: committed draw exists and is encrypted; player may select five numbers.
- `resolved`: selection is immutable; draw and nonce are revealed; matches and score finalized.

Only legal transition: `selection_open → resolved`. Resolved rounds are immutable.

## 8. Fairness and commitment

- Build the canonical pool `[1, 2, ..., 80]`.
- Shuffle server-side using cryptographically secure Fisher–Yates and PHP `random_int`.
- Generate a 32-byte nonce using `random_bytes`.
- Canonical commitment payload: `gameply.keno-stars.v1|{round_uuid}|{nonce_hex}|{sorted_draw_csv}`.
- Commitment is lowercase hexadecimal SHA-256 of the exact UTF-8 payload.
- Store draw and nonce encrypted at rest.
- Never return draw or nonce before the player's five selections are locked.
- Reveal nonce and sorted draw after resolution; browser recomputes the digest.
- Explain that commitment verifies the revealed draw against the earlier commitment but does not independently prove the server's shuffle was unbiased.

## 9. Standalone package architecture

Package identity: `gameply/keno-stars`.

Suggested structure:
- `src/Domain/NumberPool.php`: canonical 1–80 pool and secure shuffle.
- `src/Domain/KenoSelection.php`: strict five-number validation and canonical sort.
- `src/Domain/KenoResult.php`: intersection and match calculation.
- `src/Domain/KenoProbability.php`: overflow-safe combinations and match distribution.
- `src/Domain/KenoScorer.php`: fixed non-cash score.
- `src/Services/KenoRoundService.php`: create, lock selection, resolve, history.
- `src/Http/Controllers/`: thin authenticated controllers.
- `src/Http/Requests/`: strict validation.
- `src/Http/Middleware/EnsureKenoStarsEnabled.php`: independent enable/disable.
- `resources/views/`: original responsive 1–80 number grid and draw board.
- `database/migrations/`: rounds/actions/events/player locks.
- `tests/Unit`, `tests/Feature`: selection, draw, combinatorics, scoring, routes, security.

The package must not depend on Gameply Core or another game package. Optional platform integration must be a separate adapter.

## 10. Persistence

Suggested tables:
- `keno_stars_rounds`: UUID, player ID, status, encrypted draw, encrypted nonce, commitment, player picks, match numbers/count, score, state version, resolved timestamp.
- `keno_stars_actions`: round ID, player ID, canonical picks, idempotency key, state version, timestamp.
- `keno_stars_events`: round ID, event type, actor ID, safe metadata, timestamp.
- `keno_stars_player_locks`: one row per player to serialize round creation.

Constraints:
- Unique round UUID.
- Unique idempotency key per round/player.
- Foreign keys and indexes for player/status/created time.
- No payment, wallet, cash, bet, stake, deposit, or withdrawal columns.
- Draw and nonce must not be serialized before resolution.

## 11. Security and abuse controls

- Authenticated Laravel web session and CSRF protection on all routes.
- Player identity derived only from authenticated principal.
- Ownership enforced on every read/write; foreign round IDs return 404.
- Accept only the five selected numbers, idempotency key, and state version.
- Never accept client draw, match list/count, score, nonce, or player ID.
- Reject missing, extra, duplicate, non-integer, or out-of-range selections.
- Transactions, row locks, state versions, and unique idempotency constraints protect resolution.
- Per-player lock row serializes round creation.
- Separate rate limits for round creation and selection submission.
- Encrypt draw and nonce at rest.
- Disabled module exposes no player UI or API mutation path.
- Audit events must not contain hidden draw or nonce before resolution.

## 12. User experience and accessibility

- Original premium number-draw design; no copied casino brand assets.
- Responsive 1–80 grid with clear selection count (0/5), selected state, and keyboard support.
- Disable submission until exactly five unique numbers are selected.
- After lock, reveal twenty drawn numbers and highlight intersections.
- Show match count, fixed practice score, recent history, commitment, and verification status.
- Probability panel explains the hypergeometric formula and exact distribution.
- Loading, empty, error, retry, and resolved states.
- Keyboard-operable number grid, visible focus, semantic labels, screen-reader announcements, touch-friendly targets, responsive desktop/tablet/mobile layout, and reduced-motion support.
- No chips, bet slips, cash imagery, wallet balances, payout multipliers, or real-money language.

## 13. Test and acceptance plan

### Unit tests
- Pool has exactly 80 unique integers.
- Shuffle always returns 80 unique values in range.
- Draw contains exactly 20 unique values.
- Selection accepts exactly five unique integers in range and canonicalizes order.
- Reject 4/6 picks, duplicates, floats, strings, zero, and values above 80.
- Match intersection and match count 0–5.
- All six practice-score values.
- Combination calculation and exact match distribution.
- Sum of distribution equals (inom{80}{20}).
- Commitment determinism and mismatch detection.

### Feature and integration tests
- Create → select five → resolve → reveal → history.
- Draw/nonce absent from pre-resolution JSON.
- Draw, nonce, matches, score, and commitment payload revealed only after lock.
- Forged player ID/draw/match count/score/nonce ignored or rejected.
- Ownership/IDOR checks.
- One selection per round; idempotent retry; stale state rejected.
- Concurrent round creation serialized.
- Rate limits, disabled module, CSRF, and safe audit events.
- Fresh install, rollback/reapply, and clean Laravel host install without Gameply Core.

### Security regression
- IDOR and mass assignment.
- Hidden draw/nonce leakage.
- Duplicate selections, replay, concurrent submission, and duplicate round creation.
- Commitment mismatch and malformed arrays.
- XSS, CSRF, rate-limit bypass, and information leakage.

### Manual/browser QA
- Desktop, tablet, and mobile 1–80 grid.
- Keyboard-only and screen-reader number selection.
- Exactly-five validation and duplicate prevention.
- Refresh/reconnect and immutable selection.
- Draw reveal, match highlighting, and commitment verification.
- Probability panel rounding and reduced-motion behavior.

## 14. Definition of done

Do not mark Keno Stars complete until the standalone package, original UI, server-authoritative draw, exact probability calculation, security controls, unit/feature/MySQL tests, clean-host install/rollback, documentation, and review gates pass. Manual browser QA and independent security review remain production-release requirements.

This document is the requirements baseline only. It does not claim that the game has been implemented or tested.
