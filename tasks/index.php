<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login();
$uid = $user['user_id'];

$categories = db_run('SELECT category_id, category_name FROM categories WHERE user_id = ? ORDER BY category_name', [$uid])->fetchAll();
$categoryNames = array_column($categories, 'category_name', 'category_id');

// The current search and filters, kept after saving, deleting or changing status.
$filters = [];
foreach (['search', 'priority', 'status', 'category_id', 'view', 'sort'] as $key) {
    if (query($key) !== '') $filters[$key] = query($key);
}
$back = 'index.php' . ($filters ? '?' . http_build_query($filters) : '');

$find = fn(int $id) => db_run('SELECT * FROM tasks WHERE task_id = ? AND user_id = ?', [$id, $uid])->fetch();

$errors = [];
$editId = (int) query('edit');
$form = ['title' => '', 'description' => '', 'category_id' => '', 'priority' => $user['prefs']['default_priority'],
    'status' => $user['prefs']['default_status'], 'start_date' => '', 'due_date' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post('action');
    $taskId = (int) post('task_id');

    if ($action !== 'add' && !$find($taskId)) {
        flash('error', 'Task not found.');
        redirect($back);
    }

    if ($action === 'delete') {
        db_run('DELETE FROM tasks WHERE task_id = ? AND user_id = ?', [$taskId, $uid]);
        flash('success', 'Task deleted.');
        redirect($back);
    }

    if ($action === 'status') {
        if (in_array(post('status'), STATUSES, true)) {
            db_run('UPDATE tasks SET status = ? WHERE task_id = ? AND user_id = ?', [post('status'), $taskId, $uid]);
            flash('success', 'Task status updated.');
        } else {
            flash('error', 'Choose a valid status.');
        }
        redirect($back);
    }

    if ($action === 'add' || $action === 'update') {
        $editId = $action === 'update' ? $taskId : 0;
        foreach ($form as $key => $default) $form[$key] = post($key);
        $category = (int) $form['category_id'];

        if ($form['title'] === '' || mb_strlen($form['title']) > 200) $errors[] = 'Enter a title of up to 200 characters.';
        if (mb_strlen($form['description']) > 5000) $errors[] = 'Keep the description under 5,000 characters.';
        if (!in_array($form['priority'], PRIORITIES, true)) $errors[] = 'Choose a valid priority.';
        if (!in_array($form['status'], STATUSES, true)) $errors[] = 'Choose a valid status.';
        if (!valid_date($form['start_date']) || !valid_date($form['due_date'])) $errors[] = 'Enter valid dates.';
        elseif ($form['start_date'] && $form['due_date'] && $form['due_date'] < $form['start_date']) {
            $errors[] = 'The due date cannot be earlier than the start date.';
        }
        // A category must belong to the logged-in user.
        if ($category !== 0 && !isset($categoryNames[$category])) $errors[] = 'Choose one of your own categories.';

        if (!$errors) {
            $values = [$category ?: null, $form['title'], $form['description'], $form['priority'], $form['status'],
                $form['start_date'] ?: null, $form['due_date'] ?: null];
            if ($action === 'add') {
                db_run('INSERT INTO tasks (category_id, title, description, priority, status, start_date, due_date, user_id)
                        VALUES (?,?,?,?,?,?,?,?)', [...$values, $uid]);
                flash('success', 'Task added.');
            } else {
                db_run('UPDATE tasks SET category_id=?, title=?, description=?, priority=?, status=?, start_date=?, due_date=?
                        WHERE task_id=? AND user_id=?', [...$values, $taskId, $uid]);
                flash('success', 'Task updated.');
            }
            redirect($back);
        }
    }
} elseif ($editId) {
    $task = $find($editId);
    if ($task) {
        foreach ($form as $key => $_) $form[$key] = (string) $task[$key];
    } else {
        flash('error', 'Task not found.');
        redirect('index.php');
    }
}

// Search, filter and sort (always limited to this user).
$where = 't.user_id = ?';
$params = [$uid];
if (($s = $filters['search'] ?? '') !== '') {
    $like = '%' . addcslashes($s, '%_\\') . '%';
    $where .= ' AND (t.title LIKE ? OR t.description LIKE ?)';
    array_push($params, $like, $like);
}
foreach (['priority' => PRIORITIES, 'status' => STATUSES] as $column => $allowed) {
    if (in_array($filters[$column] ?? '', $allowed, true)) {
        $where .= " AND t.$column = ?";
        $params[] = $filters[$column];
    }
}
if ((int) ($filters['category_id'] ?? 0) > 0) {
    $where .= ' AND t.category_id = ?';
    $params[] = (int) $filters['category_id'];
}
$view = $filters['view'] ?? '';
if ($view === 'overdue' || $view === 'upcoming') {
    $where .= " AND t.status <> 'Completed' AND t.due_date " . ($view === 'overdue' ? '<' : '>=') . ' ?';
    $params[] = date('Y-m-d');
}
$sort = isset(SORTS[$filters['sort'] ?? '']) ? $filters['sort'] : $user['prefs']['default_sort'];
if (!isset(SORTS[$sort])) $sort = 'newest';

$tasks = db_run("SELECT t.*, c.category_name FROM tasks t
    LEFT JOIN categories c ON c.category_id = t.category_id AND c.user_id = t.user_id
    WHERE $where ORDER BY " . SORTS[$sort][1], $params)->fetchAll();

$action = $back;
$sortLabels = array_map(fn($s) => $s[0], SORTS);

page_start('My Tasks', $user, 'tasks');
?>
<header class="page-head"><div><h1>My Tasks</h1><p class="muted">Plan, track and finish your work.</p></div>
    <a class="btn btn-primary" href="#task-form">Add task</a></header>

<section class="card">
    <form method="get" class="filters" role="search">
        <label>Search <input name="search" value="<?= e($filters['search'] ?? '') ?>" placeholder="Title or description"></label>
        <label>Status <select name="status"><option value="">All</option><?= options(STATUSES, $filters['status'] ?? '') ?></select></label>
        <label>Priority <select name="priority"><option value="">All</option><?= options(PRIORITIES, $filters['priority'] ?? '') ?></select></label>
        <label>Category <select name="category_id"><option value="">All</option><?= options($categoryNames, $filters['category_id'] ?? '', true) ?></select></label>
        <label>Due <select name="view"><?= options(['' => 'Any time', 'overdue' => 'Overdue', 'upcoming' => 'Upcoming'], $view, true) ?></select></label>
        <label>Sort by <select name="sort"><?= options($sortLabels, $sort, true) ?></select></label>
        <div class="actions"><button class="btn btn-primary">Apply</button><a class="btn" href="index.php">Clear</a></div>
    </form>
</section>

<section class="card" id="task-results">
    <h2><?= count($tasks) ?> task(s)</h2>
    <?php if (!$tasks): ?>
        <p class="empty">No tasks match. Clear the filters or add a task below.</p>
    <?php else: ?>
    <table>
        <thead><tr><th>Task</th><th>Category</th><th>Priority</th><th>Due date</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($tasks as $t): ?>
            <tr<?= is_overdue($t) ? ' class="overdue"' : '' ?>>
                <td data-label="Task"><a class="strong" href="view.php?id=<?= (int) $t['task_id'] ?>"><?= e($t['title']) ?></a></td>
                <td data-label="Category"><?= e($t['category_name'] ?? 'Uncategorized') ?></td>
                <td data-label="Priority"><?= badge($t['priority']) ?></td>
                <td data-label="Due date"><?= e(show_date($t['due_date'], $user)) ?><?= is_overdue($t) ? ' <span class="late">Overdue</span>' : '' ?></td>
                <td data-label="Status">
                    <form method="post" action="<?= e($action) ?>" class="inline">
                        <?= csrf_field() ?><input type="hidden" name="action" value="status">
                        <input type="hidden" name="task_id" value="<?= (int) $t['task_id'] ?>">
                        <select name="status" aria-label="Status of <?= e($t['title']) ?>"><?= options(STATUSES, $t['status']) ?></select>
                        <button class="btn btn-small">Update</button>
                    </form></td>
                <td data-label="Actions"><div class="actions">
                    <a class="btn btn-small" href="index.php?<?= e(http_build_query($filters + ['edit' => $t['task_id']])) ?>#task-form">Edit</a>
                    <form method="post" action="<?= e($action) ?>" data-confirm="Delete this task? This cannot be undone.">
                        <?= csrf_field() ?><input type="hidden" name="action" value="delete">
                        <input type="hidden" name="task_id" value="<?= (int) $t['task_id'] ?>">
                        <button class="btn btn-small btn-danger">Delete</button>
                    </form></div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</section>

<section class="card" id="task-form">
    <h2><?= $editId ? 'Edit task' : 'Add task' ?></h2>
    <?php show_errors($errors); ?>
    <form method="post" action="<?= e($action) ?>#task-form" class="grid" data-dates>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $editId ? 'update' : 'add' ?>">
        <input type="hidden" name="task_id" value="<?= $editId ?>">
        <label class="wide">Title <input name="title" value="<?= e($form['title']) ?>" maxlength="200" required></label>
        <label class="wide">Description <textarea name="description" rows="4" maxlength="5000"><?= e($form['description']) ?></textarea></label>
        <label>Category <select name="category_id"><option value="0">No category</option><?= options($categoryNames, $form['category_id'], true) ?></select></label>
        <label>Priority <select name="priority"><?= options(PRIORITIES, $form['priority']) ?></select></label>
        <label>Status <select name="status"><?= options(STATUSES, $form['status']) ?></select></label>
        <span></span>
        <label>Start date <input type="date" name="start_date" value="<?= e($form['start_date']) ?>"></label>
        <label>Due date <input type="date" name="due_date" value="<?= e($form['due_date']) ?>"></label>
        <div class="actions wide"><button class="btn btn-primary"><?= $editId ? 'Save changes' : 'Add task' ?></button>
            <?php if ($editId): ?><a class="btn" href="<?= e($back) ?>">Cancel</a><?php endif; ?></div>
    </form>
</section>
<?php page_end();
