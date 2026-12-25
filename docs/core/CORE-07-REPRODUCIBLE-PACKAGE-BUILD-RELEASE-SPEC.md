# Core Platform Feature 7: Reproducible Package Build & Release — Product and Engineering Specification

## Product intent
A deterministic build pipeline for standalone game/add-on ZIP releases and marketplace validation.

## Functional scope
Define Composer metadata validation, dependency lock policy, asset compilation, archive allowlist/denylist, version stamping, checksums, SBOM/license inventory, release notes and clean-host install verification. Build artifacts must be reproducible from a tagged commit.

## Proposed domain model
release_manifests, build_artifacts, artifact_checksums, sbom_records, release_channels

## Architecture and operations
- First-party Laravel capability with documented service boundaries, contracts and dependency injection.
- Must support clean installation and documented upgrade/rollback paths across declared PHP/Laravel/database versions.
- Include admin UI where needed, configuration, migrations, localization, tests, runbooks and changelog.
- Optional integrations must be replaceable; core behavior must not depend on a single vendor.

## Security and reliability
Prevent secret/dev-file leakage, verify checksums/signatures, pin build dependencies, scan archives and enforce license/asset provenance.
- Enforce authentication, authorization, ownership and branch/tenant isolation in web, API, queue, export and scheduler paths.
- Use transactions, idempotency, safe serialization, rate limits, structured errors and audit logging.

## Acceptance tests
1. Unit tests for rules, build metadata, compatibility and edge cases.
2. Feature tests for routes, middleware, roles and branch/tenant isolation.
3. Database migration/rollback/reapply, constraints and transaction tests.
4. Clean install, supported upgrade and rollback verification.
5. Security tests for privilege escalation, tampering, secret leakage and cross-tenant access.
6. Integration tests with core, installed packages and replaceable adapters.
7. UI/browser tests for relevant admin/developer workflows and accessibility.
8. Failure tests for timeout, partial failure, retry, rollback and recovery.
9. Reproducibility, artifact/manifest and operational smoke tests.

## Definition of done
No TODOs/stubs; final-head CI green; independent security review resolved; manual QA evidence recorded; documentation/runbooks complete; merge only after all gates pass.

## Scope note
Specification only; implementation is not claimed complete.
