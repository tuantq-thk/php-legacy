# Local setup

## Requirements

- PHP 8.1 or newer with `pdo_sqlite`, `mbstring` and `openssl` enabled.
- Composer 2.
- A writable project directory for the SQLite file.

## Install and migrate

```bash
composer install --no-dev --optimize-autoloader
cp .env.example .env
php -r "echo password_hash('replace-this-password', PASSWORD_DEFAULT), PHP_EOL;"
# Put the output in ADMIN_PASSWORD_HASH in .env.
php bin/migrate.php
php -S 127.0.0.1:8000 -t public
```

Open `http://127.0.0.1:8000/` for public registration and `http://127.0.0.1:8000/admin/login` for administration. `/register` redirects to `/` for compatibility.

The web entrypoint requires `.env` to exist. For controlled subprocess tests only, `APP_ENV_FILE` may point to another environment file; system environment variables override values from that file.

## `.env` keys

| Key | Required | Meaning |
| --- | --- | --- |
| `APP_NAME` | No | Display name; default `PHP thuần` |
| `APP_ENV` | No | Environment label; default `local` |
| `DB_CONNECTION` | No | Must be `sqlite`; default `sqlite` |
| `DB_DATABASE` | No | SQLite path; default `database/app.sqlite`. Relative paths are project-root relative |
| `ADMIN_USERNAME` | Yes for admin | Admin login name; default `admin` |
| `ADMIN_PASSWORD_HASH` | Yes for admin | Output of `password_hash()`, never the plaintext password |
| `MAIL_HOST` | Yes for contact email | SMTP hostname; Mailtrap Sandbox uses `sandbox.smtp.mailtrap.io` |
| `MAIL_PORT` | Yes for contact email | Integer `1..65535`; Mailtrap Sandbox uses `2525` |
| `MAIL_USERNAME` | Yes for contact email | SMTP username from Mailtrap inbox |
| `MAIL_PASSWORD` | Yes for contact email | SMTP password from Mailtrap inbox |
| `MAIL_FROM_ADDRESS` | Yes for contact email | Sender address accepted by the provider |
| `MAIL_TO_ADDRESS` | Yes for contact email | Recipient of contact messages |
| `MAIL_ENCRYPTION` | No | Empty, `tls`, or `ssl`; use `tls` with Mailtrap port 2525 |

### Mailtrap Sandbox

Copy `.env.example` and replace only the placeholder credentials and sender/recipient addresses with values from the Mailtrap Email Sandbox inbox. Do not commit `.env` or real credentials.

The parser also accepts quoted values, `export KEY=value`, and comments. Keep `.env` readable only by the deploy user/web process as required by the host.

## Admin password hash

Generate a hash locally and copy only the hash into `.env`:

```bash
php -r "echo password_hash('use-a-long-unique-password', PASSWORD_DEFAULT), PHP_EOL;"
```

Do not put the password or hash in Git, shell history shared with other users, screenshots, or issue trackers.

## Migration, backup and rollback

Migration is idempotent for the current schema:

```bash
php bin/migrate.php
```

The migration adds a case-insensitive unique index on `LOWER(email)`. It never deletes or merges existing participants. If old data contains `User@example.com` and `user@example.com`, migration stops safely with an explicit error; export/review those rows, choose the intended record, and resolve the duplicate manually before rerunning migration.

Before a deploy or schema change, stop writes briefly if possible and copy the SQLite file while preserving permissions:

```bash
install -d -m 0700 /var/backups/php-legacy
cp --preserve=mode,ownership,timestamps database/app.sqlite \
  /var/backups/php-legacy/app-$(date +%Y%m%d-%H%M%S).sqlite
```

For a consistent backup during active traffic, use SQLite's backup facility or a maintenance window; a plain `cp` is the simple local procedure, not a guarantee for concurrent writes.

This release has no down migration. Roll back by deploying the previous code/config version, stopping writes, replacing the database with a verified backup, fixing ownership/permissions, then running the smoke/health checks:

```bash
cp /var/backups/php-legacy/app-YYYYMMDD-HHMMSS.sqlite database/app.sqlite
php bin/migrate.php
php tests/smoke.php
```

Never overwrite the only copy. Keep the failed database and deployment logs for investigation.

## Verification

```bash
find src bin public tests -type f -name '*.php' -print0 | xargs -0 -n1 php -l
php tests/smoke.php
php -d zend.assertions=-1 tests/smoke.php
composer validate
git diff --check
```

`git diff --check` covers tracked changes only; before the first commit, inspect untracked files too. The smoke test uses a temporary SQLite database and does not prove real SMTP delivery or a production web server. `APP_ENV_FILE` is only for controlled subprocess tests and is not a production configuration mechanism.
