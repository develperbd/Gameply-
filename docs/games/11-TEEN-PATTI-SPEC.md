# Game 11 — Teen Patti: Product & Technical Specification

**Module ID:** `gameply.teen-patti`  
**Catalog slot:** 11 — Three-card Indian card games  
**Status:** Specification ready for implementation; no gameplay implementation is claimed.  
**Product mode:** Free single-player hand-comparison practice only. No deposits, wagers, stakes, cash prizes, cash-out, transferable balances, or redeemable points.

## 1. Product objective

Build an original Teen Patti-inspired three-card hand-comparison game. The player receives three visible cards and sees three dealer cards face down. The player chooses Showdown or Fold. The server has already generated and committed both hands before the decision. After the decision, the dealer hand is revealed and the result is verified.

The V1 rules are deliberately explicit to avoid regional ranking ambiguity. This is a practice game, not a betting simulation.

## 2. V1 scope and exclusions

- Single player versus one automated dealer.
- One standard 52-card deck; six distinct cards dealt without replacement.
- Player sees their own three cards before decision; dealer cards remain hidden.
- Player chooses exactly one action: Showdown or Fold.
- Hand rankings: Trail/Three of a Kind, Pure Sequence, Sequence, Color, Pair, High Card.
- Suits do not break ties.
- Aces are high for high-card and pair comparisons; sequence order is explicitly defined below.
- Pre-decision SHA-256 commitment; both hands and nonce encrypted at rest.
- After Showdown or Fold, reveal dealer hand, comparison, outcome, fixed practice score, and verification payload.
- No multiplayer, cash, wallet, bet, stake, payout, or redeemable reward features.

## 3. Round workflow

1. Authenticated player creates a round.
2. Server securely shuffles a standard 52-card deck and deals three cards to the player and three to the dealer without replacement.
3. Server creates UUID and 32-byte nonce, then commits to both hands.
4. API returns player's own three cards, three dealer card backs, and commitment. Dealer hand and nonce remain hidden.
5. Player submits Showdown or Fold.
6. Server locks the decision, validates ownership, state version, idempotency key, and rate limits, then resolves transactionally.
7. Dealer cards are revealed. Server evaluates both hands, computes the winner, scores the decision, and returns the nonce and commitment payload.
8. Browser recomputes the commitment and displays verification status.

Decision is immutable. Same-key retries return the original result; changed actions or stale state versions are rejected.

## 4. Deck and deal rules

- Standard 52-card deck: 13 ranks (2–A) across clubs, diamonds, hearts, and spades.
- Secure Fisher–Yates shuffle using PHP `random_int`.
- Deal six distinct cards without replacement.
- First three cards are the player's hand; next three are the dealer's hand.
- Rank values: 2–10 numeric, J=11, Q=12, K=13, A=14.
- Suits are used only to determine whether a hand is a Pure Sequence or Color; they never break hand ties.
- All card dealing and hand evaluation are server-authoritative.

## 5. Hand rankings and tie-breakers

From strongest to weakest:

1. **Trail / Three of a Kind** — all three ranks equal. Compare the trip rank.
2. **Pure Sequence** — three consecutive ranks in the same suit. Compare sequence strength.
3. **Sequence** — three consecutive ranks in mixed suits. Compare sequence strength.
4. **Color** — all three cards share a suit but are not consecutive. Compare ranks descending, lexicographically.
5. **Pair** — exactly two ranks equal. Compare pair rank first, then kicker.
6. **High Card** — compare all three ranks descending, lexicographically.

Sequence ordering is fixed for this product:
- A-K-Q is highest.
- A-2-3 is second-highest.
- K-Q-J is third-highest.
- Q-J-10, J-10-9, 10-9-8, 9-8-7, 8-7-6, 7-6-5, 6-5-4, 5-4-3, and 4-3-2 follow in descending order.

A-2-3 is a special low-Ace sequence and must not be treated as Ace-high above A-K-Q. No other wraparound sequences are valid. A hand cannot be both a Pair and a Sequence. Category always outranks tie-break ranks.

If both hands have equal category and equal tie-break vector, the result is a Tie. Suits never decide the winner.

## 6. Player decision and fixed practice score

The player chooses one action:

- **Showdown:** compare both hands.
  - Player win: 40 practice points.
  - Tie: 10 practice points.
  - Player loss: 0 practice points.
- **Fold:** dealer hand is still revealed after the decision for integrity.
  - If the dealer hand would beat the player's hand, Fold is recorded as `good_fold` and awards 15 practice points.
  - If the player's hand would win or tie, Fold awards 0 practice points.

Scores are fixed educational feedback only. They are not currency, stakes, payouts, odds, wallet balances, or redeemable rewards.

## 7. State machine

- `decision_open`: both hands are committed and encrypted; player hand is visible; dealer hand is hidden; player may choose Showdown or Fold.
- `resolved`: decision is immutable; both hands, comparison, result, and verification payload are revealed.

Only legal transition: `decision_open → resolved`. Resolved rounds are immutable.

## 8. Fairness and commitment

- Shuffle server-side using cryptographically secure Fisher–Yates and PHP `random_int`.
- Generate a 32-byte nonce using `random_bytes`.
- Canonical card identity is `{rank}:{suit}`.
- Canonical commitment payload: `gameply.teen-patti.v1|{round_uuid}|{nonce_hex}|{player_card_1}|{player_card_2}|{player_card_3}|{dealer_card_1}|{dealer_card_2}|{dealer_card_3}`.
- Commitment is lowercase hexadecimal SHA-256 of the exact UTF-8 payload.
- Store player hand, dealer hand, full deck, and nonce encrypted at rest.
- Before decision, expose only player's hand and commitment; never expose dealer cards, full deck, or nonce.
- After decision, reveal both hands, nonce, and full verification payload.
- Explain that commitment verifies revealed data against the earlier commitment but does not independently prove unbiased shuffling.

