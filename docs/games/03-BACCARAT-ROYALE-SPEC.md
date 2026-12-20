# Game 03 — Baccarat Royale: Product & Technical Specification

**Module ID:** `gameply.baccarat-royale`  
**Catalog slot:** 03 — Casino-style classics  
**Status:** Requirements baseline; implementation has not started.  
**Product mode:** Free entertainment and practice prediction scoring only. No deposits, wagering, cash-out, cash prizes, transferable balances, or redeemable points.

## 1. Product objective

Build an original, premium baccarat table that lets a player make one practice prediction (Player, Banker, or Tie) before the server deals and resolves a standard baccarat hand. The game must implement the standard third-card rules exactly, reveal the complete hand only after settlement, provide an auditable server-generated shoe, and display recent results. All gameplay and scoring are local Laravel code with no external game API or hosted game engine.

## 2. V1 scope

### Included
- One player prediction per hand: Player, Banker, or Tie.
- Eight standard 52-card decks (416 cards) per hand.
- Standard baccarat card values and modulo-10 hand totals.
- Natural 8/9 rule and complete Player/Banker third-card rules.
- Server-authoritative card draw, hand state, outcome, and score.
- Fixed practice score units with no monetary value.
- Recent result history, rules/help, and probability explanation.
- Responsive custom card-table UI with accessible controls, reduced-motion support, and sound mute.
- Configurable enable/disable state and practice score values.

### Explicitly excluded
- Real-money or virtual-currency wagering, deposits, withdrawals, cash prizes, cash-out, paid boosts, and transferable balances.
- Player pair, Banker pair, Perfect Pair, Dragon Bonus, side bets, commission collection, and multiplayer in v1.
- External game APIs, Firebase, hosted game engines, remote result providers, and client-authoritative outcomes.
- Unlicensed third-party card art, sounds, fonts, or brand assets.

## 3. Baccarat card values and totals

- Ace = 1.
- Cards 2 through 9 = face value.
- 10, Jack, Queen, King = 0.
- A hand total is the last digit of the sum of its card values (sum modulo 10).
- The winning hand is the one with the higher final total.
- Equal final totals produce a Tie.
- A natural is an initial two-card total of 8 or 9. If either hand has a natural, no third cards are drawn.

## 4. Third-card rules

### Player
- Player draws a third card when the initial total is 0, 1, 2, 3, 4, or 5.
- Player stands on 6 or 7.
- If either side has a natural 8 or 9, neither side draws.

### Banker
If Player stands (does not draw):
- Banker draws on 0–5.
- Banker stands on 6–7.

If Player draws a third card, Banker follows this table using the Banker's initial total:

| Banker total | Banker action |
|---:|---|
| 0–2 | Draw |
| 3 | Draw unless Player's third card is 8 |
| 4 | Draw if Player's third card is 2–7 |
| 5 | Draw if Player's third card is 4–7 |
| 6 | Draw if Player's third card is 6–7 |
| 7 | Stand |

The implementation must encode this table in one domain rules class and cover every boundary value with unit tests.

## 5. Practice scoring

One prediction is selected before cards are dealt:
- Correct Player prediction: +100 practice score units.
- Correct Banker prediction: +100 practice score units.
- Correct Tie prediction: +800 practice score units.
- Incorrect prediction: 0.
- No selection, cancelled hand, or invalid state: 0.

Practice score units are outcome metrics only. They cannot be bought, transferred, gifted, exchanged, withdrawn, or redeemed and must never be described as money. There is no stake deduction or wallet.

## 6. Deck generation and integrity

- Build a canonical shoe of eight standard decks (416 cards).
- Shuffle server-side using cryptographically secure Fisher–Yates with PHP `random_int`.
- Never use JavaScript `Math.random()` for authoritative card order.
- Store the shuffled shoe encrypted at rest.
- Before dealing, publish a SHA-256 commitment over the canonical serialized shoe.
- Keep the shoe and undealt cards out of all pre-settlement responses.
- After settlement, reveal the full shoe and allow the browser to recompute the commitment.
- Document canonical serialization and encoding so verification is deterministic.
- A commitment is an audit aid, not proof that an operator cannot withhold a hand; CSPRNG, monitoring, and independent review remain required.

## 7. State machine

A hand transitions:
- `created` — hand and shoe commitment created.
- `prediction_open` — player can select or confirm one prediction.
- `locked` — prediction is immutable and dealing begins.
- `settled` — cards, final totals, outcome, score, and shoe reveal are immutable.
- `cancelled` — only an authorized system/admin action can cancel before dealing.

The prediction is locked before any card is dealt. Repeated requests with the same idempotency key return the existing state; a different prediction after lock is rejected. All state changes occur in database transactions.

