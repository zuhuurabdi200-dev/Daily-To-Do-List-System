# Changes, security, validation and test report

## Files
**Modified:** index.php, dashboard.php, auth/login.php, auth/register.php, auth/logout.php,
tasks/index.php, categories/index.php, config/database.php, config/session.php,
assets/css/style.css, assets/js/script.js

**New:** includes/bootstrap.php, includes/layout.php, tasks/view.php, reminders/index.php,
settings/index.php, profile/index.php, profile/avatar.php, database/migration.sql,
.htaccess files, storage/, uploads/, README.md, CHANGES.md

**Removed:** none. Your original ZIP is the backup of every old file.

## Main decisions, in simple words
- One shared file (`includes/bootstrap.php`) does the security checks, so no page can forget them.
- One shared layout and one stylesheet give every page the same design and both themes.
- The app uses a copy database and its own session cookie, so the old app is not affected.
- Existing tables are unchanged. Two tables were added: `reminders`, `user_preferences`.
- The database connection uses strict mode, so bad values are refused instead of silently cut.

## Security fixes
Login CSRF now enforced; inactive accounts blocked; safe error handling; safer session cookie;
login attempt limit; logout needs a secure button; array input no longer crashes pages.

## Validation improvements
Registration now collects sex and phone. Lengths, formats, password strength, dates, priority,
status and ownership are checked on the server. Missing records give an error, not "success".

## Tests run
Environment: Linux, Apache, PHP 8.3, MariaDB 10.11, Chromium, your table structure plus the migration.

- 104 of 104 automated page and security tests passed (authentication, tasks, categories,
  reminders, settings, profile, uploads, CSRF, XSS, SQL injection, other-user access, timeout).
  The timeout test aged the session record instead of waiting 5 minutes.
- Browser checks passed: confirm dialog, mobile menu, theme preview, clickable cards,
  date limit, live reminder alert, no script errors.
- No sideways page scrolling at 360, 768, 1024 and 1366 px, on every page;
  signed-in pages were checked in light and dark.

## Not tested
XAMPP on Windows, PHP 8.2, MariaDB 10.4, your real records, Firefox, Safari, physical phones,
screen readers, HTTPS. Contrast was checked by eye, not with a measuring tool.

## Limitations
- Reminders show only inside DAILY while you are logged in. No email, SMS or push.
- A form left open for more than 5 minutes is not saved; you must log in again.
- No password reset, "remember me" or admin pages.
- The date format setting changes displayed dates; date pickers follow the browser.
- Accounts created by the old app may have a blank phone or a wrong "Male" value.
  Each user can correct them under Profile.
