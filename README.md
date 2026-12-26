# PH Hotelier

![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![License: MIT](https://img.shields.io/badge/License-MIT-f59e2d?style=flat-square)
![Currency: PHP](https://img.shields.io/badge/Currency-PHP%20(%E2%82%B1)-16243d?style=flat-square)
![Payments: Xendit](https://img.shields.io/badge/Payments-Xendit-0077FF?style=flat-square)

**PH Hotelier** (powered by **DevCarl CMS**) is a full-featured, Philippines-ready hotel booking and content management system built with PHP 8.2+, MySQL/MariaDB, and Bootstrap 5.

---

## Features

### Guest Front Office
- **Modern Floating Pill Navigation** with frosted glass styling, sticky scroll behavior, and responsive mobile drawer.
- **Full-Bleed Hero & Booking Bar** with custom 2-month range calendar picker (Flatpickr), `−  +` guest count steppers, and a 6-column child-age popover picker.
- **Rooms & Rate Plans** with a 2-column browse grid, even-height cards, circular amenity icons with hover label tooltips, and dynamic search results with real-time room count / occupancy steppers and AJAX pricing.
- **Philippines-Ready Address Auto-Fill** defaulting to **Philippines** with cascading **Country → Province/State → City/Municipality → Barangay/District** selection (bundled offline data in `locations.json` for 11 countries plus live PSGC API enrichment for Philippine cities and barangays).
- **Custom Floating Dropdowns** globally across booking extras, activities, filters, checkout, and **My Account** (with live search for long lists).
- **12-Hour Time Formatting** across check-in/check-out badges, activity sessions, checkout summaries, and confirmation emails.
- **Activities & Extras** booking with live cart totals, coupon codes, and a floating **Complete your booking** resume card.
- **Responsive 3-Column Blog Grid** with equal-height cards and lazy loading.
- **Customer Account Portal** (`/my-account`) for bookings, profile details, and saved addresses.

### Admin Backend
- **Modern Two-Pane Navigation** (icon rail + rounded submenu drawer) with a live **Theme Config** panel (4 color presets, Light/Dark mode, and menu layout toggle).
- **Rates Calendar** with color-coded availability pills, weekend pricing support, and custom month/date pickers.
- **Booking Planning Timeline** with horizontal scrolling across a 60-day default window.
- **Property & Time Pickers** with custom clock pickers for check-in / check-out hours.
- **Media Library, Pages, Menus, Widgets, Forms, E-mail Templates, and SEO** management.
- **English-Only, Philippine-Localized** defaults (`PHP / ₱`, `Asia/Manila`, `12% VAT`, configurable taxes).

### Payments
- **Xendit Invoices API v2** online payment integration with constant-time `X-Callback-Token` webhook verification.
- Offline payment options supported: **Pay on Arrival**, **Bank Transfer**, and **Check**.

---

## Requirements

- **PHP** `^8.2`
- **MySQL** or **MariaDB** (e.g., via XAMPP, Laragon, Docker, or native install)
- **Composer**
- **Required PHP Extensions** (from `composer.json`):
  - `curl`, `dom`, `fileinfo`, `gd`, `mbstring`, `openssl`, `pdo`, `pdo_mysql`
- **Recommended PHP Extension**:
  - `intl` (locale-aware date formatting)
- **Web Server**: Apache (`mod_rewrite` enabled for `.htaccess`), IIS (`web.config`), or PHP's built-in development server

---

## Installation

### 1. Clone the repository

```bash
git clone https://github.com/iitsCarl/PH-Hotelier.git
cd PH-Hotelier
```

### 2. Install PHP dependencies

```bash
composer install
```

### 3. Create a database

Create an empty UTF-8 database in MySQL or MariaDB (for example via phpMyAdmin or the CLI):

```sql
CREATE DATABASE hoteldatafiles CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 4. Start the application

#### Option A — XAMPP / Apache (Recommended)

1. Place the project folder inside your web root (e.g., `htdocs/ph-hotelier`), or configure a VirtualHost pointing to the project root.
2. Make sure `mod_rewrite` is enabled so `.htaccess` routes clean URLs properly.
3. Open your browser to `http://localhost/ph-hotelier/` (or your VirtualHost URL).

#### Option B — PHP Built-in Server (Local Development)

On **macOS with XAMPP MariaDB**, pass XAMPP's MySQL socket path if PHP CLI defaults to `/tmp/mysql.sock`:

```bash
php -d pdo_mysql.default_socket=/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock \
  -S 127.0.0.1:8080 \
  -t . \
  index.php
```

> **Note:** On local dev setups using PHP's built-in server, ensure static asset paths under `public/common/` and `extensions/multiresorts/public/` are routed appropriately (Apache with `.htaccess` handles this automatically).

### 5. Run the Setup Wizard (Required)

A fresh clone does **not** include `config/config.php` (it is ignored by `.gitignore` so local credentials are never exposed publicly). Opening the site URL in your browser launches the **Welcome to PH Hotelier** setup wizard automatically:

1. Enter your **database host**, **port** (`3306`), **database name**, **username**, and **password** (password is optional for local setups like XAMPP `root`).
2. Enter your **site details** and create your **administrator account**.
3. Submit to finish setup — the wizard imports `setup/db.sql`, creates your admin user, generates your local `config/config.php`, and queues the bundled `multiresorts` hotel booking extension.
4. Sign in at **`/admin/module=login`** to finish activating the `multiresorts` extension automatically on first login.

> **Note:** After installation is complete, you can remove or restrict access to the `setup/` directory on production servers.

> **Tip:** If you ever need to re-run the installer on a local checkout, back up or delete `config/config.php` and revisit the site URL.

### 6. Folder Permissions (Linux / Production)

Ensure your web server user can write to configuration, media, and cache/log locations as required:

```bash
chmod -R 775 config public/medias
```

---

## Xendit Payment Setup

1. Sign in to the admin panel and configure your **Xendit** keys in the Multiresorts payment settings:
   - **Secret API Key** (test or live key from your Xendit Dashboard)
   - **Callback / Webhook Verification Token**
2. In your **Xendit Dashboard → Settings → Callbacks**, point your Invoice webhook URL to:

   ```text
   https://your-domain.com/multiresorts/xendit/webhook
   ```

3. Use the same verification token in both Xendit and PH Hotelier so incoming `X-Callback-Token` requests validate cleanly.

---

## Project Structure

```text
PH-Hotelier/
├── admin/                        # Admin panel UI, modules, Gogo-inspired theme & calendars
├── bin/                          # CLI / scheduled task entry points
├── common/                       # Shared core helpers, services, icons, and assets
├── config/                       # Site configuration, routes.json, public_forms.json
├── controllers/                  # Front-office controllers
├── core/                         # Router and bootstrap layer
├── docs/                         # Credits and documentation (CREDITS.md)
├── extensions/
│   └── multiresorts/             # Hotel booking engine, rates, planning, Xendit & locations
│       ├── admin/                # Booking, rates, property & planning admin views
│       ├── public/               # CSS, JS, Flatpickr, locations.json & assets
│       ├── src/                  # Payments, pricing, booking, repositories & helpers
│       └── templates/            # Rooms, checkout, account, activities & resume card views
├── models/                       # Core CMS models
├── public/                       # Public assets and uploaded media
├── services/                     # Core application services
├── setup/                        # Installer wizard and base database schema (db.sql)
└── templates/
    └── default/                  # Active front-office theme & custom.css overrides
```

---

## Customization

- **Front-Office Visual Overrides:** Edit `templates/default/assets/css/custom.css` for header pill nav, hero height, blog grid, and theme styling.
- **Booking UI & Custom Controls:** Styles live in `extensions/multiresorts/public/css/multiresorts.css` and scripts in `extensions/multiresorts/public/js/multiresorts.js`.
- **Location Auto-Fill Data:** Edit `extensions/multiresorts/public/data/locations.json` to add or customize countries, provinces/states, cities, or offline barangays.
- **Admin Theme & Dark Mode:** Users can switch between 4 color presets, Light/Dark mode, and sidebar layouts live from the admin Theme Config panel (`admin/assets/css/gogo-theme.css`).

---

## Security Checklist Before Deploying Publicly

- [ ] **Never commit live credentials** (database password, SMTP password, Xendit secret key, webhook token) in `config/config.php` or any tracked file.
- [ ] Switch `PMS_CANONICAL_URL` to your `https://` production domain and disable debug/dev error output.
- [ ] Use a dedicated non-`root` database user with a strong password.
- [ ] Use a strong administrator password and keep `vendor/` updated via `composer update`.
- [ ] Keep `config/config.php` readable only by the web server process (`chmod 640`).

---

## Author & Credits

- **Developer:** Ivan Carl Delizo
- **Website:** [https://ivancarl.dev](https://ivancarl.dev)
- **Package:** `hotelier/cms`
- **Credits:** See [docs/CREDITS.md](docs/CREDITS.md) for third-party libraries and attributions.

---

## License

This project is open-source and licensed under the **MIT License** — see the [LICENSE](LICENSE) file for details.
