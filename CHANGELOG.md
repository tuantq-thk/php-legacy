# Changelog

## 2026-12-09 — Index registration and route split

### Changed

- Made `/` the only primary registration screen with name and email fields.
- Added vanilla fetch submission with accessible loading, success and error status; normal POST still redirects safely.
- Kept `/register` as a compatibility redirect to `/`.
- Split public/admin route registration into `src/Routes/web.php` and `src/Routes/admin.php`.
- Namespaced controllers under `App\\Controllers\\User` and `App\\Controllers\\Admin`.
- Simplified participant repository and admin CRUD input to name/email while preserving legacy SQLite columns.
- Added Mailtrap Sandbox defaults to `.env.example` and setup documentation.

### Verification

- Updated smoke coverage for the index form, JSON registration response, Mailtrap config, and legacy schema compatibility.
- Moved application bootstrapping to `bootstrap/app.php` and removed the unused `APP_URL` setting.
- Added shared participant normalization/validation and a case-insensitive SQLite email index. Legacy case-only duplicates are surfaced by migration without deletion.
- Smoke entrypoint checks now assert explicit HTTP status markers for 404/503 and exercise real `/admin/login` and JSON `POST /` flows.

## 2026-12-09 — Participant registration and admin CRUD

### Added

- Public participant registration at `/register`.
- Admin login/logout and authenticated participant CRUD under `/admin`.
- SQLite persistence with an idempotent migration command: `php bin/migrate.php`.
- `.env`-based application, database, admin and SMTP configuration.
- Composer PSR-4 autoloading and PHPMailer SMTP integration for `/contact`.
- Route middleware for admin authentication and CSRF protection on every state-changing POST route.
- Shared view layout, header/footer/flash partials, responsive CSS, and dedicated 404/503 pages.
- Documentation for architecture, setup, administration, backups/rollback, and Nginx + PHP-FPM deployment.

### Security boundaries

- Admin passwords are checked with `password_verify()`; plaintext passwords are not stored.
- Admin sessions use strict mode, regenerated IDs after login, HttpOnly cookies, and SameSite=Lax.
- State-changing POST requests require a session CSRF token. Delete is POST-only and requires admin authentication.
- User-controlled values are escaped at view output and database writes use PDO prepared statements.
- `.env`, `vendor/`, and SQLite runtime files are ignored by Git; only `public/` should be exposed by Nginx.

### Verification evidence

Verified locally in this checkout:

- PHP lint for the application files.
- `php tests/smoke.php` and the same smoke test with `zend.assertions=-1`, including entrypoint subprocess checks for registration, rendered 404, and rendered 503.
- Temporary SQLite migration and create/find/list/update/delete/duplicate-email flows.
- Route dispatch, protected-route redirect, CSRF rejection, 404 and 405 behavior.
- Composer autoload generation and passing `composer validate`.
- `git diff --check` for tracked changes; this checkout initially contained untracked application files, so that command alone was not treated as full-repository whitespace proof.
- Markdown files with a local structural sanity check (headings, fenced blocks and required sections).

Not verified here:

- Real SMTP delivery, provider TLS negotiation, or production mail credentials.
- A real browser session, PHP-FPM process, Nginx configuration, HTTPS certificate, VPS filesystem permissions, or public DNS.
- Production backup restoration, concurrent traffic, rate limiting, CSRF behavior behind a proxy, or monitoring.

### Known operational limits

- SQLite has no application down migration. Rollback is performed by restoring a known-good SQLite backup and deploying the matching code/config version; see `docs/SETUP.md`.
- Login rate limiting, email verification, participant export and audit logs are outside this release scope.

## Historical plans

The files under `docs/superpowers/plans/` are implementation records, not current source maps. Earlier plans may mention paths such as `src/Views/register.php` or the old `config/bootstrap.php`; those paths are historical and were superseded by the index view and `bootstrap/app.php`.
