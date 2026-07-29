# Pulse CS

A customer-success and product-operations platform built with Laravel. Track customer accounts and health, manage a product backlog through sprints, plan a roadmap, and generate delivery reports — all in one workspace.

Originally prototyped in Lovable, then rebuilt from the ground up as a database-backed Laravel application.

## Features

**Customer success**
- Account portfolio with health scores, ARR, and renewal tracking
- Task management with account links and status flow
- Risk and renewal alerts with severity levels
- Reusable playbooks with ordered steps

**Software development**
- Product backlog with types, priorities, story points, and epic/feature hierarchy
- Sprint planning with burndown and burnup charts, review and retrospective boards
- Product roadmap: objectives, themes, releases, and milestones with a timeline/Gantt view
- Delivery metrics dashboard

**Reporting**
- Nine report types: sprint, product progress, release, velocity, team workload, backlog aging, technical debt, roadmap, and executive summary
- CSV and PDF export on every report

**Team**
- User roles (admin, CSM, customer) with a many-to-many role system
- Per-user linked accounts

## Stack

- Laravel 13
- Blade + Tailwind CSS v4 (via Vite)
- SQLite
- barryvdh/laravel-dompdf for PDF export

## Getting started

Requires PHP 8.4+, Composer, and Node.js.

```bash
# Clone and enter the project
git clone https://github.com/viviank272/pulse-cs.git
cd pulse-cs

# Install dependencies
composer install
npm install

# Set up the environment
cp .env.example .env
php artisan key:generate

# Create and seed the database
php artisan migrate --seed

# Build front-end assets
npm run build
```

## Running locally

In two terminals:

```bash
php artisan serve   # http://127.0.0.1:8000
npm run dev         # asset watcher
```

## Seeded data

The seeders populate the app with sample accounts, a full backlog, several sprints, a roadmap, and a small team. Seeded users share the password for local testing.