<?php
require_once __DIR__ . '/../includes/bootstrap.php';
if (!empty($_SESSION['user_id'])) redirect('../dashboard.php');

$errors = [];
$d = ['first_name' => '', 'last_name' => '', 'sex' => '', 'phone' => '', 'email' => '', 'username' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($d as $key => $_) $d[$key] = post($key);
    $password = post('password', false);
    $errors = array_merge(validate_person($d), validate_password($password, post('confirm_password', false)));

    if (!$errors) {
        try {
            db_run('INSERT INTO users (first_name, last_name, sex, phone, email, username, password) VALUES (?,?,?,?,?,?,?)',
                [...array_values($d), password_hash($password, PASSWORD_DEFAULT)]);
            flash('success', 'Account created. You can log in now.');
            redirect('login.php');
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') throw $ex;
            $errors[] = 'That email or username is already in use.';
        }
    }
}

page_start('Create account');
?>
<h1>Create your account</h1>
<?php show_errors($errors); ?>
<form method="post" class="grid">
    <?= csrf_field() ?>
    <label>First name <input name="first_name" value="<?= e($d['first_name']) ?>" maxlength="100" required></label>
    <label>Last name <input name="last_name" value="<?= e($d['last_name']) ?>" maxlength="100" required></label>
    <label>Sex <select name="sex" required><option value="">Choose</option><?= options(SEXES, $d['sex']) ?></select></label>
    <label>Phone <input type="tel" name="phone" value="<?= e($d['phone']) ?>" maxlength="20" required></label>
    <label class="wide">Email <input type="email" name="email" value="<?= e($d['email']) ?>" maxlength="150" required></label>
    <label class="wide">Username <input name="username" value="<?= e($d['username']) ?>" minlength="3" maxlength="50" pattern="[A-Za-z0-9_.]+" title="Letters, numbers, dots and underscores" required></label>
    <label>Password
        <span class="password"><input type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required>
        <button type="button" data-reveal>Show</button></span></label>
    <label>Confirm password
        <span class="password"><input type="password" name="confirm_password" autocomplete="new-password" required>
        <button type="button" data-reveal>Show</button></span></label>
    <p class="muted wide">Use at least 8 characters with a letter and a number.</p>
    <button class="btn btn-primary wide">Create account</button>
</form>
<p class="muted center">Already registered? <a href="login.php">Log in</a></p>
<?php page_end();
