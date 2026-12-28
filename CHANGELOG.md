# Changelog

All notable changes to Laravel Fun Lab will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Changed

- Tests: the fancy-conformance pin moved from 0.71.0 to 0.72.0 (dev-only). No runtime change; nothing to do.
- Tests: the fancy-conformance pin moved from 0.70.0 to 0.71.0 (dev-only). No runtime change; nothing to do.
- Tests: the fancy-conformance pin moved from 0.64.0 to 0.70.0 (dev-only). No runtime change; nothing to do.
- fancy-conformance range moved to ^0.64.0 (dev-only; was 0.62.0). Test-only; no runtime change, nothing to do.
- Conformance fixtures 0.62.0: the `fun-lab/*` rows are now pinned at fancy-conformance 0.62.0 (was 0.50.0). Test-only; no runtime change, nothing to do.

## [0.9.0] - 2026-11-19

### Changed

- **BREAKING:** Laravel 13 is the minimum; an app on Laravel 12 or older can no longer install this; upgrade Laravel. On Laravel 13, do nothing.
- Requires `laravel/framework` `^13.0`, because `src/` uses `Illuminate\Foundation`, which ships only in the framework. It moved from `require-dev` to `require`.
- **Docs:** `docs/installation.md` listed PHP 8.2 and Laravel 11.x or 12.x as requirements; it now says PHP 8.4 and Laravel 13.x, which is what `composer.json` already required.

## [0.8.1] - 2026-11-19

### Added

- **The broadcast payloads are pinned too.** `tests/Feature/FunLabConformanceTest.php` runs the new `fun-lab/events` table (fancy-conformance 0.50.0, 9 rows): the exact `broadcastWith()` output of `XpAwarded`, `MetricLevelReached`, `AchievementUnlocked` and `PrizeAwarded`, which the Node and Python twins now match. The goldens were exported from this package's event classes by `tests/Conformance/ExportFixturesTest.php`, whose `ScenarioRunner` gained a `broadcasts` mode. Test-only; no event changed. **Consumer action:** none.

### Changed

- CI: re-pin org third-party allowlist to 2614224
- Tests moved to Pest 5; `orchestra/testbench` removed from require-dev. The suite boots a small first-party harness on `laravel/framework`, now a require-dev of its own: the framework this package integrates with, as a test dependency (the integration-framework carve-out). `InstallCommandTest` reads console output through `Artisan::output()` instead of Mockery-backed `expectsOutputToContain()`, so the suite needs no mocking library. No runtime change. **Consumer action:** none.

### Security

- symfony/yaml floor raised to `^6.4.50|^7.4.23|^8.1.11` (was `^6.0|^7.0|^8.0`) to exclude CVE-2026-123792 (exponential and quadratic parse times, fixed in 6.4.50 / 7.4.23 / 8.1.11) and CVE-2026-109413 (high: unbounded recursion in the inline lexer, fixed in 6.4.45 / 7.4.18 / 8.1.6). Lines 6.0-6.3 and 7.0-7.3 have no fixed release and are dropped. Consumers on a vulnerable version get the fix by updating (`composer update symfony/yaml`); no API change.

## [0.8.0] - 2026-11-17

Pre-1.0: breaking changes land in MINOR releases, so read the BREAKING lines before upgrading across one. **Upgrading from 0.7:** if you never call `period()` on a leaderboard with the event log turned off and never construct `AwardBuilder` yourself, there is nothing to do; your weekly boards simply start ranking on the XP earned that week.

### Added

- **The engine is held to the shared `fun-lab/*` conformance tables** (fancy-conformance 0.49.0, 67 rows), the same ones the Node and Python twins (`@particle-academy/fancy-fun-lab`, `fancy-fun-lab`) run. The goldens were exported from this engine by `tests/Conformance/ExportFixturesTest.php`, and `tests/Feature/FunLabConformanceTest.php` runs them on every push. Test-only: `particle-academy/fancy-conformance` is a dev dependency. **Consumer action:** none.

### Changed

