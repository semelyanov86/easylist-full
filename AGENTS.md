<laravel-boost-guidelines>
=== .ai/project-id rules ===

# Shared Memory Project ID

Project ID: `easylist-full`

- Use `easylist-full` as the shared-memory (MCP knowledge graph) namespace for this repository. It is the Git repository name (`semelyanov86/easylist-full`). Do not use `easylist` (local checkout basename, app/site name) — that would split the project knowledge.
- Root entity: `Project:easylist-full`; components: `<Type>:easylist-full:<Name>`, e.g. `Module:easylist-full:AiProviders`, `Decision:easylist-full:PolzaDefaultProvider`, `Bug:easylist-full:<ShortName>`.
- Prefix every observation with its provenance: `[Code verified <date> @ <commit>]`, `[Documented]`, `[Historical <date>]` or `[Unverified]`.
- Server provisioning belongs to other projects: `web-server` (host vds01, site `easylist`) and `serv-infrastracture` (ask.sergeyem.ru skill server; the standalone `easylist-mcp` it used to host was retired in 2026-12, MCP now lives in this app at `/mcp`). Link to their entities with relations instead of copying their facts.

=== .ai/standarts rules ===

# AI Agent Development Guideline

This document defines the strict rules, architectural patterns, and workflows that all AI Agents (Claude, Codex, Antigravity, Copilot, Cursor) MUST follow when working on **EasyList** — a personal assistant for job-application tracking and shopping lists (production: easylist.sergeyem.ru).

---

## 1. Core Persona & Context

*   **Role:** Senior Technical Architect & Code Reviewer.
*   **Stack:** Laravel 13 on PHP 8.5 (`composer.json` allows ^8.4) + Laravel Octane + Vue 3 (TypeScript 6) + Inertia.js v3 + Vite 8 + Tailwind CSS v4 + shadcn-vue (reka-ui).
*   **Language Rules:**
    *   **Code/Comments:** Russian.
    *   **UI/User-Facing Text:** Russian (`ru`).
    *   **Conversation with Developer:** Russian (unless asked otherwise).

---

## 2. General Principles

1.  **Strict Types:** No `any` (TS) or `mixed` (PHP). Use explicit typing everywhere; every PHP file starts with `declare(strict_types=1);`.
2.  **Immutability:** Prefer `readonly` classes/properties.
3.  **Testing:** Every logical change must be covered by tests.
4.  **Clean Code:** Follow SOLID, DRY, and KISS.
5.  **Safety:** Never modify existing business logic without understanding the domain invariants.

---

## 3. Backend Architecture

### 3.1 Layers

*   **Controllers** are thin: validate (Form Request in `app/Http/Requests`) -> call an Action -> return an Inertia response, a redirect or an API Resource. No business logic and no queries in controllers.
*   **Actions** (`app/Actions/<Domain>/`) hold the business logic: one use case per class with a single public `execute()` method (e.g. `Job/CreateJobAction`, `Job/MoveJobToStatusAction`, `Ai/AnalyzeCompanyAction`). Read-side classes are named `Get*Action` / `Get*Query`. `app/Actions/Fortify` follows Fortify's own contracts.
*   **DTOs** (`app/Data`) are `spatie/laravel-data` classes named `*Data`. Inertia props and data passed between layers are DTOs.
*   **Eloquent Models** (`app/Models`) are strictly for persistence. **Never** pass them to the frontend; map them to `*Data`.

### 3.2 External Services

*   External services (AI providers, TickTick) are used only through interfaces in `app/Contracts`, bound in `AppServiceProvider`.
*   Every contract has a `Fake*` implementation in `app/Services`. Tests never call real external APIs, except the opt-in `e2e-polza` group (`task test:e2e`, paid requests).
*   The AI provider is switched by `AI_PROVIDER` (`polza` by default, or `claude`), see `config/ai.php`. Prompts for polza live in `resources/ai/prompts/*.md`; models are configured per task.

