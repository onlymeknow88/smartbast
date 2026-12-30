# SMART BAST/BAPP — Public Demo

Digital vendor handover document system for mining site operations —
replacing manual, paper-based BAST (Berita Acara Serah Terima) and BAPP
(Berita Acara Pemeriksaan Pekerjaan) processes with a validated,
multi-tier approval workflow.

> **Sanitized demo.** This repository is a cleaned-up demo/portfolio
> version with fictional data only. Company branding, internal hosts,
> credentials, and real vendor/user data have been removed or replaced
> with demo equivalents. The production system and its source remain
> private.

## The problem

Vendor handover documents were prepared and approved manually, which
made them slow to verify, hard to trace, and prone to mismatches
against purchase orders and bills of quantities.

## Features

- **Digital handover documents** — BAST/BAPP creation and management
  in a web application, replacing hardcopy forms
- **PO/BOQ validation** — document line items validated against
  purchase order and bill-of-quantities data before approval
- **Multi-tier approval workflow** — structured approval routing
  between internal PICs and vendor representatives, with an audit
  trail of who approved what and when
- **Bilingual PDF generation** — official documents generated as
  ready-to-sign PDFs in Indonesian and English
- **QR certificate verification** — each issued document carries a QR
  code so its authenticity can be verified without accessing the
  internal system
- **Vendor/project management** — vendor accounts, projects, and
  document monitoring dashboards

## Tech stack

Laravel · React · Inertia · MySQL (SQLite for local demo) ·
Microsoft Azure (production) · Tailwind CSS · Vite

## Architecture overview

- `app/` — core application: controllers (web, admin, API), models,
  services (approval, SharePoint/Office 365 integration, OTP MFA,
  PDF/QR generation), observers, and helpers
- `Modules/ProjectVendor/` — modular vendor/project domain: its own
  controllers, services, routes, and React pages
- `resources/js/` — React + Inertia frontend pages and components
- `resources/views/` — Blade templates for PDF documents and emails
- `database/` — migrations, factories, and seeders with fictional
  demo data
- `tests/` — PHPUnit unit/feature tests

External integrations (SharePoint/Office 365, Power Automate flows)
are pointed at placeholder `example.com` endpoints in this demo and
must be configured via environment variables for any real deployment.

## Getting started

Requirements: PHP 8.2+, Composer, Node.js 20+, npm.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm run dev
php artisan serve
```

The default `.env.example` uses SQLite for a zero-config local demo;
switch `DB_CONNECTION` to `mysql` and fill in the `DB_*` values to use
MySQL instead.

## Demo account

Seeded by `AdminUserSeeder` (run it explicitly if needed:
`php artisan db:seed --class=AdminUserSeeder`):

- Username: `admin`
- Email: `admin@example.com`
- Password: value of `DEMO_ADMIN_PASSWORD` in `.env`
  (default in `.env.example`: `demo-password-change-me`)

Change these before any real deployment. All seeded vendors,
projects, and documents are fictional.

## Screenshots

Coming soon — screenshots will be added with all company and vendor
data redacted.

## License

[MIT](LICENSE) © 2026 Fadjri Wivindi

---

Part of my portfolio: [github.com/onlymeknow88](https://github.com/onlymeknow88) ·
[ayah2ngoding.my.id](https://ayah2ngoding.my.id)
