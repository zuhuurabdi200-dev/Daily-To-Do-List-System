<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login();

$task = db_run('SELECT t.*, c.category_name FROM tasks t
    LEFT JOIN categories c ON c.category_id = t.category_id AND c.user_id = t.user_id
    WHERE t.task_id = ? AND t.user_id = ?', [(int) query('id'), $user['user_id']])->fetch();
if (!$task) {
    flash('error', 'Task not found.');
    redirect('index.php');
}
$reminders = db_run('SELECT title, remind_at, status FROM reminders WHERE task_id = ? AND user_id = ? ORDER BY remind_at',
    [$task['task_id'], $user['user_id']])->fetchAll();

page_start('Task details', $user, 'tasks');
?>
<header class="page-head"><div><h1><?= e($task['title']) ?></h1>
    <p><?= badge($task['status']) ?> <?= badge($task['priority']) ?><?= is_overdue($task) ? ' <span class="late">Overdue</span>' : '' ?></p></div>
    <div class="actions"><a class="btn" href="index.php">Back</a>
        <a class="btn btn-primary" href="index.php?edit=<?= (int) $task['task_id'] ?>#task-form">Edit task</a></div></header>
<section class="card">
    <h2>Description</h2>
    <p class="prose"><?= e($task['description'] ?: 'No description.') ?></p>
    <dl>
        <dt>Category</dt><dd><?= e($task['category_name'] ?? 'Uncategorized') ?></dd>
        <dt>Start date</dt><dd><?= e(show_date($task['start_date'], $user)) ?></dd>
        <dt>Due date</dt><dd><?= e(show_date($task['due_date'], $user)) ?></dd>
        <dt>Created</dt><dd><?= e(show_datetime($task['created_at'], $user)) ?></dd>
        <dt>Updated</dt><dd><?= e(show_datetime($task['updated_at'], $user)) ?></dd>
    </dl>
</section>
<section class="card"><h2>Reminders</h2>
    <?php if (!$reminders): ?><p class="empty">No reminders for this task.</p><?php else: ?>
    <ul class="list"><?php foreach ($reminders as $r): ?>
        <li><span><?= e($r['title']) ?></span><span class="meta"><?= e(show_datetime($r['remind_at'], $user)) ?></span><?= badge($r['status']) ?></li>
    <?php endforeach; ?></ul><?php endif; ?>
    <a href="../reminders/index.php?task=<?= (int) $task['task_id'] ?>#reminder-form">Add a reminder for this task</a>
</section>
<?php page_end();
