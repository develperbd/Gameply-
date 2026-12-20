# Game 05 — Caribbean Poker: Product & Technical Specification

**Module ID:** `gameply.caribbean-poker`  
**Catalog slot:** 05 — Casino-style classics  
**Status:** Specification ready for implementation; no gameplay implementation is claimed.  
**Product mode:** Free single-player practice and decision training only. No deposits, wagers, cash-out, cash prizes, transferable balances, or redeemable points.

## 1. Product objective

Build an original Caribbean Stud-style five-card comparison game in which a player receives five cards, sees one dealer up-card, and chooses whether to continue or fold. The dealer's complete hand and the result remain server-side until the player's decision is locked. The game teaches hand ranking and decision-making through transparent practice feedback.

This game is distinct from Video Poker: there are no held cards or replacement draws. It is a one-decision comparison round against a dealer hand.

## 2. V1 scope and exclusions

- One player versus a server-controlled dealer.
- One standard 52-card deck per round; no replacement cards.
- Player receives five cards; dealer receives five cards with exactly one up-card revealed before decision.
- Player chooses Continue or Fold exactly once.
- Dealer qualifies with Ace-King high or better (a pair or stronger also qualifies).
- If dealer does not qualify, a continued hand is a successful player decision and awards the configured practice score.
- If dealer qualifies, compare complete five-card hands using standard poker ranking and kickers.
- Provide an explanation of the result and decision quality.
- Recent hand history, hand-ranking reference, commitment verification, and responsive original UI.
- No multiplayer, cash, wallet, bet, stake, payout, or redeemable reward features.

## 3. Round workflow

1. Authenticated player creates a round.
2. Server creates a cryptographically shuffled deck and SHA-256 commitment over the canonical serialized deck.
3. Server deals five player cards and five dealer cards. Exactly one dealer card is revealed; four dealer cards remain hidden.
4. The player reviews their hand and the dealer up-card.
5. The player submits one decision: `continue` or `fold`.
6. Server locks the round, validates ownership/state version/idempotency, and resolves the decision transactionally.
7. Dealer's full hand, qualification status, comparison result, practice score, and deck reveal become available.
8. Browser recomputes the deck commitment and displays verification status.

The player cannot change a decision after it is accepted. A retry with the same idempotency key returns the original result; a different decision after lock is rejected.

## 4. Rules and hand evaluation

Use standard five-card poker ranking, highest to lowest:

1. Royal flush
2. Straight flush
3. Four of a kind
4. Full house
5. Flush
6. Straight
7. Three of a kind
8. Two pair
9. One pair
10. High card

Tie-breakers must compare rank groups and kickers in standard order. Aces are high except for A-2-3-4-5. No wraparound straights.

Dealer qualification:
- Any pair or stronger qualifies.
- With no pair, Ace-King high or better qualifies.
- A high-card hand below Ace-King does not qualify.

Comparison:
- If dealer does not qualify, a Continue decision is successful; Fold is an incorrect fold.
- If dealer qualifies, compare player and dealer hands.
- Player win, dealer win, and tie are distinct final outcomes.
- A Fold ends the round without revealing the dealer's full hand until the round is resolved; the result may show a safe decision-quality explanation after lock.

## 5. Practice scoring (non-cash)

Default score model; every value is an entertainment-only score unit:

| Decision/result | Practice score |
|---|---:|
| Continue; dealer does not qualify | 20 |
| Continue; player beats qualifying dealer | 50 |
| Continue; tie against qualifying dealer | 15 |
| Continue; player loses to qualifying dealer | 0 |
| Fold; dealer would have beaten player | 20 |
| Fold; player would have won or dealer would not qualify | 0 |

Optional hand-strength bonus is disabled in v1 to keep decision scoring understandable and avoid misleading odds claims. Scores are not currency, are not purchased, transferred, exchanged, withdrawn, or redeemed, and must never be displayed as a wallet balance.

## 6. State machine

- `created`: deck commitment and encrypted deck created.
- `decision_open`: player/dealer cards dealt; one dealer card visible; player may decide.
- `resolved`: decision locked, full dealer hand and result revealed, practice score finalized.
- `cancelled`: system cancellation before player decision.

Only legal transition: `created → decision_open → resolved`, or `created/decision_open → cancelled` under documented administrative recovery policy. A resolved round is immutable.

## 7. Deck generation and integrity

- Generate a canonical 52-card deck with stable rank/suit identifiers.
- Shuffle server-side using cryptographically secure Fisher–Yates and PHP `random_int`.
- Never use browser randomness for authoritative card order.
- Encrypt the deck at rest using Laravel encrypted casts or an equivalent authenticated encryption scheme.
- Return a SHA-256 commitment before dealing.
- Never expose dealer's hidden cards or the undealt deck before decision lock and resolution.
- Reveal the full deck after resolution; browser recomputes the commitment over the documented canonical JSON representation.
- Explain that commitment verification proves the revealed deck matches the prior commitment; it does not by itself prove the shuffle was fair.

## 8. Standalone package architecture

Package identity: `gameply/caribbean-poker`.