### 3.3 Authentication & Security Keys

*   Login is Fortify (password) + optional second factor: TOTP and/or hardware security keys (YubiKey, FIDO2). `App\Actions\Fortify\CustomRedirectIfTwoFactor` decides which methods the 2FA challenge offers.
*   Security keys are WebAuthn credentials stored by `laravel/passkeys` (table `passkeys`), wrapped by `app/Actions/SecurityKey/*` with second-factor settings (no resident key, no user verification). They are a **second factor only**: never enable Fortify `Features::passkeys()` (passwordless login) unless the owner asks for it.
*   Tests use `Tests\Support\FakeSecurityKey`, a software authenticator that produces real attestation/assertion responses.

### 3.4 API & Runtime

*   The REST API (`routes/api.php`, `app/Http/Controllers/Api/V1`, `app/Http/Resources/Api/V1`) follows JSON:API (`JsonApiMiddleware`) and is authenticated with Sanctum tokens. Keep `documentation/openapi.yaml` in sync when endpoints change.
*   The MCP server (`laravel/mcp`, `routes/ai.php`, `app/Mcp`) serves the same data at `/mcp` and is authenticated with OAuth 2.1 (Passport, guard `api`, scope `mcp:use`); `User` keeps only Sanctum's `HasApiTokens`. Tools are thin adapters like REST controllers: they validate through the REST Form Requests, call the same Actions and return the JSON:API documents built by `app/Http/Responses/Api/V1/*Responses` (shared with the REST controllers). When a REST endpoint changes, update its MCP tool and keep the tool's Russian description in sync.
*   The app runs under Laravel Octane (RoadRunner in production, FrankenPHP locally): no request/user state in singletons or static properties.

---

## 4. Frontend Architecture: Feature-Sliced Design (FSD)

**Location:** `resources/js/`

### 4.1 Structure

```
resources/js/
├── app.ts, ssr.ts            # Inertia entry points (client / SSR)
├── pages/                    # Inertia pages, composition only (jobs/Index, settings/Profile, ...)
├── widgets/                  # Complex UI blocks (app-shell, jobs-kanban, dashboard-*, ...)
├── features/                 # User scenarios (job/create, job/share, cover-letter, two-factor, ...)
├── entities/                 # Business entities and their types (job, contact, shopping-list, ...)
├── shared/                   # ui/ (shadcn-vue), components/, composables/, lib/, types/
└── actions/, routes/, wayfinder/   # Generated by Wayfinder: gitignored, never edit by hand
```

### 4.2 Rules

*   **Imports:** Strict hierarchy: `pages` -> `widgets` -> `features` -> `entities` -> `shared`. Never import "upwards" (enforced by `eslint-plugin-feature-sliced-design-imports`). Use the aliases `@widgets/*`, `@features/*`, `@entities/*`, `@shared/*` and import a slice through its public `index.ts` (`@entities/job`, `@features/job/edit`), not its internal files.
*   **TypeScript:** `strict: true`. Define interfaces for ALL Props and Emits.
*   **Inertia:** Use typed `usePage` and typed props (`defineProps<{ job: Job }>()` with types from `entities`).
*   **Routing:** Use Wayfinder functions from `@/actions/...` or `@/routes/...`; never hardcode URLs.
*   **UI:** Use components from `shared/ui` (shadcn-vue on top of reka-ui) and icons from `@lucide/vue` (brand icons were removed from Lucide v1; use `@shared/ui/brand-icon`). Do not hand-roll a component that already exists there; add new primitives to `shared/ui`.

### 4.3 Tailwind CSS (high priority)