- **BREAKING (behaviour) — a daily, weekly or monthly leaderboard ranks on the XP EARNED in the period.** It used to sum the *lifetime* `total_xp` of every metric touched in the period, so a profile with 10,000 old XP that earned 1 XP on Monday scored 10,000 on the weekly board and outranked someone who earned 500 that week. The score is now the sum of the `xp_awarded` amounts in the event log since the period started (weeks start on Monday), and the board lists only profiles that earned XP in the period. A per-metric period board (`->metric('combat-xp')->period('weekly')`) ranks on that metric's XP earned in the period; `metric_xp` still carries the metric's lifetime total. `period_xp` is the new score, over PHP and REST. **Consumer action:** none for all-time boards. A period board now needs the event log, which is on by default (`lfl.events.log_to_database` and `lfl.events.dispatch`); with it off, `period()` throws `PeriodLeaderboardUnavailableException` (an `InvalidArgumentException`) and REST answers `422` on `period`, rather than returning an empty board that reads like a quiet week. XP awarded before you upgrade is in the log already, so boards are correct from the first request.
- **A group level is claimed exactly once.** `MetricLevelGroupService::checkProgression()` now moves `current_level` with a compare-and-set, as metric levels have since 0.7.0, so two requests crossing the same group threshold grant its achievements once between them, and a stale `ProfileMetricGroup` never re-claims a level already recorded. The return value is unchanged. **Consumer action:** none.
- Rebranded the display name to Fancy Dev Kit (README and package description). Package names, the npm scope, URLs and the `fancy-ui` MCP id are unchanged.
- **Docs:** `AGENTS.md` added: the guide to using this package (install, its entries on the Fancy MCP catalog server, API essentials, traps). `CONTRIBUTING.md` added for the contributor notes, with `CLAUDE.md` as a symlink to it. The README points to the MCP server and to `AGENTS.md`. No code changed; nothing to do.

### Removed

- **BREAKING — `LaravelFunLab\Builders\AwardBuilder`.** Nothing in the package constructed it: `LFL::award()` has returned `AwardXpBuilder` (XP to a gamed metric) and `LFL::grant()` a `GrantBuilder`, while the docs went on describing `AwardBuilder`'s `points` / `badge` / custom-type API. **Consumer action:** if you wrote `new AwardBuilder(...)` yourself, use `LFL::award($metricSlug)` for XP (create a gamed metric for each currency) and `LFL::grant($slug)` for achievements and prizes. If you only used the facade, do nothing.

### Fixed

- **Level progress never goes below 0%.** A profile is level 1 from its first award even when level 1's own threshold is above its XP, so progress from that floor was negative: 10 XP against levels at 50 and 80 reported -133.33%. `getProgressPercentage()` (metric and group) and `progress_percentage` everywhere it appears are now clamped to 0-100. **Consumer action:** none.
- **`LFL::analytics()->forAwardable($user)` answers for that awardable.** It filtered by the awardable's TYPE only, so every count, total and series covered every user. **Consumer action:** none, unless you relied on the old answer, which was wrong.
- **`export()` orders rows logged in the same instant by id, newest first.** Ties were in whatever order the database returned them.
- **`bySource()` writes its `unknown` fallback as a string literal.** It was double-quoted, which SQLite and MySQL read as a string and Postgres reads as a column name, so on Postgres the query failed.
- **The API reference and extension guide describe the API that exists.** `docs/api.md` documented `award(): AwardBuilder`, `awardGamedMetric()`, `grantAchievement()`, `awardPrize()`, `awardBadge()`, `setup(an: ...)`, leaderboard `limit()` / `includeOptedOut()` and Awardable `getTotalPoints()` / `awards()`, none of which exist, and an `Award` model that does not either. It now documents `setup()`, `award()` with `AwardXpBuilder`, `grant()` with `GrantBuilder`, `hasLevel()`, the real leaderboard and Awardable methods. `docs/extending.md` no longer says a registered award type can be passed to `award()`; it shows a gamed metric as the way to add a currency.

## [0.7.0] - 2026-11-04

### Added

