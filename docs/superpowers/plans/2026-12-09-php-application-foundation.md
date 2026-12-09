# PHP Application Foundation Implementation Plan

> Historical implementation record. The current application uses `bootstrap/app.php`, `src/Routes/`, and `src/Controllers/User|Admin/`; earlier flat controller paths in this plan are preserved only as implementation history.

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Turn the empty PHP repository into a small, dependency-light PHP application with routes, controllers, views, configuration, Composer autoloading, and SMTP email sending.

**Architecture:** `public/index.php` is the single entry point. A small `Router` dispatches method/path pairs to controllers; controllers render views or call the mailer; configuration reads environment variables; Composer provides PSR-4 autoloading and PHPMailer. No framework or custom container.

**Tech Stack:** PHP 8.1+, Composer, PHPMailer, native PHP server.

**Spec:** User request in chat: “repo có routes, controllers, views, config, có thể gửi email được, có autoload”.

## Global Constraints

- No framework.
- Secrets come from environment variables and are not committed.
- Email must fail clearly when SMTP configuration is incomplete.
- Keep the public web root at `public/`.

## Review Focus

- Unknown route returns 404 instead of executing an unintended file.
- POST contact validation rejects missing/invalid email and does not send malformed mail.
- SMTP configuration errors are surfaced without exposing credentials.
- View output escapes user-controlled values.
- The app still boots when email is not configured for local development.

### Task 1: Application skeleton and autoload

**Files:**

- Create: `composer.json`, `src/Router.php`, `src/Controllers/HomeController.php`, `src/Controllers/ContactController.php`, `src/Views/home.php`, `src/Views/contact.php`, `config/config.php`, `public/index.php`
- Modify: `README.md`, `.gitignore`
- Test: `tests/smoke.php`

**Interfaces:**

- `Router::get(string $path, callable $handler): void`
- `Router::post(string $path, callable $handler): void`
- `Router::dispatch(string $method, string $path): void`
- Controllers return rendered response strings or write the response directly.

- [x] Add Composer PSR-4 mapping `App\\` to `src/` and PHPMailer dependency.
- [x] Add the router, routes for `GET /` and `GET|POST /contact`, controllers, views, and environment-backed config.
- [x] Add the smoke test for route dispatch, 404 handling, and Composer autoload.
- [x] Run `composer install` and `php tests/smoke.php`.

### Task 2: SMTP email flow

**Files:**

- Create: `src/Mail/Mailer.php`
- Modify: `src/Controllers/ContactController.php`, `config/config.php`, `README.md`, `tests/smoke.php`

**Interfaces:**

- `Mailer::sendContact(string $name, string $email, string $message): void`

- [x] Configure PHPMailer SMTP from `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_TO_ADDRESS`, and optional `MAIL_ENCRYPTION`.
- [x] Validate and escape contact input; return a success page only after `sendContact()` succeeds.
- [x] Add a smoke assertion that missing SMTP config fails with a safe configuration error.
- [x] Run PHP lint and the smoke test again.

### Task 3: Handoff verification

- [ ] Run `php -S localhost:8000 -t public` as a manual local check if desired.
- [x] Verify `GET /`, `GET /contact`, `POST /contact` without SMTP config, and unknown route behavior via CLI smoke checks.
- [x] Document SMTP setup and the exact local run command.
