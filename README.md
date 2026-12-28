# PH Hotelier (DevCarl CMS)

A modern, Philippine-ready hotel & resort booking system with a public booking website, full Admin PMS suite, Xendit online payments, iCal OTA sync, REST API, and a companion Flutter mobile app.

> **Full Documentation:** Open [`documentation/index.html`](documentation/index.html) in any browser for the complete, searchable guide (Light & Dark mode).

---

## Quick Start

1. **Requirements:** PHP 8.2+, MySQL / MariaDB, Apache or Nginx with `mod_rewrite` / `try_files`.
2. **Deploy:** Clone or upload this folder to your web root.
3. **Run Setup:** Visit `https://your-domain.com/admin/module=setup` and follow the step-by-step installer to configure your database and admin account.
4. **Configure Cron (every 5 minutes):**
   ```bash
   */5 * * * * /usr/bin/php8.3 /path/to/hotel/bin/hotelier cron >/dev/null 2>&1
   ```
5. **Log in:** Open `/admin`, add your property under **Catalogue → My property**, add rooms, set rates under **Pricing**, and configure Xendit under **Settings → Payments**.

---

## Key Features

- **Guest Booking Website** — Live availability search, room quick-view modal, extras, activities, promo codes, guest account area, and online cancellation.
- **Single ↔ Multi-Resort Switch** — Toggle between a single hotel/resort and a multi-property marketplace under **Settings → General**.
- **Bookings Management & Archive** — Quick lifecycle tabs (`All`, `Check-ins Today`, `In House`, `Check-outs Today`, `To Confirm`, `Awaiting Pay`, `Confirmed`, `Cancelled`, `Archived`), single/bulk archive & restore (auto-cancels unpaid bookings to free rooms and hides archived records from KPIs, Front Desk, Reports, Housekeeping, web, and mobile).
- **Front Desk & Stay Lifecycle** — Today's Check-ins, Check-outs, In-House, Pending, Cash Today shift card, and 1-click Check-In / Check-Out / No-Show.
- **Mid-Stay Room Transfer & 1-Click Extend Stay** — Transfer guests to a different room mid-stay or extend check-out with live rate repricing, automatic conflict detection (in-place extension if the unit is free, or linked extension stay sharing one `OR-YYYY-NNNNN` receipt if booked by the next guest), custom rate override, and automatic `Dirty` turnover on vacated rooms.
- **Housekeeping Board** — Track every room unit (`Clean`, `Dirty`, `Inspected`, `Out of Order`); rooms auto-mark `Dirty` on checkout and immediately clear occupancy on checkout/transfer.
- **Global Address Autocomplete** — Cascading Country → Province / State → City / Municipality autocomplete with automatic Philippine ZIP fill across web checkout, guest profile, and mobile forms (`GET /multiresorts/api/v1/locations`).
- **Self-Hosted Lottie Preloader** — Bundled offline vector preloader animation across guest web, admin panel, login page, and Flutter mobile app.
- **Official Receipts & PH SC/PWD** — Printable BIR-style folio (`OR-YYYY-NNNNN`), incidental room charges, 12% VAT breakdown, RA 9994 / RA 10754 20% discount + VAT exemption, and SVG verification code.
- **Reports & CSV Export** — Occupancy %, ADR, RevPAR, Collections by method, Booking Sources, Cancellation Rate, and 1-click CSV download (archived records excluded).
- **Roles & Per-User Permissions** — Built-in `administrator`, `manager`, `receptionist`, `housekeeping`, and `hotel` (owner) roles with per-user permission overrides.
- **Xendit & iCal Sync** — Accept cards, GCash, Maya, and QRPh via Xendit webhooks, plus two-way iCal sync with Airbnb / Booking.com.
- **Mobile App API (23 Endpoints)** — Ready-to-use REST endpoints at `/multiresorts/api/v1/` (including locations autocomplete, avatar upload, pre-check-in ID front/back photos, Digital Pass, Folio, and Front Desk summary).

---

## Helpful Commands

```bash
# Show CLI help
php bin/hotelier help

# List installed extensions
php bin/hotelier extension:list

# Run scheduled jobs manually
php bin/hotelier cron
```

See [`documentation/index.html`](documentation/index.html) for Nginx/CloudPanel setup, API endpoint docs, Xendit webhook details, Flutter mobile setup, and troubleshooting.
