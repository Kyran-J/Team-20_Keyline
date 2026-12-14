# Keyline starter code

The first working piece of Keyline: a **user database** and a **login system**, written in plain PHP, HTML, CSS and JavaScript, with a MySQL database. The pages match the Figma designs (same colours, fonts and layout).

It is built to be easy to read and easy to build on. Every file starts with a comment that says what it does, and the code explains itself as it goes.

**What works now**

- Create an account (this also creates your organisation)
- Sign in and sign out
- A dashboard with real numbers from the database
- A Staff page to add and remove staff (the first "other database" table in use)
- Lockout after 5 failed sign-ins, sign-out after 30 minutes of inactivity
- All the database tables for the Phishing simulator and Breach detection modules, ready for the next sprints

**Demo login** (created by `database/03_demo_data.sql`)

| Email | Password |
|---|---|
| sam@tamar-architects.example | KeylineDemo2026! |

---

## 1. Run it

Pick **one** of these two ways. Docker is recommended because everyone on the team gets exactly the same setup.

### Option A: Docker (recommended)

1. Install **Docker Desktop** from docker.com and open it.
2. Open a terminal in this `keyline-app` folder.
3. Run:

   ```
   docker compose up --build
   ```

4. Wait until the messages settle (the first run downloads PHP and MySQL, which takes a few minutes).
5. Open **http://localhost:8080** for Keyline and **http://localhost:8081** for phpMyAdmin.

Useful commands:

| Command | What it does |
|---|---|
| `docker compose up --build` | Start everything |
| `Ctrl + C`, then `docker compose down` | Stop everything (your data is kept) |
| `docker compose down -v` | Stop and **delete the database**. The SQL files run again on the next start. Use this after changing a `.sql` file. |

You can edit the PHP, CSS and JS files while Docker is running. Just refresh the browser.

### Option B: XAMPP

