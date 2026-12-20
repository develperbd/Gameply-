# Game 06 — Three Card Poker: Product & Technical Specification

**Module ID:** `gameply.three-card-poker`  
**Catalog slot:** 06 — Casino-style classics  
**Status:** Initial standalone implementation is in progress on the Game 06 feature branch; not yet accepted or production-ready.  
**Product mode:** Free single-player practice and hand-ranking education only. No deposits, wagers, stakes, cash-out, cash prizes, transferable balances, or redeemable points.

## 1. Product objective

Build an original three-card dealer-comparison game. The player receives three cards, sees one dealer up-card, and chooses Continue or Fold. The server resolves the complete hands after the decision, explains the dealer qualification rule and hand comparison, and awards non-cash practice points for decision quality.

This game is distinct from:
- Video Poker: no hold/draw action; only three cards are dealt.
- Caribbean Poker: three-card hand rankings and Queen-high dealer qualification replace five-card rankings and Ace-King qualification.

## 2. V1 scope and exclusions

- Single player versus a server-controlled dealer.
- One standard 52-card deck per round; six cards are dealt, with no replacement cards.
- Player receives three cards; dealer receives three cards with exactly one up-card revealed before decision.
- Player chooses Continue or Fold exactly once.
- Dealer qualifies with Queen-high or better; any pair or stronger also qualifies.
- If dealer does not qualify, Continue is a successful decision.
- If dealer qualifies, compare player and dealer hands using standard three-card poker ranking.
- Show the result, qualification explanation, practice score, and recent history.
- No multiplayer, cash, wallet, bet, stake, payout, or redeemable reward features.

## 3. Round workflow

1. Authenticated player creates a round.
2. Server generates a cryptographically shuffled standard deck and SHA-256 commitment over canonical serialized deck data.
3. Server deals three player cards and three dealer cards. Exactly one dealer card is public; two remain hidden.
4. Player reviews their cards and dealer up-card.
5. Player submits Continue or Fold exactly once.
6. Server locks the round, checks ownership, state version, and idempotency, then resolves the decision in a database transaction.
7. Dealer's full hand, qualification, comparison, outcome, practice score, and deck reveal become available.
8. Browser recomputes the deck commitment and shows whether it matches.

The accepted decision is immutable. Same-key retries return the original result; a changed decision or stale state version is rejected.

## 4. Three-card hand rankings

Three-card poker ranking, highest to lowest:

1. Straight Flush
2. Three of a Kind
3. Straight
4. Flush
5. One Pair
6. High Card

Important rules:
- In three-card poker, a Straight ranks above a Flush.
- Aces are high for Q-K-A and low for A-2-3; no wraparound sequences.
- Straight Flush requires three consecutive ranks of the same suit.
- Three of a Kind outranks Straight.
- Tie-breakers compare rank groups and kickers in descending order.
- Suits do not break ties.

## 5. Dealer qualification

The dealer qualifies with:
- Any pair or stronger; or
- Queen-high or better when the hand has no pair.

For a high-card hand, qualification is determined by its highest card:
- Q, K, or A qualifies.
- J or lower does not qualify.

The rule must be implemented in a dedicated domain service and tested independently from the hand evaluator.

## 6. Practice scoring (non-cash)

Default entertainment-only score units:

| Decision/result | Practice score |
|---|---:|
| Continue; dealer does not qualify | 20 |
| Continue; player beats qualifying dealer | 40 |
| Continue; tie against qualifying dealer | 10 |
| Continue; player loses to qualifying dealer | 0 |
| Fold; dealer would beat player | 15 |
| Fold; player would win or dealer would not qualify | 0 |

Scores are outcome metrics only. They cannot be purchased, transferred, gifted, exchanged, withdrawn, or redeemed and must never be displayed as a wallet balance.

## 7. State machine

- `decision_open`: player/dealer cards dealt; one dealer card visible; player may decide.
- `resolved`: decision locked, full dealer hand and result revealed, score finalized.

Only legal transition: `decision_open → resolved`. A resolved round is immutable.

## 8. Deck generation and integrity

- Build a canonical 52-card deck with stable rank/suit identifiers.
- Shuffle server-side using cryptographically secure Fisher–Yates and PHP `random_int`.
- Never use browser randomness for authoritative card order.
- Encrypt dealer cards and deck at rest using Laravel encrypted casts or equivalent authenticated encryption.
- Return SHA-256 commitment before decision.
- Never expose hidden dealer cards or deck before decision lock and resolution.
- Reveal the full deck after resolution; browser recomputes commitment over documented canonical JSON.
- Explain that a matching commitment proves the revealed deck matches the commitment, not that the shuffle was independently fair.

## 9. Standalone package architecture

Package identity: `gameply/three-card-poker`.

