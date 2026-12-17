# Standalone Commercial Add-on Standard

## 1. Product promise
Every Gameply add-on is designed as an independently sellable Laravel software product. A buyer must be able to install it in a supported clean Laravel application without installing Gameply Core. Gameply integration is optional and delivered through a separate adapter or isolated integration layer.

## 2. Required package contents
Each product must provide:
- Unique Composer vendor/package name and namespace.
- Semantic version and supported PHP/Laravel/database matrix.
- Service provider and package auto-discovery where appropriate.
- Config file and documented publish commands.
- Namespaced migrations, models, services, contracts, events, and policies.
- Routes, controllers, requests, resources, views, translations, and assets as needed.
- Install, upgrade, rollback, and safe uninstall instructions.
- Unit, feature, integration, security, and package-install tests.
- README, installation guide, configuration guide, API reference, troubleshooting, changelog, and license notices.
- Example configuration and a clean-host demonstration procedure.
- Release ZIP containing source and required documentation, excluding secrets and unnecessary development artifacts.

## 3. Dependency and integration rules
- Do not require Gameply classes in the standalone package.
- Keep Gameply-specific code in a separate adapter namespace/package.
- Depend on public Laravel APIs and explicitly declared Composer packages.
- Pin or constrain dependencies responsibly; do not bundle unlicensed third-party code.
- Avoid global helpers, global routes, generic table names, and invasive framework modifications.
- Publish stable contracts/events for optional integrations.
- Document extension points and breaking changes.

## 4. Lifecycle and data safety
- Installation must validate compatibility before changing schema.
- Migrations must be reversible where technically possible.
- Upgrades must preserve existing data and include backup guidance.
- Uninstall must clearly distinguish package removal from data deletion.
- Destructive data removal requires explicit operator action.
- Repeated install/update requests must be safe or rejected clearly.
- Failures must not leave partially enabled functionality.

## 5. Security requirements
- Policies/gates for every protected operation.
- Validation and output escaping.
- CSRF protection for browser actions.
- Rate limiting and abuse controls for public endpoints.
- No secrets embedded in package code.
- Safe file handling and strict upload validation if uploads exist.
- Audit logs for privileged changes.
- Tests for IDOR, privilege escalation, mass assignment, replay, and unsafe deserialization where relevant.

## 6. Commercial readiness
- Product-specific name, description, screenshots, and feature list.
- Installation and update instructions understandable without project-specific knowledge.
- Compatibility table and dependency disclosure.
- Changelog and support policy.
- Asset and code license inventory.
- Reproducible ZIP verification.
- No unsupported claims about marketplace approval or license enforcement.
- Marketplace-specific requirements must be rechecked at submission time.

## 7. Example package layout
```text
vendor-product/
├── composer.json
├── README.md
├── CHANGELOG.md
├── LICENSE
├── config/
├── database/migrations/
├── resources/views/
├── routes/
├── src/
│   ├── Contracts/
│   ├── Events/
│   ├── Http/
│   ├── Models/
│   ├── Policies/
│   ├── Providers/
│   └── Services/
├── tests/
├── docs/
└── examples/
```

The layout is adapted to each product; unnecessary directories should not be added merely to imitate a template.
