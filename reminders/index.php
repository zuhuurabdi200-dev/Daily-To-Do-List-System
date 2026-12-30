<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login();
$uid = $user['user_id'];

$tasks = array_column(db_run('SELECT task_id, title FROM tasks WHERE user_id = ? ORDER BY title', [$uid])->fetchAll(), 'title', 'task_id');
$find = fn(int $id) => db_run('SELECT * FROM reminders WHERE reminder_id = ? AND user_id = ?', [$id, $uid])->fetch();

$errors = [];
$editId = (int) query('edit');
$form = ['title' => '', 'description' => '', 'date' => '', 'time' => '', 'task_id' => (string) (int) query('task')];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post('action');
    $id = (int) post('reminder_id');
    $old = $action === 'add' ? null : $find($id);

    if ($action !== 'add' && !$old) {
        flash('error', 'Reminder not found.');
        redirect('index.php');
    }
    if ($action === 'delete') {
        db_run('DELETE FROM reminders WHERE reminder_id = ? AND user_id = ?', [$id, $uid]);
        flash('success', 'Reminder deleted.');
        redirect('index.php');
    }
    if ($action === 'complete' || $action === 'reopen') {
        db_run('UPDATE reminders SET status = ? WHERE reminder_id = ? AND user_id = ?',
            [$action === 'complete' ? 'Completed' : 'Pending', $id, $uid]);
        flash('success', $action === 'complete' ? 'Reminder completed.' : 'Reminder reopened.');
        redirect('index.php');
    }

    if ($action === 'add' || $action === 'update') {
        $editId = $action === 'update' ? $id : 0;
        foreach ($form as $key => $_) $form[$key] = post($key);
        $taskId = (int) $form['task_id'];

        if ($form['title'] === '' || mb_strlen($form['title']) > 150) $errors[] = 'Enter a title of up to 150 characters.';
        if (mb_strlen($form['description']) > 1000) $errors[] = 'Keep the description under 1,000 characters.';
        if ($form['date'] === '' || !valid_date($form['date'])) $errors[] = 'Choose a valid date.';
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $form['time'])) $errors[] = 'Choose a valid time.';
        if ($taskId !== 0 && !isset($tasks[$taskId])) $errors[] = 'Choose one of your own tasks.';

        $when = $form['date'] . ' ' . $form['time'] . ':00';
        // A new or changed time must be in the future. An unchanged past time is allowed when editing.
        if (!$errors && (!$old || $old['remind_at'] !== $when) && $when <= date('Y-m-d H:i:s')) {
            $errors[] = 'Choose a date and time in the future.';
        }

        if (!$errors) {
            $values = [$taskId ?: null, $form['title'], $form['description'] ?: null, $when];
            if ($action === 'add') {
                db_run('INSERT INTO reminders (task_id, title, description, remind_at, user_id) VALUES (?,?,?,?,?)', [...$values, $uid]);
            } else {
                db_run('UPDATE reminders SET task_id=?, title=?, description=?, remind_at=? WHERE reminder_id=? AND user_id=?', [...$values, $id, $uid]);
            }
            flash('success', $action === 'add' ? 'Reminder added.' : 'Reminder updated.');
            redirect('index.php');
        }
    }
} elseif ($editId) {
    $row = $find($editId);
    if (!$row) {
        flash('error', 'Reminder not found.');
        redirect('index.php');
    }
    $form = ['title' => $row['title'], 'description' => (string) $row['description'], 'date' => substr($row['remind_at'], 0, 10),
        'time' => substr($row['remind_at'], 11, 5), 'task_id' => (string) $row['task_id']];
}

$groups = ['Due now' => [], 'Upcoming' => [], 'Completed' => []];
foreach (db_run('SELECT * FROM reminders WHERE user_id = ? ORDER BY remind_at', [$uid])->fetchAll() as $r) {
    $group = $r['status'] === 'Completed' ? 'Completed' : ($r['remind_at'] <= date('Y-m-d H:i:s') ? 'Due now' : 'Upcoming');
    $groups[$group][] = $r;
}

page_start('Reminders', $user, 'reminders');
?>
<header class="page-head"><div><h1>Reminders</h1><p class="muted">Alerts appear inside DAILY while you are logged in. No email or SMS is sent.</p></div></header>

<?php foreach ($groups as $name => $rows): ?>
<section class="card<?= $name === 'Due now' && $rows ? ' due' : '' ?>">
    <h2><?= $name ?> (<?= count($rows) ?>)</h2>
    <?php if (!$rows): ?><p class="empty">Nothing here.</p><?php else: ?>
    <ul class="list"><?php foreach ($rows as $r): ?>
        <li><div><span class="strong"><?= e($r['title']) ?></span>
                <?php if ($r['description']): ?><p class="muted prose"><?= e($r['description']) ?></p><?php endif; ?>
                <?php if (isset($tasks[$r['task_id']])): ?><a href="../tasks/view.php?id=<?= (int) $r['task_id'] ?>">Task: <?= e($tasks[$r['task_id']]) ?></a><?php endif; ?></div>
            <span class="meta"><?= e(show_datetime($r['remind_at'], $user)) ?></span>
            <div class="actions">
                <?php foreach ([[$r['status'] === 'Completed' ? 'reopen' : 'complete', $r['status'] === 'Completed' ? 'Reopen' : 'Done', ''], ['delete', 'Delete', ' btn-danger']] as [$act, $label, $class]): ?>
                <form method="post" action="index.php"<?= $act === 'delete' ? ' data-confirm="Delete this reminder?"' : '' ?>>
                    <?= csrf_field() ?><input type="hidden" name="action" value="<?= $act ?>">
                    <input type="hidden" name="reminder_id" value="<?= (int) $r['reminder_id'] ?>">
                    <button class="btn btn-small<?= $class ?>"><?= $label ?></button>
                </form>
                <?php endforeach; ?>
                <a class="btn btn-small" href="index.php?edit=<?= (int) $r['reminder_id'] ?>#reminder-form">Edit</a>
            </div></li>
    <?php endforeach; ?></ul><?php endif; ?>
</section>
<?php endforeach; ?>

<section class="card" id="reminder-form">
    <h2><?= $editId ? 'Edit reminder' : 'Add reminder' ?></h2>
    <?php show_errors($errors); ?>
    <form method="post" action="index.php#reminder-form" class="grid">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $editId ? 'update' : 'add' ?>">
        <input type="hidden" name="reminder_id" value="<?= $editId ?>">
        <label class="wide">Title <input name="title" value="<?= e($form['title']) ?>" maxlength="150" required></label>
        <label class="wide">Description <textarea name="description" rows="2" maxlength="1000"><?= e($form['description']) ?></textarea></label>
        <label>Date <input type="date" name="date" value="<?= e($form['date']) ?>" required></label>
        <label>Time <input type="time" name="time" value="<?= e($form['time']) ?>" required></label>
        <label class="wide">Linked task <select name="task_id"><option value="0">None</option><?= options($tasks, $form['task_id'], true) ?></select></label>
        <div class="actions wide"><button class="btn btn-primary"><?= $editId ? 'Save changes' : 'Add reminder' ?></button>
            <?php if ($editId): ?><a class="btn" href="index.php">Cancel</a><?php endif; ?></div>
    </form>
</section>
<?php page_end();
