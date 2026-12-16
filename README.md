<div align="center">
  <img src="public/assets/svg/pencari-kos.svg" alt="PUSATKOS Illustration" width="96" />
  <h1>PUSATKOS</h1>
  <p><strong>Integrated Boarding House Marketplace &amp; Property Management Platform</strong></p>
  <p>
    <a href="#project-overview">Overview</a> ·
    <a href="#features">Features</a> ·
    <a href="#tech-stack">Tech Stack</a> ·
    <a href="#screenshots">Screenshots</a> ·
    <a href="#installation">Installation</a> ·
    <a href="#testing">Testing</a>
  </p>
</div>

---

## Project Overview

**PUSATKOS** is an integrated boarding house (*kos*) marketplace and property management web platform built with **Laravel 12**. It serves **Public Visitors / Members (Tenants)**, **Property Owners**, and **Superadmins** with room-level inventory anti-double-booking, private-disk manual payment verification, Midtrans Snap integration, Google OAuth 2.0, tenant surveys, maintenance complaints, lease extensions, internal messaging, and superadmin listing moderation.

---

## Features

- **Property Discovery & Persistence:** Filterable boarding house search (`/kos`), detailed room availability views (`/kos/{slug}`), persistent favorites, printable property view, and verified reviews (restricted to tenants with paid bookings).
- **Authentication & Security:** Role-separated Member and Owner flows, Google OAuth 2.0 (`laravel/socialite`), 60-minute password reset tokens with user enumeration protection, and role/prefix middleware enforcement.
- **Anti-Double-Booking & Payments:** Room-specific reservation lifecycle, private transfer proof uploads stored outside `public/` (`storage/app/payments`) served via authorized controller routes, manual payment confirmation/rejection wrapped in `DB::transaction`, and signature-verified idempotent Midtrans webhooks (`/webhook/payment`).
- **Tenant Operations:** Survey scheduling (`/member/survei`), facility complaint tickets (`/member/komplain`), duplicate-safe lease extension requests (`/member/perpanjangan`), invoices, internal chat, and notifications.
- **Owner & Superadmin Consoles:** Owner dashboard (`/owner`) with occupancy and revenue stats, property & individual room CRUD, payment verification, survey/complaint/extension workflows, and a Superadmin moderation console (`/admin`) to review new listings before public visibility.

---

## Tech Stack

| Layer | Technology |
| :--- | :--- |
| **Backend & Framework** | Laravel `^12.0` · PHP `^8.2` |
| **Frontend & Templating** | Blade Templates · Bootstrap 4 · FontAwesome · JavaScript (ES6+) |
| **Integrations** | Google OAuth 2.0 (`laravel/socialite` `^5.31`) · Midtrans Payment Gateway · SMTP / Log Mailer |
| **Database** | MySQL `8.0+` / MariaDB / PostgreSQL / SQLite |
| **Testing & Tooling** | PHPUnit `^11.0` · Laravel Pint · Mockery · Faker |

---

## Screenshots

| Boarding House Explorer (`/kos`) | Role-Aware Login (`/login`) |
| :---: | :---: |
| ![PUSATKOS Explorer](docs/screenshots/kos-list.png) | ![PUSATKOS Login](docs/screenshots/login.png) |

| Owner Dashboard (`/owner`) |
| :---: |
| ![PUSATKOS Owner Dashboard](docs/screenshots/owner-dashboard.png) |

---

## Installation

### Prerequisites

- PHP `8.2+` (with `pdo_mysql` / `pdo_sqlite`, `mbstring`, `openssl`)
- Composer `2.x`

### Local Setup

```powershell
git clone https://github.com/briandicky09/PUSATKOS.git
cd PUSATKOS
composer install
cp .env.example .env
php artisan key:generate
```

Configure `.env` for MySQL (`DB_DATABASE=pusatkos`) or SQLite (`DB_CONNECTION=sqlite` with `New-Item -ItemType File -Force database/database.sqlite`), then run migrations and seeders:

```powershell
php artisan migrate --seed
php artisan serve
```

Open `http://127.0.0.1:8000` in your browser.

---

## Environment Configuration

All variables are defined in [`.env.example`](.env.example):

