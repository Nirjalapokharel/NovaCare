<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_helpers.php';

$base_path = '../';
require_admin($base_path);

// Handle close / reopen / delete item actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Invalid form session. Please try again.');
        header('Location: items.php');
        exit;
    }

    $action = $_POST['action'] ?? '';
    $item_id = isset($_POST['item_id']) ? (int) $_POST['item_id'] : 0;

    if ($item_id > 0) {
        if ($action === 'close') {
            $pdo->prepare("UPDATE items SET status = 'CLOSED' WHERE item_id = ?")->execute([$item_id]);
            set_flash('success', 'Item ' . format_item_ref($item_id) . ' marked as CLOSED.');
        } elseif ($action === 'reopen') {
            $pdo->prepare("UPDATE items SET status = 'OPEN' WHERE item_id = ?")->execute([$item_id]);
            set_flash('success', 'Item ' . format_item_ref($item_id) . ' reopened.');
        } elseif ($action === 'delete') {
            $pdo->prepare('DELETE FROM items WHERE item_id = ?')->execute([$item_id]);
            set_flash('success', 'Item ' . format_item_ref($item_id) . ' deleted.');
        }
    }

    header('Location: items.php');
    exit;
}

$type_filter = strtoupper(trim($_GET['type'] ?? 'ALL'));
$sql = 'SELECT i.item_id, i.item_name, i.type, i.location, i.item_date, i.status,
               c.category_name, u.name AS reporter_name
        FROM items i
        JOIN categories c ON i.category_id = c.category_id
        JOIN users u ON i.reporter_user_id = u.user_id';
$params = [];
if ($type_filter === 'LOST' || $type_filter === 'FOUND') {
    $sql .= ' WHERE i.type = ?';
    $params[] = $type_filter;
}
$sql .= ' ORDER BY i.created_at DESC, i.item_id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

$page_title = 'Manage Items — Admin Panel';
$active_nav = 'admin';
$extra_css = [];
$extra_js = ['js/main.js'];

