# Solitaire Classic — Release QA Evidence Checklist

This checklist is a release gate for PR #28. Mark an item complete only when the test is performed and evidence is recorded. Automated CI is not a substitute for manual browser or independent security review.

## Automated verification on the exact PR head
- [ ] PHP 8.3, 8.4 and 8.5 test matrix
- [ ] MySQL integration, migrations, rollback and re-apply
- [ ] Clean Laravel 13 host install without Gameply Core
- [ ] Composer dependency and package metadata validation
- [ ] Full unit, feature, authorization, idempotency and replay regression suites

## Manual browser verification
- [ ] Desktop: create Draw 1 and Draw 3 games; complete legal and invalid moves
- [ ] Tablet: stock draw, waste selection, tableau drag/tap, foundation moves
- [ ] Mobile: responsive layout, no horizontal overflow, touch targets and card selection
- [ ] Undo after draw, tableau move, foundation move and multiple consecutive undos
- [ ] Delayed duplicate request after later moves; UI must retain latest authoritative state
- [ ] Restart same deal, abandon, start new game and statistics update
- [ ] Elapsed timer stops immediately when a game is won or abandoned
- [ ] Completed-game replay and tampered replay rejection
- [ ] Keyboard-only operation: focus a face-up tableau card and activate with Enter/Space; then focus a destination pile and activate it
- [ ] Keyboard-only operation: focus a foundation card and activate it without the pile shortcut intercepting the button
- [ ] Visible focus for every action
- [ ] Screen-reader labels and selected-card/target announcements
- [ ] Reduced-motion and sound/mute behavior if exposed
- [ ] Disabled-module behavior and direct route access when disabled

## Independent security review
- [ ] IDOR and cross-user game access
- [ ] Hidden stock/deck/card identity leakage before game resolution
- [ ] Encryption at rest and APP_KEY failure behavior
- [ ] CSRF, authentication, authorization and rate limits
- [ ] Concurrent actions, row locking, state-version checks and idempotency
- [ ] Replay commitment, transition hashes and tampered history
- [ ] Input validation, serialization and error response leakage
- [ ] Migration rollback and uninstall data-retention behavior

## Evidence record
For each completed item, record tester, date, browser/device or test run URL, result, and defect/follow-up link. Do not mark this PR release-ready until all applicable checks have evidence and all findings are resolved.
