# Game 07 — Sic Bo: Product & Technical Specification

**Module ID:** `gameply.sic-bo`  
**Catalog slot:** 07 — Dice and probability games  
**Status:** Initial standalone implementation is in progress on the Game 07 feature branch; not yet accepted or production-ready.  
**Product mode:** Free probability-learning and prediction practice only. No deposits, wagers, stakes, cash prizes, cash-out, transferable balances, or redeemable points.

## 1. Product objective

Build an original three-dice prediction game that teaches sums, combinations, doubles, triples, and probability. A player chooses one prediction for a round; the server reveals three independently generated dice after the prediction is locked and awards fixed practice points for a correct prediction.

This is a prediction-learning product, not a wagering or betting simulation. There are no chips, stake inputs, bet slips, payouts, wallet balances, or odds multipliers.

## 2. V1 scope and exclusions

- Single player, one prediction per round.
- Three fair six-sided dice, each generated server-side using cryptographically secure randomness.
- Prediction types: Big, Small, Exact Total, Any Triple, Specific Triple, and Specific Pair.
- Show a pre-prediction cryptographic commitment; reveal dice and verification material after the prediction is locked.
- Show dice faces with original graphics, sum, matched values, prediction result, fixed practice score, and recent history.
- Include an educational probability panel with exact combination counts for each prediction category.
- No multiplayer, cash, wallet, bet, stake, payout, or redeemable reward features.

## 3. Round workflow

1. Authenticated player creates a round.
2. Server creates a UUID, generates a secret nonce and three dice values using `random_int(1, 6)`, and calculates a SHA-256 commitment over the documented canonical payload.
3. API returns the round UUID and commitment only. Dice values and nonce remain encrypted and hidden.
4. Player selects exactly one prediction type and any required value.
5. Server locks the round, validates ownership, state version, prediction fields, idempotency key, and rate limits.
6. Server resolves the prediction transactionally and reveals dice, nonce, sum, match details, fixed practice score, and commitment verification payload.
7. Browser recomputes the commitment and displays verification status.
8. The player may start another round.

The prediction is immutable after submission. Same-key retries return the original result; a changed prediction or stale state version is rejected.

## 4. Dice and outcome rules

Three independent six-sided dice are generated server-side.

- Sum range: 3–18.
- Big: sum 11–17 and not all three dice equal.
- Small: sum 4–10 and not all three dice equal.
- Exact Total: exact sum 4–17.
- Any Triple: all three dice equal.
- Specific Triple: all three dice equal the selected face (1–6).
- Specific Pair: exactly two dice show the selected face (1–6); a triple does not count as a pair.

All categories are evaluated server-side. The browser only displays the returned outcome.

## 5. Practice score (fixed, non-cash)

Default fixed score units, awarded only for a correct prediction:

| Prediction | Correct score |
|---|---:|
| Big or Small | 10 |
| Exact Total | 25 |
| Any Triple | 40 |
| Specific Triple | 50 |
| Specific Pair | 20 |

An incorrect prediction awards zero. Scores are educational feedback only; they do not represent odds, payouts, currency, or a wallet balance. Score values are configurable by the host application but must be non-negative integers.

## 6. Probability education

Display exact combination counts from the 216 equally likely ordered outcomes of three fair six-sided dice.

Required tested facts:
- Total outcomes: 216.
- Big outcomes: 105.
- Small outcomes: 105.
- Any Triple outcomes: 6.
- Each Specific Triple outcome: 1.
- Specific Pair outcomes for a selected face: 15.
- Exact Total outcomes are computed from the discrete three-dice sum distribution, not from hardcoded percentages.

The probability panel is educational, not a promise or prediction of future results. Do not imply that past outcomes change future dice probabilities.

## 7. State machine

- `prediction_open`: dice are committed and encrypted; player may submit one prediction.
- `resolved`: prediction is immutable; dice and nonce are revealed; score and verification payload are available.

Only legal transition: `prediction_open → resolved`. Resolved rounds are immutable.

## 8. Fairness and commitment

- Generate each die using server-side PHP `random_int(1, 6)`.
- Generate a cryptographically random nonce with `random_bytes`.
- Canonical commitment payload: `gameply.sic-bo.v1|{round_uuid}|{nonce_hex}|{die_1},{die_2},{die_3}`.
- Commitment: lowercase hexadecimal SHA-256 digest of the exact UTF-8 payload.
- Store nonce and dice encrypted at rest.
- Never return dice or nonce before the prediction is locked and resolved.
- Reveal nonce and dice after resolution; browser recomputes the digest.
- Explain that the commitment verifies the revealed result against the pre-prediction commitment; it does not independently prove the server's random number generator was unbiased.

## 9. Standalone package architecture

Package identity: `gameply/sic-bo`.