## 8. Server-side architecture

Suggested package structure:
- `src/Domain/BaccaratCard.php` — card value object and canonical identifier.
- `src/Domain/BaccaratShoe.php` — eight-deck creation, shuffle, draw, commitment.
- `src/Domain/BaccaratHandValue.php` — modulo-10 total.
- `src/Domain/BaccaratRules.php` — natural, Player draw, Banker draw table, outcome.
- `src/Services/BaccaratRoundService.php` — create, predict, lock, deal, settle, score.
- `src/Services/ShoeVerifier.php` — commitment and revealed shoe verification.
- `src/Http/Controllers/` — thin authenticated controllers.
- `src/Http/Requests/` — strict validation.
- `resources/views/` — custom responsive table.
- `database/migrations/` — module-owned round/action/history tables.
- `tests/Unit`, `tests/Feature`, and browser tests — rules, ownership, state, and UI.

The module must not depend on Royal Roulette or Classic Blackjack.

## 9. Persistence

Suggested tables:
- `baccarat_rounds`: UUID, player ID, state, prediction, Player cards, Banker cards, encrypted shoe, shoe commitment, draw index, final totals, outcome, score award, state version, timestamps.
- `baccarat_actions`: round ID, player ID, action, idempotency key, state version, timestamp.
- `baccarat_events`: round ID, event type, actor ID, safe metadata, timestamp.

Required constraints:
- Unique round UUID.
- Unique idempotency key per round/player.
- Foreign keys and indexes for player/state/created time.
- No payment, cash, wallet, deposit, or withdrawal columns.

## 10. Security and abuse controls

- Authenticate all player and history endpoints.
- Enforce round ownership on every read/write.
- Derive player identity from the authenticated principal; ignore client-supplied player IDs.
- Lock the prediction before dealing; never accept a client-supplied result or card.
- Use transactions, row locks, state versions, and unique idempotency constraints.
- Never return the shoe or undealt cards before settlement.
- Rate-limit round creation and prediction submissions.
- Prevent IDOR, replay, mass assignment, race conditions, and privilege escalation.
- Audit privileged configuration and suspicious replay attempts without logging the shoe secret.
- Disabled modules must not expose routes or mutate data.

## 11. User experience and accessibility

- Original premium baccarat table, custom card faces, clear Player/Banker areas, and distinct Tie result treatment.
- One clear prediction control for Player, Banker, or Tie; lock it before dealing.
- Show initial and final totals, third-card explanations, winner, score award, and shoe verification.
- Loading, prediction-open, locked, dealing, settled, error, and maintenance states.
- Keyboard-operable controls, visible focus, semantic labels, screen-reader announcements.
- Respect `prefers-reduced-motion`; sound is muted or user-controlled by default.
- Responsive desktop/tablet/mobile layouts and usable touch targets.

## 12. Test and acceptance plan

### Unit
- Eight decks contain exactly 416 cards with 52 unique cards per deck.
- Card values and modulo-10 totals are correct.
- Natural 8/9 stops all third-card draws.
- Player draws 0–5 and stands 6–7.
- Every Banker third-card table branch and boundary is tested.
- Outcome and practice score mapping are correct.
- Shoe commitment is deterministic for a supplied shoe.

### Feature and integration
- Full create/predict/lock/deal/settle/history workflow.
- Player cannot read or mutate another player's round.
- Client-supplied player ID, cards, totals, result, score, or shoe are ignored.
- Duplicate idempotency key cannot create a second deal.
- Prediction cannot change after lock.
- Concurrent lock/deal requests produce one immutable result.
- Shoe and undealt cards are hidden before settlement and revealed after.
- Commitment verification succeeds after settlement.
- Migration fresh install, upgrade, rollback, and repeatability.
- Disabled module routes are unavailable.
- Clean-host Laravel install without Gameply Core.

### Security regression
- IDOR across round UUIDs.
- Mass assignment of cards, result, score, and player ID.
- Replay and duplicate prediction.
- Race condition during lock/deal/settlement.
- Rate-limit enforcement.
- Shoe/deck disclosure before settlement.
- XSS and CSRF checks.

### Manual/browser QA
- Desktop, tablet, and mobile.
- Keyboard-only prediction.
- Screen-reader announcement of totals and result.
- Reduced-motion and sound mute.
- Refresh/reconnect after prediction lock.
- Browser-side shoe commitment verification.

## 13. Definition of done

Baccarat Royale is not complete until production gameplay, custom UI, all unit/feature/MySQL/security/browser tests, ownership and anti-replay controls, module enable/disable, documentation, clean-host installation, migration rollback, and review are complete.

This document approves the requirements baseline only. It does not claim that the game has been implemented or tested.
