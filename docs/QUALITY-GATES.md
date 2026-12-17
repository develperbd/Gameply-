# Gameply Quality, Security & Acceptance Gates

A release is accepted only when every applicable gate below passes.

## 1. Source quality
- No TODO/FIXME placeholders in production paths.
- No empty methods, fake success responses, stub gameplay, or hard-coded demo outcomes.
- Consistent namespaces, dependency injection, validation, and error handling.
- Static analysis and formatting checks pass.
- No committed secrets or unnecessary generated files.

## 2. Routes and module lifecycle
- Web/API routes use correct middleware and policies.
- Disabled modules expose no protected functionality.
- Install/enable/disable/update/uninstall transitions are validated.
- Route names and bindings do not collide with other modules.
- Failed installation or migration leaves a recoverable state.

## 3. Permissions and ownership
- Authentication and role checks are server-side.
- Every object access enforces ownership/tenant scope.
- Test horizontal and vertical privilege escalation.
- Admin-only actions require explicit authorization.
- Never trust client-supplied user, player, score, reward, or role identifiers.

## 4. Database integrity
- Fresh migration, upgrade migration, rollback, and repeat execution tested.
- Foreign keys, unique constraints, indexes, and transactions verified.
- Concurrent updates and race conditions tested.
- No cross-module data corruption.
- Backups and restore procedure documented.

## 5. UI and accessibility
- Desktop, tablet, and mobile layouts tested.
- Loading, empty, validation, success, and error states implemented.
- Keyboard navigation and visible focus tested.
- Controls have accessible labels and sensible touch targets.
- No misleading reward, odds, or cash-value claims.

## 6. Automated tests
- Unit tests for domain rules and calculations.
- Feature tests for all primary user/admin workflows.
- Integration tests for module contracts and optional adapters.
- Security regression tests for relevant threats.
- Browser/manual test evidence for critical gameplay flows.
- Tests run against supported database configuration(s).

## 7. Game integrity and anti-cheat
- Server is authoritative for turns, scores, match completion, and rewards.
- Validate legal state transitions.
- Protect against replay and duplicate submissions with idempotency.
- Rate-limit sensitive endpoints.
- Use cryptographically secure randomness when unpredictability is required.
- Do not reveal secret seeds or server-only state to clients.
- Log suspicious activity without collecting unnecessary personal data.

## 8. Commercial package acceptance
- Install in clean supported Laravel application without Gameply.
- Verify Composer install and documented manual ZIP install.
- Test config publishing, migrations, routes, views, and assets.
- Test upgrade, rollback, and uninstall/data-retention behavior.
- Verify optional Gameply adapter independently.
- Inspect final ZIP for secrets, missing docs, and unwanted development artifacts.

## 9. Failure handling
- Test database failure, timeout, malformed input, unauthorized access, duplicate request, and interrupted upgrade.
- Provide safe error messages without leaking secrets or stack traces.
- Ensure rollback/compensation where a multi-step operation partially fails.
- Preserve audit evidence for privileged changes.

## 10. Release gate
- No open critical/high security issue.
- Required CI checks green.
- Review feedback resolved.
- Migration and rollback plan approved.
- Documentation and changelog complete.
- Package/release archive smoke-tested.
- Merge and release status verified.

A green CI run alone is not proof of completion. Acceptance evidence must identify the exact commit, test commands, results, and any known limitations.
