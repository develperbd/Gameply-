# Game 10 — Lucky Wheel: Product & Technical Specification

**Module ID:** `gameply.lucky-wheel`  
**Catalog slot:** 10 — Spin and random-result games  
**Status:** Initial standalone implementation is in progress on the Game 10 feature branch; not yet accepted or production-ready.  
**Product mode:** Free entertainment and non-monetary reward practice only. No deposits, wagers, stakes, cash prizes, cash-out, transferable balances, or redeemable points.

## 1. Product objective

Build an original configurable prize-wheel experience with 8–24 visual segments. A player creates a spin, sees the wheel and a pre-spin cryptographic commitment, then presses Spin. The server selects one segment using secure weighted randomness, locks the result, and returns the reveal payload. The browser animates the wheel to the authoritative segment and verifies the commitment.

Segment labels and rewards are entertainment-only labels and fixed non-cash practice points. They cannot represent currency, goods, discounts, external prizes, or redeemable value.

## 2. V1 scope and exclusions

- Single-player spins; one immutable result per spin.
- Configurable 8–24 active segments.
- Each segment has stable key, label, positive integer weight, non-negative practice score, color, and sort order.
- Server selects the result with cryptographically secure weighted random selection.
- Commitment is created before the player presses Spin; result and nonce remain hidden until spin lock.
- Custom responsive wheel with readable segment labels, pointer, smooth animation, and clear winning segment.
- Admin segment configuration: create, edit, enable/disable, reorder, and validate segments.
- Fixed non-cash practice scores only.
- No multiplayer, cash, wallet, bet, stake, payout, external prize, or redeemable reward features.

## 3. Player workflow

1. Authenticated player opens Lucky Wheel and sees the current active segment configuration and a new spin action.
2. Server snapshots the active segment configuration in stable sort order, calculates a canonical configuration hash, selects the weighted result using secure randomness, creates a 32-byte nonce, and commits to the result.
3. API returns spin UUID, commitment, and public segment snapshot, but not the winning segment or nonce.
4. Player presses Spin. Server locks the spin exactly once and reveals the selected segment, nonce, and configuration hash.
5. Browser verifies the commitment and animates the wheel to the server-selected segment.
6. Server records the fixed practice score and spin history.
7. Same-key retries return the original result; changed or duplicate spin requests are rejected.

The result must never be chosen by browser JavaScript. Animation is a visual representation of the server's already-committed result.

## 4. Segment configuration

Each segment contains:
- `key`: stable unique slug, immutable after spins reference it.
- `label`: user-facing text, length-limited and sanitized.
- `weight`: positive integer from 1 to 100,000.
- `practice_score`: non-negative integer from 0 to 1,000.
- `color`: validated hex color.
- `sort_order`: integer controlling visual order.
- `is_active`: boolean.

Rules:
- Active segment count must be 8–24.
- Total active weight must not exceed 1,000,000.
- At least one active segment must have a positive weight; every active segment must have a positive weight.
- Segment keys must be unique and stable.
- A segment referenced by a historical spin cannot be hard-deleted; it can be disabled or archived.
- A configuration change affects only future spins. Existing spin snapshots are immutable.
- Labels must be plain text; HTML/JS is not permitted.

## 5. Weighted selection algorithm

1. Sort active segments by `sort_order`, then stable key.
2. Sum all active positive integer weights.
3. Generate `ticket = random_int(1, total_weight)`.
4. Iterate cumulative weights; the first segment where cumulative weight is greater than or equal to ticket wins.
5. Store the chosen segment key and immutable segment snapshot inside the spin record.
6. No client-supplied weight, ticket, index, winning segment, score, or result is accepted.

Use an injectable random-number interface so unit tests can supply deterministic values while production binds to PHP's cryptographically secure `random_int`.

## 6. Commitment and verification

- Generate a 32-byte nonce using `random_bytes`.
- Canonicalize active segment snapshot JSON with stable key order and stable segment order.
- `config_hash = SHA256(canonical_segment_snapshot_json)`.
- Canonical commitment payload: `gameply.lucky-wheel.v1|{spin_uuid}|{nonce_hex}|{config_hash}|{winning_segment_key}`.
- Commitment is lowercase hexadecimal SHA-256 of exact UTF-8 payload.
- Store winning segment snapshot and nonce encrypted at rest.
- Before spin lock, expose commitment and public segment snapshot only.
- After spin lock, reveal winner key, immutable snapshot, nonce, and config hash.
- Browser recomputes commitment and displays verified/mismatch state.
- Explain that commitment proves the revealed result matches the earlier commitment, not that a random number generator was independently audited.

## 7. Practice scoring (non-cash)

- Award the configured segment `practice_score` after the spin resolves.
- Score is an entertainment metric only.
- It is not money, a wallet balance, odds, a multiplier, or a payout.
- It cannot be purchased, transferred, gifted, withdrawn, exchanged, or redeemed.
- UI must label it `practice points`, never `cash`, `credit`, `balance`, or `winnings`.

## 8. State machine

- `spin_open`: immutable configuration snapshot and selected result are committed and encrypted; player may request the reveal/spin lock.
- `resolved`: result is immutable; winner, nonce, and verification payload are revealed; practice score is recorded.

Only legal transition: `spin_open → resolved`. Resolved spins are immutable.

## 9. Standalone package architecture

Package identity: `gameply/lucky-wheel`.

