# DAILY: Daily To-Do List System

Jamhuriya University of Science and Technology, Faculty of Computer Science & IT.
Web Application Development (PHP & MySQL), class CA23s. Individual project.

## Features
- Register, log in, log out, 5-minute inactivity timeout
- Dashboard: clickable statistics, completion bar, overdue, upcoming, recent, quick add
- Tasks: add, view, edit, delete, status, search, filter, sort
- Categories: add, edit, delete (tasks are kept), search, task counts
- Reminders: add, edit, delete, complete, optional task link, in-app alerts
- Settings: light/dark/system theme, date format, task defaults, password change
- Profile: personal details and picture

## Technology and requirements
HTML5, CSS3, JavaScript, core PHP (8.1 or newer), MySQL/MariaDB with PDO, XAMPP.
PHP extensions `pdo_mysql`, `mbstring` and `fileinfo` (normally enabled in XAMPP).

## Installation (XAMPP on Windows)
1. Copy the `Daily_v2` folder to `C:\xampp\htdocs\Daily_v2`. Keep your old `Daily` folder.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Back up: in phpMyAdmin open `daily_todo_system`, choose **Export**, keep the file safe.
4. Make a copy: open `daily_todo_system` > **Operations** > **Copy database to** `daily_todo_system_v2`,
   choose **Structure and data**, then press Go.
5. Click `daily_todo_system_v2`, choose **Import**, select `database/migration.sql`, press Go.
6. Open <http://localhost/Daily_v2/>.

**New computer without the old database:** create `daily_todo_system_v2`, import your structure
export of `daily_todo_system`, then import `database/migration.sql`.

## Configuration
- Database name, user and password: `config/database.php`
- Session timeout (seconds): `config/session.php`
- Time zone (default `Africa/Mogadishu`): `includes/bootstrap.php`

## Folder structure
    index.php, dashboard.php
    auth/         login, register, logout
    tasks/        list and form (index.php), details (view.php)
    categories/   reminders/   settings/   profile/
    includes/     shared functions, security checks, page layout
    config/       database and session
    assets/       css/style.css, js/script.js
    database/     migration.sql
    storage/      error log and login-attempt records (not public)
    uploads/      profile pictures (not public)

## Security features
- PDO prepared statements for all user input
- Output escaping with `htmlspecialchars`, plus a Content Security Policy
- CSRF token checked on every POST request
- Every record query is limited to the logged-in user
- `password_hash` / `password_verify`; other sessions end after a password change
- New session ID at login; `HttpOnly` and `SameSite=Lax` cookie (`Secure` when on HTTPS)
- Five wrong logins lock that name and address for 5 minutes
- Inactive accounts cannot log in
- Uploads checked by content, type and size, renamed, and never served directly
- `.htaccess` blocks private folders (needs Apache; PHP's built-in server ignores it)
- Errors go to `storage/logs/app.log`, not to the screen

## Testing guide
| Try this | Expected result |
|---|---|
| Register with an email already used | Error message, no new account |
| Wrong password 6 times | Temporary lock message |
| Due date before start date | Error, form keeps your text |
| Title `<script>alert(1)</script>` | Shown as plain text |
| Open another user's `tasks/view.php?id=` | "Task not found" |
| Choose Dark, log out, log in | Dark theme stays |
| Reminder 1 minute ahead, leave page open | Alert appears |
| Wait 5 minutes, click a link | Login page with "session expired" |
