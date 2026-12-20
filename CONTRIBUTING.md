# Contributing to PUSATKOS

Thank you for your interest in contributing to **PUSATKOS**! Every bug fix, test improvement, and documentation update helps make the project better.

## Prerequisites

- PHP `8.2+` (with `pdo_sqlite`, `pdo_mysql`, `mbstring`, `openssl`, `xml`)
- Composer `2.x`

## Local Setup

1. Fork this repository and clone your fork:

   ```bash
   git clone https://github.com/<your-username>/PUSATKOS.git
   cd PUSATKOS
   ```

2. Install dependencies and configure your environment:

   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   ```

3. Run migrations and seeders (MySQL or SQLite):

   ```bash
   php artisan migrate --seed
   php artisan serve
   ```

## Running Tests

`phpunit.xml` is configured to use SQLite at `database/testing.sqlite`. Before running the suite on a fresh clone, create and migrate the test database:

```bash
touch database/testing.sqlite
DB_CONNECTION=sqlite DB_DATABASE=database/testing.sqlite php artisan migrate:fresh --seed --force
php artisan test
```

On Windows PowerShell:

```powershell
New-Item -ItemType File -Force -Path database/testing.sqlite
$env:DB_CONNECTION="sqlite"; $env:DB_DATABASE="database/testing.sqlite"
php artisan migrate:fresh --seed --force
Remove-Item Env:\DB_CONNECTION, Env:\DB_DATABASE
php artisan test
```

## Code Style

Format PHP changes using Laravel Pint before opening a pull request:

```bash
./vendor/bin/pint --test
```

## Submitting a Pull Request

1. Create a focused branch from `main` (e.g., `fix/room-booking-check` or `docs/update-setup`).
2. Keep pull requests small and focused on a single fix, feature, or improvement.
3. Add or update PHPUnit tests in `tests/Feature/` or `tests/Unit/` for any behavior changes.
4. Ensure `php artisan test` passes with zero failures before opening your PR.
5. Never commit `.env` files, API keys, passwords, or `database/*.sqlite`.
6. Write a clear PR description explaining what changed and how it was tested.
