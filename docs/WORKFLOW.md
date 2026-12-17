# Gameply Development Workflow

## 1. Delivery sequence
1. Requirements and architecture baseline.
2. Core contracts, identity, permissions, audit, and module registry.
3. Add-on SDK and standalone package standards.
4. Module installer/lifecycle manager.
5. First commercial add-on and clean-host compatibility proof.
6. First game specification, implementation, and acceptance.
7. Repeat game-by-game in approved catalog order.
8. Integration, performance, security, documentation, and deployment hardening.
9. Final cPanel compatibility verification and release package.

## 2. Work item lifecycle
Backlog → Spec Ready → In Development → Code Review → Automated Tests → Security Review → Integration QA → Accepted → Merged → Released.

No work is considered complete merely because a branch or PR exists. Do not leave known blocking issues unresolved or mark incomplete work as accepted.

## 3. Game-by-game workflow
For each game:
- Approve a written game specification and unique module ID.
- Define complete rules, edge cases, and state transitions.
- Design original visual direction, responsive layouts, and assets.
- Implement gameplay services and frontend controls.
- Implement persistence and migrations only where required.
- Add server-side validation, rate limits, idempotency, and anti-cheat checks.
- Add admin settings, player help, and operational logs.
- Test unit, feature, integration, security, responsive, and manual gameplay paths.
- Fix findings and rerun the full affected test suite.
- Merge only after all acceptance gates pass.
- Record release version and changelog.

## 4. Commercial add-on workflow
- Define a standalone customer problem and product boundary.
- Create package skeleton and Composer identity.
- Build against documented Laravel contracts, not Gameply internals.
- Test installation in a clean Laravel host without Gameply.
- Test optional Gameply adapter separately.
- Test install, update, rollback, uninstall, permissions, and failure recovery.
- Prepare docs, screenshots/demo data, changelog, license notices, and ZIP.
- Verify third-party asset and dependency redistribution rights.
- Run packaging smoke test on the exact release archive.

## 5. Pull request policy
- Small, reviewable PRs are acceptable, but each milestone must be functionally complete.
- PR must state scope, design decisions, migration impact, tests run, security considerations, and rollback plan.
- No secrets, generated vendor directories, user data, or unrelated files.
- No merge with unresolved conflicts, failing required checks, or unaddressed critical/high security findings.
- Preserve branch protections and required reviews; do not bypass repository safeguards.

## 6. Change control
Any change to the 100-game scope, package API, supported framework versions, data model, security model, or deployment requirements requires a documented decision and impact analysis.

## 7. Release and deployment
- Tag semantic versions.
- Build reproducible source ZIPs.
- Verify dependencies and production environment.
- Run migrations and smoke tests on staging first.
- Back up before production upgrade.
- Provide rollback instructions.
- Do not deploy to cPanel until all planned product scope and final release gates are accepted, as requested.
