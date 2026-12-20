# Game 08 — Dragon Tiger: Product & Technical Specification

**Module ID:** `gameply.dragon-tiger`  
**Catalog slot:** 08 — Fast card comparison games  
**Status:** Initial standalone implementation is in progress on the Game 08 feature branch; not yet accepted or production-ready.  
**Product mode:** Free single-player prediction practice only. No deposits, wagers, stakes, cash prizes, cash-out, transferable balances, or redeemable points.

## 1. Product objective

Build an original fast card-comparison game. The player predicts whether Dragon, Tiger, or Tie will win. The server creates a committed two-card result before the prediction is submitted, then reveals both cards after the prediction is locked. The UI explains rank comparison and awards fixed practice points for a correct prediction.

This is a quick decision game, distinct from Poker hand ranking and dice combination games. It is not a wagering or betting simulation.

## 2. V1 scope and exclusions

- Single player; one prediction per round.
- One standard 52-card deck, shuffled server-side with cryptographically secure randomness.
- Exactly one card is dealt to Dragon and one to Tiger.
- Player chooses Dragon, Tiger, or Tie before cards are revealed.
- Compare rank only; suits never break ties.
- Aces are high (14); numeric cards rank 2–10; J=11, Q=12, K=13.
- Reveal both cards, comparison result, prediction correctness, fixed practice score, and recent history after prediction lock.
- No multiplayer, cash, wallet, bet, stake, payout, or redeemable reward features.

## 3. Round workflow

1. Authenticated player creates a round.
2. Server creates UUID, cryptographic nonce, shuffled deck, Dragon card, Tiger card, and SHA-256 commitment over the canonical result payload.
3. API returns UUID and commitment only; both cards, deck, and nonce remain encrypted and hidden.
4. Player submits exactly one prediction: `dragon`, `tiger`, or `tie`.
5. Server locks the round, validates ownership, state version, prediction enum, idempotency key, and rate limit.
6. Server resolves the prediction transactionally.
7. Both cards, winning side, rank values, correctness, practice score, deck/nonce verification payload, and result become available.
8. Browser recomputes the commitment and shows verification status.

The prediction is immutable after submission. Same-key retries return the original result; a changed prediction or stale version is rejected.

## 4. Card and comparison rules

- Use one standard 52-card deck with four suits and ranks 2–A.
- Draw without replacement; the two cards must be distinct.
- Rank values: 2–10 numeric, J=11, Q=12, K=13, A=14.
- Compare rank only.
- Dragon wins if Dragon rank is greater.
- Tiger wins if Tiger rank is greater.
- Tie occurs when both rank values are equal.
- Suits never break ties.
- The comparison is server-authoritative; no card, rank, result, or winner may be accepted from client input.

## 5. Practice score (fixed, non-cash)

Default entertainment-only score units:

| Prediction | Correct score |
|---|---:|
| Dragon | 10 |
| Tiger | 10 |
| Tie | 25 |

Incorrect predictions award zero. These values are fixed practice feedback, not odds, multipliers, payouts, or currency. They cannot be purchased, transferred, withdrawn, or redeemed.

## 6. State machine

- `prediction_open`: two cards are committed and encrypted; player may submit a prediction.
- `resolved`: prediction is immutable; cards, winner, and verification payload are revealed.

Only legal transition: `prediction_open → resolved`. Resolved rounds are immutable.

## 7. Fairness and commitment

- Shuffle the 52-card deck server-side with cryptographically secure Fisher–Yates using PHP `random_int`.
- Generate a 32-byte secret nonce with `random_bytes`.
- Canonical commitment payload: `gameply.dragon-tiger.v1|{round_uuid}|{nonce_hex}|{dragon_rank}:{dragon_suit}|{tiger_rank}:{tiger_suit}`.
- Commitment is lowercase hexadecimal SHA-256 of the exact UTF-8 payload.
- Store both cards, deck, and nonce encrypted at rest.
- Do not expose cards or nonce before prediction lock and resolution.
- Reveal after resolution; browser recomputes the commitment.
- Explain that a matching commitment verifies the revealed cards against the earlier commitment but does not independently prove unbiased shuffling.

## 8. Standalone package architecture

Package identity: `gameply/dragon-tiger`.

