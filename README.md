# ShareShelf

**A community platform for lending and borrowing things you only need now and then.**
Web Engineering semester project: Laravel 12 (PHP) · Eloquent ORM · MySQL or SQLite · Blade + Bootstrap 5.

Members list items they own, browse what neighbours share, request pickup and return dates, and track every loan from *pending* to *returned*. Administrators manage members, listings, reports and categories.

Everything used here is free and open source. There are no paid services, API keys or credits.

---

## 1. Quick start

You need **PHP 8.2+** (with the `sqlite3`/`pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`, `gd` extensions) and **Composer**. XAMPP, Laragon, Herd, or any plain PHP install works.

```bash
# macOS / Linux / WSL / Git Bash
./setup.sh

# Windows (Command Prompt or PowerShell)
setup.bat
```

The script downloads the Laravel framework around the ShareShelf code, creates `.env`, generates the app key, builds the database, loads demo data and links the uploads folder. Then:

```bash
php artisan serve
```

Open <http://localhost:8000>.

| Role | Email | Password |
|---|---|---|
| Administrator | `admin@shareshelf.test` | `password` |
| Member | `maryam@shareshelf.test` | `password` |
| Member | `zubia@shareshelf.test`, `moin@shareshelf.test`, `asma@shareshelf.test` | `password` |

Demo accounts exist only when `APP_ENV=local`.

> The page uses Bootstrap, Bootstrap Icons and Google Fonts from free public CDNs, so the browser needs internet access for the styling to load.

### Using MySQL (as in the proposal)

1. Create an empty database: `CREATE DATABASE shareshelf CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`
2. In `.env`, comment out `DB_CONNECTION=sqlite` and uncomment the MySQL block (set `DB_USERNAME` / `DB_PASSWORD`).
3. `php artisan migrate:fresh --seed`

No code changes are needed: all queries go through Eloquent, and the migrations are portable.

### Manual setup (if you prefer not to use the script)

```bash
composer create-project laravel/laravel:^12.0 shareshelf-app
# copy everything from this folder on top of shareshelf-app/ (overwrite when asked)
cd shareshelf-app
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve
```

---

## 2. Features (from the proposal)

| Proposal feature | Where it lives |
|---|---|
| User registration and login, profile | `Auth/RegisterController`, `Auth/LoginController`, `ProfileController` |
| Item listing: name, description, category, photo, condition, availability | `ItemController`, `ItemRequest`, `items/_form.blade.php` |
| Browse and search by name or category | `ItemController@index`, `Item::scopeSearch`, `items/index.blade.php` |
| Borrowing requests with pickup and return dates | `BorrowingRequestController@store`, `StoreBorrowingRequest`, `BorrowingService::create` |
| Owner approves or rejects | `BorrowingRequestController@approve / reject`, `BorrowingService` |
| Status: pending → approved → active → returned (or rejected) | `RequestStatus` enum, `BorrowingService` |
| My items and My borrowings dashboards | `items.mine`, `borrowings.index`, `requests.received`, `dashboard` |
| Admin: users, listings, reported content | `Admin/*` controllers, `reports` table |

Small additions that support the workflow: a borrower can **cancel** a request before pickup, admins manage **categories**, overdue loans are flagged, and contact details are revealed only after approval.

### Borrowing rules (enforced in `BorrowingService`)

- You cannot borrow your own item, or one that is paused or hidden.
- Pickup cannot be in the past; return must be on or after pickup; at most 30 days per loan.
- One open request per borrower per item.
- Dates cannot overlap an **approved or active** booking of the same item.
- Approving a request automatically declines other pending requests whose dates overlap it.
- Only the owner can approve, reject, mark picked up, or mark returned. Only the borrower can cancel.
- Invalid status changes (for example "returned" on a pending request) are refused with a clear message.

---

## 3. How it maps to the Web Engineering requirements

