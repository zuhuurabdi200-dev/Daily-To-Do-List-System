<?php
require_once __DIR__ . '/../includes/bootstrap.php';
if (!empty($_SESSION['user_id'])) redirect('../dashboard.php');

$errors = [];
$login = '';
if (isset($_SESSION['session_expired'])) {
    flash('warning', 'Your session expired after 5 minutes of inactivity. Please log in again.');
    unset($_SESSION['session_expired']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = post('login');
    $password = post('password', false);

    // Slow down password guessing: 5 wrong tries lock this name + address for 5 minutes.
    $file = APP_ROOT . '/storage/throttle/' . hash('sha256', mb_strtolower($login) . '|' . ($_SERVER['REMOTE_ADDR'] ?? ''));
    $tries = is_file($file) && time() - filemtime($file) < 300 ? (int) file_get_contents($file) : 0;

    if ($login === '' || $password === '') {
        $errors[] = 'Enter your username or email and your password.';
    } elseif ($tries >= 5) {
        $errors[] = 'Too many wrong attempts. Wait 5 minutes and try again.';
    } else {
        $user = db_run('SELECT user_id, password, user_status FROM users WHERE username = ? OR email = ? LIMIT 1',
            [$login, $login])->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if ($user['user_status'] !== 'active') {
                $errors[] = 'This account is inactive. Contact your administrator.';
            } else {
                if (is_file($file)) unlink($file);
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['user_id'];
                $_SESSION['pw_mark'] = hash('sha256', $user['password']);
                $_SESSION['last_activity'] = time();
                unset($_SESSION['csrf_token']);
                redirect('../dashboard.php');
            }
        } else {
            file_put_contents($file, (string) ($tries + 1), LOCK_EX);
            $errors[] = 'Wrong username/email or password.';
        }
    }
}

page_start('Log in');
?>
<h1>Welcome back</h1>
<p class="muted">Log in to manage your day.</p>
<?php show_errors($errors); ?>
<form method="post" class="stack">
    <?= csrf_field() ?>
    <label>Username or email
        <input name="login" value="<?= e($login) ?>" maxlength="150" autocomplete="username" required></label>
    <label>Password
        <span class="password"><input type="password" name="password" autocomplete="current-password" required>
        <button type="button" data-reveal>Show</button></span></label>
    <button class="btn btn-primary">Log in</button>
</form>
<p class="muted center">New to DAILY? <a href="register.php">Create an account</a></p>
<?php page_end();
