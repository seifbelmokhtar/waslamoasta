# WASLAMOASTA — Installation Guide (XAMPP)

Target: XAMPP (Apache + MariaDB + PHP 8.x) on Windows or Linux, per ADR-0010.
The app lives in `htdocs/waslamoasta/` and is reached at `http://localhost/wasla/`.

## 1. Copy the app

Copy this whole folder into XAMPP's `htdocs/` so that the layout is:

```
htdocs/waslamoasta/
  index.php          ← single public entry (ADR-0002)
  install.php        ← runs once, then self-locks (D9)
  app/  config/  lang/  database/  storage/  tests/  docs/  assets/
```

## 2. Start services

XAMPP Control Panel: start **Apache** and **MariaDB**.

## 3. Run the installer

Open `http://localhost/wasla/install.php`.

- DB host/port: `127.0.0.1` / `3306` (XAMPP defaults), user `root`, empty password.
  **Audit note: create a dedicated MariaDB user + password for real deployments
  and enter those credentials at install time — never ship root/empty.**
- Admin e-mail + password (≥ 12 chars) — this becomes the first
  `technical_admin` account (T-01).
- Optional: load demonstration data (`003_demo_data.sql`, BR-13). Recommended
  for evaluation; delete before any real use.

The installer runs migrations `001`–`003` in order, records applied versions
in `schema_migrations`, writes `config/config.php` (web-denied directory) and
creates `storage/installed.lock`. After the lock, `install.php` refuses to run
again. **Delete `install.php` after a successful install** (audit note: the
lock alone is a guard, removing the file removes the surface).

## 4. Verify

Open `http://localhost/wasla/tests/selftest.php` (or `php tests/selftest.php`
in a terminal). Every check prints PASS/FAIL with evidence; the suite exits
non-zero on any failure. Expected: all PASS after a clean install.

## 5. Log in

`http://localhost/wasla/` → Connexion. With demo data loaded:

| Account | Password |
|---|---|
| `tech.admin@demo.local` (technical admin) | `Demo#TechAdmin2026` |
| `mediateur@demo.local` (mediateur) | `Demo#Mediateur2026` |
| `citizen@demo.local` (citizen) | `Demo#Citizen2026` |

Demo tracking credentials: `WS-2026-900001` + `DEMO-TRACK-SECRET-1` (and -2/-3
for the anonymous complaint / register report). **All demo content must be
removed before production use (BR-13).**

## 6. Public submission without an account

Every citizen service works without login: complaints (anonymous or
identified), register-availability reports, reception requests, disclosure
statements (attached to an existing record reference), and tracking with
reference + secret. Accounts are optional and only add the "my records" view
and notifications (D7).

## 7. Directory safety (SEC-08 / ADR-0003)

`app/`, `config/`, `lang/`, `database/`, `docs/`, `storage/`, `tests/` each
carry a `Require all denied` `.htaccess`. Uploads live under randomized names
in `storage/uploads/`; attachments are streamed only through the
authenticated gateway route `?r=attachment`.

## 8. Backup / restore (T-06)

Technical space → Sauvegarde: creates a pure-PDO SQL dump in
`storage/backups/` (no shell dependency) and offers the authenticated download.
Restore procedure: import the dump into an empty `wasla` database
(`mysql -u root wasla < backup.sql`), keep `config/config.php`. Downloads are
  audited (W-22); the dump targets the configured database name and restores
  with SET FOREIGN_KEY_CHECKS=0 (proven by the delivered drill).

## php.ini values for uploads (W-15)

The platform validates MIME/size per file, but PHP itself drops any POST body
larger than `post_max_size`. For the documented 100 MB video budget set:

- `upload_max_filesize = 101M`
- `post_max_size = 105M`
- `max_execution_time = 300`

Below these limits a too-large upload shows the platform's own "file too
large" message (W-15) instead of a generic error.

## Maintenance and emergency tools (audit round 2, CLI only)

- `php tools/seed-demo.php` — assigns RANDOM passwords to the demo accounts
  and prints them once (demo data ships with verify-nothing hashes, W-01).
- `php tools/unlock.php` — resets `app.maintenance_mode` to 0 and clears the
  login-failure window (W-08 escape hatch).
- `php tools/purge.php` — applies the `retention.*` settings (W-23); schedule
  daily via cron / Windows Task Scheduler.
