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
- **Front Desk & Stay Lifecycle** — Today's Check-ins, Check-outs, In-House, Pending, Cash Today shift card, and 1-click Check-In / Check-Out / No-Show.
- **Mid-Stay Room Transfer & 1-Click Extend Stay** — Transfer guests to a different room mid-stay or extend check-out with live rate repricing, automatic conflict detection (in-place extension if the unit is free, or linked extension stay sharing one `OR-YYYY-NNNNN` receipt if booked by the next guest), custom rate override, and automatic `Dirty` turnover on vacated rooms.
- **Housekeeping Board** — Track every room unit (`Clean`, `Dirty`, `Inspected`, `Out of Order`); rooms auto-mark `Dirty` on checkout.
- **Official Receipts & PH SC/PWD** — Printable BIR-style folio (`OR-YYYY-NNNNN`), incidental room charges, 12% VAT breakdown, RA 9994 / RA 10754 20% discount + VAT exemption, and SVG verification code.
- **Reports & CSV Export** — Occupancy %, ADR, RevPAR, Collections by method, Booking Sources, Cancellation Rate, and 1-click CSV download.
- **Roles & Per-User Permissions** — Built-in `administrator`, `manager`, `receptionist`, `housekeeping`, and `hotel` (owner) roles with per-user permission overrides.
- **Xendit & iCal Sync** — Accept cards, GCash, Maya, and QRPh via Xendit webhooks, plus two-way iCal sync with Airbnb / Booking.com.
- **Mobile App API** — Ready-to-use REST endpoints at `/multiresorts/api/v1/` (including Digital Pass, Pre-Check-In, Folio, and Front Desk summary).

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
