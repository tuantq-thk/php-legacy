# PHP thuần — đăng ký tham gia

Ứng dụng PHP không framework cho phép người dùng đăng ký tham gia và admin quản trị danh sách participant. Ứng dụng dùng Composer PSR-4, SQLite PDO, session auth, CSRF middleware, shared views và PHPMailer SMTP.

## Quick start

```bash
composer install
cp .env.example .env
php -r "echo password_hash('replace-this-password', PASSWORD_DEFAULT), PHP_EOL;"
# Copy hash vào ADMIN_PASSWORD_HASH trong .env.
php bin/migrate.php
php -S 127.0.0.1:8000 -t public
```

Mở:

- `http://127.0.0.1:8000/` — màn hình đăng ký công khai.
- `http://127.0.0.1:8000/admin/login` — đăng nhập quản trị.

## Cấu trúc thư mục

```text
.
├── bootstrap/
│   └── app.php                 # Khởi tạo ứng dụng và dispatch request
├── config/
│   └── config.php              # Đọc .env thành config typed
├── database/
│   └── schema.sql              # Schema SQLite; app.sqlite tạo lúc migrate
├── bin/
│   └── migrate.php             # Chạy migration database
├── public/
│   ├── index.php               # Front controller mỏng
│   └── assets/
│       ├── css/app.css         # Style dùng chung
│       └── js/registration.js  # Fetch submit cho form đăng ký
├── src/
│   ├── Controllers/
│   │   ├── Admin/              # Login và participant CRUD
│   │   └── User/               # Registration và contact
│   ├── Middleware/             # Auth và CSRF middleware
│   ├── Mail/                   # PHPMailer SMTP adapter
│   ├── Repositories/           # Truy vấn participant bằng PDO
│   ├── Routes/                 # Route public và admin
│   ├── Validation/             # Rule validate dùng chung
│   ├── Views/                  # Page templates, layout và partials
│   └── *.php                   # Auth, Config, Database, Router, View...
├── tests/smoke.php             # Smoke/integration checks không cần PHPUnit
├── .env.example                # Template cấu hình; .env không commit
├── composer.json               # Dependency và PSR-4 autoload
└── docs/                       # Architecture, setup, admin và deploy guides
```

Request flow chính:

```text
public/index.php
  → bootstrap/app.php
  → config + database + middleware
  → src/Routes/web.php hoặc src/Routes/admin.php
  → Controller
  → Repository/Mailer
  → View + layout/partials
```

## Routes

| Method | Path | Access |
| --- | --- | --- |
| `GET` | `/` | Public; form name/email |
| `POST` | `/` | Public; CSRF, JSON cho fetch hoặc redirect khi POST thường |
| `GET` | `/register` | Redirect tương thích về `/` |
| `GET`, `POST` | `/contact` | Public; POST có CSRF và SMTP |
| `GET` | `/admin/login` | Public |
| `POST` | `/admin/login` | CSRF |
| `POST` | `/admin/logout` | Auth + CSRF |
| `GET` | `/admin` | Auth |
| `GET`, `POST` | `/admin/participants/create` | Auth; POST thêm CSRF |
| `GET`, `POST` | `/admin/participants/edit?id={id}` | Auth; POST thêm CSRF |
| `POST` | `/admin/participants/delete` | Auth + CSRF |

Unknown path trả `404`; đúng path nhưng sai HTTP method trả `405`; lỗi boot/database/view/runtime ở entrypoint trả `503` an toàn. CSRF lỗi trả `419` và không chạy handler. Public registration dùng vanilla JavaScript fetch, không có frontend dependency.

## Configuration

Copy `.env.example` thành `.env`; web entrypoint sẽ từ chối khởi động nếu file này thiếu. System environment variables được ưu tiên hơn giá trị trong file. Các key gồm `APP_*`, `DB_*`, `ADMIN_*` và `MAIL_*`; bảng đầy đủ, cách tạo `ADMIN_PASSWORD_HASH`, quyền SQLite và cấu hình SMTP nằm trong [docs/SETUP.md](docs/SETUP.md).

## Documentation

- [Kiến trúc](docs/ARCHITECTURE.md)
- [Setup, environment, migration, backup và rollback](docs/SETUP.md)
- [Hướng dẫn admin](docs/ADMIN.md)
- [Deploy Nginx + PHP-FPM trên VPS](docs/DEPLOY_NGINX.md)
- [Lịch sử thay đổi và bằng chứng kiểm tra](CHANGELOG.md)

## Verification

```bash
find src bin public tests -type f -name '*.php' -print0 | xargs -0 -n1 php -l
php tests/smoke.php
php -d zend.assertions=-1 tests/smoke.php
composer validate
git diff --check
```

`git diff --check` covers tracked changes only; inspect untracked files separately before the first commit.

Các lệnh trên kiểm tra local/static flow và SQLite tạm. Chưa có bằng chứng từ SMTP provider thật, browser thật, PHP-FPM/Nginx thật, VPS, DNS, HTTPS certificate hoặc production backup restore.
