# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Stack

delegated: plain PHP 8.1+, Composer, SQLite/PDO, server-rendered HTML/CSS, and Nginx with PHP-FPM.

## Users

- Public visitors who register their participation through a short form.
- An administrator who signs in and manages the participant list.

## Product Purpose

Provide a small, deployable participation-registration website: visitors submit their information, while the administrator can view, create, edit, and delete participant records.

## Positioning

The product is intentionally small and dependency-light: plain PHP with a clear route/controller/view structure, environment-based configuration, and an SQLite data store that is easy to host on a VPS.

## Operating Context

- Public registration happens at `/`; `/register` is a compatibility redirect.
- Admin access starts at `/admin/login` and is session-protected.
- The site is expected to run behind Nginx and PHP-FPM on a VPS.
- SMTP settings are supplied through `.env` for application email.

## Capabilities and Constraints

- Public registration creates participant records.
- Admin CRUD covers listing, creating, editing, and deleting participants.
- Admin routes use authentication and CSRF middleware.
- Configuration and secrets are read from `.env`; `.env` is never committed.
- The app keeps a shared layout and partials for public and admin pages.
- 404 and 503 responses have dedicated pages.
- No framework or ORM is required.

## Brand Commitments

- Friendly, clear, trustworthy, and practical.
- Vietnamese UI copy unless a technical/configuration value requires English.

## Evidence on Hand

- No logo, brand assets, or approved visual references were supplied.
- Product copy and participant fields remain authorable within the requested workflow.

## Product Principles

- Registration should be short and understandable.
- Admin work should be scannable and safe for destructive actions.
- Configuration failures should be diagnosable without exposing secrets.
- The application should remain easy to host and inspect.

## Accessibility & Inclusion

- Use semantic labels, visible focus states, keyboard-accessible controls, and responsive layouts.
- Error and success states must be announced with appropriate status/alert semantics.
