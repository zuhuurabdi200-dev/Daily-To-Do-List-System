<?php
require_once __DIR__ . '/includes/bootstrap.php';
$user = require_login('');
$uid = $user['user_id'];
$today = date('Y-m-d');

$stats = db_run("SELECT COUNT(*) AS total,
        COALESCE(SUM(status = 'Pending'), 0) AS pending,
        COALESCE(SUM(status = 'In Progress'), 0) AS progress,
        COALESCE(SUM(status = 'Completed'), 0) AS completed,
        COALESCE(SUM(status <> 'Completed' AND due_date < ?), 0) AS overdue
    FROM tasks WHERE user_id = ?", [$today, $uid])->fetch();

$list = fn(string $where, array $params, string $order) => db_run(
    "SELECT t.task_id, t.title, t.priority, t.status, t.due_date FROM tasks t WHERE t.user_id = ? $where ORDER BY $order LIMIT 5",
    [$uid, ...$params])->fetchAll();

$overdue  = $list("AND t.status <> 'Completed' AND t.due_date < ?", [$today], 't.due_date');
$upcoming = $list("AND t.status <> 'Completed' AND t.due_date BETWEEN ? AND ?", [$today, date('Y-m-d', strtotime('+7 days'))], 't.due_date');
$recent   = $list('', [], 't.created_at DESC, t.task_id DESC');
$due = db_run("SELECT title, remind_at FROM reminders WHERE user_id = ? AND status = 'Pending' AND remind_at <= ? ORDER BY remind_at LIMIT 5",
    [$uid, date('Y-m-d H:i:s')])->fetchAll();

$percent = fn($n) => $stats['total'] ? round($n * 100 / $stats['total']) : 0;

function task_list(array $tasks, array $user, string $empty): void
{
    if (!$tasks) { echo '<p class="empty">' . e($empty) . '</p>'; return; }
    echo '<ul class="list">';
    foreach ($tasks as $t) {
        echo '<li><a href="tasks/view.php?id=' . (int) $t['task_id'] . '">' . e($t['title']) . '</a>'
            . '<span class="meta' . (is_overdue($t) ? ' late' : '') . '">Due: ' . e(show_date($t['due_date'], $user)) . '</span>'
            . badge($t['status']) . '</li>';
    }
    echo '</ul>';
}

page_start('Dashboard', $user, 'dashboard', '');
?>
<header class="page-head">
    <div><h1>Welcome back, <?= e($user['first_name']) ?></h1>
        <p class="muted"><?= e(date('l, ' . $user['prefs']['date_format'])) ?>. <?= (int) $stats['overdue'] ?> overdue task(s).</p></div>
    <a class="btn btn-primary" href="tasks/index.php#task-form">Add task</a>
</header>

<?php if ($due && $user['prefs']['reminder_alerts']): ?>
<div class="notice"><strong>Reminders due:</strong>
    <?= e(implode(', ', array_column($due, 'title'))) ?>. <a href="reminders/index.php">Open reminders</a></div>
<?php endif; ?>

<section class="stats">
    <?php foreach ([['Total tasks', 'total', '', 'all'], ['Pending', 'pending', '?status=Pending', 'pending'],
        ['In progress', 'progress', '?status=In+Progress', 'progress'], ['Completed', 'completed', '?status=Completed', 'done']] as [$label, $key, $qs, $class]): ?>
    <a class="stat stat-<?= $class ?>" href="tasks/index.php<?= $qs ?>">
        <span><?= $label ?></span><strong><?= (int) $stats[$key] ?></strong></a>
    <?php endforeach; ?>
</section>

<section class="card">
    <h2>Completion</h2>
    <div class="meter" role="img" aria-label="<?= $percent($stats['completed']) ?>% completed, <?= $percent($stats['progress']) ?>% in progress">
        <span class="done" style="width:<?= $percent($stats['completed']) ?>%"></span>
        <span class="doing" style="width:<?= $percent($stats['progress']) ?>%"></span>
    </div>
    <p class="muted"><?= $percent($stats['completed']) ?>% completed, <?= $percent($stats['progress']) ?>% in progress, the rest pending.</p>
</section>

<div class="columns">
    <section class="card"><h2>Overdue</h2><?php task_list($overdue, $user, 'Nothing is overdue.'); ?>
        <?php if ($overdue): ?><a href="tasks/index.php?view=overdue">See all overdue tasks</a><?php endif; ?></section>
    <section class="card"><h2>Due in the next 7 days</h2><?php task_list($upcoming, $user, 'No deadlines this week.'); ?></section>
    <section class="card"><h2>Recent tasks</h2><?php task_list($recent, $user, 'No tasks yet. Add your first one.'); ?></section>
    <section class="card"><h2>Quick add</h2>
        <form method="post" action="tasks/index.php" class="stack">
            <?= csrf_field() ?><input type="hidden" name="action" value="add">
            <input type="hidden" name="priority" value="<?= e($user['prefs']['default_priority']) ?>">
            <input type="hidden" name="status" value="<?= e($user['prefs']['default_status']) ?>">
            <label>Task title <input name="title" maxlength="200" required></label>
            <label>Due date <input type="date" name="due_date"></label>
            <button class="btn btn-primary">Add task</button>
        </form>
        <p class="links"><a href="categories/index.php">Manage categories</a> <a href="reminders/index.php">Add a reminder</a></p>
    </section>
</div>
<?php page_end();
