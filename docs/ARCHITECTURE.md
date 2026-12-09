# Architecture

## Runtime shape

The application is a small plain-PHP application with one web entry point:

```text
Browser
  -> Nginx (public/ only)
  -> PHP-FPM
  -> public/index.php
      -> bootstrap/app.php
      -> Config + Database
      -> Router + src/Routes/web.php + src/Routes/admin.php
      -> Controller
      -> Repository / Mailer
      -> View + shared layout/partials
```

`public/index.php` only requires `bootstrap/app.php` and invokes the returned application closure. `bootstrap/app.php` guards Composer, loads configuration, constructs dependencies, calls the two route registrars, and dispatches the request. There is no framework, ORM, frontend build step, or hidden global service container.

## Directory responsibilities

| Path | Responsibility |
| --- | --- |
| `public/` | Web root, thin front controller, CSS and vanilla registration JS |
| `bootstrap/` | Application bootstrapping and request dispatch wiring |
| `src/Routes/` | Public and admin route registration with middleware wiring |
| `src/Controllers/User/` | Public registration and contact request flow |
| `src/Controllers/Admin/` | Admin authentication and participant CRUD flow |
| `src/Repositories/` | Prepared SQLite queries for participants |
| `src/Middleware/` | Authentication and CSRF checks attached to routes |
| `src/Views/` | Page templates, shared layout and partials |
| `src/Mail/` | PHPMailer SMTP adapter for the contact form |
| `config/` | Loads `.env` into typed application config |
| `database/` | Schema and local SQLite runtime file |
| `bin/` | CLI migration command |
| `tests/` | Dependency-light smoke coverage |

## Request and data flows

### Public registration

1. `GET /` renders the focused name/email form and CSRF token.
2. `POST /` passes through `CsrfMiddleware`; fetch requests receive `{ok,message}` JSON.
3. `RegistrationController` trims and validates name and email.
4. `ParticipantRepository` inserts with a prepared statement.
5. Duplicate email is returned as a safe validation error; normal POST success redirects to `/?success=1`.
6. `GET /register` redirects to `/` for old links.

### Admin CRUD

1. `GET /admin/login` is public but the login form has CSRF protection on submit.
2. Successful login verifies `ADMIN_PASSWORD_HASH`, regenerates the session ID and redirects to `/admin`.
3. Every `/admin` participant route has `AuthMiddleware`; every admin POST also has `CsrfMiddleware`.
4. Create/update use the same name/email validation rules as public registration. Legacy `phone` and `notes` columns remain in SQLite but are not exposed or written.
5. Delete is an explicit authenticated `POST /admin/participants/delete` action.

### Failure handling

- Unknown paths render the 404 view with HTTP 404.
- A known path with an unsupported method returns HTTP 405 and an `Allow` header.
- Boot, database, view, or unexpected entrypoint failures set HTTP 503 and render the safe 503 view when possible.
- Invalid CSRF tokens return HTTP 419 and do not invoke the state-changing handler.

## Persistence

SQLite stores `participants` with a case-insensitive unique functional index on `LOWER(email)`, timestamps, and an index on `created_at`. `php bin/migrate.php` applies `CREATE TABLE IF NOT EXISTS` and `CREATE INDEX IF NOT EXISTS`; it is safe to rerun when existing data satisfies the index. If legacy data contains emails that differ only by case, migration fails with a clear message and leaves every row untouched; review and resolve those rows explicitly before retrying.

The database file must stay outside `public/`. The default is `database/app.sqlite`, relative to the repository root after config loading.

## Security boundaries

- Trust boundary: all request input is untrusted; controllers validate lengths and email format, repositories use prepared statements, and views escape output.
- Authentication boundary: only a valid session created by `Auth::attempt()` can reach participant admin routes.
- CSRF boundary: all state-changing POST routes require the session token. CSRF is not an authentication mechanism.
- Secret boundary: `.env` contains SMTP credentials and the admin hash; it must not be committed or served by Nginx.
- Deployment boundary: Nginx must use `public/` as `root` and deny dotfiles.

## Deliberate non-goals

There is no user account system, email verification, admin rate limiting, export, audit trail, queue, or multi-database abstraction in this release.
