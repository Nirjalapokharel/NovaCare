<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_helpers.php';

$base_path = '../';
require_admin($base_path);

// Handle activate/deactivate or role change
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Invalid form session. Please try again.');
        header('Location: users.php');
        exit;
    }

    $target_user_id = isset($_POST['user_id']) ? (int) $_POST['user_id'] : 0;
    $action = $_POST['action'] ?? '';

    if ($target_user_id === current_user_id()) {
        set_flash('error', 'You cannot deactivate or demote your own administrator account.');
    } elseif ($target_user_id > 0) {
        if ($action === 'deactivate') {
            $pdo->prepare("UPDATE users SET account_status = 'DEACTIVATED' WHERE user_id = ?")->execute([$target_user_id]);
            set_flash('success', 'User account deactivated. Existing records were preserved.');
        } elseif ($action === 'activate') {
            $pdo->prepare("UPDATE users SET account_status = 'ACTIVE' WHERE user_id = ?")->execute([$target_user_id]);
            set_flash('success', 'User account activated.');
        } elseif ($action === 'make_admin') {
            $pdo->prepare("UPDATE users SET role = 'ADMIN' WHERE user_id = ?")->execute([$target_user_id]);
            set_flash('success', 'User role updated to ADMIN.');
        } elseif ($action === 'make_user') {
            $pdo->prepare("UPDATE users SET role = 'USER' WHERE user_id = ?")->execute([$target_user_id]);
            set_flash('success', 'User role updated to USER.');
        }
    }

    header('Location: users.php');
    exit;
}

$users = $pdo->query(
    'SELECT u.user_id, u.name, u.student_id, u.email, u.phone, u.role, u.account_status, u.created_at,
            (SELECT COUNT(*) FROM items i WHERE i.reporter_user_id = u.user_id) AS report_count,
            (SELECT COUNT(*) FROM claims c WHERE c.claimant_user_id = u.user_id) AS claim_count
     FROM users u
     ORDER BY u.created_at DESC, u.user_id DESC'
)->fetchAll();

$page_title = 'Manage Users — Admin Panel';
$active_nav = 'admin';
$extra_css = [];
$extra_js = ['js/main.js'];

require __DIR__ . '/../includes/header.php';
?>

    <main class="flex-1">
      <section class="max-w-7xl mx-auto px-page-margin pt-8 pb-12 flex flex-col gap-gutter-lg">

        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-gutter-md">
          <div class="flex flex-col gap-1">
            <h1 class="font-headline text-headline-lg text-light-on-surface">Manage Users</h1>
            <p class="font-body text-body-md text-light-on-surface-variant">Activate, deactivate, or update account roles. Deactivating preserves item and claim history.</p>
          </div>
          <nav class="flex flex-wrap gap-gutter-sm" aria-label="Admin sections">
            <a href="dashboard.php" class="px-3.5 py-2 rounded-sm bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low font-label text-label-sm">Overview</a>
            <a href="claims.php" class="px-3.5 py-2 rounded-sm bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low font-label text-label-sm">Claims</a>
            <a href="items.php" class="px-3.5 py-2 rounded-sm bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low font-label text-label-sm">Items</a>
            <a href="users.php" class="px-3.5 py-2 rounded-sm bg-light-primary text-light-on-primary font-label text-label-sm">Users</a>
            <a href="categories.php" class="px-3.5 py-2 rounded-sm bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low font-label text-label-sm">Categories</a>
          </nav>
        </div>

        <div class="bg-light-surface-container-lowest rounded-lg border border-light-outline-variant overflow-hidden">
          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
              <thead class="bg-light-surface-container-low border-b border-light-outline-variant">
                <tr>
                  <th class="px-4 py-3 font-label text-label-sm text-light-on-surface-variant">User</th>
                  <th class="px-4 py-3 font-label text-label-sm text-light-on-surface-variant">Student ID</th>
                  <th class="px-4 py-3 font-label text-label-sm text-light-on-surface-variant">Role</th>
                  <th class="px-4 py-3 font-label text-label-sm text-light-on-surface-variant">Status</th>
                  <th class="px-4 py-3 font-label text-label-sm text-light-on-surface-variant">Reports / Claims</th>
                  <th class="px-4 py-3 font-label text-label-sm text-light-on-surface-variant text-right">Actions</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-light-surface-container-low">
                <?php foreach ($users as $u):
                    $is_self = ((int) $u['user_id'] === current_user_id());
                ?>
                  <tr>
                    <td class="px-4 py-3">
                      <div class="font-title text-title-md text-light-on-surface"><?= e($u['name']) ?> <?= $is_self ? '<span class="text-xs text-light-secondary">(You)</span>' : '' ?></div>
                      <div class="font-body text-body-md text-light-on-surface-variant text-xs"><?= e($u['email']) ?></div>
                    </td>
                    <td class="px-4 py-3 font-mono text-mono-sm text-light-on-surface-variant whitespace-nowrap"><?= e($u['student_id'] ?: '—') ?></td>
                    <td class="px-4 py-3 whitespace-nowrap">
                      <span class="inline-flex px-2.5 py-0.5 rounded-full font-label text-label-sm <?= $u['role'] === 'ADMIN' ? 'bg-light-primary text-light-on-primary' : 'bg-light-surface-container-low text-light-on-surface border border-light-outline-variant' ?>"><?= e($u['role']) ?></span>
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap">
                      <span class="inline-flex px-2.5 py-0.5 rounded-full font-label text-label-sm <?= $u['account_status'] === 'ACTIVE' ? 'bg-success-container text-on-success-container' : 'bg-light-error-container text-light-on-error-container' ?>"><?= e($u['account_status']) ?></span>
                    </td>
                    <td class="px-4 py-3 font-body text-body-md text-light-on-surface-variant tabular-nums whitespace-nowrap"><?= (int) $u['report_count'] ?> / <?= (int) $u['claim_count'] ?></td>
                    <td class="px-4 py-3 whitespace-nowrap text-right">
                      <?php if (!$is_self): ?>
                        <div class="inline-flex items-center gap-1.5">
                          <form method="post" action="users.php" class="inline">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="user_id" value="<?= (int) $u['user_id'] ?>">
                            <?php if ($u['role'] === 'USER'): ?>
                              <button type="submit" name="action" value="make_admin" class="px-2.5 py-1 rounded-sm bg-light-surface-container-low text-light-on-surface border border-light-outline-variant font-label text-label-sm">Make Admin</button>
                            <?php else: ?>
                              <button type="submit" name="action" value="make_user" class="px-2.5 py-1 rounded-sm bg-light-surface-container-low text-light-on-surface border border-light-outline-variant font-label text-label-sm">Make User</button>
                            <?php endif; ?>
                          </form>
                          <form method="post" action="users.php" class="inline">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="user_id" value="<?= (int) $u['user_id'] ?>">
                            <?php if ($u['account_status'] === 'ACTIVE'): ?>
                              <button type="submit" name="action" value="deactivate" class="px-2.5 py-1 rounded-sm bg-light-error-container text-light-on-error-container font-label text-label-sm">Deactivate</button>
                            <?php else: ?>
                              <button type="submit" name="action" value="activate" class="px-2.5 py-1 rounded-sm bg-success-container text-on-success-container font-label text-label-sm">Activate</button>
                            <?php endif; ?>
                          </form>
                        </div>
                      <?php else: ?>
                        <span class="font-body text-body-md text-light-on-surface-variant text-xs">Current session</span>
                      <?php endif; ?>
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
