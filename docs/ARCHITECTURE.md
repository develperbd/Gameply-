# Gameply Architecture

## 1. Architectural model
Gameply uses four distinct layers:

1. **Core platform** — identity, permissions, settings, player accounts, audit, module registry, installation, and shared contracts.
2. **Categories** — database-backed classification and navigation only. A category is not a separately installable package.
3. **Game modules** — 100 independent game packages/modules, each with isolated gameplay rules, UI, services, and tests.
4. **Commercial add-ons** — independently sellable Laravel products with their own package identity and optional Gameply adapter.

## 2. Dependency direction
- Core exposes stable contracts and extension points.
- Game modules depend on Core contracts, not on other game modules.
- Add-ons must work without Gameply Core; a separate adapter may integrate with Gameply contracts.
- Core must not contain game-specific business logic.
- Shared libraries must be versioned and backward compatibility documented.
- Circular dependencies are prohibited.

## 3. Game module contract
Each game declares:
- Unique module ID and display name.
- Version and supported platform/API contract.
- Provider/boot registration.
- Routes and middleware requirements.
- Permissions and configuration schema.
- Migrations and data ownership.
- Frontend entry point and asset manifest.
- Test suite and health checks.
- Install, enable, disable, upgrade, and uninstall behavior.

A module must not execute arbitrary uploaded PHP code. Only trusted, reviewed packages installed by an authorized administrator may be registered.

## 4. Add-on product contract
A standalone add-on uses Laravel package conventions:
- Composer package with a unique vendor/package name.
- Service provider auto-discovery where appropriate.
- Config publishing, migrations, routes, views, translations, and assets.
- Contracts and events for integration.
- Optional Gameply adapter in a separate namespace/package.
- Semantic versioning and explicit compatibility constraints.
- Install/upgrade/uninstall commands with safe data handling.
- Independent tests in a clean Laravel host application.

## 5. Module lifecycle
States: discovered → validated → installed → enabled → disabled → upgrade-pending → removed.

- Registration stores declarative metadata only; it does not load or execute provider code.
- Validation checks the declared module API version, provider class-name syntax, permission identifiers, and installed dependencies.
- Validation produces a timestamped report and audit event before the install transition is allowed.
- The current registry does not download, unpack, or execute arbitrary packages. Package code must be installed through a trusted Composer/release process.
- Validate package metadata and compatibility before install.
- Run migrations transactionally where supported.
- Record module version and migration state.
- Disable routes/features without deleting user data.
- Require backup and explicit confirmation for destructive uninstall.
- Reject downgrade when schema/data compatibility is not guaranteed.
- Log lifecycle actions with actor, version, outcome, and correlation ID.

## 6. Data isolation
- Use explicit table prefixes or namespaced table names where appropriate.
- Every tenant/branch/player-owned query must enforce ownership and authorization at the server.
- Use foreign keys and indexes where supported.
- Do not trust client-provided player IDs, scores, reward amounts, or role names.
- Use transactions and idempotency keys for state-changing operations.

## 7. Security boundaries
- CSRF protection for browser sessions.
- Authentication and policy authorization for protected routes.
- Rate limiting on login, matchmaking, score submission, and public endpoints.
- Validate and normalize all input.
- Escape output and prevent unsafe HTML/JavaScript injection.
- Protect against mass assignment, IDOR, replay, race conditions, and privilege escalation.
- Keep secrets outside source control.
- Audit privileged configuration and financial-like virtual-point operations.

## 8. Deployment model
The application is designed for a supported Laravel/PHP/MySQL stack. cPanel compatibility must be verified against actual hosting capabilities. Queue workers may need a cron-compatible fallback. The public document root must point to Laravel's public directory; secrets and writable storage must not be web-accessible.

## 9. Architecture decision records
Any change to package contracts, module lifecycle, security boundary, data ownership, or supported framework versions must be documented with rationale, migration impact, compatibility impact, and rollback plan.
