# AquaTrack — IoT pH Monitoring and Inventory Management (Laravel)

For Philzen Water Refilling Station. This package is an **overlay**: it contains every application file (migrations, models, controllers, services, routes, Blade views, CSS/JS, seeders, ESP32 firmware, docs) and is copied on top of a fresh Laravel project.

> Not yet run against a live Laravel install by the author of this package (no PHP in the build environment). Follow the steps below; if `php artisan` reports an error, send me the message and I will fix the file.

## 1. Requirements
XAMPP (PHP 8.2+, MySQL/MariaDB, phpMyAdmin), Composer, VS Code, an ESP32 + PH-4502C + pH probe + buffer solutions (pH 4.01 / 6.86).

## 2. Install
```bash
# 1) create a fresh Laravel project (Laravel 11 or 12)
composer create-project laravel/laravel aquatrack
cd aquatrack

# 2) copy this overlay on top of it (answer "yes" to overwrite).
#    It replaces: bootstrap/app.php, routes/*.php, app/Models/User.php,
#    app/Providers/AppServiceProvider.php, database/seeders/DatabaseSeeder.php,
#    and the default users migration (0001_01_01_000000_create_users_table.php).

# 3) create the database in phpMyAdmin:  aquatrack  (utf8mb4_unicode_ci), then edit .env:
#    DB_CONNECTION=mysql
#    DB_HOST=127.0.0.1
#    DB_PORT=3306
#    DB_DATABASE=aquatrack
#    DB_USERNAME=root
#    DB_PASSWORD=
#    APP_TIMEZONE stays UTC (storage). Display time is Asia/Manila: APP_DISPLAY_TZ=Asia/Manila
#    MAIL_MAILER=log        (development verification codes appear in storage/logs/laravel.log)
#    GOOGLE_CLIENT_ID=      (optional; configure Google OAuth to enable Google sign-in)
#    GOOGLE_CLIENT_SECRET=
#    GOOGLE_REDIRECT_URI="${APP_URL}/auth/google/callback"
#    AQUATRACK_ADMIN_PASSWORD=admin123        (optional: choose a different initial password)

php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve --host=0.0.0.0        # LAN access so the ESP32 can reach it
php artisan schedule:work               # second terminal: offline-sensor / stock / inspection alert checks
```
When upgrading an older install, the sensor migration keeps the original readings table as `readings_legacy_archive` and copies its records into the current schema.
`migrate --seed` creates the owner account and prints the **ESP32 device token once** — copy it.
Delete Laravel's sample tests in `tests/` (they do not know about the login redirect).

Email verification codes expire after 10 minutes and are rate-limited. Configure a real SMTP/mail provider before using registration and password recovery outside development. For Google sign-in, create a Google OAuth web client and add the exact callback generated from `APP_URL` (for XAMPP at `http://localhost/aquatrack/public`, this is `http://localhost/aquatrack/public/auth/google/callback`) as an authorized redirect URI; use the client ID and secret from that same client in `.env` (never commit them). Google sign-in is for existing active AquaTrack accounts with a matching verified email; new accounts still use email OTP and admin approval.

Optional demo data (sample users, items, containers, 24 h of readings): `php artisan db:seed --class=DemoSeeder`.

Focused non-IoT order and container test data: `php artisan db:seed --class=SampleOperationsSeeder`. The seeder prints a generated test-customer password the first time it creates that account.

**Local administrator login:** username `admin`, password `admin123` (or the value of `AQUATRACK_ADMIN_PASSWORD` when seeding a fresh database). The `staff` and `driver` accounts created by `DatabaseSeeder` use `AQUATRACK_STAFF_PASSWORD` / `AQUATRACK_DRIVER_PASSWORD` or the defaults `Staff!2026` / `Driver!2026`; both must change their password on first login. Passwords for accounts already created in the database cannot be read back because only password hashes are stored.

## 3. Roles
Permissions live in **one file**: `config/permissions.php` (role → abilities). Routes use `can:<ability>` middleware and Blade uses `@can`, so the backend enforces it, not just the menu.

| Area | Admin / Owner | Manager | Staff | Driver |
|---|:-:|:-:|:-:|:-:|
| Dashboard | yes | yes | yes (no pH cards) | dedicated delivery dashboard |
| pH monitoring & history | yes | yes | no | no |
| Alerts: view / acknowledge+resolve | yes / yes | yes / yes | own types / no | no |
| Inventory view / manage / stock moves | yes | yes | view + stock moves | no |
| Containers view / manage / inspections | yes | yes | view + inspections | scan QR; toggle available/in use |
| Staff attendance | report | report | own check-in/out + history | no |
| Orders | full | manage | process status | scan QR; complete/retry delivery |
| Reports | all | operational | no | no |
| Audit log | yes | yes | no | no |
| Users, settings, devices, negative-stock exception | yes | no | no | no |