| Variable | Description | Default / Example |
| :--- | :--- | :--- |
| `APP_NAME`, `APP_ENV`, `APP_URL`, `APP_TIMEZONE` | App identity, environment, URL, and timezone | `PUSATKOS`, `local`, `http://localhost:8000`, `Asia/Jakarta` |
| `APP_KEY` | Laravel encryption key (`php artisan key:generate`) | *(generated)* |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Primary database connection | `mysql`, `127.0.0.1`, `3306`, `pusatkos`, `root` |
| `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` | Session, cache, and queue drivers | `database` |
| `FILESYSTEM_DISK` | Private storage for manual transfer proofs | `local` |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` | SMTP or `log` mailer for password resets | `log`, `no-reply@pusatkos.id` |
| `PAYMENT_GATEWAY`, `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, `MIDTRANS_IS_PRODUCTION` | Payment mode (`manual` or `midtrans`) and keys | `manual`, `false` |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI` | Optional Google OAuth 2.0 credentials | `${APP_URL}/auth/google/callback` |

---

## Usage

### Key Routes

- **Public:** `/`, `/kos`, `/kos/{slug}`, `/tentang`, `/kontak`, `/artikel`, `/promo`
- **Member Area:** `/member`, `/member/kos`, `/member/favorit`, `/member/booking/*`, `/member/invoice/*`, `/member/survei`, `/member/komplain`, `/member/perpanjangan`, `/member/chat`
- **Owner Console:** `/owner`, `/owner/kos`, `/owner/kos/{slug}/rooms`, `/owner/bookings`, `/owner/payments/*`, `/owner/survei`, `/owner/komplain`, `/owner/perpanjangan`, `/owner/statistik`
- **Superadmin Console:** `/admin`

### Seeded Development Accounts (`DatabaseSeeder`)

| Role | Email | Password |
| :--- | :--- | :--- |
| **Superadmin** | `admin@pusatkos.id` | `password123` |
| **Owner** | `owner@pusatkos.id` | `password123` |
| **Member / Tenant** | `dewi@email.com` | `password123` |

---

## Testing

[`phpunit.xml`](phpunit.xml) configures SQLite at `database/testing.sqlite`. Ensure the file exists and is migrated before running the suite:

```powershell
New-Item -ItemType File -Force -Path database/testing.sqlite
$env:DB_CONNECTION="sqlite"; $env:DB_DATABASE="database/testing.sqlite"
php artisan migrate:fresh --seed --force
Remove-Item Env:\DB_CONNECTION, Env:\DB_DATABASE
php artisan test
```

**Observed result:** `Tests: 221 passed (769 assertions)`.

---

## Project Structure

```text
PUSATKOS/
├── app/
│   ├── Http/Controllers/       # Auth, Admin, Favorite, Kos, Member, OwnerKos, Chat, PaymentWebhook
│   ├── Http/Middleware/        # Role & EnsureMemberPrefix middleware
│   ├── Models/ & Policies/     # Kos, Room, Booking, Invoice, Payment, Favorite, Survey, Complaint
│   └── Services/               # PaymentGatewayService
├── database/
│   ├── migrations/             # Schema migrations (rooms, OAuth, favorites, surveys, extensions, etc.)
│   └── seeders/                # FacilitySeeder & idempotent DatabaseSeeder
├── docs/
│   ├── AUDIT_REPORT.md & REPAIR_PLAN.md
│   └── screenshots/            # Captured application screenshots
├── public/assets/              # CSS, Bootstrap 4, FontAwesome, SVG & property photos
├── resources/views/            # admin/, artikel/, auth/, chat/, home/, kos/, member/, owner/
├── routes/web.php              # Public, /member/*, /owner/*, /admin/* & /webhook/payment
├── tests/Feature/              # 221 PHPUnit tests across auth, RBAC, payments & operations
└── composer.json
```

---

## Author

**Brian Dicky** — Informatics Student at UPN "Veteran" Jawa Timur  
- GitHub: [github.com/briandicky09](https://github.com/briandicky09)  
- LinkedIn: [linkedin.com/in/briandicky](https://www.linkedin.com/in/briandicky/)