Suggested structure:
- `src/Domain/PokerDeck.php`: canonical deck, secure shuffle, draw, commitment.
- `src/Domain/PokerHandEvaluator.php`: five-card ranking and kickers.
- `src/Domain/DealerQualification.php`: Ace-King-or-better qualification.
- `src/Domain/DecisionScorer.php`: deterministic practice score.
- `src/Services/CaribbeanPokerRoundService.php`: deal, decision lock, settlement, history.
- `src/Http/Controllers/`: thin authenticated endpoints.
- `src/Http/Requests/`: strict input validation.
- `src/Http/Middleware/EnsureCaribbeanPokerEnabled.php`: independent module enable/disable.
- `resources/views/`: original responsive table and card UI.
- `database/migrations/`: module-owned rounds/actions/events and player locks.
- `tests/Unit`, `tests/Feature`: domain, service, route, and security coverage.

The package must not depend on Gameply Core or another game package. Optional Gameply integration may be supplied through a separate adapter.

## 9. Persistence

Suggested tables:
- `caribbean_poker_rounds`: UUID, player ID, status, player cards, dealer up-card, encrypted dealer hand/deck, deck commitment, decision, dealer qualification, comparison result, score, state version, resolved timestamp.
- `caribbean_poker_actions`: round ID, player ID, decision, idempotency key, state version, timestamp.
- `caribbean_poker_events`: round ID, event type, actor ID, safe metadata, timestamp.
- `caribbean_poker_player_locks`: one row per player to serialize concurrent round creation.

Required constraints:
- Unique round UUID.
- Unique idempotency key per round/player.
- Foreign keys and indexes for player/status/created time.
- No payment, wallet, cash, bet, stake, deposit, or withdrawal columns.
- Never store hidden dealer cards in a public or unencrypted field that is automatically serialized to player responses.

## 10. Security and abuse controls

- All routes require authenticated Laravel web session and CSRF protection.
- Derive player identity only from the authenticated principal.
- Enforce ownership on every read and mutation; return 404 for foreign round IDs.
- Accept only the decision enum `continue|fold`, idempotency key, and state version.
- Never accept client-supplied cards, dealer qualification, hand category, outcome, score, deck, or player ID.
- Lock the round during decision processing; use transaction, state version, and unique idempotency key.
- Serialize round creation per player to prevent concurrent active rounds.
- Rate-limit round creation and decision submission separately.
- Hide dealer cards and deck until decision is irrevocably locked.
- Disabled module exposes no player UI or API mutation path.
- Log safe audit events without secret deck contents or hidden cards.

## 11. User experience and accessibility

- Original premium Caribbean-themed table; do not copy casino brand artwork or another game's UI.
- Show player's five cards and exactly one dealer up-card.
- Make Continue and Fold distinct, keyboard-operable actions with clear confirmation state.
- Explain dealer qualification and final comparison in plain language.
- Show hand rankings, decision outcome, practice score, recent history, and commitment verification.
- Loading, empty, error, retry, and already-resolved states.
- Visible keyboard focus, semantic labels, screen-reader announcements, touch-friendly targets, responsive desktop/tablet/mobile layout, and reduced-motion support.
- No deceptive odds, cash imagery, wallet balances, or real-money language.

## 12. Test and acceptance plan

### Unit tests
- 52 unique cards and deterministic commitment.
- All ten poker categories, kickers, ties, Ace-low and Ace-high straight handling.
- Dealer qualification for pair, Ace-King high, and below Ace-King high.
- Decision scoring for every Continue/Fold and dealer qualification/result combination.
- Invalid/duplicate cards and malformed hand sizes rejected.

### Feature and integration tests
- Complete create → deal → decision → resolve → history workflow.
- Exactly one dealer up-card visible before decision.
- Hidden dealer cards and deck absent from every pre-resolution JSON response.
- Full dealer hand and deck revealed after resolution only.
- Correct server-side result and practice score.
- Player cannot read or resolve another player's round.
- Forged player IDs, cards, scores, outcomes, and dealer data are ignored/rejected.
- Decision cannot be changed after lock.
- Same idempotency key returns the same result; changed decision or stale version is rejected.
- Concurrent round creation and duplicate decision requests are serialized safely.
- Rate limits, disabled module, CSRF, and audit metadata verified.
- Fresh install, upgrade, rollback/reapply, and clean Laravel host install without Gameply Core.

### Security regression
- IDOR and mass assignment.
- Hidden dealer-card/deck leakage.
- Replay and concurrent decision race.
- Duplicate round creation race.
- Commitment mismatch and malformed deck data.
- XSS, CSRF, rate-limit bypass, and error-message information leakage.

### Manual/browser QA
- Desktop, tablet, and mobile.
- Keyboard-only and screen-reader workflows.
- Continue/Fold interaction, refresh/reconnect, and duplicate click behavior.
- Dealer hidden-card visibility before and after decision.
- Commitment verification and failure messaging.
- Reduced-motion and touch target checks.

## 13. Definition of done

Do not mark Caribbean Poker complete until the standalone package, custom UI, server-authoritative rules, security controls, unit/feature/MySQL tests, clean-host install/rollback, documentation, and review gates pass. Manual browser QA and independent security review remain production-release requirements.

This document is the requirements baseline only. It does not claim that the game has been implemented or tested.