## 4. Connect the ESP32
The configured local setup now uses **USB serial on COM5**, with a PC bridge forwarding real sensor reports to the existing Laravel API. It does not require changes to the PLDT Wi-Fi or laptop hotspot. Start/restart instructions: `docs/USB_BRIDGE.md`.

For an optional direct Wi-Fi setup:
1. Read `docs/HARDWARE.md` (voltage divider is required: the module can output up to 5 V, the ESP32 ADC takes 3.3 V max).
2. Follow `docs/PLATFORMIO.md` to open the `firmware` folder in PlatformIO and configure `firmware/config.local.h` with Wi-Fi, your PC's LAN API URL, and the device ID/token from Settings.
3. Calibrate with buffers, enter the measured calibration values, and set `AQUATRACK_CALIBRATED` to `true`. Before calibration, firmware sends raw voltage and a sensor error with null pH.
4. Build and upload, then check Serial Monitor for HTTP 201. Readings appear within a minute on **pH monitoring**. API reference: `docs/API.md`. The Arduino IDE entry point uses the same firmware.

## 5. How the main rules work
* **pH status** from thresholds in *Settings* (defaults 6.5–8.5 are placeholders, **not official standards**). Missing/impossible values become *Invalid reading*; sensor faults become *Sensor error* — never "safe".
* **Alerts** are de-duplicated: while an alert is open, repeats only increase a counter. When the value returns to range (or stock is replenished, inspection done, device reports again) the alert is auto-resolved. `aquatrack:check` (scheduled every 5 min) raises offline-sensor, overdue-inspection and replacement alerts.
* **Inventory**: quantity only changes through stock movements, each written to a ledger inside a DB transaction with row locking. Negative stock is refused unless the owner ticks the exception. Items with history are archived, not deleted.
* **Containers**: inspections and maintenance are append-only history; retiring a container keeps everything.
* **Users**: nobody can change their own role/status; the last active owner cannot be demoted or deactivated; temporary passwords are shown once and never logged.
* **Attendance**: staff can record their time in and time out and view only their own history; managers and admins can filter staff attendance by date and download a CSV report.
* **Audit log**: logins, failed logins, user/role changes, profile/password changes, attendance, inventory & stock, inspections, alerts, settings, devices. Passwords and tokens are never recorded.
* **Time**: stored in UTC, displayed in Asia/Manila.

## 6. File map
```
bootstrap/app.php            routes (web/api/console)       config/aquatrack.php, config/permissions.php
app/Models/*                 app/Http/Controllers/*         app/Http/Middleware/*
app/Services/*  (classifier, alerts, stock ledger, ingest, dashboard, reports)
app/Support/*   (Setting, Fmt, Audit, Csv)                  app/Console/Commands/CheckSystem.php
database/migrations/*        database/seeders/*             resources/views/**  public/css, public/js
firmware/aquatrack_esp32.ino docs/HARDWARE.md docs/API.md
```

## 7. Before real use
Change all temporary passwords, set `APP_ENV=production`, `APP_DEBUG=false`, enable HTTPS with a valid certificate, set `FORCE_HTTPS=true` and `SESSION_SECURE_COOKIE=true` only when the server/proxy correctly reports HTTPS, configure real mail for password resets, back up the database, and confirm the pH limits and testing obligations with the proper regulator. Sensor readings do not certify water as potable.

## 8. Privacy and checkout setup
* Before accepting public accounts or orders, enter the real legal operator name, business address, privacy contact email, station contact, and delivery fee in **Settings**. Policy pages explicitly show when these details are missing.
* Public privacy, terms, refund, and cookie pages use conservative draft wording, not jurisdiction-specific legal advice. Review them for the actual country and business before launch.
* Registration requires Terms, Privacy, and age/guardian acknowledgements. The app does not collect date of birth. Account deletion is available to customers; order totals/items remain while customer identity/contact details are anonymized.
* No marketing email subscription exists, so verification emails are transactional and are not given a marketing unsubscribe link. No analytics or advertising cookies are enabled. Google Fonts and CDN-hosted UI libraries still make third-party requests; the cookie policy discloses this.
* The delivery fee is configured by the station, shown before submission, and stored with each order. No payment gateway or billable cloud API is configured, so a provider spend cap cannot be set here; API devices are rate-limited.
* `.env` and other environment files are ignored by Git; commit only `.env.example`. The CORS allowlist is empty by default. If a browser API client needs cross-origin access, list only its trusted origins in `CORS_ALLOWED_ORIGINS`.
