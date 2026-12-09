# Participant Registration and Admin CRUD Implementation Plan

> Historical implementation record. Some paths below describe earlier intermediate code and are not the current source map.

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build a deployable plain-PHP participation website with public registration, authenticated admin CRUD, shared templates, friendly responsive CSS, robust error pages, `.env` configuration, and complete VPS/Nginx documentation.

**Architecture:** Keep `public/index.php` as the single entry point. Use a small router with route middleware, PDO SQLite for persistence, session-based admin authentication, a CSRF middleware for state-changing routes, and a tiny view renderer with a shared layout and partials. Preserve the existing PHPMailer contact flow.

**Tech Stack:** PHP 8.1+, Composer PSR-4, PHPMailer, PDO SQLite, native sessions, HTML/CSS, Nginx, PHP-FPM.

**Spec:** User request in chat: public participation registration, admin participant management, `.env` config keys, CRUD, friendly CSS, shared layout/partials, 404/503, complete admin route middleware, changelog, documentation, and VPS Nginx hosting guide.

## Global Constraints

- No PHP framework, ORM, or frontend framework.
- Public web root is `public/`; storage and config stay outside the web root.
- `.env` and SQLite runtime data are local-only and never committed.
- Admin state-changing requests require a valid session and CSRF token.
- Destructive delete requires an explicit POST action.
- Do not claim real SMTP, Nginx, or VPS proof without those runtime checks.

## Review Focus

- Empty, malformed, duplicate, and overlong registration input must not create invalid rows.
- Unauthenticated access to every admin CRUD route must redirect to admin login.
- Missing/invalid CSRF tokens must not mutate participant data.
- Missing `.env`, unwritable SQLite storage, and mail failures must render a safe 503/error response.
- Long names/messages and narrow mobile widths must remain readable without horizontal overflow.

### Task 1: Persistence and environment foundation

**Files:**

- Create: `.env.example`, `src/Config.php`, `src/Database.php`, `database/schema.sql`, `bin/migrate.php`
- Modify: `config/config.php`, `.gitignore`, `README.md`
- Test: `tests/smoke.php`

**Interfaces:**

- `Config::load(string $path): array`
- `Database::connection(array $config): PDO`
- `Database::migrate(PDO $pdo): void`

- [x] Add a minimal `.env` parser and typed app/database/admin/mail settings.
- [x] Add SQLite schema for participants and migration/bootstrap command.
- [x] Make missing/unwritable storage fail as a safe 503 condition.
- [x] Verify migration, connection, and `.env.example` with a temporary test database.

### Task 2: Router, middleware, authentication, and CSRF

**Files:**

- Create: `src/Middleware/Middleware.php`, `src/Middleware/AuthMiddleware.php`, `src/Middleware/CsrfMiddleware.php`, `src/Auth.php`, `src/Csrf.php`
- Modify: `src/Router.php`, `public/index.php`, `tests/smoke.php`

**Interfaces:**

- `Middleware::handle(callable $next): string`
- `Auth::attempt(string $username, string $password): bool`
- `Auth::check(): bool`
- `Csrf::token(): string`
- `Csrf::validate(string $token): void`

- [x] Support route middleware arrays and safe 404/405 behavior.
- [x] Add admin login/logout, session hardening, password-hash verification, auth redirect, and CSRF protection.
- [x] Cover protected-route denial and invalid-token rejection in smoke tests.

### Task 3: Public registration and admin participant CRUD

**Files:**

- Create: `src/Repositories/ParticipantRepository.php`, `src/Controllers/RegistrationController.php`, `src/Controllers/AdminAuthController.php`, `src/Controllers/AdminParticipantController.php`
- Modify: `public/index.php`, `tests/smoke.php`

**Interfaces:**

- `ParticipantRepository::all(): array`
- `ParticipantRepository::find(int $id): ?array`
- `ParticipantRepository::create(array $data): int`
- `ParticipantRepository::update(int $id, array $data): void`
- `ParticipantRepository::delete(int $id): void`

- [x] Add public registration with validation and duplicate-email handling.
- [x] Add admin list/create/edit/delete flows with PRG-style redirects where appropriate.
- [x] Preserve the existing contact/email flow and keep mail failures safe.
- [x] Verify end-to-end CRUD against a temporary SQLite database.

### Task 4: Shared views, responsive style, and error pages

**Files:**

- Historical intermediate paths: `src/View.php`, `src/Views/layout.php`, `src/Views/partials/header.php`, `src/Views/partials/footer.php`, `src/Views/partials/flash.php`, `src/Views/register.php`, `src/Views/errors/404.php`, `src/Views/errors/503.php`, `public/assets/css/app.css`
- Modify: existing views/controllers and `public/index.php`

- [x] Render all pages through the shared layout and partials.
- [x] Add friendly public/admin hierarchy, visible focus states, responsive tables/forms, and safe destructive-action affordances.
- [x] Add dedicated 404/503 rendering without leaking exception details.
- [x] Run PHP lint and the Impeccable detector on changed UI files.

### Task 5: Documentation and release evidence

**Files:**

- Create/modify: `CHANGELOG.md`, `docs/ARCHITECTURE.md`, `docs/SETUP.md`, `docs/DEPLOY_NGINX.md`, `docs/ADMIN.md`, `README.md`

- [x] Document local setup, `.env` keys, migration, admin login, CRUD workflow, security boundaries, backup, and rollback.
- [x] Add a pasteable Nginx + PHP-FPM configuration with HTTPS and public-root rules.
- [x] Record all implementation scope, verification commands, and unverified runtime boundaries in `CHANGELOG.md`.
- [x] Run final smoke/lint/diff checks and report remaining risks.
