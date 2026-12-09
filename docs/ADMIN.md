# Admin guide

## Login

Open `/admin/login`, enter `ADMIN_USERNAME` and the plaintext password corresponding to `ADMIN_PASSWORD_HASH`, then submit the CSRF-protected form. A failed login returns HTTP 401 with a generic message.

## Participant workflow

- `/admin` — list participants, newest ID first.
- `/admin/participants/create` — show the create form.
- `POST /admin/participants/create` — create a participant.
- `/admin/participants/edit?id={id}` — show an edit form.
- `POST /admin/participants/edit?id={id}` — update a participant.
- `POST /admin/participants/delete` with `id` — delete a participant.
- `POST /admin/logout` — destroy the admin session.

Create and edit require a non-empty name and valid email. Limits are name 120 characters and email 255. Email is normalized to lowercase and must be unique. Duplicate or invalid data is shown as a safe form error.

Delete is intentionally not a GET link. The UI asks for confirmation, and the request still requires both an authenticated session and a valid CSRF token.

## Public and contact routes

| Method | Path | Purpose |
| --- | --- | --- |
| `GET` | `/` | Public name/email registration form |
| `POST` | `/` | Create participant; JSON for fetch, safe redirect for normal POST |
| `GET` | `/register` | Compatibility redirect to `/` |
| `GET` | `/contact` | Contact form |
| `POST` | `/contact` | Send contact email through PHPMailer |

## Security notes for operators

- Store only a password hash in `ADMIN_PASSWORD_HASH`.
- Keep `.env` and `database/app.sqlite` outside the Nginx public root.
- Do not disable CSRF middleware to “make a form work”.
- A session authenticates the admin but does not grant shell, database, or VPS access.
- 404 pages do not reveal route internals; 503 pages do not reveal exception messages or SMTP/database credentials.
- Rotate the admin password by generating a new hash and restarting/reloading PHP-FPM if the environment is injected by the service manager.

## Troubleshooting

- `503` on every request: check `.env`, PHP extensions, database directory ownership and write permissions, then run `php bin/migrate.php` as the same deploy user.
- `419 Page Expired`: use a fresh form page and confirm cookies are accepted; check HTTPS/proxy session settings.
- Contact form mail failure: verify all `MAIL_*` values, provider port/encryption, sender authorization and outbound firewall rules. Mailtrap Sandbox can use `sandbox.smtp.mailtrap.io`, port `2525`, TLS, and inbox credentials from `.env`. The local smoke test only verifies missing/invalid configuration handling.
- Admin login failure: verify the username and regenerate the hash; never compare the plaintext password in code.
