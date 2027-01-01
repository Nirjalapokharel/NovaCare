<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_helpers.php';

$base_path = '../';
require_admin($base_path);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Invalid form session. Please try again.');
        header('Location: categories.php');
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = trim($_POST['category_name'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        if ($name === '') {
            set_flash('error', 'Category name is required.');
        } else {
            $chk = $pdo->prepare('SELECT category_id FROM categories WHERE category_name = ? LIMIT 1');
            $chk->execute([$name]);
            if ($chk->fetch()) {
                set_flash('error', 'A category with that name already exists.');
            } else {
                $ins = $pdo->prepare('INSERT INTO categories (category_name, description) VALUES (?, ?)');
                $ins->execute([$name, $desc !== '' ? $desc : null]);
                set_flash('success', 'Category "' . $name . '" added.');
            }
        }
    } elseif ($action === 'update') {
        $cat_id = isset($_POST['category_id']) ? (int) $_POST['category_id'] : 0;
        $name = trim($_POST['category_name'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        if ($cat_id > 0 && $name !== '') {
            $chk = $pdo->prepare('SELECT category_id FROM categories WHERE category_name = ? AND category_id <> ? LIMIT 1');
            $chk->execute([$name, $cat_id]);
            if ($chk->fetch()) {
                set_flash('error', 'Another category already uses that name.');
            } else {
                $upd = $pdo->prepare('UPDATE categories SET category_name = ?, description = ? WHERE category_id = ?');
                $upd->execute([$name, $desc !== '' ? $desc : null, $cat_id]);
                set_flash('success', 'Category updated.');
            }
        }
    } elseif ($action === 'delete') {
        $cat_id = isset($_POST['category_id']) ? (int) $_POST['category_id'] : 0;
        if ($cat_id > 0) {
            $cnt = $pdo->prepare('SELECT COUNT(*) FROM items WHERE category_id = ?');
            $cnt->execute([$cat_id]);
            if ((int) $cnt->fetchColumn() > 0) {
                set_flash('error', 'Cannot delete a category that is used by existing item reports.');
            } else {
                $pdo->prepare('DELETE FROM categories WHERE category_id = ?')->execute([$cat_id]);
                set_flash('success', 'Category deleted.');
            }
        }
    }

    header('Location: categories.php');
    exit;
}

$categories = $pdo->query(
    'SELECT c.category_id, c.category_name, c.description,
            (SELECT COUNT(*) FROM items i WHERE i.category_id = c.category_id) AS item_count
     FROM categories c
     ORDER BY c.category_name ASC'
)->fetchAll();

$page_title = 'Manage Categories — Admin Panel';
$active_nav = 'admin';
$extra_css = [];
$extra_js = ['js/main.js'];

require __DIR__ . '/../includes/header.php';
?>

    <main class="flex-1">
      <section class="max-w-7xl mx-auto px-page-margin pt-8 pb-12 flex flex-col gap-gutter-lg">

        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-gutter-md">
          <div class="flex flex-col gap-1">
            <h1 class="font-headline text-headline-lg text-light-on-surface">Manage Categories</h1>
            <p class="font-body text-body-md text-light-on-surface-variant">Add, rename, or remove categories used in item reports and filters.</p>
          </div>
          <nav class="flex flex-wrap gap-gutter-sm" aria-label="Admin sections">
            <a href="dashboard.php" class="px-3.5 py-2 rounded-sm bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low font-label text-label-sm">Overview</a>
            <a href="claims.php" class="px-3.5 py-2 rounded-sm bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low font-label text-label-sm">Claims</a>
            <a href="items.php" class="px-3.5 py-2 rounded-sm bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low font-label text-label-sm">Items</a>
            <a href="users.php" class="px-3.5 py-2 rounded-sm bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low font-label text-label-sm">Users</a>
            <a href="categories.php" class="px-3.5 py-2 rounded-sm bg-light-primary text-light-on-primary font-label text-label-sm">Categories</a>
          </nav>
        </div>

        <!-- Add Category Form -->
        <form method="post" action="categories.php" class="bg-light-surface-container-lowest rounded-lg border border-light-outline-variant p-5 grid grid-cols-1 md:grid-cols-12 gap-gutter-md items-end">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="add">

          <div class="md:col-span-4 flex flex-col gap-1.5">
            <label for="category_name" class="font-label text-label-sm text-light-on-surface">New Category Name</label>
            <input id="category_name" name="category_name" type="text" required placeholder="e.g., Books &amp; Notebooks" class="w-full px-3 py-2 rounded-sm bg-light-surface border border-light-outline-variant font-body text-body-md text-light-on-surface">
          </div>

          <div class="md:col-span-6 flex flex-col gap-1.5">
            <label for="description" class="font-label text-label-sm text-light-on-surface">Description (optional)</label>
            <input id="description" name="description" type="text" placeholder="Short description of items in this category" class="w-full px-3 py-2 rounded-sm bg-light-surface border border-light-outline-variant font-body text-body-md text-light-on-surface">
          </div>

          <div class="md:col-span-2">
            <button type="submit" class="w-full px-4 py-2 rounded-sm bg-light-primary text-light-on-primary hover:bg-light-primary-container font-label text-label-lg">Add</button>
          </div>
        </form>

        <!-- Categories Table -->
        <div class="bg-light-surface-container-lowest rounded-lg border border-light-outline-variant overflow-hidden">
          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
              <thead class="bg-light-surface-container-low border-b border-light-outline-variant">
                <tr>
                  <th class="px-4 py-3 font-label text-label-sm text-light-on-surface-variant">Name</th>
                  <th class="px-4 py-3 font-label text-label-sm text-light-on-surface-variant">Description</th>
                  <th class="px-4 py-3 font-label text-label-sm text-light-on-surface-variant">Items</th>
                  <th class="px-4 py-3 font-label text-label-sm text-light-on-surface-variant text-right">Actions</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-light-surface-container-low">
                <?php foreach ($categories as $cat): ?>
                  <tr>
                    <td class="px-4 py-3" colspan="3">
                      <form method="post" action="categories.php" class="grid grid-cols-1 md:grid-cols-12 gap-2 items-center">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="category_id" value="<?= (int) $cat['category_id'] ?>">
                        <div class="md:col-span-4">
                          <input type="text" name="category_name" required value="<?= e($cat['category_name']) ?>" class="w-full px-2.5 py-1.5 rounded-sm bg-light-surface border border-light-outline-variant font-body text-body-md text-light-on-surface">
                        </div>
                        <div class="md:col-span-6">
                          <input type="text" name="description" value="<?= e($cat['description'] ?? '') ?>" class="w-full px-2.5 py-1.5 rounded-sm bg-light-surface border border-light-outline-variant font-body text-body-md text-light-on-surface-variant">
                        </div>
                        <div class="md:col-span-2 flex items-center justify-between gap-2">
                          <span class="font-mono text-mono-sm text-light-on-surface-variant tabular-nums"><?= (int) $cat['item_count'] ?> items</span>
                          <button type="submit" class="px-2.5 py-1 rounded-sm bg-light-surface-container-low text-light-on-surface border border-light-outline-variant font-label text-label-sm">Save</button>
                        </div>
                      </form>
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                      <form method="post" action="categories.php" class="inline" onsubmit="return confirm('Delete this category?');">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="category_id" value="<?= (int) $cat['category_id'] ?>">
                        <button type="submit" <?= (int) $cat['item_count'] > 0 ? 'disabled' : '' ?> class="px-2.5 py-1 rounded-sm bg-light-error-container text-light-on-error-container font-label text-label-sm disabled:opacity-40 disabled:cursor-not-allowed">Delete</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

      </section>
    </main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
