# Commercial Add-on Product Catalog

Every entry below is a separate planned product, not a category bundle. Each must be installable in a supported clean Laravel application without Gameply Core. Gameply integration, when needed, is a separately tested optional adapter.

| # | Product | Product boundary |
|---:|---|---|
| 01 | Tournament Management | Tournament lifecycle, registration, capacity, brackets, rounds, matches |
| 02 | Leaderboard Pro | Ranking rules, snapshots, tie-breakers, public/private boards |
| 03 | Achievement & Badge | Achievement definitions, progress rules, award history |
| 04 | Daily Challenge | Scheduled challenges, attempts, validation, completion records |
| 05 | Reward Management | Non-cash reward definitions, eligibility, claims, audit trail |
| 06 | Game Analytics | Event aggregation, dashboards, retention and engagement metrics |
| 07 | Player Statistics | Player performance profiles and historical statistics |
| 08 | Anti-Cheat Monitor | Server-side integrity events, anomaly rules, review queue |
| 09 | Game Theme Builder | Theme tokens, layouts, asset mapping, preview and publish |
| 10 | Sound & Animation Manager | Audio/animation asset registry and per-event configuration |
| 11 | Game Module Manager | Trusted package discovery, compatibility checks, lifecycle UI |
| 12 | Game Update Manager | Signed release metadata, staged updates, rollback workflow |
| 13 | Multiplayer Engine | Rooms, authoritative sessions, reconnect and state synchronization |
| 14 | Matchmaking System | Queue policies, skill bands, timeout and fair pairing |
| 15 | Notification Center | Templates, preferences, delivery adapters and logs |
| 16 | Referral & Affiliate | Referral attribution, eligibility, fraud checks and reports |
| 17 | Subscription Manager | Plans, entitlements, renewals and provider-neutral billing hooks |
| 18 | Virtual Currency Wallet | Non-cash balances, immutable ledger and reconciliation |
| 19 | Audit & Activity Logger | Structured audit events, retention and export controls |
| 20 | API Access Manager | API credentials, scopes, rotation, throttling and usage logs |

## Release status

- **Tournament Management:** standalone package now includes tournament lifecycle, participant registration, single-elimination bracket generation, automatic byes, match scoring, result validation, winner advancement, secured HTTP endpoints, and host-defined Laravel Gate authorization. CI tests cover its core workflows; it is still not marketplace-ready.
- **All other products:** planned only; no implementation or release is implied.

## Product acceptance
Before an add-on can be labelled sellable, it must pass the standalone clean-host install test, migration/rollback test, authorization and ownership tests, security review, full automated test suite, documentation review, license/asset review, release ZIP inspection, and optional Gameply adapter tests. Marketplace acceptance is determined by the marketplace, not by this project.

## Shared product rules
- No dependency on Gameply Core in the standalone package.
- No hidden network calls, telemetry, or remote code execution.
- No execution of arbitrary uploaded PHP packages.
- No secrets or private keys in release archives.
- No cash wagering or cash-prize functionality in the initial platform.