Suggested structure:
- `src/Domain/DiceRoll.php`: secure dice generation, sum, doubles/triples.
- `src/Domain/SicBoPrediction.php`: strict prediction validation and outcome matching.
- `src/Domain/SicBoProbability.php`: exact combinatorics for 216 ordered outcomes.
- `src/Domain/SicBoScorer.php`: fixed practice score calculation.
- `src/Services/SicBoRoundService.php`: round creation, commitment, prediction lock, resolution, history.
- `src/Http/Controllers/`: thin authenticated endpoints.
- `src/Http/Requests/`: strict prediction validation.
- `src/Http/Middleware/EnsureSicBoEnabled.php`: independent enable/disable.
- `resources/views/`: original responsive dice table and dice-face graphics.
- `database/migrations/`: rounds/actions/events/player locks.
- `tests/Unit`, `tests/Feature`: random bounds, combinatorics, scoring, routes, security.

The package must not depend on Gameply Core or another game package. Optional platform integration must be a separate adapter.

## 10. Persistence

Suggested tables:
- `sic_bo_rounds`: UUID, player ID, status, encrypted dice, encrypted nonce, commitment, prediction type/value, sum, match result, score, state version, resolved timestamp.
- `sic_bo_actions`: round ID, player ID, prediction, idempotency key, state version, timestamp.
- `sic_bo_events`: round ID, event type, actor ID, safe metadata, timestamp.
- `sic_bo_player_locks`: one row per player to serialize round creation.

Constraints:
- Unique round UUID.
- Unique idempotency key per round/player.
- Foreign keys and indexes for player/status/created time.
- No payment, wallet, cash, bet, stake, deposit, or withdrawal columns.
- Never serialize encrypted dice/nonce or secret values before resolution.

## 11. Security and abuse controls

- Authenticated Laravel web session and CSRF protection on every route.
- Derive player identity only from the authenticated principal.
- Enforce ownership on all reads and mutations; foreign round IDs return 404.
- Accept only prediction enum/value, idempotency key, and state version.
- Never accept client dice, sum, outcome, match flag, score, nonce, or player ID.
- Resolve within a transaction using row locks, state version, and unique idempotency constraints.
- Per-player creation locks prevent concurrent open rounds.
- Separate rate limits for round creation and prediction submission.
- Encrypt dice and nonce at rest.
- Disabled module exposes no player UI or API mutation path.
- Audit metadata must not contain secret nonce or dice before resolution.

## 12. User experience and accessibility

- Original premium dice table and custom animated dice faces; no copied casino artwork.
- Show three dice, sum, selected prediction, match explanation, fixed score, and recent history.
- Prediction controls must adapt to the chosen type; required values are validated.
- Show clear locked/submitted state and disable duplicate interaction.
- Include probability education and exact outcome counts.
- Loading, empty, error, retry, and resolved states.
- Keyboard-operable controls, visible focus, semantic labels, screen-reader announcements, touch-friendly targets, responsive desktop/tablet/mobile layout, and reduced-motion support.
- No chips, bet slips, cash imagery, wallet balances, payout multipliers, or real-money language.

## 13. Test and acceptance plan

### Unit tests
- Dice values always in range 1–6; sum always in range 3–18.
- Big/Small exclude triples and use correct boundaries.
- Exact totals 4–17 and full discrete sum distribution.
- Any Triple, Specific Triple, and Specific Pair including triple-not-pair rule.
- Exact 216 ordered-outcome probability counts.
- Correct score table and zero for incorrect predictions.
- Canonical commitment determinism and mismatch detection.

### Feature and integration tests
- Create → prediction → resolve → reveal → history.
- Dice and nonce absent from pre-resolution JSON.
- Correct dice, sum, prediction match, score, and commitment after resolution.
- Forged player ID/dice/sum/score/nonce ignored or rejected.
- Ownership and IDOR checks on every route.
- One prediction per round; idempotent retry; stale state rejected.
- Concurrent round creation serialized.
- Rate limits, disabled module, CSRF, and safe audit events.
- Fresh install, rollback/reapply, and clean Laravel host install without Gameply Core.

### Security regression
- IDOR and mass assignment.
- Dice/nonce leakage before prediction lock.
- Replay, duplicate prediction, and concurrent round creation.
- Commitment mismatch and malformed prediction values.
- XSS, CSRF, rate-limit bypass, and information leakage.

### Manual/browser QA
- Desktop, tablet, and mobile.
- Keyboard-only and screen-reader flows.
- Prediction type changes and required value validation.
- Duplicate click, refresh/reconnect, and immutable prediction.
- Dice reveal and commitment verification.
- Reduced-motion and touch-target checks.

## 14. Definition of done

Do not mark Sic Bo complete until the standalone package, original UI, server-authoritative dice and scoring, exact probability calculations, security controls, unit/feature/MySQL tests, clean-host install/rollback, documentation, and review gates pass. Manual browser QA and independent security review remain production-release requirements.

This document is the requirements baseline only. It does not claim that the game has been implemented or tested.
