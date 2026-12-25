# Game 73: Restaurant Manager — Product and Engineering Specification

## Product intent
A restaurant operations simulation covering menu planning, staffing, kitchen flow and customer satisfaction.

## Simulation rules and state model
Define menu recipes, ingredient inventory, prep stations, staff roles/shifts, order queue, service timers, food quality, customer patience, revenue and operating costs. All prices are in-game simulation values only.

## Player experience
- Complete onboarding, tutorials, goals, simulation controls, pause/resume, reports and replay/new scenario.
- Original polished visual assets, responsive desktop/mobile interface, useful dashboards and clear feedback.
- Accessible navigation, readable status indicators, reduced-motion option and responsive tables/panels.
- No demo-only mechanics, fake financial results or placeholder screens.

## Proposed domain model
restaurant_scenarios, menu_items, recipes, ingredient_stock, staff_shifts, orders, simulation_ticks

## Standalone Laravel commercial add-on
- Independent Composer package with namespaced provider, routes, migrations, config, views/assets, translations, tests, README, changelog and license notices.
- Runs in clean supported Laravel host without Gameply Core; optional Gameply adapter remains isolated.
- Framework-independent simulation services; no external game API, Firebase or hosted runtime.
- Document compatibility, install/update/rollback/uninstall, scenario authoring, extension points and reproducible ZIP release.

## Security, consistency and reliability
Server owns stock and finances; transactional ingredient consumption/order settlement; prevent duplicate sales and negative stock; bounded tick processing.
- Server-side authorization, ownership, input validation, state/version checks and transactional mutations.
- Idempotent simulation ticks and ledger events; safe serialization, rate limits and audit history.
- All economy values are fictional, non-cash and non-transferable; no deposits, withdrawals, redemption, cash prizes or wagering.

## Acceptance tests
1. Domain tests for simulation rules, capacity constraints, scoring and edge cases.
2. Feature tests for routes, authentication, authorization, ownership and validation.
3. Database migration/rollback/reapply, constraints, transactions and tick idempotency.
4. Clean Laravel host install without Gameply Core.
5. Security tests for tampering, replay, duplicate events, cross-user access and economy exploits.
6. Deterministic simulation fixtures and regression tests.
7. Browser QA desktop/mobile, accessibility, save/resume, reports and complete scenario.
8. Composer archive, asset publishing and install/update/uninstall validation.

## Definition of done
No TODOs, stubs or placeholders; final-head CI green; independent security review resolved; manual QA evidence recorded; docs and release package complete; merge only after all gates pass.

## Scope note
Requirements/specification only. Implementation is separate and not claimed complete.
