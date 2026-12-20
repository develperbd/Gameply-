# Game 01 — Royal Roulette: Product & Technical Specification

**Module ID:** `gameply.royal-roulette`  
**Catalog slot:** 01 — Casino-style classics  
**Status:** Specification baseline; implementation has not started.  
**Product mode:** Free entertainment / practice only. No deposits, wagering, cash-out, cash prizes, or monetary-value claims.

## 1. Product objective

Deliver an original, polished roulette-style wheel experience with a custom-rendered wheel, responsive controls, clear rules, accessible interaction, and a verifiable round history. The game is a skill-neutral entertainment simulator; points are cosmetic session scores only and cannot be purchased, transferred, redeemed, or represented as money.

## 2. Scope

### Included
- One European-style wheel model: numbers 0–36 with a fixed, documented wheel order.
- Single-zero layout and original visual design (not copied from a casino brand or copyrighted game skin).
- Practice selections: number, red/black, odd/even, low/high, dozens, and columns.
- One or more selections per round, with configurable maximum selection count.
- Animated wheel spin whose visual landing position matches the server-issued result.
- Round summary, result history, statistics, rules/help, and admin configuration.
- Optional local sound effects with mute control and reduced-motion support.
- Desktop, tablet, and mobile layouts.

### Explicitly excluded
- Real-money or virtual-currency wagering, deposits, withdrawals, cash prizes, cash-out, paid boosts, and transferable balances.
- External game APIs, Firebase, hosted game engines, or remote result providers.
- Client-side authority over random outcomes, result, score, or round state.
- Unlicensed third-party wheel artwork, sounds, fonts, or brand assets.

## 3. Rules and domain model

- Wheel values are integers 0 through 36.
- The wheel order is the canonical European single-zero sequence and is stored in a single domain constant used by both result presentation and wheel animation.
- Red/black, odd/even, low/high, dozens, and columns are derived from a server-owned immutable number metadata map. Zero is green and does not qualify for even-money, low/high, dozen, or column groups.
- A practice selection is a prediction only. It never deducts points or creates a financial stake.
- A round has exactly one server-generated result.
- A round transitions: `created → accepting_predictions → locked → resolved`. Expired or cancelled rounds use explicit terminal states and cannot be resolved twice.
- The result is generated only after the prediction window closes. A resolved round is immutable.
- The browser receives only the public result and a verification proof after resolution; it never receives the random seed or server secret before resolution.

## 4. User experience

1. Player opens Royal Roulette and sees the wheel, table, concise rules, and current round status.
2. Player selects one or more prediction types; selections are clearly highlighted and keyboard-operable.
3. UI displays a confirmation summary and a clear “Submit prediction” action.
4. Server validates round status, selection schema, count limits, player identity, rate limit, and idempotency key.
5. Once locked, the UI disables edits and shows a clear waiting state.
6. Server resolves the round once. The client animates to the exact returned wheel segment.
7. Result panel explains each prediction as correct/incorrect and shows a session-only score if enabled.
8. Player can inspect recent history and start the next available round.

Required states: loading, no active round, prediction open, submitted, locked, spinning, resolved, expired, validation error, network error, and maintenance/disabled module.

## 5. Server-side architecture

Suggested package/module structure:
- `src/Domain/RouletteWheel.php` — wheel order and number metadata.
- `src/Domain/Prediction.php` — validated prediction value objects.
- `src/Services/RoundService.php` — round lifecycle and transaction boundaries.
- `src/Services/ResultGenerator.php` — secure result generation.
- `src/Services/ResultVerifier.php` — proof verification and integrity checks.
- `src/Http/Controllers/` — thin authenticated HTTP controllers.
- `src/Http/Requests/` — strict request validation.
- `resources/js/` and `resources/css/` — custom wheel/table presentation.
- `database/migrations/` — only module-owned tables.
- `tests/Unit`, `tests/Feature`, and browser tests — domain and workflow coverage.

The module must use documented Gameply module contracts, not reach into unrelated game modules. All writes occur through domain services and database transactions.

## 6. Randomness and integrity

- Generate the winning integer on the server using PHP's cryptographically secure `random_int(0, 36)`.
- Do not use JavaScript `Math.random()` for authoritative outcomes.
- For public verifiability, use a commitment protocol: before the round opens, create a cryptographically random secret seed, publish its SHA-256 commitment, and keep the seed server-side. After resolution, reveal the seed and publish the round ID and result so the client can recompute and verify the commitment/proof.
- The protocol must specify an unambiguous canonical byte encoding and domain separation. The server must reject duplicate round resolution and never reuse a seed.
- A hash commitment is evidence against post-hoc result changes; it does not itself prove uniform randomness. Uniform result generation remains the responsibility of the server CSPRNG.
- Do not expose secrets in logs, API payloads, error messages, or pre-resolution responses.

