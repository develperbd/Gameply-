# Game 12 — Rummy Arena: Product & Technical Specification

**Module ID:** `gameply.rummy-arena`  
**Catalog slot:** 12 — Card & strategy games  
**Status:** Requirements baseline ready for implementation; no gameplay implementation is claimed.  
**Product mode:** Free single-player 13-card Indian Rummy practice against one automated opponent. No deposits, wagers, stakes, cash prizes, cash-out, transferable balances, or redeemable points.

## 1. Product objective

Build an original, server-authoritative 13-card Rummy practice game. The player competes against one automated opponent using a two-deck card shoe. Players draw one card from the closed stock or open discard pile, then discard one card. The first player to make a valid declaration wins.

V1 is a single-player training experience. There is no multiplayer, chat, tournament, payment, wallet, or external game API dependency.

## 2. Deck and deal

- Use two standard 52-card decks plus four printed jokers: 108 cards total.
- Every card identity includes deck copy, rank, and suit; duplicates across the two copies are valid physical cards.
- Rank values: 2–10 numeric, J=11, Q=12, K=13, A=14.
- Deal 13 cards to the player and 13 to the automated opponent without replacement.
- Reveal one indicator card to determine the wild rank. The indicator is removed from play and cannot be drawn or used in a hand.
- Every printed joker and every card matching the wild rank is a wild joker.
- Reveal one additional card as the initial open discard. All remaining cards form the closed stock.
- Shuffle with cryptographically secure Fisher–Yates using PHP `random_int`.
- All dealing, stock/discard operations, bot decisions, and hand validation are server-authoritative.

## 3. Valid groups and declaration

A 13-card hand is a valid declaration only when all cards are arranged into valid groups and both conditions hold:

1. At least two sequences exist.
2. At least one sequence is a pure sequence (no printed or wild joker used as a substitute).

### Pure sequence
- Three or more consecutive natural cards of the same suit.
- No joker substitution is allowed.
- Ace may be low at the start of a sequence (A-2-3, A-2-3-4, and longer consecutive runs through K) or high at the end (Q-K-A and longer consecutive runs ending in A).
- No wraparound sequences such as K-A-2 or A-2-K.
- A-2-3 and Q-K-A are valid; A-K-Q is also a valid descending high-Ace run if the same suit is used.

### Impure sequence
- Three or more consecutive same-suit ranks, with one or more jokers substituting for missing cards.
- A natural card may not be replaced by a joker if that exact card is already used in the same sequence.
- Ace-low and Ace-high rules match pure sequences.

### Set
- Three or four cards of the same rank in different suits.
- A printed or wild joker may substitute for a missing suit.
- A set cannot contain two natural cards of the same suit, even if they come from different deck copies.
- Five-card sets are not valid.

### Joker handling
- Printed jokers and wild-rank cards may be used as substitutes in impure sequences or sets.
- A natural card matching the wild rank may still be used as its printed rank in a pure sequence only when the rules permit it as a natural card; it is not treated as a substitute in that pure sequence.
- Unused jokers may form a valid group only when the group rules above are satisfied; a joker cannot form a pure sequence by itself.

## 4. Turn workflow and state machine

1. Authenticated player creates a round.
2. Server shuffles, deals both 13-card hands, selects the wild-rank indicator, creates a commitment, and stores all hidden state encrypted.
3. Player sees their 13 cards, wild-rank indicator, open discard top, stock count, and commitment. Opponent cards remain hidden.
4. Player draws exactly one card from either the closed stock or the open discard pile.
5. Player discards exactly one card from their 14-card hand. The discarded card becomes the open discard top.
6. Server executes the opponent's turn: draw one card, discard one card, and record a safe event. Bot card choices remain hidden.
7. After the player's discard, the player may request a declaration. Server validates all 13 cards and the pure-sequence requirement.
8. The bot may declare after its own discard if its 13-card hand is valid.
9. First valid declaration wins. If neither player declares within 60 completed player turns, the round is a draw.
10. On resolution, reveal both hands, deck, indicator, wild rank, turn log, grouping validation, nonce, and commitment verification payload.

States:
- `player_draw`: player must draw from stock or discard.
- `player_discard`: player has 14 cards and must discard one.
- `bot_turn`: bot action is processing transactionally; not directly writable by client.
- `resolved`: winner/draw and all verification details are immutable.

Only legal transitions:
- `player_draw → player_discard`
- `player_discard → bot_turn`
- `bot_turn → player_draw` or `resolved`
- `player_discard → resolved` when player declaration is valid.

## 5. Draw, discard, stock exhaustion

