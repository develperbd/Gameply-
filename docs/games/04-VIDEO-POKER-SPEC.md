# Game 04 — Video Poker: Product & Technical Specification

**Module ID:** `gameply.video-poker`  
**Catalog slot:** 04 — Card & strategy  
**Status:** Initial implementation is under review in PR #7; not yet accepted or production-ready.  
**Product mode:** Free entertainment and practice scoring only. No deposits, wagering, cash-out, cash prizes, transferable balances, or redeemable points.

## 1. Product objective

Build an original five-card draw video-poker game with custom card artwork, clear hold/discard controls, server-authoritative drawing, complete poker-hand evaluation, transparent practice scoring, and recent hand history. All gameplay is local Laravel code; no third-party game API or hosted game engine.

## 2. V1 scope

- One player, one standard 52-card deck, one five-card hand per round.
- Deal five cards, allow the player to hold any subset from zero to five, then draw replacements for the remaining slots.
- Evaluate the final five-card poker hand using standard high-hand ranking.
- Display a practice score award based on the final hand category.
- Publish a SHA-256 deck commitment before the initial deal; reveal the full deck after settlement.
- Encrypt the deck at rest and never expose undealt cards before settlement.
- Show recent results, rules, scoring table, loading/error/empty states, and responsive custom UI.
- Support keyboard, screen reader, and reduced motion.
- Admin enable/disable and validated scoring configuration.

## 3. Hand ranking and practice score

The following fixed practice score units are the v1 default:

| Hand | Practice score |
|---|---:|
| Royal flush (10-J-Q-K-A, same suit) | 800 |
| Straight flush | 500 |
| Four of a kind | 250 |
| Full house | 100 |
| Flush | 80 |
| Straight | 50 |
| Three of a kind | 25 |
| Two pair | 10 |
| Jacks or better (pair of J/Q/K/A) | 5 |
| Other pair or high card | 0 |

- Aces are high or low only for the valid straights A-2-3-4-5 and 10-J-Q-K-A; no wraparound straights.
- A royal flush is a special top straight flush.
- Jacks or better means a pair of Jacks, Queens, Kings, or Aces.
- Scores are outcome metrics only. They cannot be bought, transferred, gifted, exchanged, withdrawn, or redeemed and must never be described as money.
- No stake is deducted and there is no wallet or cash-equivalent balance.

## 4. State machine

- `created` — round and shuffled deck commitment created.
- `hold_open` — five initial cards are dealt; player may choose held card positions.
- `settled` — replacements are drawn server-side and the final hand, category, score, and deck reveal become immutable in the same transaction.
- `cancelled` — authorized system/admin cancellation before the draw.

Hold selection is locked exactly once. A repeated request with the same idempotency key returns the same state; a different hold selection after lock is rejected. State-changing operations use database transactions, row locks, state versions, and unique idempotency keys.

## 5. Deck generation and integrity

- Build a canonical 52-card deck with stable suit/rank identifiers.
- Shuffle server-side using cryptographically secure Fisher–Yates with PHP `random_int`.
- Never use JavaScript `Math.random()` for authoritative card order.
- Store the shuffled deck encrypted at rest.
- Publish SHA-256 commitment over canonical serialized deck before dealing.
- Do not return the undealt deck or future cards before settlement.
- After settlement, reveal the full deck so the browser can recompute the commitment.
- Document canonical serialization and encoding.
- A commitment verifies that the revealed deck matches the committed deck; it does not prove that the shuffle was fair. Server CSPRNG, monitoring, and independent review remain required.

## 6. Server-side architecture

Implemented package structure currently includes `PokerDeck`, `PokerHandEvaluator`, `PokerScoreTable`, `VideoPokerRoundService`, authenticated controllers, a module-enabled middleware, Blade UI, migrations, and unit/feature tests. The following remains the target architecture:
- `src/Domain/PokerCard.php` — canonical card value.
- `src/Domain/PokerDeck.php` — 52-card deck, shuffle, draw, commitment.
- `src/Domain/PokerHandEvaluator.php` — complete five-card rank evaluation.
- `src/Domain/PokerScoreTable.php` — category-to-practice-score mapping.
- `src/Services/VideoPokerRoundService.php` — deal, hold, draw, settle, score.
- `src/Services/DeckVerifier.php` — commitment verification support.
- `src/Http/Controllers/` — thin authenticated controllers.
- `src/Http/Requests/` — strict validation.
- `resources/views/` — original responsive card table.
- `database/migrations/` — module-owned rounds/actions/events.
- `tests/Unit`, `tests/Feature`, browser tests.