## 7. Persistence

Use module-owned tables only if durable history is enabled:
- `royal_roulette_rounds`: UUID, status, commitment hash, encrypted/securely protected seed reference or seed storage, result, timestamps, version.
- `royal_roulette_predictions`: round ID, authenticated player ID, idempotency key, normalized selection JSON, outcome, timestamps.
- `royal_roulette_audit_events`: round ID, event type, actor/system marker, correlation ID, safe metadata, timestamp.

Required constraints and indexes:
- Unique round UUID.
- Unique (round_id, player_id) if one prediction per player per round is selected for v1.
- Unique idempotency key within the player/round scope.
- Foreign keys and indexes for round status/time and history queries.
- Never store payment, bank, card, or cash-value fields.

If the v1 product chooses anonymous practice mode, durable player-linked predictions are disabled and session data must not be treated as account history.

## 8. Security and abuse controls

- Authenticate all account-linked prediction and history endpoints.
- Apply policy/Gate checks for admin configuration and round operations.
- Derive player identity from the authenticated principal; ignore client-supplied player IDs.
- Validate all prediction values against an allow-listed schema.
- Enforce request size, selection count, per-user and per-IP rate limits.
- Use idempotency keys and database uniqueness to prevent duplicate submission.
- Lock the round row during resolution and use a transaction to prevent race conditions.
- Prevent IDOR on round and prediction resources.
- Escape all user-controlled text; avoid rendering arbitrary HTML.
- Disabled modules must not expose game routes or mutate game data.
- Audit privileged configuration changes and suspicious duplicate/replay attempts without logging secrets.

## 9. Admin configuration

Authorized administrators may configure:
- Enable/disable state.
- Prediction window duration and round schedule.
- Maximum selections per player.
- History retention period.
- Sound default and reduced-motion default.
- Whether account-linked history is enabled.

Changes must be validated, audited, and versioned. No setting may enable monetary wagering, cash prizes, payment collection, or redeemable points.

## 10. Accessibility and visual quality

- Original premium visual identity with custom wheel, crisp number table, restrained motion, and responsive layout.
- Keyboard support for all selection controls and submit action.
- Visible focus states, semantic labels, sufficient contrast, and screen-reader result announcements.
- Respect `prefers-reduced-motion`; provide a non-animated result transition.
- Sound is off or user-controlled by default.
- Touch targets and table controls must remain usable on narrow screens.

## 11. Test and acceptance plan

### Unit
- Wheel contains each integer 0–36 exactly once.
- Number metadata is correct for every slot.
- Zero classification is correct.
- Every prediction type accepts valid values and rejects invalid values.
- Result proof/commitment canonicalization is deterministic.
- CSPRNG wrapper returns only the allowed domain.

### Feature and integration
- Full create/open/submit/lock/resolve/history workflow.
- Unauthorized player and admin requests rejected.
- Client-supplied player ID ignored.
- Duplicate idempotency key cannot create a second prediction.
- Concurrent resolve requests create exactly one result.
- Expired/locked/resolved rounds reject new predictions.
- Disabled module routes are unavailable.
- Migration fresh install, rollback, and repeatability.
- Package/module registration and permission integration.

### Security regression
- IDOR across players and rounds.
- Mass assignment of result/status/player ID.
- Replay and duplicate submission.
- Race condition during lock/resolve.
- Rate-limit enforcement.
- Secret/seed disclosure before resolution.
- XSS in any displayed labels or admin text.
- CSRF on browser state-changing endpoints.

### Manual/browser QA
- Desktop, tablet, and mobile.
- Keyboard-only flow.
- Reduced-motion mode.
- Sound mute and browser audio restrictions.
- Network interruption and retry.
- Wheel animation lands on the server-returned segment.
- Result history and verification UI are understandable.

## 12. Definition of done

Royal Roulette is not complete until:
1. Production gameplay and custom UI are implemented (not a demo or placeholder).
2. All applicable tests above pass on the supported database.
3. Security findings are fixed and regression-tested.
4. Module enable/disable and permissions work.
5. Documentation and admin/player help are complete.
6. Exact commit and test evidence are recorded.
7. Review is complete and the PR is mergeable with required checks green.
8. A clean install and release-package smoke test pass.

This document approves the requirements baseline only. It does not claim that the game has been implemented or tested.
