# Standalone Installation Guide

This guide installs the Tournament Management package into an existing Laravel 13 application. Gameply Core is not required.

## Requirements

- PHP 8.3 or later.
- Laravel 13.x.
- A supported relational database with transactions and foreign-key support.
- Composer 2.x.

## 1. Extract the package

Extract the release archive into:

```text
packages/gameply/tournament-management/
```

The folder must contain this package's `composer.json`, `src/`, `config/`, `routes/`, and `database/migrations/` directories.

## 2. Register the local Composer path

Merge the following repository entry into the host application's root `composer.json`:

```json
{
  "repositories": [
    {
      "type": "path",
      "url": "packages/gameply/tournament-management",
      "options": {
        "symlink": false
      }
    }
  ]
}
```

If the host application already has a `repositories` array, add this entry without replacing the existing repositories.

## 3. Install the package

Run:

```bash
composer require gameply/tournament-management:@dev
composer dump-autoload
php artisan package:discover
php artisan vendor:publish --tag=tournament-management-config
php artisan migrate
```

The `@dev` constraint is for installing an extracted, unreleased local package. A marketplace release must use its published semantic version and a matching version constraint.

## 4. Configure authorization

Keep the package routes behind authenticated web middleware. Define the host application's Laravel Gate abilities before enabling management:

- `manage-tournaments`
- `register-for-tournament`
- `record-tournament-results`

See the package README for the arguments passed to each ability. The package does not choose or override the host application's role system.

## 5. Verify installation

Run:

```bash
php artisan route:list --name=tournament-management
php artisan migrate:status
php artisan test
```

Confirm the package routes are protected, the `gameply_` tables exist, and your host authorization gates reject unauthorized requests.

## Data and uninstall policy

Disabling or removing the Composer package does not automatically delete tournament data. Back up the database before upgrades. Do not drop package tables unless the operator has explicitly approved permanent data deletion and retention obligations have been checked.