| Requirement | Implementation |
|---|---|
| Website planning and requirements | Proposal document; this README; feature table above |
| Responsive frontend | Bootstrap 5.3 grid, custom design system in `public/css/shareshelf.css`, light and dark themes, mobile-first layout |
| Laravel backend and routing | `routes/web.php` (named routes, route groups, middleware, model binding, numeric route patterns) |
| MVC | Models in `app/Models`, Controllers in `app/Http/Controllers`, Blade views in `resources/views` |
| Design patterns | **Service layer** (`BorrowingService`), **Policies** (`ItemPolicy`, `BorrowingRequestPolicy`), **Form Requests**, **Enum** for status, query **scopes** |
| Database and CRUD | Migrations in `database/migrations`; Eloquent relationships; full CRUD for items, categories, users, reports |
| Authentication, sessions, authorization | Session guard, "remember me", password hashing (`hashed` cast), policies, `EnsureUserIsAdmin` and `EnsureAccountIsActive` middleware |
| Validation and web security | Server-side validation everywhere, CSRF on every form, escaped Blade output, mass-assignment protection (`role` and `is_suspended` are not fillable), login throttling, session regeneration, upload type and size checks, no raw SQL |
| Testing, debugging, error handling | 77 PHPUnit feature tests, custom 403/404/419/429/500/503 pages, user-friendly domain errors |
| Deployment and maintenance | `DEPLOYMENT.md` |

### Database

```
users ──< items >── categories
  │         │
  │         └──< borrowing_requests >── users (borrower)
  │         └──< reports >── users (reporter)
```

- **users**: name, email, password, phone, neighbourhood, bio, role (`user` | `admin`), is_suspended
- **categories**: name, slug, icon, colour
- **items**: owner, category, title, description, item_condition, photo_path, is_available, is_hidden (admin moderation)
- **borrowing_requests**: item, borrower, pickup_date, return_date, message, status, owner_response, approved_at, picked_up_at, returned_at
- **reports**: item, reporter, reason, details, status (`open` | `resolved` | `dismissed`), resolved_by, resolved_at

---

## 4. Running the tests

```bash
php artisan test
```

Tests run against an in-memory SQLite database and never touch your real data. They cover registration and login, suspended accounts, item CRUD with photo upload, search and filters, authorization (403 for non-owners), the whole borrowing lifecycle, date rules and overlaps, admin moderation, and profile changes.

## 5. Project layout

```
app/
  Console/Commands/MakeAdmin.php        php artisan shareshelf:make-admin <email>
  Enums/RequestStatus.php
  Http/Controllers/                     public + member controllers
  Http/Controllers/Admin/               admin controllers
  Http/Middleware/                      admin + suspended-account checks
  Http/Requests/                        ItemRequest, StoreBorrowingRequest
  Models/                               User, Item, Category, BorrowingRequest, Report
  Policies/                             ItemPolicy, BorrowingRequestPolicy
  Services/BorrowingService.php         all borrowing rules
database/{migrations,factories,seeders}
resources/views/                        layouts, partials, pages, errors
public/{css,js}                         design system and small vanilla-JS helpers
routes/web.php
tests/Feature/                          PHPUnit tests
```

## 6. Useful commands

| Command | What it does |
|---|---|
| `php artisan serve` | Start the dev server |
| `php artisan migrate:fresh --seed` | Rebuild the database with demo data (destroys existing data) |
| `php artisan shareshelf:make-admin you@example.com` | Promote an existing user to administrator |
| `php artisan test` | Run the test suite |
| `php artisan route:list` | See every route |

## 7. Troubleshooting

- **Photos do not show:** run `php artisan storage:link` once.
- **"could not find driver":** enable `pdo_sqlite` (or `pdo_mysql`) in `php.ini`.
- **Styling looks plain:** the browser is offline, so the CDN assets cannot load.
- **Port in use:** `php artisan serve --port=8080`.
- **Tests fail on image upload:** enable the `gd` extension in `php.ini`.