The module must not depend on other game modules.

## 7. Persistence

Suggested tables:
- `video_poker_rounds`: UUID, player ID, state, initial cards, final cards, held positions, encrypted deck, deck commitment, draw index, hand category, score award, state version, timestamps.
- `video_poker_actions`: round ID, player ID, action, idempotency key, state version, timestamp.
- `video_poker_events`: round ID, event type, actor ID, safe metadata, timestamp.

Required constraints:
- Unique round UUID.
- Unique idempotency key per round/player.
- Foreign keys and indexes for player/state/created time.
- No payment, cash, wallet, deposit, or withdrawal columns.

## 8. Security and abuse controls

- Authenticate all player and history endpoints.
- Enforce round ownership on every read/write.
- Derive player identity from the authenticated principal; ignore client-supplied player IDs.
- Validate held positions as unique integers from 0–4.
- Never accept client-submitted cards, draw results, hand category, score, deck, or player ID.
- Lock the round during hold/draw; validate state version and idempotency key.
- Use database transactions and unique constraints to prevent duplicate draws.
- Never reveal undealt cards before settlement.
- Rate-limit round creation and hold submissions.
- Prevent IDOR, replay, mass assignment, race conditions, and privilege escalation.
- Disabled modules expose no routes or mutation paths.

## 9. User experience and accessibility

- Original premium video-poker table with five custom card faces and clear hold toggles.
- Each held card has an accessible label and pressed state.
- One clear Draw action; held cards remain in place and replacements animate into remaining positions.
- Show final hand category, score award, and deck commitment verification.
- Recent hand history and scoring reference.
- Keyboard-operable controls, visible focus, semantic labels, screen-reader announcements.
- Respect `prefers-reduced-motion`; sound is muted or user-controlled by default.
- Responsive desktop/tablet/mobile layouts and touch targets.

## 10. Test and acceptance plan

### Unit
- 52 unique cards and deterministic commitment.
- Correct ranking for all categories and tie-breaks.
- Royal flush, straight flush, four of a kind, full house, flush, straight, trips, two pair, Jacks or better, and losing pair/high card.
- Ace-low and Ace-high straights; invalid wraparound rejected.
- Score table mapping.

### Feature and integration
- Full create/deal/hold/draw/settle/history workflow.
- Player cannot read or mutate another player's round.
- Client-supplied cards, category, score, deck, and player ID are ignored.
- Held positions are validated and locked once.
- Duplicate idempotency key does not draw extra cards.
- Stale state version and concurrent draw are rejected safely.
- Deck hidden before settlement and revealed after.
- Commitment verification succeeds after settlement.
- Migration fresh install, upgrade, rollback, and repeatability.
- Disabled module routes are unavailable.
- Clean Laravel host installation without Gameply Core.

### Security regression
- IDOR across round UUIDs.
- Mass assignment of cards, category, score, and player ID.
- Replay, duplicate draw, and stale state version.
- Race condition during hold/draw.
- Rate-limit enforcement.
- Undealt-card disclosure before settlement.
- XSS and CSRF checks.

### Manual/browser QA
- Desktop, tablet, and mobile.
- Keyboard-only hold/draw flow.
- Screen-reader hold state and result announcements.
- Reduced-motion and sound mute.
- Refresh/reconnect after initial deal and after draw.
- Browser-side deck commitment verification.

## 11. Definition of done

Video Poker is not complete until production gameplay and custom UI, all unit/feature/MySQL/security/browser tests, ownership and anti-replay controls, module enable/disable, documentation, clean-host installation, migration rollback, and review are complete.

This document approves the requirements baseline only. It does not claim that the game has been implemented or tested.
