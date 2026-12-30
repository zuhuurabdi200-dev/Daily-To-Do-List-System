<?php
// Shared page frame: head, sidebar, messages and footer.

function icon(string $name): string
{
    static $paths = [
        'dashboard' => 'M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z',
        'tasks'     => 'M9 6h11M9 12h11M9 18h11M3 6l1 1 2-2M3 12l1 1 2-2M3 18l1 1 2-2',
        'folder'    => 'M3 6h6l2 2h10v11H3z',
        'bell'      => 'M6 16V11a6 6 0 0112 0v5l2 2H4zM10 21h4',
        'settings'  => 'M4 7h10M18 7h2M4 17h2M10 17h10M16 5v4M8 15v4',
        'user'      => 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 21c1-4 4-6 8-6s7 2 8 6',
        'logout'    => 'M10 4H4v16h6M15 8l4 4-4 4M19 12H9',
        'menu'      => 'M4 7h16M4 12h16M4 17h16',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="' . $paths[$name] . '"/></svg>';
}

function avatar(array $user, string $base): string
{
    if (!empty($user['profile_picture'])) {
        return '<img class="avatar" src="' . $base . 'profile/avatar.php?v=' . e(substr(md5($user['profile_picture']), 0, 8)) . '" alt="">';
    }
    return '<span class="avatar">' . e(mb_strtoupper(mb_substr($user['first_name'], 0, 1) . mb_substr($user['last_name'], 0, 1))) . '</span>';
}

function page_start(string $title, ?array $user = null, string $active = '', string $base = '../'): void
{
    $theme = $user['prefs']['theme'] ?? ($_COOKIE['daily_theme'] ?? 'system');
    if (!is_string($theme) || !isset(THEMES[$theme])) $theme = 'system';

    echo '<!DOCTYPE html><html lang="en" data-theme="' . e($theme) . '"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . e($title) . ' | DAILY</title>'
        . '<link rel="stylesheet" href="' . $base . 'assets/css/style.css">'
        . '<script src="' . $base . 'assets/js/script.js" defer></script></head>';

    $GLOBALS['page_user'] = $user;
    if (!$user) {
        echo '<body class="guest"><main class="auth-card"><a class="brand" href="login.php">DAILY</a>';
        show_messages();
        return;
    }

    $due = (int) db_run("SELECT COUNT(*) FROM reminders WHERE user_id = ? AND status = 'Pending' AND remind_at <= ?",
        [$user['user_id'], date('Y-m-d H:i:s')])->fetchColumn();

    // Lets the browser announce the next reminder while the page stays open.
    $attrs = '';
    if ($user['prefs']['reminder_alerts']) {
        $next = db_run("SELECT title, remind_at FROM reminders WHERE user_id = ? AND status = 'Pending' AND remind_at > ? ORDER BY remind_at LIMIT 1",
            [$user['user_id'], date('Y-m-d H:i:s')])->fetch();
        if ($next) {
            $attrs = ' data-next-in="' . (strtotime($next['remind_at']) - time()) . '" data-next-title="' . e($next['title']) . '"';
        }
    }

    $nav = [
        'dashboard'  => ['dashboard.php', 'Dashboard', 'dashboard'],
        'tasks'      => ['tasks/index.php', 'My Tasks', 'tasks'],
        'categories' => ['categories/index.php', 'Categories', 'folder'],
        'reminders'  => ['reminders/index.php', 'Reminders', 'bell'],
        'settings'   => ['settings/index.php', 'Settings', 'settings'],
        'profile'    => ['profile/index.php', 'Profile', 'user'],
    ];

    echo '<body' . $attrs . '><a class="skip" href="#content">Skip to content</a>'
        . '<header class="mobile-bar"><button type="button" class="icon-btn" data-menu aria-label="Open menu" aria-expanded="false">'
        . icon('menu') . '</button><span class="brand">DAILY</span></header>'
        . '<aside class="sidebar"><a class="brand" href="' . $base . 'dashboard.php">DAILY</a><nav aria-label="Main">';
    foreach ($nav as $key => [$url, $label, $symbol]) {
        $current = $key === $active ? ' class="active" aria-current="page"' : '';
        $count = ($key === 'reminders' && $due) ? '<span class="count" title="Due reminders">' . $due . '</span>' : '';
        echo '<a href="' . $base . $url . '"' . $current . '>' . icon($symbol) . '<span>' . $label . '</span>' . $count . '</a>';
    }
    echo '</nav><div class="sidebar-foot"><a class="who" href="' . $base . 'profile/index.php">' . avatar($user, $base)
        . '<span>' . e($user['first_name'] . ' ' . $user['last_name']) . '<small>@' . e($user['username']) . '</small></span></a>'
        . '<form method="post" action="' . $base . 'auth/logout.php">' . csrf_field()
        . '<button class="logout">' . icon('logout') . 'Log out</button></form></div></aside>'
        . '<main class="main" id="content">';
    show_messages();
}

function show_messages(): void
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    echo '<div class="toasts" aria-live="polite">';
    foreach ($messages as [$type, $text]) {
        echo '<div class="toast toast-' . e($type) . '" role="status">' . e($text)
            . '<button type="button" aria-label="Dismiss" data-dismiss>&times;</button></div>';
    }
    echo '</div>';
}

function show_errors(array $errors): void
{
    if (!$errors) return;
    echo '<div class="alert" role="alert">';
    foreach ($errors as $error) echo '<p>' . e($error) . '</p>';
    echo '</div>';
}

function page_end(): void
{
    if (!empty($GLOBALS['page_user'])) {
        echo '<footer class="footer">&copy; ' . date('Y') . ' DAILY. Stay organized, stay productive.</footer>';
    }
    echo '</main><dialog class="confirm"><p></p><div class="actions">'
        . '<button type="button" class="btn" data-cancel>Cancel</button>'
        . '<button type="button" class="btn btn-danger" data-ok>Delete</button></div></dialog></body></html>';
}