## 9. Standalone package architecture

Package identity: `gameply/teen-patti`.

Suggested structure:
- `src/Domain/TeenPattiDeck.php`: canonical deck, secure shuffle, commitment.
- `src/Domain/TeenPattiHandEvaluator.php`: category and tie-break vector.
- `src/Domain/TeenPattiComparison.php`: lexicographic hand comparison.
- `src/Domain/TeenPattiDecisionScorer.php`: Showdown/Fold practice score.
- `src/Services/TeenPattiRoundService.php`: deal, commit, decision lock, resolution, history.
- `src/Http/Controllers/`: thin authenticated endpoints.
- `src/Http/Requests/`: strict action validation.
- `src/Http/Middleware/EnsureTeenPattiEnabled.php`: independent enable/disable.
- `resources/views/`: original responsive Teen Patti table and custom card faces.
- `database/migrations/`: rounds/actions/events/player locks.
- `tests/Unit`, `tests/Feature`: rankings, comparison, deck, routes, security.

The package must not depend on Gameply Core or another game package. Optional platform integration must be a separate adapter.

## 10. Persistence

Suggested tables:
- `teen_patti_rounds`: UUID, player ID, status, encrypted player hand, dealer hand, deck, nonce, commitment, action, player/dealer category and tie-break vectors, winner, outcome, score, state version, resolved timestamp.
- `teen_patti_actions`: round ID, player ID, action, idempotency key, state version, timestamp.
- `teen_patti_events`: round ID, event type, actor ID, safe metadata, timestamp.
- `teen_patti_player_locks`: one row per player to serialize round creation.

Constraints:
- Unique round UUID.
- Unique idempotency key per round/player.
- Foreign keys and indexes for player/status/created time.
- No payment, wallet, cash, bet, stake, deposit, or withdrawal columns.
- No dealer card/deck/nonce leakage before decision.

## 11. Security and abuse controls

- Authenticated Laravel web session and CSRF protection on every route.
- Player identity derived only from authenticated principal.
- Ownership enforced on every read/write; foreign round IDs return 404.
- Accept only action enum, idempotency key, and state version.
- Never accept client cards, deck, hand category, tie-break vector, winner, score, nonce, or player ID.
- Transactions, row locks, state versions, and unique idempotency constraints protect resolution.
- Per-player lock row serializes round creation.
- Separate rate limits for round creation and decision submission.
- Encrypt both hands, deck, and nonce at rest.
- Disabled module exposes no UI or API mutation path.
- Audit events must not include dealer cards or nonce before resolution.

## 12. User experience and accessibility

- Original premium Teen Patti table and custom card faces; no copied casino artwork.
- Show three player cards face up and three dealer cards face down before decision.
- Clear Showdown and Fold controls; one decision only.
- After decision, reveal dealer cards and show both categories, tie-break explanation, winner, outcome, and fixed practice points.
- Show commitment and browser verification state.
- Loading, empty, error, retry, and resolved states.
- Keyboard-operable controls, visible focus, semantic labels, screen-reader announcements, touch-friendly targets, responsive desktop/tablet/mobile layout, and reduced-motion support.
- No chips, cash imagery, wallet balances, payout multipliers, or real-money language.

## 13. Test and acceptance plan

### Unit tests
- 52 unique cards; six distinct cards dealt.
- Rank mapping 2–A and Ace high.
- Trail, Pure Sequence, Sequence, Color, Pair, and High Card categories.
- A-K-Q above A-2-3; A-2-3 above K-Q-J.
- No invalid wraparound sequences.
- Pair kicker and lexicographic tie-breakers.
- Suits never break ties.
- Showdown and Fold score table.
- Commitment determinism and mismatch detection.

### Feature and integration tests
- Create → player hand visible → dealer hidden → Showdown/Fold → reveal → history.
- Dealer cards, deck, and nonce absent from pre-decision JSON.
- Both hands, categories, winner, outcome, score, and commitment payload revealed only after decision.
- Forged cards/category/winner/score/player ID ignored or rejected.
- Ownership/IDOR checks.
- One action per round; idempotent retry; stale state rejected.
- Concurrent round creation serialized.
- Rate limits, disabled module, CSRF, and safe audit events.
- Fresh install, rollback/reapply, clean Laravel host install without Gameply Core.

### Security regression
- IDOR and mass assignment.
- Dealer hand/deck/nonce leakage.
- Replay and concurrent decision race.
- Duplicate round creation race.
- Commitment mismatch and malformed action.
- XSS, CSRF, rate-limit bypass, and information leakage.

### Manual/browser QA
- Desktop, tablet, and mobile.
- Keyboard-only and screen-reader flows.
- Player cards visible while dealer cards remain hidden.
- Showdown/Fold decision lock and duplicate-click prevention.
- Card reveal, hand ranking explanation, and commitment verification.
- Reduced-motion and touch-target checks.

## 14. Definition of done

Do not mark Teen Patti complete until standalone package, original UI, server-authoritative deal/evaluation, exact ranking rules, security controls, unit/feature/MySQL tests, clean-host install/rollback, documentation, and review gates pass. Manual browser QA and independent security review remain production-release requirements.

This document is the requirements baseline only. It does not claim that the game has been implemented or tested.
