# Pulse CS

A customer-success and product-operations platform built with Laravel. Track
customer accounts and health, manage a product backlog through sprints, plan a
roadmap, and generate delivery reports — all in one workspace, behind login with
role-based access.

Originally prototyped in Lovable, then rebuilt from the ground up as a
database-backed Laravel application.

## Features

- **Customer Success** — accounts with health/ARR/renewal, tasks, alerts (with a
  live notifications bell), and playbooks.
- **Software Development** — a 39-item backlog, sprints with burndown/burnup and
  review/retro, a 7-tab roadmap (objectives, themes, releases, milestones,
  portfolio) with full create/edit/delete, metrics, and 9 report types.
- **Team & roles** — manage users, roles, and linked accounts (admin only).
- **Reports** — every tab exports to CSV and PDF.
- **Auth & access** — manual authentication; role-based access (`admin`, `csm`,
  `customer`) gates pages, hides nav links, and shows a friendly 403.

## Stack

Laravel 13 · PHP 8.3+ · Blade + Tailwind CSS v4 (Vite) · SQLite · DomPDF.
No Livewire, Inertia, or JS framework — pages use query strings and native
`<dialog>` modals.

## Getting started

```bash
git clone https://github.com/viviank272/pulse-cs.git
cd pulse-cs
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
```

Then run **two** processes:

```bash
npm run dev          # Vite — must stay running
```

and serve the app. This project uses **Laravel Herd** (a `.test` domain), not
`php artisan serve`. If you don't use Herd, `php artisan serve` works too — just
keep `npm run dev` running alongside so Vite assets resolve.

The database (`database/database.sqlite`) is not committed, so `migrate --seed`
is required on a fresh clone.

## Logging in

Seeded users all use the password **`password`**. Roles are `admin`, `csm`, and
`customer`:

- **admin** — full access, including Team & roles.
- **csm** — the whole working app except Team & roles.
- **customer** — Dashboard only.

New self-registered users are created as **customer** and can be elevated by an
admin from the Team page.

## Documentation

See [`docs/PULSE-CS.md`](docs/PULSE-CS.md) for the full architecture, database
schema, route map, authorization model, and page-by-page reference.

## Project layout

```
app/Http/Controllers   one controller per area
app/Http/Middleware     EnsureUserHasRole (the `role` middleware)
app/Models              Eloquent models with relationships/scopes/accessors
app/Providers           AppServiceProvider (notifications view composer)
database/migrations     schema
database/seeders        demo data (users, accounts, backlog, roadmap, …)
resources/views         Blade views + layouts/app.blade.php + errors/403
routes/web.php          routes grouped by role
```