Suggested structure:
- `src/Domain/WheelSegment.php`: validated immutable segment value object.
- `src/Domain/WheelConfiguration.php`: active segment validation and canonical snapshot/hash.
- `src/Domain/WeightedSegmentPicker.php`: cumulative integer weighted selection.
- `src/Contracts/RandomIntegerGenerator.php`: injectable random source contract.
- `src/Services/SecureRandomIntegerGenerator.php`: production random_int implementation.
- `src/Services/LuckyWheelSpinService.php`: snapshot, commitment, lock/reveal, score, history.
- `src/Http/Controllers/`: player and manager controllers.
- `src/Http/Requests/`: strict segment and spin validation.
- `src/Http/Middleware/EnsureLuckyWheelEnabled.php`: independent enable/disable.
- `resources/views/`: original wheel and manager configuration UI.
- `database/migrations/`: segments, spins, actions, events, player locks.
- `tests/Unit`, `tests/Feature`: weighted selection, config validation, routes, authorization, commitment.

The package must not depend on Gameply Core or another game package. Optional platform integration must be a separate adapter.

## 10. Persistence

Suggested tables:
- `lucky_wheel_segments`: stable key, label, weight, practice score, color, sort order, active flag, timestamps.
- `lucky_wheel_spins`: UUID, player ID, status, encrypted segment snapshot, encrypted winning segment, encrypted nonce, config hash, commitment, score, state version, resolved timestamp.
- `lucky_wheel_actions`: spin ID, player ID, idempotency key, state version, timestamp.
- `lucky_wheel_events`: spin ID, event type, actor ID, safe metadata, timestamp.
- `lucky_wheel_player_locks`: one row per player to serialize spin creation.

Constraints:
- Unique segment key and spin UUID.
- Unique idempotency key per spin/player.
- Foreign keys and indexes for active/sort order/player/status/created time.
- No payment, wallet, cash, bet, stake, deposit, payout, or withdrawal columns.
- Spin snapshots must preserve historical segment labels, weights, colors, and scores even after manager edits.

## 11. Admin authorization and security

- Manager routes require Laravel Gate ability `lucky-wheel.manage`.
- Host applications must grant that ability only to authorized managers/admins.
- Player routes require authenticated Laravel session and CSRF protection.
- Player identity derived only from authenticated principal.
- Ownership enforced on every read/write; foreign spin IDs return 404.
- Strict validation for segment count, unique keys, labels, weights, scores, colors, and order.
- Never accept client-selected winner, random ticket, score, configuration hash, or nonce.
- Transactions, row locks, state versions, and unique idempotency constraints protect spin resolution.
- Per-player lock row serializes spin creation; separate rate limits for spin creation and resolution.
- Encrypt winning result and nonce at rest.
- Disabled module exposes no player UI, manager UI, or mutation route.
- Audit events must not contain nonce or hidden winning result before resolution.

## 12. User experience and accessibility

- Original premium wheel artwork and segment layout; do not copy existing casino brand assets.
- Responsive 8–24 segment wheel with readable labels, pointer, and clear segment colors.
- Spin button is disabled while the spin is being resolved/animated.
- Server result determines final pointer angle; browser animation must not change the result.
- Reduced-motion mode shows a brief non-animated result reveal.
- Commitment verification is visible after reveal.
- Manager UI previews wheel changes and validates before saving.
- Loading, empty, error, retry, disabled, and resolved states.
- Keyboard-operable manager/player controls, visible focus, semantic labels, screen-reader announcements, touch-friendly targets, responsive desktop/tablet/mobile layout.
- No chips, cash imagery, wallet balances, payout language, or redeemable prize descriptions.

## 13. Test and acceptance plan

### Unit tests
- Active segment count 8–24.
- Unique keys, valid labels, weight/score bounds, valid colors, and total weight limit.
- Canonical configuration hash stable regardless of input key order.
- Weighted picker handles first ticket, boundary tickets, and final ticket correctly.
- Every segment's weight interval maps to that segment; no gaps or overlap.
- Secure random source uses inclusive 1..total weight.
- Commitment determinism and mismatch detection.
- Score is copied from immutable segment snapshot.

### Feature and integration tests
- Manager can create/edit/disable/reorder segments only with `lucky-wheel.manage`.
- Ordinary player and guest cannot mutate configuration.
- Create → commitment → spin lock → reveal → history.
- Winner and nonce absent from pre-lock JSON.
- Immutable segment snapshot survives later manager edits.
- Forged winner/ticket/score/config/nonce ignored or rejected.
- Ownership, idempotent retry, stale state, concurrent spin creation, and rate limits.
- Disabled module, CSRF, audit safety, and HTML sanitization.
- Fresh install, rollback/reapply, and clean Laravel host install without Gameply Core.

### Security regression
- Admin authorization bypass and IDOR.
- Hidden winner/nonce leakage.
- Mass assignment of weights, result, score, and config hash.
- Replay, duplicate spin, and concurrent spin races.
- Weight overflow, zero/negative weights, excessive segment count, XSS labels, and invalid colors.
- Commitment mismatch, CSRF, rate-limit bypass, and information leakage.

### Manual/browser QA
- Desktop, tablet, and mobile wheel layout for 8 and 24 segments.
- Manager create/edit/disable/reorder and preview.
- Spin button, pointer alignment, result reveal, and history.
- Refresh/reconnect and duplicate click.
- Commitment verification and mismatch warning.
- Keyboard-only, screen-reader, and reduced-motion behavior.

## 14. Definition of done

Do not mark Lucky Wheel complete until standalone package, manager configuration UI, original wheel graphics/animation, server-authoritative weighted selection, commitment verification, security controls, unit/feature/MySQL tests, clean-host install/rollback, documentation, and review gates pass. Manual browser QA and independent security review remain production-release requirements.

This document is the requirements baseline only. It does not claim that the game has been implemented or tested.