Suggested structure:
- `src/Domain/PokerDeck.php`: standard deck, secure shuffle, commitment.
- `src/Domain/ThreeCardHandEvaluator.php`: three-card ranking and tie-breakers.
- `src/Domain/DealerQualification.php`: Queen-high-or-better qualification.
- `src/Domain/DecisionScorer.php`: Continue/Fold practice score.
- `src/Services/ThreeCardPokerRoundService.php`: deal, lock decision, resolve, history.
- `src/Http/Controllers/`: thin authenticated controllers.
- `src/Http/Requests/`: strict validation.
- `src/Http/Middleware/EnsureThreeCardPokerEnabled.php`: independent enable/disable.
- `resources/views/`: original responsive three-card table.
- `database/migrations/`: rounds/actions/events/player locks.
- `tests/Unit`, `tests/Feature`: domain, service, route, security coverage.

The package must not depend on Gameply Core or another game package. Optional Gameply integration is a separate adapter.

## 10. Persistence

Suggested tables:
- `three_card_poker_rounds`: UUID, player ID, state, player cards, dealer up-card, encrypted dealer hand/deck, commitment, decision, dealer qualification, hand categories, outcome, score, state version, resolved timestamp.
- `three_card_poker_actions`: round ID, player ID, decision, idempotency key, state version, timestamp.
- `three_card_poker_events`: round ID, event type, actor ID, safe metadata, timestamp.
- `three_card_poker_player_locks`: one row per player to serialize concurrent round creation.

Constraints:
- Unique round UUID.
- Unique idempotency key per round/player.
- Foreign keys and indexes for player/state/created time.
- No payment, wallet, cash, bet, stake, deposit, or withdrawal columns.
- Hidden dealer cards and deck must not be serialized in public responses before resolution.

## 11. Security and abuse controls

- Authenticated Laravel web session and CSRF protection on all routes.
- Player identity derived only from authenticated principal.
- Ownership enforced on every read/write; foreign round IDs return 404.
- Accept only Continue/Fold enum, idempotency key, and state version.
- Never accept client cards, deck, hand category, dealer qualification, outcome, score, or player ID.
- Transactions, row locks, state version, and unique idempotency constraints protect decision resolution.
- Per-player lock row serializes new-round creation.
- Separate rate limits for round creation and decision submission.
- Dealer's two hidden cards and deck withheld until decision lock.
- Disabled module exposes no player UI or API mutation path.
- Audit metadata must not contain hidden cards or deck contents.

## 12. User experience and accessibility

- Original premium three-card table art; do not copy existing casino brands or game UI.
- Display three player cards and exactly one dealer up-card, with two dealer card backs.
- Clear Continue and Fold buttons with locked/confirmed state.
- Explain Queen-high qualification and the three-card ranking order.
- Show final dealer hand, player/dealer categories, outcome, practice score, recent history, and commitment verification.
- Loading, empty, error, retry, and resolved states.
- Keyboard-operable actions, visible focus, semantic labels, screen-reader announcements, touch-friendly controls, responsive desktop/tablet/mobile layout, and reduced-motion support.
- No cash imagery, wallet balances, misleading odds, or monetary language.

## 13. Test and acceptance plan

### Unit tests
- 52 unique cards and deterministic commitment.
- All six three-card hand categories.
- Straight-over-flush ordering.
- Ace-low A-2-3 and Ace-high Q-K-A; no wraparound.
- Kicker comparison and ties.
- Dealer qualification for Q-high, K-high, A-high, pair, and J-high.
- Every Continue/Fold scoring outcome.
- Invalid card count and duplicate cards rejected.

### Feature and integration tests
- Complete create → deal → decision → resolve → history flow.
- Exactly one dealer up-card visible before decision; two hidden dealer cards and deck absent from JSON.
- Full dealer hand and deck revealed after resolution only.
- Server-authoritative outcome and score.
- Player cannot read or resolve another player's round.
- Forged player IDs/cards/categories/score/outcome ignored or rejected.
- Decision cannot be changed after lock.
- Same idempotency key returns same result; changed decision and stale version rejected.
- Concurrent round creation and duplicate decision safely serialized.
- Rate limits, disabled module, CSRF, and audit metadata verified.
- Fresh install, rollback/reapply, and clean Laravel host install without Gameply Core.

### Security regression
- IDOR and mass assignment.
- Hidden dealer-card/deck leakage.
- Replay, concurrent decision race, duplicate round creation race.
- Commitment mismatch and malformed deck.
- XSS, CSRF, rate-limit bypass, and information leakage.

### Manual/browser QA
- Desktop, tablet, and mobile.
- Keyboard-only and screen-reader interaction.
- Continue/Fold, refresh/reconnect, duplicate clicks.
- Dealer hidden cards before and after decision.
- Commitment verification and failure messaging.
- Reduced-motion and touch target checks.

## 14. Definition of done

Do not mark Three Card Poker complete until standalone package, custom UI, server-authoritative rules, security controls, unit/feature/MySQL tests, clean-host install/rollback, documentation, and review gates pass. Manual browser QA and independent security review remain production-release requirements.

This document is the requirements baseline only. It does not claim that the game has been implemented or tested.
