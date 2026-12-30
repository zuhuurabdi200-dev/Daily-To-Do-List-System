<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login();
$uid = $user['user_id'];
$errors = [];
$folder = APP_ROOT . '/uploads/avatars/';
$d = [];
foreach (['first_name', 'last_name', 'sex', 'phone', 'email', 'username'] as $key) $d[$key] = (string) $user[$key];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($d as $key => $_) $d[$key] = post($key);
    $errors = validate_person($d, $user);

    $newFile = null;
    $upload = $_FILES['picture'] ?? null;
    if ($upload && is_int($upload['error']) && $upload['error'] !== UPLOAD_ERR_NO_FILE) {
        $types = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
        $ext = strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION));
        if ($upload['error'] !== UPLOAD_ERR_OK || $upload['size'] > 2 * 1024 * 1024) {
            $errors[] = 'The picture must be 2 MB or smaller.';
        } else {
            // Check the real content, not only the file name.
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
            if (($types[$ext] ?? '') !== $mime || !getimagesize($upload['tmp_name'])) {
                $errors[] = 'Choose a real JPG, PNG or WebP picture.';
            } else {
                $newFile = bin2hex(random_bytes(16)) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
            }
        }
    }

    if (!$errors && $newFile && !move_uploaded_file($upload['tmp_name'], $folder . $newFile)) {
        $errors[] = 'The picture could not be saved.';
    }

    if (!$errors) {
        $old = $user['profile_picture'];
        $picture = post('remove_picture') === '1' ? null : $old;
        if ($newFile) $picture = $newFile;
        try {
            db_run('UPDATE users SET first_name=?, last_name=?, sex=?, phone=?, email=?, username=?, profile_picture=? WHERE user_id=?',
                [...array_values($d), $picture, $uid]);
        } catch (PDOException $ex) {
            if ($newFile) unlink($folder . $newFile);
            if ($ex->getCode() !== '23000') throw $ex;
            $errors[] = 'That email or username is already in use.';
        }
        if (!$errors) {
            // Delete only files that this application created.
            if ($old && $old !== $picture && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $old) && is_file($folder . $old)) {
                unlink($folder . $old);
            }
            flash('success', 'Profile saved.');
            redirect('index.php');
        }
    }
}

page_start('Profile', $user, 'profile');
?>
<header class="page-head"><div><h1>Profile</h1><p class="muted">Your name, contact details and picture.</p></div></header>
<section class="card">
    <?php show_errors($errors); ?>
    <form method="post" enctype="multipart/form-data" class="grid">
        <?= csrf_field() ?>
        <div class="wide picture"><?= avatar($user, '../') ?>
            <label>Profile picture (JPG, PNG or WebP, up to 2 MB) <input type="file" name="picture" accept=".jpg,.jpeg,.png,.webp"></label></div>
        <?php if ($user['profile_picture']): ?><label class="check wide"><input type="checkbox" name="remove_picture" value="1"> Remove current picture</label><?php endif; ?>
        <label>First name <input name="first_name" value="<?= e($d['first_name']) ?>" maxlength="100" required></label>
        <label>Last name <input name="last_name" value="<?= e($d['last_name']) ?>" maxlength="100" required></label>
        <label>Sex <select name="sex" required><option value="">Choose</option><?= options(SEXES, $d['sex']) ?></select></label>
        <label>Phone <input type="tel" name="phone" value="<?= e($d['phone']) ?>" maxlength="20" required></label>
        <label>Email <input type="email" name="email" value="<?= e($d['email']) ?>" maxlength="150" required></label>
        <label>Username <input name="username" value="<?= e($d['username']) ?>" maxlength="50" required></label>
        <div class="wide"><button class="btn btn-primary">Save profile</button></div>
    </form>
</section>
<?php page_end();