- **A leaderboard per gamed metric.** `LFL::leaderboard()->metric('combat-xp')` ranks on that one metric's XP instead of the profile-wide total, and lists only profiles with a record for it. It takes a slug or a `GamedMetric`, combines with `period()` (the period score is that metric's XP alone, where before a period board always summed every metric) and with `by('achievements')` / `by('prizes')` (that metric's participants, sorted on their profile-wide counts). Each result carries `metric_xp` and `metric_level`. Over REST, `GET /api/lfl/leaderboards/{type}?metric=combat-xp`; each entry then carries `metric: { slug, total_xp, current_level }`, and an unknown slug is a `422`. In the OpenAPI spec. Opted-out profiles are excluded as on every board. **Consumer action:** none to keep what you have. To use it, run `php artisan migrate`; if you published the migrations, publish again (`--tag=lfl-migrations`) to pick up the new one.
- **Two indexes on `profile_metrics`**, `(gamed_metric_id, total_xp)` and `(gamed_metric_id, updated_at)`, so ranking one metric reads that metric's rows in order instead of sorting every metric's. A new migration; existing tables are altered, not rebuilt.
- **A level-up event, `MetricLevelReached`.** Dispatched once for every level of a gamed metric a profile crosses, in ascending order, so one award that crosses three levels sends three. It carries the `profile`, `profileMetric`, `gamedMetric`, `level` (the `MetricLevel`), `recipient`, the `achievements` that level granted on this crossing (not ones already held) and `totalXp`. Broadcasts as `metric.level-reached` on the same private channel as `xp.awarded`, under the same `lfl.events.broadcast` flag; honours `lfl.events.dispatch`. Not written to the event log, because it is not an award; the achievements it granted are. **Consumer action:** none.
- **`period_xp` on leaderboard entries over REST** for a `daily`, `weekly` or `monthly` board: the score the entry is ranked on. It was computed and never returned.

### Changed

- **Leaderboard ties break on profile id.** Ties were in whatever order the database returned them, which could differ from page to page, so a profile could appear on two pages or none. **Consumer action:** none, unless you relied on the old unspecified order.
- **A level is claimed exactly once.** `MetricLevelService::checkProgression()` now moves `current_level` with a compare-and-set, so two requests crossing the same threshold together grant its achievements and announce it once between them, and a stale `ProfileMetric` passed in never re-announces a level already recorded. Before, both requests granted and both moved the level. The return value is unchanged. **Consumer action:** none.
- `metric()` is on `LeaderboardBuilder`, not on `LeaderboardServiceContract`, so a custom leaderboard class keeps compiling. If you swapped one in via `lfl.services.leaderboard` and it has no `metric()`, `?metric=` returns a `422` saying so rather than ignoring the filter.

## 0.6.0 — 2026-08-07

### Changed

- **BREAKING — PHP 8.2 is no longer supported.** `require.php` moves from `^8.2` to `^8.4`.

  **What you must do:** on PHP 8.4 or newer, nothing. On 8.2, either upgrade PHP first or stay on the previous release — it keeps working and is unaffected by this.

- **BREAKING — Laravel 11 and 12 are no longer supported.** The framework requirement narrows from `^11.0|^12.0|^13.0` to `^13.0`.

  **What you must do:** on Laravel 13, nothing. On 11 or 12, stay on the previous release until you upgrade the framework.

- CI now tests PHP 8.4 with Laravel 13 only, instead of a matrix spanning versions this package no longer claims to support. A matrix that tests what the manifest forbids is worse than none — it reports green for a combination nobody can install.

### Why

These are the kit 0.5 platform floors. The suite was split across PHP 8.2 and 8.3 with the framework spanning 11–13, so no package could rely on anything newer than its weakest sibling. Every PHP package in the kit takes the same floors at once, so a consumer never has to resolve a mix.

Pre-1.0, so this lands in a MINOR. **No API changed, nothing was removed, nothing was renamed** — only what the package requires.


## 0.5.0 — 2026-06-05

### Added

- hidden ("secret") achievements

## 0.4.2 — 2026-05-27

- Maintenance only (1 internal commit).

## 0.4.1 — 2026-05-27

### Changed

- Rename package: particleacademy/laravel-fun-lab -> particle-academy/laravel-fun-lab

### Changed

- Package renamed on Packagist from `particleacademy/laravel-fun-lab` to `particle-academy/laravel-fun-lab` to match the `particle-academy/*` namespace convention.
- `composer.json` declares `replace: { "particleacademy/laravel-fun-lab": "self.version" }`, so existing consumers continue to install without changing their `require` line. The old Packagist entry will be marked abandoned with the new name as its replacement.
- **Migration**: update your `composer.json` from `particleacademy/laravel-fun-lab` to `particle-academy/laravel-fun-lab` at your next convenience. No code changes required — namespaces (`LaravelFunLab\\`), service provider, and facade are unchanged.

## [0.4.0] - 2026-04-21

> ⚠️  **Breaking changes — read the migration notes below before upgrading.**

### Breaking

- `config('lfl.api.writes')` default flipped from `true` to `false`. Consumers relying on write endpoints must explicitly set `LFL_API_WRITES=true` (or override the config).
- Catalog-setup POSTs (`/gamed-metrics`, `/metric-levels`, `/achievements`, `/prizes`) are now gated by a second flag, `config('lfl.api.allow_setup_over_http')`, defaulting to `false`.
- Write endpoints now require an authorization callable via `LaravelFunLab\Http\AuthorizerRegistry` (or a FQCN in `config('lfl.authorize.*')`). No callable + `allow_missing=false` → 403. Wire your policy in a service provider's `boot()`.
- `config('lfl.awardables')` must explicitly list every model class LFL is permitted to treat as an awardable over HTTP. Empty allowlist → all HTTP writes return 422.
- `LFLServiceProvider::boot()` throws `RuntimeException` when `api.writes=true` AND `api.auth.middleware=null` (previously a silent footgun). Set `LFL_API_AUTH_MIDDLEWARE=auth:sanctum` or similar.
- `Profile::$fillable` no longer includes `total_xp`, `achievement_count`, `prize_count`, `last_activity_at`. Code that does `$profile->update(['total_xp' => X])` now silently drops those fields. Use the new `Profile::setAggregates([...])` helper for internal/test/migration call-sites.
- `AwardXpBuilder::save()` now throws `LaravelFunLab\Exceptions\AwardRejectedException` (subclass of `InvalidArgumentException`) for:
  - amounts above `config('lfl.defaults.max_points_per_action')` (new default: 10000),
  - awards rejected by any registered `AwardValidationPipeline` step (XP path was bypassing the pipeline before),
  - opted-out recipients (matching existing Grant behavior).
- `AwardXpRequest` validation adds a `max` rule derived from the same cap; oversized amounts return 422 before reaching the service layer.

### Security

- **Secure-by-default writes** (C1). See Breaking section above. `LFLServiceProvider::boot()` throws when writes are enabled without auth middleware — preventing the "enabled writes but no auth" footgun.

- **Secure-by-default writes** (C1). `config('lfl.api.writes')` now defaults to `false`. `LFLServiceProvider::boot()` throws `RuntimeException` when `writes=true` and `config('lfl.api.auth.middleware')` is `null` — preventing the "enabled writes but no auth" footgun.
- **Awardable allowlist** (C3). `config('lfl.awardables')` must explicitly list the model classes LFL is permitted to treat as awardables over HTTP. All write controllers + the broadcast channel authorization reject unlisted types BEFORE `class_exists()` triggers the autoloader, closing the attacker-controlled class-name reconnaissance vector.
- **Authorization hook with deny-by-default** (C2). New `config('lfl.authorize.{award,grant,opt,setup}')` callables run before every write. When `null`, writes return 403 (override with `allow_missing=true` for dev). Each callable receives `(?Model $user, array $context)`.
- **XP cap + validation pipeline + opt-out** (H1/H2). `AwardXpBuilder::save()` now invokes `AwardValidationPipeline::validate()` (matching `GrantBuilder`) and rejects amounts above `config('lfl.defaults.max_points_per_action')` (new default: 10000). `GamedMetricService::awardXp()` gates on `Profile::isOptedOut()` to match grant behavior. Rejection surfaces as `AwardRejectedException` with a `kind` discriminator.
- **Catalog audit trail** (H3). New `CatalogMutated` event dispatched by `AwardEngine::setup()`. Logged by `EventLogSubscriber` so every upsert-by-slug has a trace (actor, entity type, was_created, timestamp).
- **Setup-over-HTTP is opt-in** (H3). `POST /gamed-metrics`, `/achievements`, `/prizes`, `/metric-levels` are now gated by `config('lfl.api.allow_setup_over_http')` (default `false`) in addition to the general `api.writes` flag.
- **Visibility settings enforced** (H4). `ProfileController::show` denies anonymous reads with 403 when `Profile::visibility_settings.public === false`. Owner can still read their own profile.
- **Mass-assignment hardening** (M1). `Profile::$fillable` no longer includes `total_xp`, `achievement_count`, `prize_count`, `last_activity_at`. Internal helpers (`incrementXp`, `touchActivity`, `recalculateAggregations`) use `forceFill` or `increment` to bypass — consumer code cannot forge XP via `Profile::update($request->all())`.
- **Rate limit on writes** (M2). New `throttle:lfl-writes` named limiter (60/min per user or IP, configurable via `LFL_API_WRITES_PER_MINUTE`) applied to every POST endpoint.
- **Broadcasting docs: payload trust model** (M3). `docs/broadcasting.md` now explains that `reason`/`source`/`meta` fields in WebSocket payloads are user-supplied and must be sanitized by consumers before rendering.

### Added

- **REST API expansion for SPA consumers**
  - Write endpoints: `POST /awards`, `POST /grants`, `POST /profiles/{type}/{id}/opt-in`, `POST /profiles/{type}/{id}/opt-out`, gated by the new `config('lfl.api.writes')` flag
  - Current-user convenience endpoints: `GET /me/profile`, `GET /me/achievements`, `GET /me/awards` (require consumer-configured auth middleware)
  - Catalog endpoints: `GET /gamed-metrics`, `GET /metric-levels/{metric}`, `GET /prizes`
  - Setup-over-HTTP endpoints for admin flows: `POST /gamed-metrics`, `POST /metric-levels`, `POST /achievements`, `POST /prizes`
  - Hand-rolled OpenAPI 3.0 spec at `resources/openapi.yaml`, served as JSON at `GET /openapi.json`, publishable via `vendor:publish --tag=lfl-openapi`
- **Opt-in broadcasting**
  - `XpAwarded`, `AchievementUnlocked`, `PrizeAwarded` now implement `ShouldBroadcast`, gated by the new `config('lfl.events.broadcast')` flag (default `false`)
  - Private channel naming: `private-lfl.profile.{AwardableType}.{id}` (backslashes in type replaced with dots)
  - Channel authorization registered automatically when broadcasting is enabled
  - `broadcastAs` event names: `xp.awarded`, `achievement.unlocked`, `prize.awarded`
  - `broadcastWith` payloads match the corresponding REST Resource shape so clients see one schema across REST and WebSockets
- **New docs**: `docs/react.md` (SPA integration), `docs/broadcasting.md` (real-time events)

### Changed

- **Eloquent API Resources refactor**
  - All API controllers now return Eloquent API Resources (`ProfileResource`, `LeaderboardEntryResource`, `AchievementResource`, `AwardResource`, `AwardGrantResource`, `GamedMetricResource`, `MetricLevelResource`, `PrizeResource`)
  - Unified `{ data, meta?, links?, profile? }` envelope across all endpoints
- **Config**
  - `config('lfl.api.writes')` added (default: `true`)
  - `config('lfl.events.broadcast')` added (default: `false`)
  - Inline comments clarify that `config('lfl.api.auth.middleware')` is the consumer's contract — LFL ships no auth implementation
- **Framework-only boundary**
  - Reinforced: LFL ships no authentication, no AI/ML, no transport driver. Consumers wrap their own security and infrastructure.

### Added (deps)

- `illuminate/http`, `illuminate/routing`, `illuminate/validation` made explicit (previously resolved via `illuminate/support`)
- `symfony/yaml` for serving the OpenAPI spec as JSON

## [0.3.1] - 2025-01-17

### Fixed

- **Test for Automatic Group Progression**
  - Fixed test that incorrectly expected manual progression check after XP awards
  - Test now correctly verifies that group progression is triggered automatically when XP is awarded

## [0.3.0] - 2025-01-16

### Fixed

- **MetricLevelGroup Logic Alignment**
  - Fixed structural misalignment between MetricLevel and MetricLevelGroup patterns
  - MetricLevelGroup now uses ProfileMetricGroup to store level progression state, matching ProfileMetric pattern
  - Group level progression is now stored persistently instead of calculated dynamically

### Added

- **ProfileMetricGroup Model**
  - New model to track level progression for MetricLevelGroups per Profile
  - Stores `current_level` for each profile/group combination
  - Mirrors ProfileMetric structure for consistency
  - Migration: `2024_01_01_000017_create_lfl_profile_metric_groups_table.php`

- **MetricLevelGroupService Enhancements**
  - `checkProgression()` now accepts ProfileMetricGroup and updates stored state
  - `getCurrentLevel()` uses stored ProfileMetricGroup.current_level with fallback
  - Added `getOrCreateProfileMetricGroup()` helper method
  - Automatic group progression checking when XP is awarded to metrics in groups

- **GamedMetricService Integration**
  - Automatically checks group progression after awarding XP to any metric
  - Finds all groups containing the metric and updates their progression

- **Admin UI Updates**
  - MetricLevelGroups view now shows ProfileMetricGroup statistics
  - Displays count of profiles tracking each group

- **Tests**
  - Comprehensive test suite for ProfileMetricGroup model
  - Tests for stored level progression and automatic group checking
  - 5 new test cases in MetricLevelGroupTest.php

### Changed

- **MetricLevelGroupLevel Model**
  - Added `scopeForGroup()` method to match MetricLevel::scopeForMetric() pattern

- **MetricLevelGroup Model**
  - Added `profileMetricGroups()` relationship

### Added

- **Installation Workflow** (Story #6)
  - Created `lfl:install` artisan command for streamlined package installation
  - Interactive table prefix configuration with Laravel Prompts
  - Config publishing with automatic prefix customization
  - Migration running with user confirmation prompt
  - `--ui` flag for optional UI component scaffolding
  - `--force` flag to overwrite existing configuration files
  - `--skip-migrations` flag to skip database migrations
  - `--prefix` option for non-interactive table prefix setting
  - Beautiful welcome banner and success message with quick start guide
  - Non-interactive mode detection for CI/CD environments and testing
  - 13 feature tests covering all command functionality

- **Config System** (Story #5)
  - Enhanced `config/lfl.php` with default point values configuration
  - Added `defaults.points` for global default point amount (default: 10)
  - Added `defaults.multipliers` for streak_bonus (1.5x) and first_time_bonus (2.0x)
  - Added `default_amount` to each award type in `award_types` config
  - Implemented feature flag helper methods via LFL facade:
    - `LFL::isFeatureEnabled($feature)` - Check if specific feature is enabled
    - `LFL::getEnabledFeatures()` - Get all enabled features
    - `LFL::getTablePrefix()` - Get configured table prefix
    - `LFL::getDefaultPoints()` - Get default points amount
    - `LFL::getMultiplier($name)` - Get multiplier value from config
    - `LFL::isEventLoggingEnabled()` - Check event logging status
    - `LFL::isEventDispatchEnabled()` - Check event dispatch status
    - `LFL::isApiEnabled()` / `LFL::getApiPrefix()` - API configuration helpers
    - `LFL::isUiEnabled()` - UI layer status check
  - AwardBuilder now uses config defaults when no amount is explicitly specified
  - 20 comprehensive unit tests for configuration system
  - All acceptance criteria met: publishable config, table prefix, feature flags, default values, event toggles, API prefix

- **Event Pipeline** (Story #4)
  - Created type-specific events: `PointsAwarded`, `AchievementUnlocked`, `PrizeAwarded`, `BadgeAwarded`
  - All events implement `LflEvent` contract with consistent interface
  - Events contain full context: recipient, award/grant, amount, reason, source, metadata
  - `PointsAwarded` includes `previousTotal` and `newTotal` for tracking
  - `AchievementUnlocked` includes achievement model and grant record
  - Created `EventLog` model for analytics and auditing
  - EventLog captures: event_type, award_type, awardable, amount, reason, source, context JSON
  - Strategic indexes on event_type, award_type, source, occurred_at for query performance
  - Scopes: `ofEventType()`, `ofAwardType()`, `forAwardable()`, `fromSource()`, `recent()`, `between()`
  - `EventLogSubscriber` auto-logs events when `lfl.events.log_to_database` is enabled
  - Both generic (`AwardGranted`) and specific events dispatched for flexibility
  - 25 tests covering all event types and EventLog functionality

- **Dynamic Achievement Setup** (Story #3)
  - Implemented `LFL::setup()` method for runtime achievement definition
  - Named parameters API: `an` (slug), `for` (awardable type), `name`, `description`, `icon`, `metadata`, `active`, `order`
  - Upsert logic: creates new achievements or updates existing ones by slug
  - Automatic slug generation from achievement name with `Str::slug()`
  - Human-readable name generation from slug with `Str::headline()`
  - Awardable type normalization: short class names (e.g., 'User') resolved to FQCN when class exists
  - Flexible JSON metadata storage for custom attributes
  - 29 feature tests covering creation, upsert, metadata, type handling, and edge cases

- **Award Engine Workflow** (Story #2)
  - Implemented unified award API: `LFL::award(type)->to($recipient)->for('reason')->from('source')->amount(n)->grant()`
  - Created `AwardBuilder` fluent builder for expressive award operations
  - Created `AwardResult` value object encapsulating success/failure status, errors, and metadata
  - Created `AwardType` enum with `Points`, `Achievement`, `Prize`, `Badge` types
  - Shorthand methods: `awardPoints()`, `grantAchievement()`, `awardPrize()`, `awardBadge()`
  - Event dispatching: `AwardGranted` and `AwardFailed` events with configurable toggle
  - Points accumulation with previous/new total tracking in result meta
  - Achievement validation: active status, duplicate prevention, slug resolution
  - Recipient validation: ensures model uses `Awardable` trait
  - 28 feature tests covering all award operations, validation, and events

- **Core Models & Awardables** (Story #1)
  - Created `Awardable` trait for Eloquent models with relationships and helper methods
  - Created `Award` model for point grants with polymorphic relationships
  - Created `Achievement` model for achievement definitions with metadata
  - Created `AchievementGrant` model for tracking awarded achievements
  - Created 3 migrations with configurable table prefix support (`lfl_awards`, `lfl_achievements`, `lfl_achievement_grants`)
  - Added scopes: `ofType()`, `forAwardableType()`, `fromSource()`, `active()`, `ordered()`
  - Helper methods: `getTotalPoints()`, `hasAchievement()`, `getAchievements()`, `getAwardCount()`, `getRecentAwards()`, `getRecentAchievements()`
  - 35 unit tests covering all models and trait functionality

- **Package Development Setup** (Story #15)
  - Created package directory structure at `packages/laravel-fun-lab/`
  - Set up PSR-4 autoloading for `LaravelFunLab\` namespace
  - Created `LFLServiceProvider` with publishable config, migrations, routes, and views
  - Created `LFL` facade resolving to `AwardEngine` service
  - Created `config/lfl.php` with table_prefix, feature flags, API/UI configuration
  - Created `AwardEngine` service with placeholder methods: `award()`, `setup()`, `profile()`, `leaderboard()`
  - Created `routes/api.php` stub for future API routes