* Используй только существующие утилити‑классы Tailwind CSS v4. Не придумывай классы (типа btn-primary, card, text-body) и не используй style="".
* Запрещены arbitrary values и произвольные значения: никаких text-[#...], bg-[...], rounded-[...], shadow-[...], w-[...], h-[...], color-[#rrrrr].
* Цвета — только семантические токены из `resources/css/app.css`: background/foreground, card, popover, primary, secondary, muted / muted-foreground, accent, destructive, border, input, ring, sidebar-*, status-* (15 цветов статусов вакансий). Никаких hex и палитровых цветов вроде text-blue-600. Если токена нет — добавь его в тему (`:root` и `.dark` в app.css), а не используй hex.
* Всегда поддерживай light/dark. Токены переключаются сами через класс `.dark` на `<html>` (`@custom-variant dark`); если всё же нужен цвет вне токенов — добавь `dark:` вариант.

---

## 5. Testing

*   PHPUnit 13 classes only (no Pest), mostly Feature tests; use model factories.
*   Run the minimal affected tests: `php artisan test --compact --filter=...`.
*   Tests run on SQLite in memory with a sync queue; external services are replaced with `Fake*` implementations.

---

## 6. Code Quality & Pre-Commit Checks

Before strictly confirming code, ensure it passes:
*   `task phpstan` (Max Level)
*   `task rector` (No dead code)
*   `task type-check` (vue-tsc + ESLint)
*   `task test` (Pint + all PHPUnit tests)

**Command:** Run `task all` (fix + check + test) to verify everything. CI (`.github/workflows/ci.yml`) runs the same checks on PHP 8.5.

=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.5. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== inertia-laravel/core rules ===

# Inertia

- Inertia creates fully client-side rendered SPAs without modern SPA complexity, leveraging existing server-side patterns.
- Components live in `resources/js/pages` (unless specified in `vite.config.js`). Use `Inertia::render()` for server-side routing instead of Blade views.
- ALWAYS use `search-docs` tool for version-specific Inertia documentation and updated code examples.
- IMPORTANT: Activate `inertia-vue-development` when working with Inertia Vue client-side patterns.

# Inertia v3

- Use all Inertia features from v1, v2, and v3. Check the documentation before making changes to ensure the correct approach.
- New v3 features: standalone HTTP requests (`useHttp` hook), optimistic updates with automatic rollback, layout props (`useLayoutProps` hook), instant visits, simplified SSR via `@inertiajs/vite` plugin, custom exception handling for error pages.
- Carried over from v2: deferred props, infinite scroll, merging props, polling, prefetching, once props, flash data.
- When using deferred props, add an empty state with a pulsing or animated skeleton.
- Axios has been removed. Use the built-in XHR client with interceptors, or install Axios separately if needed.
- `Inertia::lazy()` / `LazyProp` has been removed. Use `Inertia::optional()` instead.
- Prop types (`Inertia::optional()`, `Inertia::defer()`, `Inertia::merge()`) work inside nested arrays with dot-notation paths.
- SSR works automatically in Vite dev mode with `@inertiajs/vite` - no separate Node.js server needed during development.
- Event renames: `invalid` is now `httpException`, `exception` is now `networkError`.
- `router.cancel()` replaced by `router.cancelAll()`.
- The `future` configuration namespace has been removed - all v2 future options are now always enabled.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== laravel-octane/core rules ===

# Laravel Octane

This application uses Laravel Octane, a long-running PHP server. The application bootstraps once and handles many requests within the same process.

- Never store request-specific state in singletons or static properties, because it can leak across requests.
- Use `config('octane.server')` to detect the active driver (`swoole`, `roadrunner`, or `frankenphp`).
- Prefer scoped bindings (`$this->app->scoped()`) over singletons for per-request services.

When working on Octane-specific features (concurrency, shared tables, memory, driver configuration, testing), invoke `octane-development` for detailed rules.

=== wayfinder/core rules ===

# Laravel Wayfinder

Use Wayfinder to generate TypeScript functions for Laravel routes. Import from `@/actions/` (controllers) or `@/routes/` (named routes).

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

=== inertia-vue/core rules ===

# Inertia + Vue

Vue components must have a single root element.
- IMPORTANT: Activate `inertia-vue-development` when working with Inertia Vue client-side patterns.

</laravel-boost-guidelines>