1. Install **XAMPP** (PHP 8.1 or newer) and start **Apache** and **MySQL** in the XAMPP control panel.
2. Copy this whole `keyline-app` folder into `C:\xampp\htdocs\` (Windows) or `/Applications/XAMPP/htdocs/` (Mac).
3. Open **http://localhost/phpmyadmin**, click **Import**, and import these files **in this order**:
   1. `database/01_users.sql`
   2. `database/02_modules.sql`
   3. `database/03_demo_data.sql`
4. Open **http://localhost/keyline-app/public/**

No settings to change: `includes/config.php` already uses XAMPP's defaults (user `root`, no password). If your MySQL has a password, change `DB_PASS` in that file.

---

## 2. What is where

```
keyline-app/
├── public/                 The ONLY folder the browser can reach
│   ├── index.php           Front door: sends you to login or dashboard
│   ├── login.php           Sign in                      (Figma 01)
│   ├── register.php        Create account               (Figma 13)
│   ├── forgot-password.php Placeholder for later        (Figma 14)
│   ├── dashboard.php       Dashboard                    (Figma 03)
│   ├── staff.php           Staff list, add and remove   (Figma 04 and 15)
│   ├── logout.php          Sign out (POST only)
│   └── assets/
│       ├── css/keyline.css All styles, using the Figma colour names
│       └── js/forms.js     Friendly form helpers (show password, live rules)
│
├── includes/               Shared PHP code, NOT reachable from the browser
│   ├── bootstrap.php       Loads everything below. Every page requires this first.
│   ├── config.php          Settings (database, lockout, timeout, password rules)
│   ├── database.php        db() gives you a database connection
│   ├── security.php        Sessions, security headers, escaping, CSRF, flash messages
│   ├── auth.php            Register, sign in, lockout, sign out
│   └── layout.php          The HTML around every page, plus form helpers
│
├── database/               SQL files, run in name order
│   ├── 01_users.sql        THE USER DATABASE: organisations, users, login_attempts
│   ├── 02_modules.sql      Tables for the modules (staff, phishing, breaches)
│   └── 03_demo_data.sql    Made-up demo data. Delete before real use.
│
├── Dockerfile              Builds the PHP + Apache server
├── docker-compose.yml      Starts the web server, MySQL and phpMyAdmin together
├── .env.example            Copy to .env to change Docker passwords
└── index.php               Only for XAMPP: sends you to public/
```

---

## 3. The database

In MySQL, one **database** (called `keyline`) holds many **tables**. "The user database" in our task means the tables needed for logging in. "Other databases" means the tables for each module.

### The user database (`01_users.sql`)

| Table | What one row is | Key columns |
|---|---|---|
| `organisations` | A company using Keyline | `name`, `email_domain`, `domain_verified_at` |
| `users` | Someone who can sign in (an admin) | `email` (unique), `password_hash`, `role` (`owner` or `admin`), `organisation_id` |
| `login_attempts` | One sign-in attempt | `email`, `ip_address`, `was_successful`, `attempted_at` |

### The module tables (`02_modules.sql`)

| Table | Module | Used yet? |
|---|---|---|
| `staff_members` | Staff | Yes, by `staff.php` |
| `phishing_templates` | Phishing simulator | Demo rows only |
| `phishing_campaigns` | Phishing simulator | Not yet |
| `campaign_results` | Phishing simulator | Not yet |
| `breach_checks` | Breach detection | Not yet |
| `breach_alerts` | Breach detection | Not yet |

How they link:

```
organisations ──< users
organisations ──< staff_members ──< campaign_results >── phishing_campaigns >── phishing_templates
organisations ──< phishing_campaigns
organisations ──< breach_checks
organisations ──< breach_alerts >── staff_members
```

(`──<` means "one to many": one organisation has many users.)

**The golden rule:** every table that belongs to an organisation has an `organisation_id`, and every query must include `WHERE organisation_id = ?` using the signed-in user's organisation. That is what stops one company seeing another company's data. `staff.php` shows how.

---

## 4. How signing in works

1. **`login.php`** shows the form. The form includes a hidden **CSRF token**.
2. When the form is sent, `verify_csrf()` checks the token. No token, no entry.
3. `attempt_login()` in `includes/auth.php` then:
   1. counts recent failures for that email. 5 or more in 15 minutes means **locked**;
   2. finds the user by email;
   3. checks the password with `password_verify()`. If there is no such user it still checks against a dummy hash, so both cases take the same time;
   4. on failure, records the attempt and shows **one** message, "Email or password is incorrect", whether the email exists or not;
   5. on success, records it and upgrades the password hash if PHP's defaults have improved.
4. `log_user_in()` gives the browser a **brand new session ID** (stops session fixation) and stores the user ID in the session.
5. Every private page starts with `require_login()`. It sends you back to login if you are not signed in, or if you have been inactive for 30 minutes.

**Registering** (`register.php`) checks every field on the server, hashes the password with `password_hash()`, and saves the organisation and the user together in one **transaction**, so you never get half an account.

---

## 5. Security built in

| Threat | How the code stops it | Where |
|---|---|---|
| SQL injection | Every query uses prepared statements with `?` placeholders | everywhere, see `database.php` |
| Stolen passwords from the database | Only salted bcrypt hashes are stored | `auth.php` |
| Password guessing | 5 failures locks the email for 15 minutes | `auth.php`, `config.php` |
| Finding out who has an account | Same error message and the same timing for "no account" and "wrong password" | `auth.php` |
| Cross-site scripting (XSS) | Everything printed goes through `e()`; Content Security Policy blocks inline scripts | `security.php` |
| Cross-site request forgery (CSRF) | Secret token in every form, checked on every POST; logout is POST only | `security.php`, `logout.php` |
| Session hijacking | HttpOnly and SameSite cookies, new session ID on login, 30-minute inactivity timeout | `security.php`, `auth.php` |
| Clickjacking | `X-Frame-Options: DENY` and `frame-ancestors 'none'` | `security.php` |
| Seeing another organisation's data | Every query filters on the signed-in user's `organisation_id` | `dashboard.php`, `staff.php` |
| Leaking error details | Real errors go to the server log; visitors see a general message unless `APP_DEBUG=true` | `database.php`, `config.php` |
| Reaching private files | Only `public/` is served; `includes/` and `database/` also have `.htaccess` "deny" files for XAMPP | `Dockerfile`, `.htaccess` |

---

## 6. How to add things

### A new page (for example `campaigns.php`)

1. Copy `public/staff.php` and rename it.
2. Keep the first lines:

   ```php
   require __DIR__ . '/../includes/bootstrap.php';
   $user = require_login();
   ```

3. Change the title in `page_start_app('Campaigns', 'phishing', $user);`
4. In `includes/layout.php`, find `$navItems` and give the item a page, for example `'page' => 'campaigns.php'`. It moves out of "Coming soon" into the main menu automatically.

### A new form

- Put `<?= csrf_field() ?>` inside the `<form method="post">`.
- Call `verify_csrf();` first thing when handling the POST.
- Check every field on the server, even if the browser checks it too.
- Use `text_field()` from `layout.php` to get the label, input and error message in one line.
- After saving, `set_flash(...)` then `redirect(...)` (Post/Redirect/Get).

### A new table

1. Add a `CREATE TABLE IF NOT EXISTS ...` to `database/02_modules.sql` (or make `04_something.sql`).
2. Include `organisation_id` with a foreign key if the data belongs to an organisation.
3. Docker: run `docker compose down -v` then `docker compose up` to rebuild the database. XAMPP: run the new SQL in phpMyAdmin.

### Printing anything from the database or a user

Always use `e()`:

```php
<p>Hello <?= e($user['full_name']) ?></p>
```

---

## 7. Next steps for the team

In a sensible order for the next sprints:

1. **Password reset by email.** Add a `password_resets` table (user_id, token_hash, expires_at, used_at). Email a one-time link that expires after 30 minutes, and always show the same message whether the email exists or not. Notes are at the top of `forgot-password.php`.
2. **Two-step login for admins** (the Figma Settings screen says it is required). A time-based code app (TOTP) is the usual choice.
3. **Email verification** on sign-up, which also removes the "email already exists" hint on the register page.
4. **Import staff from CSV** (Figma 16): read the file with `fgetcsv()`, check every row, and show a preview before saving.
5. **Phishing simulator** using `phishing_templates`, `phishing_campaigns` and `campaign_results`. Refuse to send unless `staff_told_confirmed = 1`.
6. **Breach detection**: domain verification with a DNS TXT record, then `breach_checks` and `breach_alerts`.
7. **Before going live**: HTTPS only, `APP_DEBUG=false`, strong database passwords in `.env`, remove `03_demo_data.sql`, and add rate limiting by IP address as well as by email.

---

## 8. Problems?

| What you see | What to do |
|---|---|
| "Keyline cannot reach the database" | Docker: wait a few more seconds, MySQL starts slower than PHP. XAMPP: is MySQL started? Check `DB_*` settings in `includes/config.php`. |
| Tables are missing | Docker: `docker compose down -v` then `docker compose up --build`. XAMPP: import the three SQL files in order. |
| "Your form expired..." | The page was open a long time or in another browser. Refresh and try again. |
| Port 8080 or 8081 already in use | Change `"8080:80"` to another number such as `"8090:80"` in `docker-compose.yml`. |
| Changes to a `.sql` file do nothing | The SQL files only run on a brand new database. Run `docker compose down -v` first. |

---

## 9. How this was tested

Before sharing, the code was run against **MySQL 8.0** and **MariaDB 10.11** with PHP 8.3, both with PHP's own test server and with **Apache set up like XAMPP** (folder inside htdocs, default `root` user with no password, no settings changed). On Apache, `includes/`, `database/`, `.env.example`, `README.md` and `docker-compose.yml` were all confirmed blocked from the browser.

- 55 automatic checks on the server side: sign-up, sign-in, wrong passwords, lockout and unlock, inactivity timeout, CSRF, SQL injection attempt, XSS in a name, one organisation trying to delete another's staff, logout, security headers and cookie settings.
- 15 checks in a real browser: show/hide password, live password rules, password match, adding and removing staff, keyboard skip link, sign out, and the phone layout. There were no JavaScript errors or Content Security Policy warnings.

`docker-compose.yml` was checked with `docker compose config`. The Docker images could not be downloaded in the test environment, so try `docker compose up --build` on your own machine first.