- A player may draw only the top open discard or top closed stock card.
- A card cannot be drawn from deeper in the discard pile.
- Each turn must contain exactly one draw and one discard.
- The player cannot discard the card just drawn from the open discard pile in the same turn; this prevents a no-op loop.
- If the stock is empty, reshuffle all discard cards except the current top discard into a new closed stock using secure Fisher–Yates.
- If there are not enough discard cards to rebuild stock, the round resolves as a draw.
- A player cannot declare before completing the draw/discard cycle.
- A declaration must include exactly 13 cards and must pass the server-side grouping validator.

## 6. Automated opponent

- One server-controlled bot only; no external AI/API.
- Bot receives a private 13-card hand and never exposes it before resolution.
- For each legal draw source, bot evaluates the maximum disjoint grouping score of its 14-card candidate hand. It chooses the source producing the higher hand-potential score; equal scores use the round-scoped server seed.
- Grouping score is calculated by a maximum disjoint partition: 100 points per grouped card, plus 30 per pure sequence, 15 per impure sequence, and 10 per set, minus the sum of capped rank values of ungrouped cards. A group cannot reuse a physical card.
- Bot discards the card whose removal yields the highest remaining 13-card hand-potential score. If it drew from the open discard pile, that just-drawn card is excluded from discard candidates. Equal discard scores use the deterministic round-scoped server seed.
- The same grouping validator and candidate-group rules are used for player declaration and bot declaration.
- Bot must never inspect or use the player's hidden/private state beyond public discard and turn information.
- Bot declares only when its own hand passes the same exact declaration validator used for the player.
- Bot actions, decisions, and tie-break seed are stored server-side and revealed only after resolution.

## 7. Fixed practice scoring

- Player valid declaration win: 100 practice points.
- Bot valid declaration win: 0 points to the player.
- Draw by turn limit or exhausted stock: 20 practice points.
- Invalid declaration attempt: 0 points and the turn remains resolved only if the game rule marks the attempt terminal; V1 rule is to reject the declaration with validation feedback and leave the current hand unchanged.
- Scores are educational feedback only. They are not currency, stakes, payouts, wallet balances, or redeemable rewards.

## 8. Fairness and commitment

- Secure Fisher–Yates shuffle with PHP `random_int`.
- Generate a 32-byte nonce with `random_bytes`.
- Canonical card identity: `{deck_copy}:{rank}:{suit}`; printed joker identity: `{deck_copy}:joker:{joker_number}`.
- Canonical commitment payload: `gameply.rummy-arena.v1|{round_uuid}|{nonce_hex}|{wild_indicator_card}|{initial_discard_card}|{ordered_deck_card_1}...{ordered_deck_card_108}`.
- Commitment is lowercase hexadecimal SHA-256 of the exact UTF-8 payload.
- Encrypt both hands, full deck, stock, discard pile, bot seed, and nonce at rest.
- Before resolution, expose only the player's current hand and public stock/discard information; never expose opponent cards, hidden deck order, bot seed, or nonce.
- After resolution, reveal all data required to recompute the commitment.
- Explain that the commitment verifies revealed data against the earlier commitment but does not independently prove unbiased shuffling or bot strategy fairness.

## 9. Standalone package architecture

Package identity: `gameply/rummy-arena`.

Suggested structure:
- `src/Domain/RummyDeck.php`: 108-card shoe, shuffle, card identity, commitment.
- `src/Domain/RummyGroupValidator.php`: pure/impure sequence and set validation.
- `src/Domain/RummyHandAnalyzer.php`: candidate grouping and valid declaration.
- `src/Domain/RummyBotStrategy.php`: deterministic bot draw/discard policy.
- `src/Services/RummyRoundService.php`: deal, draw, discard, bot turn, declare, resolve.
- `src/Http/Controllers/`: thin authenticated endpoints.
- `src/Http/Requests/`: strict action validation.
- `src/Http/Middleware/EnsureRummyArenaEnabled.php`: independent enable/disable.
- `resources/views/`: original responsive rummy table and custom card UI.
- `database/migrations/`: rounds, moves, events, player locks.
- `tests/Unit`, `tests/Feature`: deck, group validator, turn rules, bot, routes, security.

The package must not depend on Gameply Core or another game package. Optional platform integration must be a separate adapter.

## 10. Persistence

Suggested tables:
- `rummy_arena_rounds`: UUID, player ID, status, encrypted player/opponent hands, deck, stock, discard, nonce, bot seed, commitment, wild indicator/rank, current turn, turn count, winner, score, state version, resolved timestamp.
- `rummy_arena_moves`: round ID, actor, move type, card identity, turn number, idempotency key, state version, timestamp.
- `rummy_arena_events`: round ID, event type, actor ID, safe metadata, timestamp.
- `rummy_arena_player_locks`: one row per player to serialize round creation.