Suggested structure:
- `src/Domain/CardDeck.php`: canonical deck, secure shuffle, rank mapping, commitment.
- `src/Domain/DragonTigerResult.php`: deterministic rank comparison.
- `src/Domain/DragonTigerPrediction.php`: prediction validation and match.
- `src/Domain/PracticeScorer.php`: fixed practice score.
- `src/Services/DragonTigerRoundService.php`: deal, lock prediction, resolve, history.
- `src/Http/Controllers/`: thin authenticated controllers.
- `src/Http/Requests/`: strict prediction validation.
- `src/Http/Middleware/EnsureDragonTigerEnabled.php`: independent enable/disable.
- `resources/views/`: original responsive two-card table and reveal animation.
- `database/migrations/`: rounds/actions/events/player locks.
- `tests/Unit`, `tests/Feature`: rank comparison, deck integrity, route/security coverage.

The package must not depend on Gameply Core or another game package. Optional platform integration must be a separate adapter.

## 9. Persistence

Suggested tables:
- `dragon_tiger_rounds`: UUID, player ID, status, encrypted Dragon/Tiger cards, encrypted deck/nonce, commitment, prediction, winning side, rank values, match flag, score, state version, resolved timestamp.
- `dragon_tiger_actions`: round ID, player ID, prediction, idempotency key, state version, timestamp.
- `dragon_tiger_events`: round ID, event type, actor ID, safe metadata, timestamp.
- `dragon_tiger_player_locks`: one row per player to serialize concurrent round creation.

Constraints:
- Unique round UUID.
- Unique idempotency key per round/player.
- Foreign keys and indexes for player/status/created time.
- No payment, wallet, cash, bet, stake, deposit, or withdrawal columns.
- Never serialize cards, deck, or nonce before resolution.

## 10. Security and abuse controls

- Authenticated Laravel web session and CSRF protection on every route.
- Player identity derived only from authenticated principal.
- Enforce ownership on all reads/mutations; foreign round IDs return 404.
- Accept only prediction enum, idempotency key, and state version.
- Never accept client cards, deck, ranks, winner, match flag, score, nonce, or player ID.
- Transactions, row locks, state versions, and unique idempotency constraints protect resolution.
- Per-player lock row serializes round creation.
- Separate rate limits for round creation and prediction submission.
- Encrypt cards/deck/nonce at rest.
- Disabled module exposes no UI or API mutation path.
- Audit events must not include hidden cards or nonce before resolution.

## 11. User experience and accessibility

- Original premium Dragon/Tiger table art; no copied casino brand assets.
- Show two facedown cards before prediction, then reveal Dragon and Tiger cards after lock.
- Three clear prediction controls: Dragon, Tiger, Tie.
- Display rank values and a concise explanation of why the result won.
- Show fixed practice score, recent history, commitment, and verification status.
- Loading, empty, error, retry, and resolved states.
- Keyboard-operable controls, visible focus, semantic labels, screen-reader announcements, touch-friendly targets, responsive desktop/tablet/mobile layout, and reduced-motion support.
- No chips, bet slips, cash imagery, wallet balances, payout multipliers, or real-money language.

## 12. Test and acceptance plan

### Unit tests
- 52 unique cards and deterministic commitment.
- Rank mapping for 2–A, especially Ace high.
- Dragon win, Tiger win, and Tie comparison.
- Suits never break ties.
- Distinct card draw without replacement.
- Prediction matching and fixed scoring.
- Commitment mismatch detection.

### Feature and integration tests
- Create → predict → resolve → reveal → history.
- Both cards/deck/nonce absent from pre-resolution JSON.
- Both cards, rank values, winner, score, and nonce revealed only after prediction lock.
- Server-authoritative comparison and score.
- Forged player ID/cards/ranks/winner/score ignored or rejected.
- Ownership/IDOR checks.
- One prediction per round; idempotent retry; stale state rejected.
- Concurrent round creation serialized.
- Rate limits, disabled module, CSRF, and safe audit events.
- Fresh install, rollback/reapply, clean Laravel host install without Gameply Core.

### Security regression
- IDOR and mass assignment.
- Hidden card/deck/nonce leakage.
- Replay and concurrent prediction race.
- Duplicate round creation race.
- Commitment mismatch and malformed prediction.
- XSS, CSRF, rate-limit bypass, and information leakage.

### Manual/browser QA
- Desktop, tablet, and mobile.
- Keyboard-only and screen-reader flows.
- Dragon/Tiger/Tie selection, duplicate click, refresh/reconnect.
- Cards remain hidden until prediction lock.
- Card reveal, winner indicator, and commitment verification.
- Reduced-motion and touch-target checks.

## 13. Definition of done

Do not mark Dragon Tiger complete until the standalone package, original UI, server-authoritative deck and comparison, security controls, unit/feature/MySQL tests, clean-host install/rollback, documentation, and review gates pass. Manual browser QA and independent security review remain production-release requirements.

This document is the requirements baseline only. It does not claim that the game has been implemented or tested.
