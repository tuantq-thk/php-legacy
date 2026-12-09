# Index Registration SPA-Like Refactor Plan

> Historical implementation record. The current bootstrap path is `bootstrap/app.php`.

**Goal:** Make `/` a simple name/email registration screen with vanilla-JS submit behavior, split route registration and controller namespaces, and document Mailtrap configuration.

**Architecture:** `public/index.php` only boots dependencies and delegates route registration to `src/Routes/web.php` and `src/Routes/admin.php`. User controllers live under `App\\Controllers\\User`, admin controllers under `App\\Controllers\\Admin`; the registration controller returns JSON for fetch requests and HTML/redirect behavior for normal requests.

**Constraints:** Plain PHP, no frontend framework, no new runtime dependency, keep auth/CSRF/CRUD, preserve `/register` as a compatibility redirect, and reduce the public registration fields to `name` and `email`.

- [x] Move controllers into `Admin` and `User` namespaces and update autoload/routes.
- [x] Split public/admin route registration out of `public/index.php`.
- [x] Make `/` the name/email registration screen with vanilla fetch and accessible status feedback.
- [x] Simplify participant input/views/docs/tests to name and email while retaining admin CRUD.
- [x] Add Mailtrap `.env.example` defaults/docs and update changelog.
- [x] Run lint, smoke tests, Composer validation, and UI detector.