Constraints:
- Unique round UUID.
- Unique idempotency key per round/player/action.
- Foreign keys and indexes for player/status/created time.
- No payment, wallet, cash, bet, stake, deposit, or withdrawal columns.
- No opponent hand, hidden stock order, bot seed, or nonce leakage before resolution.

## 11. Security and abuse controls

- Authenticated Laravel web session and CSRF protection on every route.
- Player identity derived only from authenticated principal.
- Ownership enforced on every read/write; foreign round IDs return 404.
- Accept only legal draw source, discard card reference, declaration request, idempotency key, and state version.
- Never accept client deck, opponent hand, card ownership, group category, winner, score, bot decision, nonce, or player ID.
- Validate card ownership and hand count on every draw/discard/declaration.
- Transactions and row locks protect every state transition.
- Unique idempotency constraints and stale state-version rejection protect retries.
- Per-player lock row serializes round creation.
- Separate rate limits for round creation and turn actions.
- Encrypt private hands, deck, stock, discard, bot seed, and nonce at rest.
- Disabled module exposes no UI or API mutation path.
- Audit events must not include hidden opponent cards, stock order, bot seed, or nonce before resolution.

## 12. User experience and accessibility

- Original premium card-table UI and custom card faces; no copied casino artwork.
- Clear player hand, opponent card backs, wild-rank indicator, stock count, and top discard.
- Large Draw Stock / Draw Discard controls and clear discard selection.
- Show valid group hints without exposing bot information; hints are advisory and cannot determine server results.
- Declaration preview identifies pure sequence, impure sequence, set, and ungrouped cards.
- Show opponent turn progress and public discard history.
- Loading, empty, error, retry, invalid-declaration, and resolved states.
- Keyboard-operable controls, visible focus, semantic card labels, screen-reader announcements, touch-friendly targets, responsive desktop/tablet/mobile layout, and reduced-motion support.
- No chips, cash imagery, wallet balances, payout multipliers, or real-money language.

## 13. Test and acceptance plan

### Unit tests
- 108 unique physical card identities, including four printed jokers.
- Secure shuffle preserves every physical card.
- 13-card deal to both players with no shared physical card.
- Pure and impure sequences, A-2-3, Q-K-A, and invalid wraparound.
- Three-card and four-card sets, duplicate-suit rejection, and joker substitution.
- At least two sequences and at least one pure sequence requirement.
- Wild-rank and printed-joker behavior.
- Bot draw/discard determinism and grouping preservation.
- Draw/discard card counts and stock reshuffle behavior.
- Commitment determinism and mismatch detection.

### Feature and integration tests
- Create → player hand visible → draw → discard → bot turn → repeat → declare → resolve → history.
- Opponent hand, deck, stock order, bot seed, and nonce absent from pre-resolution JSON.
- Valid declaration and invalid declaration behavior.
- Forged cards, opponent cards, group claims, winner, score, bot state, and player ID ignored or rejected.
- Ownership/IDOR checks.
- One draw and one discard per turn; idempotent retry; stale state rejected.
- Concurrent round creation and move races serialized.
- Stock exhaustion and discard reshuffle.
- Rate limits, disabled module, CSRF, and safe audit events.
- Fresh install, rollback/reapply, clean Laravel host install without Gameply Core.

### Security regression
- IDOR and mass assignment.
- Opponent hand / stock / bot seed / nonce leakage.
- Replay and concurrent move races.
- Duplicate round creation race.
- Commitment mismatch and malformed card references.
- Invalid group / joker substitution bypass.
- XSS, CSRF, rate-limit bypass, and information leakage.

### Manual/browser QA
- Desktop, tablet, and mobile.
- Keyboard-only and screen-reader flows.
- Draw from stock and discard, discard selection, and bot turn transitions.
- Pure/impure sequence and set declaration preview.
- Valid/invalid declaration, bot win, player win, and draw.
- Stock exhaustion, reshuffle, and history.
- Commitment verification and reduced-motion checks.

## 14. Definition of done

Do not mark Rummy Arena complete until standalone package, original UI, secure deck/deal, exact grouping validator, complete turn state machine, deterministic bot, security controls, unit/feature/MySQL tests, clean-host install/rollback, documentation, and review gates pass. Manual browser QA and independent security review remain production-release requirements.

This document is the requirements baseline only. It does not claim that the game has been implemented or tested.
