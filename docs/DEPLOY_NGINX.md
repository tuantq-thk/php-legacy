# Deploy on VPS with Nginx and PHP-FPM

This is a pasteable baseline. Replace every `<PLACEHOLDER>` before enabling it.

## 1. Files and permissions

Deploy the repository to `<APP_ROOT>`, install dependencies, create `.env`, and migrate as the deploy user:

```bash
cd <APP_ROOT>
composer install --no-dev --optimize-autoloader
cp .env.example .env
chmod 640 .env
php bin/migrate.php
chmod 750 database
chmod 640 database/app.sqlite
```

The PHP-FPM user must be able to read `.env` and read/write the SQLite file and its parent directory. The Nginx user only needs to read files under `public/`; it must not receive a separate permission path to `.env` or the database unless your PHP-FPM user model requires it. Confirm the actual users on the VPS before changing ownership.

## 2. Nginx server block

Save as `/etc/nginx/sites-available/<DOMAIN>`:

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name <DOMAIN> www.<DOMAIN>;

    root <APP_ROOT>/public;
    index index.php;

    location ^~ /.well-known/acme-challenge/ {
        try_files $uri =404;
    }

    # Keep secrets, source, vendor and SQLite outside the web root.
    location ~ /\. {
        deny all;
    }

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        try_files $uri =404;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_param DOCUMENT_ROOT $document_root;
        fastcgi_pass unix:<PHP_FPM_SOCKET>;
    }

    location ~* \.(?:css|js|svg|png|jpg|jpeg|gif|ico|webp)$ {
        try_files $uri =404;
        expires 7d;
        add_header Cache-Control "public";
    }
}
```

Typical socket placeholders look like `/run/php/php8.2-fpm.sock`, but use the socket installed on the VPS. Test before reload:

```bash
sudo nginx -t
sudo systemctl reload nginx
```

## 3. HTTPS

Point DNS at the VPS, verify port 80 is reachable, then use Certbot or the provider's managed certificate to obtain a certificate. Use this complete pair of server blocks after replacing the certificate paths:

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name <DOMAIN> www.<DOMAIN>;

    location ^~ /.well-known/acme-challenge/ {
        root <ACME_WEBROOT>;
        try_files $uri =404;
    }

    return 301 https://<DOMAIN>$request_uri;
}

server {
    listen 443 ssl;
    listen [::]:443 ssl;
    server_name <DOMAIN> www.<DOMAIN>;

    root <APP_ROOT>/public;
    index index.php;

    ssl_certificate <FULLCHAIN_CERT_PATH>;
    ssl_certificate_key <PRIVATE_KEY_PATH>;

    location ^~ /.well-known/acme-challenge/ {
        root <ACME_WEBROOT>;
        try_files $uri =404;
    }

    location ~ /\. {
        deny all;
    }

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        try_files $uri =404;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_param DOCUMENT_ROOT $document_root;
        fastcgi_pass unix:<PHP_FPM_SOCKET>;
    }

    location ~* \.(?:css|js|svg|png|jpg|jpeg|gif|ico|webp)$ {
        try_files $uri =404;
        expires 7d;
        add_header Cache-Control "public";
    }
}
```

Use the same `<ACME_WEBROOT>` for Certbot's webroot challenge, or replace these locations with the provider's certificate automation. Ensure the application is reached through HTTPS so the session cookie gets its `secure` flag. Application links and asset URLs remain root-relative.

## 4. Release checklist

```bash
cd <APP_ROOT>
php -v
php -m | grep -E 'mbstring|openssl|PDO|pdo_sqlite'
composer validate
php bin/migrate.php
php tests/smoke.php
sudo nginx -t
```

Check `/`, the `/register` compatibility redirect, `/admin/login`, an unknown URL, and a deliberately unavailable dependency in a controlled maintenance test. Restore the previous release and SQLite backup if the release fails; see `docs/SETUP.md`.

## Verification boundary

The configuration above is a deployment template, not evidence that this repository has been deployed. This checkout has not verified a real VPS, DNS, certificate, PHP-FPM socket, Nginx reload, filesystem ownership, HTTPS proxy behavior, or SMTP delivery.
