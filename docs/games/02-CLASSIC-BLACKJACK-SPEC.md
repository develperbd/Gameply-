# Game 02 — Classic Blackjack: Product & Technical Specification

**Module ID:** `gameply.classic-blackjack`  
**Catalog slot:** 02 — Casino-style classics  
**Status:** Requirements baseline; implementation has not started.  
**Product mode:** Free entertainment and practice scoring only. No deposits, wagering, cash-out, cash prizes, transferable balances, or redeemable points.

## 1. Product objective

Build an original, premium-feeling single-player Blackjack table against a server-controlled dealer. The game must provide complete card rules, clear hand values, accessible hit/stand/double controls, a transparent result, recent hand history, and an auditable server-generated deck. All gameplay and scoring are implemented locally in the Laravel module; no third-party game API or hosted game engine is used.

## 2. V1 scope

### Included
- One player versus one dealer.
- One freshly shuffled standard 52-card deck per hand.
- Card ranks Ace, 2–10, Jack, Queen, King across four suits.
- Player actions: Hit, Stand, and Double Challenge.
- Dealer stands on soft 17.
- Natural Blackjack on the initial two cards.
- Correct Ace valuation (1 or 11) and hand total calculation.
- Dealer hole card hidden until the player stands or busts.
- Server-authoritative deck, card draws, hand state, result, and score.
- Fixed practice score units that have no monetary value and cannot be purchased, transferred, or redeemed.
- Recent hand history, rules/help, probability information, and player statistics.
- Responsive custom card/table UI, animations, sound mute, and reduced-motion support.
- Admin enable/disable and safe configuration for table rules.

### Explicitly excluded
- Real-money or virtual-currency wagering, deposits, withdrawals, cash prizes, cash-out, paid boosts, and transferable balances.
- Multiplayer, split hands, insurance, surrender, side bets, progressive jackpots, and tournaments in v1.
- External game APIs, Firebase, hosted game engines, remote result providers, and client-authoritative outcomes.
- Unlicensed third-party card art, sounds, fonts, or brand assets.

## 3. Blackjack rules

- Each hand begins with two cards for the player and two for the dealer.
- The player's first two cards and dealer upcard are visible. The dealer hole card remains server-side and is not included in the public response until settlement.
- Number cards are worth their face value; J/Q/K are worth 10; Ace is worth 11 unless that would bust the hand, in which case it is valued as 1.
- A natural Blackjack is an initial two-card total of 21.
- If both player and dealer have natural Blackjack, the hand is a push.
- If only the player has natural Blackjack, the player wins with a 3:2 practice-score award.
- If the player busts (total greater than 21), the hand is lost immediately and the dealer hand is revealed.
- Stand ends the player's turn and causes the dealer to play.
- Dealer draws while total is below 17 and stands on all 17 totals, including soft 17.
- A player total higher than the dealer wins; lower loses; equal totals push.
- Double Challenge is available only on the player's first decision with exactly two cards. It ends the player's turn after one additional card and doubles the practice-score multiplier. It does not deduct or risk any balance.
- Split and insurance are not available in v1 and must not be shown as active controls.

## 4. Practice scoring

Practice score is an outcome metric only, not a balance or stake:
- Standard win: +100 session score units.
- Natural Blackjack: +150 session score units.
- Double Challenge win: +200 session score units.
- Double Challenge natural is impossible because the action draws exactly one additional card.
- Push: 0.
- Loss or bust: 0.
- Score units cannot be bought, transferred, gifted, exchanged, withdrawn, or redeemed and must never be described as money.

The scoring rules are visible before a hand begins. Admin configuration may change the fixed score values only through validated, audited settings; it may not enable monetary value.

## 5. Deck generation and integrity

- Build a canonical 52-card deck using stable suit/rank identifiers.
- Shuffle server-side with a cryptographically secure Fisher–Yates algorithm using PHP `random_int`.
- Never use JavaScript `Math.random()` for authoritative card order.
- Store the shuffled deck encrypted at rest and keep it out of pre-settlement API responses.
- Before dealing, publish a SHA-256 commitment over the canonical serialized deck order.
- After settlement, reveal the complete deck order and allow the client to recompute the commitment.
- Reveal only the dealer hole card and deck order after settlement; do not reveal either during the player's turn.
- Document canonical serialization and encoding so the verification process is deterministic.
- A commitment is an audit aid, not proof that an operator cannot withhold a hand. Server CSPRNG, monitoring, and independent review remain required.

## 6. State machine

A hand transitions through:
- `created` — hand record created and deck commitment prepared.
- `player_turn` — initial cards dealt; player may hit, stand, or double challenge.
- `dealer_turn` — player stands/doubles; dealer draws according to rules.
- `settled` — result, score, dealer hand, and deck reveal are immutable.
- `cancelled` — only an authorized system/admin action may cancel a hand before player actions.

Every action must validate current state, authenticated ownership, allowed action, draw index, state version, and idempotency key. A stale state version must be rejected without drawing another card.

## 7. Server-side architecture

