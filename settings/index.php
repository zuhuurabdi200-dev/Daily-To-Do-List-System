<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login();
$uid = $user['user_id'];
$errors = [];
$sortLabels = array_map(fn($s) => $s[0], SORTS);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('action') === 'preferences') {
        $p = [post('theme'), post('date_format'), post('default_priority'), post('default_status'), post('default_sort')];
        if (!isset(THEMES[$p[0]]) || !in_array($p[1], DATE_FORMATS, true) || !in_array($p[2], PRIORITIES, true)
            || !in_array($p[3], STATUSES, true) || !isset(SORTS[$p[4]])) {
            $errors[] = 'One of the settings was not valid. Nothing was saved.';
        } else {
            $p[] = post('reminder_alerts') === '1' ? 1 : 0;
            db_run('INSERT INTO user_preferences (user_id, theme, date_format, default_priority, default_status, default_sort, reminder_alerts)
                    VALUES (?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE theme=VALUES(theme), date_format=VALUES(date_format),
                    default_priority=VALUES(default_priority), default_status=VALUES(default_status),
                    default_sort=VALUES(default_sort), reminder_alerts=VALUES(reminder_alerts)', [$uid, ...$p]);
            // Remember the theme so the login page matches.
            setcookie('daily_theme', $p[0], ['expires' => time() + 31536000, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
            flash('success', 'Settings saved.');
            redirect('index.php');
        }
    }

    if (post('action') === 'password') {
        $new = post('new_password', false);
        if (!password_verify(post('current_password', false), $user['password'])) $errors[] = 'Your current password is not correct.';
        $errors = array_merge($errors, validate_password($new, post('confirm_password', false)));
        if (!$errors && password_verify($new, $user['password'])) $errors[] = 'Choose a password different from the current one.';
        if (!$errors) {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            db_run('UPDATE users SET password = ? WHERE user_id = ?', [$hash, $uid]);
            session_regenerate_id(true);
            $_SESSION['pw_mark'] = hash('sha256', $hash);
            flash('success', 'Password changed. Other sessions were logged out.');
            redirect('index.php');
        }
    }
}

$p = $user['prefs'];
$formats = [];
foreach (DATE_FORMATS as $f) $formats[$f] = date($f);

page_start('Settings', $user, 'settings');
?>
<header class="page-head"><div><h1>Settings</h1><p class="muted">These apply to your account only.</p></div></header>
<?php show_errors($errors); ?>
<nav class="tabs" aria-label="Settings sections"><a href="#appearance">Appearance</a><a href="#preferences">Preferences</a>
    <a href="../profile/index.php">Profile</a><a href="#account">Password</a><a href="#security">Security</a></nav>

<form method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="preferences">
    <section class="card" id="appearance"><h2>Appearance</h2>
        <div class="themes">
        <?php foreach (THEMES as $key => $label): ?>
            <label class="theme-choice">
                <span class="preview preview-<?= $key ?>" aria-hidden="true"><i></i><b></b><b></b></span>
                <span><input type="radio" name="theme" value="<?= $key ?>" <?= $p['theme'] === $key ? 'checked' : '' ?>> <?= $label ?></span>
            </label>
        <?php endforeach; ?>
        </div>
    </section>
    <section class="card" id="preferences"><h2>Preferences</h2>
        <div class="grid">
            <label>Date display <select name="date_format"><?= options($formats, $p['date_format'], true) ?></select></label>
            <label>Default task order <select name="default_sort"><?= options($sortLabels, $p['default_sort'], true) ?></select></label>
            <label>Default priority <select name="default_priority"><?= options(PRIORITIES, $p['default_priority']) ?></select></label>
            <label>Default status <select name="default_status"><?= options(STATUSES, $p['default_status']) ?></select></label>
            <label class="check wide"><input type="checkbox" name="reminder_alerts" value="1" <?= $p['reminder_alerts'] ? 'checked' : '' ?>> Show reminder alerts inside DAILY</label>
        </div>
        <button class="btn btn-primary">Save settings</button>
    </section>
</form>

<section class="card" id="account"><h2>Change password</h2>
    <form method="post" class="stack">
        <?= csrf_field() ?><input type="hidden" name="action" value="password">
        <label>Current password <input type="password" name="current_password" autocomplete="current-password" required></label>
        <label>New password <input type="password" name="new_password" minlength="8" maxlength="72" autocomplete="new-password" required></label>
        <label>Confirm new password <input type="password" name="confirm_password" autocomplete="new-password" required></label>
        <button class="btn btn-primary">Change password</button>
    </form>
</section>

<section class="card" id="security"><h2>Security</h2>
    <dl><dt>Signed in as</dt><dd><?= e($user['username']) ?></dd>
        <dt>Automatic logout</dt><dd>After 5 minutes without activity</dd>
        <dt>Connection</dt><dd><?= !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'Encrypted (HTTPS)' : 'Not encrypted (local HTTP)' ?></dd></dl>
    <p class="muted">Use a password you don’t use elsewhere, and log out on shared computers.</p>
    <form method="post" action="../auth/logout.php"><?= csrf_field() ?><button class="btn">Log out</button></form>
</section>
<?php page_end();
