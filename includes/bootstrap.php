<?php
// Loaded first by every page: errors, session, database, CSRF and shared helpers.

define('APP_ROOT', dirname(__DIR__));
date_default_timezone_set('Africa/Mogadishu');

ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', APP_ROOT . '/storage/logs/app.log');
set_exception_handler(function (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    echo 'Something went wrong. The details were saved to the error log.';
});

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; form-action 'self'; frame-ancestors 'none'");

require_once APP_ROOT . '/config/session.php';
require_once APP_ROOT . '/config/database.php';

const PRIORITIES   = ['Low', 'Medium', 'High'];
const STATUSES     = ['Pending', 'In Progress', 'Completed'];
const SEXES        = ['Male', 'Female'];
const THEMES       = ['light' => 'Light', 'dark' => 'Dark', 'system' => 'System default'];
const DATE_FORMATS = ['d M Y', 'd/m/Y', 'Y-m-d', 'M d, Y'];
const SORTS = [
    'newest'   => ['Newest first', 't.created_at DESC, t.task_id DESC'],
    'oldest'   => ['Oldest first', 't.created_at ASC, t.task_id ASC'],
    'due'      => ['Due date', 't.due_date IS NULL, t.due_date ASC, t.task_id DESC'],
    'priority' => ['Priority', "FIELD(t.priority,'High','Medium','Low'), t.task_id DESC"],
    'title'    => ['Title A to Z', 't.title ASC'],
];

function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Form values: anything that is not plain text (for example an array) becomes ''.
function post(string $key, bool $trim = true): string
{
    $v = $_POST[$key] ?? '';
    if (!is_string($v) || !mb_check_encoding($v, 'UTF-8')) return '';
    return $trim ? trim($v) : $v;
}

function query(string $key): string
{
    $v = $_GET[$key] ?? '';
    return is_string($v) ? trim($v) : '';
}

function db_run(string $sql, array $params = []): PDOStatement
{
    global $conn;
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function flash(string $type, string $text): void
{
    $_SESSION['flash'][] = [$type, $text];
}

function csrf_token(): string
{
    return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

// Every POST request on every page must carry a valid token.
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!hash_equals(csrf_token(), post('csrf_token', false))) {
        flash('error', 'Your form could not be verified, so nothing was saved. Please try again.');
        redirect(strtok($_SERVER['REQUEST_URI'], '?'));
    }
}

/** Returns the logged-in user's row plus preferences, or sends the visitor to the login page. */
function require_login(string $base = '../'): array
{
    if (empty($_SESSION['user_id'])) redirect($base . 'auth/login.php');

    $user = db_run('SELECT * FROM users WHERE user_id = ?', [$_SESSION['user_id']])->fetch();

    // Deleted, deactivated, or password changed in another session: log out.
    if (!$user || $user['user_status'] !== 'active'
        || !hash_equals($_SESSION['pw_mark'] ?? '', hash('sha256', $user['password']))) {
        end_session();
        redirect($base . 'auth/login.php');
    }

    $prefs = db_run('SELECT * FROM user_preferences WHERE user_id = ?', [$user['user_id']])->fetch();
    $user['prefs'] = $prefs ?: [
        'theme' => 'system', 'date_format' => 'd M Y', 'default_priority' => 'Medium',
        'default_status' => 'Pending', 'default_sort' => 'newest', 'reminder_alerts' => 1,
    ];
    return $user;
}

function valid_date(string $date): bool
{
    if ($date === '') return true;
    $d = DateTime::createFromFormat('!Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date && $date >= '1970-01-01' && $date <= '2100-12-31';
}

function show_date(?string $date, array $user): string
{
    return $date ? date($user['prefs']['date_format'], strtotime($date)) : 'Not set';
}

function show_datetime(string $value, array $user): string
{
    return date($user['prefs']['date_format'] . ', H:i', strtotime($value));
}

function is_overdue(array $task): bool
{
    return $task['due_date'] && $task['due_date'] < date('Y-m-d') && $task['status'] !== 'Completed';
}

function badge(string $value): string
{
    $class = strtolower(str_replace(' ', '-', $value));
    return '<span class="badge badge-' . e($class) . '">' . e($value) . '</span>';
}

function options(array $values, string $selected, bool $useKeys = false): string
{
    $html = '';
    foreach ($values as $key => $label) {
        $value = $useKeys ? (string) $key : $label;
        $html .= '<option value="' . e($value) . '"' . ($value === $selected ? ' selected' : '') . '>' . e($label) . '</option>';
    }
    return $html;
}

/** Name, contact and username rules used by both registration and profile. */
function validate_person(array $d, ?array $current = null): array
{
    $errors = [];
    foreach (['first_name' => 'First name', 'last_name' => 'Last name'] as $key => $label) {
        if (!preg_match("/^[\p{L}\p{M} .'’-]{1,100}$/u", $d[$key])) {
            $errors[] = "$label is required: letters, spaces, dots, apostrophes and hyphens, up to 100.";
        }
    }
    if (!in_array($d['sex'], SEXES, true)) $errors[] = 'Choose Male or Female.';
    if (!preg_match('/^\+?[0-9 \-]{7,20}$/', $d['phone'])) $errors[] = 'Enter a phone number of 7 to 20 digits.';
    if (mb_strlen($d['email']) > 150 || !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';

    // Existing usernames stay valid; the format rule applies to new or changed ones.
    $unchanged = $current && $d['username'] === $current['username'];
    if (!$unchanged && !preg_match('/^[A-Za-z0-9_.]{3,50}$/', $d['username'])) {
        $errors[] = 'Username must be 3 to 50 letters, numbers, dots or underscores.';
    }
    if (!$errors) {
        $taken = db_run('SELECT 1 FROM users WHERE (email IN (?, ?) OR username IN (?, ?)) AND user_id <> ?',
            [$d['email'], $d['username'], $d['email'], $d['username'], $current['user_id'] ?? 0])->fetch();
        if ($taken) $errors[] = 'That email or username is already in use.';
    }
    return $errors;
}

function validate_password(string $password, string $confirm): array
{
    $errors = [];
    if (strlen($password) < 8 || strlen($password) > 72
        || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        $errors[] = 'Password must be 8 to 72 characters with at least one letter and one number.';
    }
    if ($password !== $confirm) $errors[] = 'The two passwords do not match.';
    return $errors;
}

require_once APP_ROOT . '/includes/layout.php';