require __DIR__ . '/../includes/header.php';
?>

    <main class="flex-1">
      <section class="max-w-7xl mx-auto px-page-margin pt-8 pb-12 flex flex-col gap-gutter-lg">

        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-gutter-md">
          <div class="flex flex-col gap-1">
            <h1 class="font-headline text-headline-lg text-light-on-surface">Manage Item Reports</h1>
            <p class="font-body text-body-md text-light-on-surface-variant">View, edit, close, or delete lost and found item reports.</p>
          </div>
          <nav class="flex flex-wrap gap-gutter-sm" aria-label="Admin sections">
            <a href="dashboard.php" class="px-3.5 py-2 rounded-sm bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low font-label text-label-sm">Overview</a>
            <a href="claims.php" class="px-3.5 py-2 rounded-sm bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low font-label text-label-sm">Claims</a>
            <a href="items.php" class="px-3.5 py-2 rounded-sm bg-light-primary text-light-on-primary font-label text-label-sm">Items</a>
            <a href="users.php" class="px-3.5 py-2 rounded-sm bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low font-label text-label-sm">Users</a>
            <a href="categories.php" class="px-3.5 py-2 rounded-sm bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low font-label text-label-sm">Categories</a>
          </nav>
        </div>

        <div class="flex flex-wrap items-center gap-gutter-sm">
          <?php foreach (['ALL', 'FOUND', 'LOST'] as $tf): ?>
            <a href="items.php<?= $tf !== 'ALL' ? '?type=' . e($tf) : '' ?>" class="px-3.5 py-1.5 rounded-full font-label text-label-sm <?= $type_filter === $tf ? 'bg-light-primary text-light-on-primary border border-light-primary' : 'bg-light-surface-container-lowest text-light-on-surface-variant border border-light-outline-variant hover:bg-light-surface-container-low' ?>"><?= e($tf) ?></a>
          <?php endforeach; ?>
        </div>

        <div class="bg-light-surface-container-lowest rounded-lg border border-light-outline-variant overflow-hidden">
          <?php if (empty($items)): ?>
            <div class="p-8 text-center text-light-on-surface-variant font-body text-body-md">No item reports found.</div>
          <?php else: ?>
            <div class="overflow-x-auto">
              <table class="w-full text-left border-collapse">
                <thead class="bg-light-surface-container-low border-b border-light-outline-variant">
                  <tr>
                    <th class="px-4 py-3 font-label text-label-sm text-light-on-surface-variant">Ref</th>
                    <th class="px-4 py-3 font-label text-label-sm text-light-on-surface-variant">Item</th>
                    <th class="px-4 py-3 font-label text-label-sm text-light-on-surface-variant">Type</th>
                    <th class="px-4 py-3 font-label text-label-sm text-light-on-surface-variant">Reporter</th>
                    <th class="px-4 py-3 font-label text-label-sm text-light-on-surface-variant">Location</th>
                    <th class="px-4 py-3 font-label text-label-sm text-light-on-surface-variant">Status</th>
                    <th class="px-4 py-3 font-label text-label-sm text-light-on-surface-variant text-right">Actions</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-light-surface-container-low">
                  <?php foreach ($items as $item): ?>
                    <tr>
                      <td class="px-4 py-3 font-mono text-mono-sm text-light-on-surface-variant whitespace-nowrap"><?= e(format_item_ref($item['item_id'])) ?></td>
                      <td class="px-4 py-3">
                        <a href="../item-detail.php?id=<?= (int) $item['item_id'] ?>" class="font-title text-title-md text-light-primary hover:underline"><?= e($item['item_name']) ?></a>
                        <div class="text-xs text-light-on-surface-variant"><?= e($item['category_name']) ?> · <?= e(date('M j, Y', strtotime($item['item_date']))) ?></div>
                      </td>
                      <td class="px-4 py-3 whitespace-nowrap">
                        <span class="inline-flex px-2.5 py-0.5 rounded-full font-label text-label-sm <?= $item['type'] === 'FOUND' ? 'bg-success-container text-on-success-container' : 'bg-warning-container text-on-warning-container' ?>"><?= e($item['type']) ?></span>
                      </td>
                      <td class="px-4 py-3 font-body text-body-md text-light-on-surface whitespace-nowrap"><?= e($item['reporter_name']) ?></td>
                      <td class="px-4 py-3 font-body text-body-md text-light-on-surface-variant whitespace-nowrap"><?= e($item['location']) ?></td>
                      <td class="px-4 py-3 whitespace-nowrap">
                        <span class="inline-flex px-2.5 py-0.5 rounded-full font-label text-label-sm bg-light-surface-container-low text-light-on-surface border border-light-outline-variant"><?= e($item['status']) ?></span>
                      </td>
                      <td class="px-4 py-3 whitespace-nowrap text-right">
                        <div class="inline-flex items-center gap-1.5">
                          <a href="../user/edit-item.php?id=<?= (int) $item['item_id'] ?>" class="px-2.5 py-1 rounded-sm bg-light-surface-container-low text-light-on-surface border border-light-outline-variant font-label text-label-sm">Edit</a>
                          <form method="post" action="items.php" class="inline">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="item_id" value="<?= (int) $item['item_id'] ?>">
                            <?php if ($item['status'] === 'CLOSED'): ?>
                              <button type="submit" name="action" value="reopen" class="px-2.5 py-1 rounded-sm bg-success-container text-on-success-container font-label text-label-sm">Reopen</button>
                            <?php else: ?>
                              <button type="submit" name="action" value="close" class="px-2.5 py-1 rounded-sm bg-light-surface-container-low text-light-on-surface border border-light-outline-variant font-label text-label-sm">Close</button>
                            <?php endif; ?>
                          </form>
                          <form method="post" action="items.php" class="inline" onsubmit="return confirm('Permanently delete this item report and its claims?');">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="item_id" value="<?= (int) $item['item_id'] ?>">
                            <button type="submit" name="action" value="delete" class="px-2.5 py-1 rounded-sm bg-light-error-container text-light-on-error-container font-label text-label-sm">Delete</button>
                          </form>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>

      </section>
    </main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
