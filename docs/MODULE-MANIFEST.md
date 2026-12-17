# Gameply Module Manifest & Validation

## Manifest example

A module is first registered as declarative metadata. Its provider is recorded as a class-name string only; registration and validation do not autoload or execute it.

```json
{
  "id": "vendor.word-puzzle",
  "name": "Word Puzzle",
  "version": "1.0.0",
  "type": "game",
  "provider": "Vendor\\WordPuzzle\\WordPuzzleServiceProvider",
  "manifest": {
    "api_version": "1.0",
    "permissions": [
      "word-puzzle.play",
      "word-puzzle.manage"
    ],
    "dependencies": []
  }
}
```

## Validation checks

The current manifest validator checks:

- The declared module API version matches `GAMEPLY_MODULE_API_VERSION` (default `1.0`).
- The provider class-name string follows PHP namespace syntax; it is not loaded or executed.
- Permission identifiers use the platform's lowercase slug format.
- Dependencies use valid module IDs and are already installed, enabled, or disabled in the registry.

Successful validation stores a timestamp and a validation report, then records an audit event.

## Lifecycle

1. `discovered` — metadata registered.
2. `validated` — manifest checks passed.
3. `installed` — an authorized operator advances the module through the registry after trusted package code has been installed separately.
4. `enabled` — module functionality may be exposed by the trusted runtime integration.
5. `disabled` — functionality is turned off without deleting module data.

A module cannot be installed before validation. Metadata changes to an installed or enabled module are rejected. A disabled module whose metadata changes returns to `discovered` and must be validated and installed again.

## Admin API

The platform exposes authenticated module management endpoints under `/admin/modules`:

- `GET /admin/modules` — list registered modules.
- `POST /admin/modules` — register declarative metadata.
- `POST /admin/modules/{moduleId}/validate` — validate the manifest.
- `POST /admin/modules/{moduleId}/install` — advance validated metadata to installed.
- `POST /admin/modules/{moduleId}/enable` and `disable` — control the registry state.

Every endpoint requires the host user's `modules.manage` Gate ability. The permission seeder includes `modules.manage` for assignment to the Super Administrator role. The install endpoint advances registry state only; it does not install Composer code or execute providers.

## Current security boundary

The registry does not download archives, extract uploaded PHP, run Composer on user-supplied packages, or execute provider code. Package acquisition and code installation must use a trusted, reviewed release process. Runtime provider bootstrapping, signed release verification, upgrade orchestration, rollback, and uninstall are separate future implementation work; the current validation report must not be treated as proof of code integrity.
