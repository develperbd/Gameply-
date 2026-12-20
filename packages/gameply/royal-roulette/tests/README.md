# Royal Roulette test instructions

These tests are intended to run in the Gameply Laravel application's PHPUnit environment after Composer has installed the local package:

    php artisan test packages/gameply/royal-roulette/tests

The current suite covers the wheel domain only. Database, authorization, concurrency, idempotency, migration rollback, and HTTP workflow tests remain mandatory before release.
