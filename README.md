# Sunset Brunch

A one-page booking site for a Sunday brunch restaurant in Tanger, with a PHP back-office where staff manage bookings and the menu.

Built with plain HTML, CSS, vanilla JavaScript, PHP 8 and MySQL. There's no framework and no CMS, just a small custom MVC.

## Features

**Public landing page**
- Hero, menu (dishes come from the database), practical info and a booking form.
- Booking rules: Sundays only, three seatings (12:00, 13:30, 15:00), 1–12 guests per booking, and at most 40 guests per seating.
- The JavaScript checks the form before sending it, then posts it with `fetch` and shows the result without reloading the page. The server runs the same checks again.
- A confirmation email is sent to the guest (SMTP, a log file, or turned off).
- SEO: meta tags, Open Graph, schema.org `Restaurant` JSON-LD, a self-hosted font, responsive WebP images.

**Back-office** (`/admin`)
- Login with a bcrypt-hashed password, CSRF protection on every form, and a 30-minute idle timeout.
- Booking list with date and status filters. Staff can change a booking's status (new → confirmed / cancelled) and export the list to CSV.
- Menu management: add, edit, hide or delete dishes, with image upload.

**Security and abuse protection**
- PDO prepared statements everywhere, and every value is escaped on output with `e()`.
- The slot capacity check runs inside a transaction (`SELECT … FOR UPDATE`), so two people booking at the same moment can't overbook a seating.
- A honeypot field and per-IP rate limiting on bookings; failed logins are limited per IP too.
- Uploaded images are checked (real MIME type, size, dimensions) and re-encoded to WebP under a random name. PHP can't run in the upload folder.
- The CSV export guards against formula injection.

## Requirements

- PHP 8.1+ (tested on 8.2) with the `pdo_mysql`, `gd` and `fileinfo` extensions
- MySQL 8 or MariaDB 10.6+
- Apache with `mod_rewrite` (XAMPP works out of the box)
- [Composer](https://getcomposer.org/), only for PHPMailer (SMTP emails)

## Installation (XAMPP)

1. **Copy the project** to `C:\xampp\htdocs\sunset_brunch`.

2. **Install dependencies:**
   ```bash
   composer install
   ```

3. **Create the database.** This drops and recreates the tables:
   ```bash
   mysql -u root < database/sunset_brunch.sql
   ```
   You can also import `database/sunset_brunch.sql` in phpMyAdmin. It creates the `sunset_brunch` database, the tables, sample dishes and an admin account.

4. **Check the configuration** in `app/config/config.php`:
   - `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASS`, `DB_NAME`: XAMPP defaults (`root`, no password).
   - `URLROOT`: `http://localhost/sunset_brunch`. If you use a different folder name, also change `RewriteBase` in `public/.htaccess`.

5. **(Optional) Set up email.** By default (`MAIL_DRIVER = 'log'`), emails are written to `app/logs/mail.log`, so nothing else is needed. To send real emails:
   ```bash
   cp app/config/mail.local.example.php app/config/mail.local.php
   ```
   Then fill in your SMTP settings. For Gmail, use an [app password](https://myaccount.google.com/apppasswords), not your normal password. `mail.local.php` is in `.gitignore`.

6. **Open the site:**
   - Landing page: <http://localhost/sunset_brunch>
   - Back-office: <http://localhost/sunset_brunch/admin>
     - user: `admin`
     - password: `Sunset@2026` (change it before going live)

## Project structure

```
.htaccess              → sends every request to public/
app/
  bootstrap.php        → loads config, helpers and libraries
  config/              → constants (DB, URL, booking rules, mail)
  libraries/           → Core (router), Controller, AdminController, Database (PDO), ImageUploader
  controllers/         → Pages, Reservations, Admin, Dishes
  models/              → Reservation, MenuItem, AdminUser, RateLimit
  helpers/             → escaping, CSRF, session, redirect, mail, client IP
  views/               → pages/, admin/, dishes/, inc/ (shared header/footer)
database/
  sunset_brunch.sql    → schema + seed data
public/
  index.php            → front controller
  css/ js/ img/ fonts/ → static assets
```

**How a request is handled:** the URL `/controller/method/param` is rewritten to `public/index.php?url=…`. `Core` loads `app/controllers/<Name>.php` and calls the method with the remaining segments as arguments. Unknown routes return a 404 page.

**Booking rules have one source.** `TIME_SLOTS`, `MAX_GUESTS_PER_BOOKING`, `SLOT_CAPACITY` and `MESSAGE_MAX_LENGTH` are defined once in `config.php`. The view builds the form from them and the JavaScript reads them from the HTML, so a change in config updates the form, the client checks and the server checks together. The SQL `CHECK` constraints mirror them as a last safety net.

## Booking API

`POST /reservations/store` (form-encoded) returns JSON:

| Status | Meaning |
|--------|---------|
| 201 | Booking saved |
| 422 | Validation errors: `{ success: false, errors: { field: message } }` |
| 409 | Seating is full |
| 429 | Too many attempts from this IP |
| 500 | Server error (details are logged, never shown) |

## Libraries used

- **PHPMailer** (server side, via Composer): sends email over authenticated SMTP with TLS. PHP's built-in `mail()` can't do that and doesn't work on Windows/XAMPP.
- No front-end libraries: the form validation, `fetch` call and UI are vanilla JavaScript.

## Future improvements

- **Notifications:** email the restaurant on each new booking, send guests a reminder the day before, and let them cancel through a signed link.
- **Availability:** show the seats left per seating in the form, and let staff close dates (holidays, private events) from the back-office.
- **Back-office:** multiple staff accounts with roles, password change and reset, pagination and search, and a log of status changes.
- **Booking form:** a CAPTCHA (e.g. Cloudflare Turnstile) if the honeypot and rate limit aren't enough, plus French and Arabic versions.
- **Quality:** automated tests (PHPUnit for validation and capacity, plus an end-to-end booking test) and a CI pipeline.
- **Deployment:** environment-based config (`.env`), HTTPS with HSTS, a proper mail queue so sending an email never slows the response, and a cron job to purge old `rate_limits` rows.
