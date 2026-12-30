<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login();
$uid = $user['user_id'];

$find = fn(int $id) => db_run('SELECT * FROM categories WHERE category_id = ? AND user_id = ?', [$id, $uid])->fetch();

$errors = [];
$editId = (int) query('edit');
$form = ['category_name' => '', 'description' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post('action');
    $id = (int) post('category_id');

    if ($action !== 'add' && !$find($id)) {
        flash('error', 'Category not found.');
        redirect('index.php');
    }

    if ($action === 'delete') {
        // Tasks are kept: they simply become uncategorized.
        $conn->beginTransaction();
        db_run('UPDATE tasks SET category_id = NULL WHERE category_id = ? AND user_id = ?', [$id, $uid]);
        db_run('DELETE FROM categories WHERE category_id = ? AND user_id = ?', [$id, $uid]);
        $conn->commit();
        flash('success', 'Category deleted. Its tasks were kept.');
        redirect('index.php');
    }

    if ($action === 'add' || $action === 'update') {
        $editId = $action === 'update' ? $id : 0;
        $form = ['category_name' => post('category_name'), 'description' => post('description')];
        if ($form['category_name'] === '' || mb_strlen($form['category_name']) > 100) $errors[] = 'Enter a name of up to 100 characters.';
        if (mb_strlen($form['description']) > 1000) $errors[] = 'Keep the description under 1,000 characters.';

        if (!$errors) {
            try {
                if ($action === 'add') {
                    db_run('INSERT INTO categories (user_id, category_name, description) VALUES (?,?,?)',
                        [$uid, $form['category_name'], $form['description'] ?: null]);
                } else {
                    db_run('UPDATE categories SET category_name = ?, description = ? WHERE category_id = ? AND user_id = ?',
                        [$form['category_name'], $form['description'] ?: null, $id, $uid]);
                }
                flash('success', $action === 'add' ? 'Category created.' : 'Category updated.');
                redirect('index.php');
            } catch (PDOException $ex) {
                if ($ex->getCode() !== '23000') throw $ex;
                $errors[] = 'You already have a category with that name.';
            }
        }
    }
} elseif ($editId) {
    $row = $find($editId);
    if (!$row) {
        flash('error', 'Category not found.');
        redirect('index.php');
    }
    $form = ['category_name' => $row['category_name'], 'description' => (string) $row['description']];
}

$search = query('q');
$like = '%' . addcslashes($search, '%_\\') . '%';
$categories = db_run('SELECT c.*, COUNT(t.task_id) AS tasks FROM categories c
    LEFT JOIN tasks t ON t.category_id = c.category_id AND t.user_id = c.user_id
    WHERE c.user_id = ? AND c.category_name LIKE ?
    GROUP BY c.category_id ORDER BY c.category_name', [$uid, $like])->fetchAll();

page_start('Categories', $user, 'categories');
?>
<header class="page-head"><div><h1>Categories</h1><p class="muted">Group related tasks together.</p></div></header>

<section class="card" id="category-form">
    <h2><?= $editId ? 'Edit category' : 'Add category' ?></h2>
    <?php show_errors($errors); ?>
    <form method="post" action="index.php" class="stack">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $editId ? 'update' : 'add' ?>">
        <input type="hidden" name="category_id" value="<?= $editId ?>">
        <label>Name <input name="category_name" value="<?= e($form['category_name']) ?>" maxlength="100" required></label>
        <label>Description <textarea name="description" rows="2" maxlength="1000"><?= e($form['description']) ?></textarea></label>
        <div class="actions"><button class="btn btn-primary"><?= $editId ? 'Save changes' : 'Add category' ?></button>
            <?php if ($editId): ?><a class="btn" href="index.php">Cancel</a><?php endif; ?></div>
    </form>
</section>

<section class="card">
    <form method="get" class="filters" role="search">
        <label>Search categories <input name="q" value="<?= e($search) ?>"></label>
        <div class="actions"><button class="btn btn-primary">Search</button><a class="btn" href="index.php">Clear</a></div>
    </form>
    <?php if (!$categories): ?><p class="empty">No categories found.</p><?php else: ?>
    <table>
        <thead><tr><th>Name</th><th>Description</th><th>Tasks</th><th>Created</th><th>Actions</th></tr></thead>
        <tbody><?php foreach ($categories as $c): ?>
            <tr>
                <td data-label="Name" class="strong"><?= e($c['category_name']) ?></td>
                <td data-label="Description"><?= e($c['description'] ?: 'No description') ?></td>
                <td data-label="Tasks"><a href="../tasks/index.php?category_id=<?= (int) $c['category_id'] ?>"><?= (int) $c['tasks'] ?> task(s)</a></td>
                <td data-label="Created"><?= e(show_date($c['created_at'], $user)) ?></td>
                <td data-label="Actions"><div class="actions">
                    <a class="btn btn-small" href="index.php?edit=<?= (int) $c['category_id'] ?>">Edit</a>
                    <form method="post" action="index.php" data-confirm="Delete this category? Its tasks will be kept as uncategorized.">
                        <?= csrf_field() ?><input type="hidden" name="action" value="delete">
                        <input type="hidden" name="category_id" value="<?= (int) $c['category_id'] ?>">
                        <button class="btn btn-small btn-danger">Delete</button>
                    </form></div></td>
            </tr>
        <?php endforeach; ?></tbody>
    </table><?php endif; ?>
</section>
<?php page_end();