Suggested package structure:
- `src/Domain/Card.php` — card value object and canonical identifier.
- `src/Domain/Deck.php` — deck creation, shuffle, draw, and commitment serialization.
- `src/Domain/HandValue.php` — Ace-aware hand total and soft/hard classification.
- `src/Domain/BlackjackRules.php` — natural, bust, dealer, push, and result rules.
- `src/Services/BlackjackHandService.php` — create hand, apply player action, dealer play, settle, score.
- `src/Services/DeckVerifier.php` — commitment and revealed deck verification.
- `src/Http/Controllers/` — thin authenticated controllers.
- `src/Http/Requests/` — strict validation and action version checks.
- `resources/views/` — original responsive table and card UI.
- `database/migrations/` — module-owned hand/action/history tables.
- `tests/Unit`, `tests/Feature`, and browser tests — rules, state, ownership, and UI coverage.

The module must use documented Gameply module contracts and must not depend on Royal Roulette or other game modules.

## 8. Persistence

Suggested module-owned tables:
- `blackjack_hands`: UUID, player ID, state, player cards, dealer cards, encrypted deck, deck commitment, draw index, state version, score multiplier, result, score award, timestamps.
- `blackjack_actions`: hand ID, player ID, action type, idempotency key, request version, safe metadata, timestamp.
- `blackjack_player_stats`: player ID, hands played, wins, losses, pushes, natural Blackjacks, total practice score, updated timestamp.

Required constraints:
- Unique hand UUID.
- Unique idempotency key per hand/player.
- Foreign keys and indexes for player/status/created time.
- No payment, cash, wallet, deposit, or withdrawal columns.

## 9. Security and abuse controls

- Authenticate all player and history endpoints.
- Enforce hand ownership on every read and write.
- Derive player identity from the authenticated principal; ignore client-supplied player IDs.
- Validate actions against the current state machine and state version.
- Lock the hand row during state-changing actions and settlement.
- Use database transactions and unique idempotency constraints to prevent duplicate card draws.
- Never return the encrypted deck or dealer hole card before settlement.
- Rate-limit hand creation and action submissions.
- Prevent IDOR, replay, mass assignment, race conditions, and privilege escalation.
- Audit privileged configuration changes and suspicious replay/stale-version attempts without logging deck secrets.
- Disabled modules must not expose routes or mutate game data.

## 10. User experience and accessibility

- Original premium card-table visual direction with custom card faces, suit icons, chip-free scoring, and subtle motion.
- Clear hand total including soft/hard state.
- Dealer upcard visible while hole card remains concealed.
- Hit, Stand, and Double Challenge controls reflect the current state; unavailable actions are disabled with an explanation.
- Loading, empty, error, player-turn, dealer-turn, win, loss, push, natural, and bust states.
- Keyboard-operable controls, visible focus, semantic labels, screen-reader announcements for dealt cards and hand totals.
- Respect `prefers-reduced-motion`; provide a non-animated card reveal.
- Sound is muted or user-controlled by default.
- Responsive desktop/tablet/mobile layouts and usable touch targets.

## 11. Test and acceptance plan

### Unit
- Every card rank/suit has a unique canonical identifier.
- Aces count as 11 when safe and 1 when needed.
- Soft/hard 17 and all edge-case totals are correct.
- Natural Blackjack detection requires the initial two cards.
- Dealer stands on soft 17 and draws below 17.
- Double Challenge is allowed only on the first decision and draws exactly one card.
- Deck has exactly 52 unique cards and shuffle commitment is deterministic for a supplied deck.

### Feature and integration
- Full create/deal/player-action/dealer-action/settlement/history workflow.
- Player cannot read or mutate another player's hand.
- Client cannot submit card values, result, score, deck, dealer hole card, or player ID.
- Repeated idempotency key does not draw another card.
- Stale state version does not mutate hand state.
- Concurrent hit/stand requests produce one legal state transition.
- Dealer hole card and deck order are hidden before settlement and revealed after.
- Commitment verification succeeds after settlement.
- Migration fresh install, upgrade, rollback, and repeatability.
- Disabled module routes are unavailable.
- Standalone module compatibility with supported Gameply Core contracts.

### Security regression
- IDOR across hand UUIDs.
- Mass assignment of cards, score, result, state, and player ID.
- Replay, duplicate action, and stale state version.
- Race condition during hit/stand/double and settlement.
- Rate-limit enforcement.
- Dealer hole-card and deck disclosure before settlement.
- XSS in any user-visible text.
- CSRF on browser state-changing endpoints.

### Manual/browser QA
- Desktop, tablet, and mobile.
- Keyboard-only play.
- Screen-reader announcements.
- Reduced-motion mode and sound mute.
- Refresh/reconnect during player turn.
- Result and deck commitment verification after settlement.

## 12. Definition of done

Classic Blackjack is not complete until:
1. Production gameplay and custom UI are implemented (not a demo or placeholder).
2. All applicable unit, feature, MySQL, security, and browser tests pass.
3. Player ownership and server-authoritative card state are verified.
4. Module enable/disable and permissions work.
5. Documentation and player rules are complete.
6. Exact commit and test evidence are recorded.
7. Review is complete and the PR is mergeable with required checks green.
8. A clean install and release-package smoke test pass.

This document approves the requirements baseline only. It does not claim that the game has been implemented or tested.
