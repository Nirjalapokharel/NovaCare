<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_helpers.php';

$base_path = '../';
require_login($base_path);

$user_id = current_user_id();

// Handle Close / Delete actions for user's own reports
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Invalid form session. Please try again.');
        header('Location: dashboard.php');
        exit;
    }

    $action = $_POST['action'] ?? '';
    $item_id = isset($_POST['item_id']) ? (int) $_POST['item_id'] : 0;

    if ($item_id > 0 && ($action === 'close_item' || $action === 'delete_item')) {
        // Verify ownership before modifying
        $own_stmt = $pdo->prepare('SELECT item_id, reporter_user_id, status FROM items WHERE item_id = ? LIMIT 1');
        $own_stmt->execute([$item_id]);
        $target = $own_stmt->fetch();

        if (!$target || (int) $target['reporter_user_id'] !== $user_id) {
            set_flash('error', 'You can only manage your own item reports.');
        } elseif ($action === 'close_item') {
            $upd = $pdo->prepare("UPDATE items SET status = 'CLOSED' WHERE item_id = ? AND reporter_user_id = ?");
            $upd->execute([$item_id, $user_id]);
            set_flash('success', 'Report ' . format_item_ref($item_id) . ' has been marked as closed.');
        } elseif ($action === 'delete_item') {
            // Prevent deleting reports that already have an approved claim
            $chk = $pdo->prepare("SELECT COUNT(*) FROM claims WHERE item_id = ? AND claim_status = 'APPROVED'");
            $chk->execute([$item_id]);
            if ((int) $chk->fetchColumn() > 0) {
                set_flash('error', 'This report has an approved claim and cannot be deleted. Please close it instead.');
            } else {
                $del = $pdo->prepare('DELETE FROM items WHERE item_id = ? AND reporter_user_id = ?');
                $del->execute([$item_id, $user_id]);
                set_flash('success', 'Report ' . format_item_ref($item_id) . ' has been deleted.');
            }
        }
    }

    header('Location: dashboard.php');
    exit;
}

// Fetch user's own reports
$reports_stmt = $pdo->prepare(
    'SELECT i.item_id, i.item_name, i.type, i.location, i.item_date, i.status, i.image_path, c.category_name
     FROM items i
     JOIN categories c ON i.category_id = c.category_id
     WHERE i.reporter_user_id = ?
     ORDER BY i.created_at DESC, i.item_id DESC'
);
$reports_stmt->execute([$user_id]);
$my_reports = $reports_stmt->fetchAll();

// Fetch user's submitted claims
$claims_stmt = $pdo->prepare(
    'SELECT cl.claim_id, cl.claim_reason, cl.claim_status, cl.admin_remarks, cl.created_at, cl.reviewed_at,
            i.item_id, i.item_name, i.location, i.status AS item_status
     FROM claims cl
     JOIN items i ON cl.item_id = i.item_id
     WHERE cl.claimant_user_id = ?
     ORDER BY cl.created_at DESC, cl.claim_id DESC'
);
$claims_stmt->execute([$user_id]);
$my_claims = $claims_stmt->fetchAll();

// Simple summary counts
$total_reports = count($my_reports);
$open_reports = 0;
$lost_count = 0;
$found_count = 0;
foreach ($my_reports as $r) {
    if ($r['status'] === 'OPEN') $open_reports++;
    if ($r['type'] === 'LOST') $lost_count++;
    if ($r['type'] === 'FOUND') $found_count++;
}

$page_title = 'My Dashboard — Lost and Found Hub';
$active_nav = 'dashboard';
$extra_css = [];
$extra_js = ['js/main.js'];

require __DIR__ . '/../includes/header.php';
?>

    <main class="flex-1">
      <section class="max-w-7xl mx-auto px-page-margin pt-8 pb-12 flex flex-col gap-gutter-lg">

        <!-- Header Row -->
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-gutter-md">
          <div class="flex flex-col gap-1">
            <h1 class="font-headline text-headline-lg text-light-on-surface">Welcome, <?= e($_SESSION['user_name'] ?? 'Student') ?></h1>
            <p class="font-body text-body-md text-light-on-surface-variant">Manage your lost and found reports and track your claim requests.</p>
          </div>
          <div class="flex flex-wrap items-center gap-gutter-sm">
            <a href="profile.php" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-sm bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low font-label text-label-sm">
              <span class="material-symbols-outlined text-[18px]" aria-hidden="true">manage_accounts</span>
              <span>Edit Profile</span>
            </a>
            <a href="report-item.php" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-sm bg-light-primary text-light-on-primary hover:bg-light-primary-container font-label text-label-sm">
              <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add_circle</span>
              <span>New Report</span>
            </a>
          </div>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-gutter-md">
          <div class="bg-light-surface-container-lowest rounded-lg border border-light-outline-variant p-4">
            <p class="font-label text-label-sm text-light-on-surface-variant">My Reports</p>
            <p class="font-headline text-headline-lg text-light-on-surface tabular-nums mt-1"><?= $total_reports ?></p>
          </div>
          <div class="bg-light-surface-container-lowest rounded-lg border border-light-outline-variant p-4">
            <p class="font-label text-label-sm text-light-on-surface-variant">Open Reports</p>
            <p class="font-headline text-headline-lg text-success tabular-nums mt-1"><?= $open_reports ?></p>
          </div>
          <div class="bg-light-surface-container-lowest rounded-lg border border-light-outline-variant p-4">
            <p class="font-label text-label-sm text-light-on-surface-variant">Lost / Found</p>
            <p class="font-headline text-headline-lg text-light-on-surface tabular-nums mt-1"><?= $lost_count ?> / <?= $found_count ?></p>
          </div>
          <div class="bg-light-surface-container-lowest rounded-lg border border-light-outline-variant p-4">
            <p class="font-label text-label-sm text-light-on-surface-variant">My Claims</p>
            <p class="font-headline text-headline-lg text-light-secondary tabular-nums mt-1"><?= count($my_claims) ?></p>
          </div>
        </div>

        <!-- My Reports Table -->
        <div class="bg-light-surface-container-lowest rounded-lg border border-light-outline-variant overflow-hidden">
          <div class="px-6 py-4 border-b border-light-outline-variant flex items-center justify-between gap-2">
            <h2 class="font-headline text-headline-sm text-light-on-surface">My Item Reports</h2>
            <a href="report-item.php" class="font-label text-label-sm text-light-secondary hover:underline">+ Report Lost or Found</a>
          </div>

          <?php if (empty($my_reports)): ?>
            <div class="p-8 text-center text-light-on-surface-variant font-body text-body-md">
              You have not submitted any lost or found reports yet.
            </div>
          <?php else: ?>
            <div class="overflow-x-auto">
              <table class="w-full text-left border-collapse">
                <thead class="bg-light-surface-container-low border-b border-light-outline-variant">
                  <tr>
                    <th class="px-4 py-3 font-label text-label-sm text-light-on-surface-variant">Ref</th>
                    <th class="px-4 py-3 font-label text-label-sm text-light-on-surface-variant">Item</th>
                    <th class="px-4 py-3 font-label text-label-sm text-light-on-surface-variant">Type</th>
                    <th class="px-4 py-3 font-label text-label-sm text-light-on-surface-variant">Location</th>
                    <th class="px-4 py-3 font-label text-label-sm text-light-on-surface-variant">Date</th>
                    <th class="px-4 py-3 font-label text-label-sm text-light-on-surface-variant">Status</th>
                    <th class="px-4 py-3 font-label text-label-sm text-light-on-surface-variant text-right">Actions</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-light-surface-container-low">
                  <?php foreach ($my_reports as $report):
                      $is_found = ($report['type'] === 'FOUND');
                  ?>
                    <tr>
                      <td class="px-4 py-3 font-mono text-mono-sm text-light-on-surface-variant whitespace-nowrap"><?= e(format_item_ref($report['item_id'])) ?></td>
                      <td class="px-4 py-3">
                        <a href="../item-detail.php?id=<?= (int) $report['item_id'] ?>" class="font-title text-title-md text-light-primary hover:underline"><?= e($report['item_name']) ?></a>
                        <div class="font-body text-body-md text-light-on-surface-variant text-xs"><?= e($report['category_name']) ?></div>
                      </td>
                      <td class="px-4 py-3 whitespace-nowrap">
                        <span class="inline-flex px-2.5 py-0.5 rounded-full font-label text-label-sm <?= $is_found ? 'bg-success-container text-on-success-container' : 'bg-warning-container text-on-warning-container' ?>"><?= e($report['type']) ?></span>
                      </td>
                      <td class="px-4 py-3 font-body text-body-md text-light-on-surface-variant whitespace-nowrap"><?= e($report['location']) ?></td>
                      <td class="px-4 py-3 font-body text-body-md text-light-on-surface-variant whitespace-nowrap tabular-nums"><?= e(date('M j, Y', strtotime($report['item_date']))) ?></td>
                      <td class="px-4 py-3 whitespace-nowrap">
                        <span class="inline-flex px-2.5 py-0.5 rounded-full font-label text-label-sm bg-light-surface-container-low text-light-on-surface border border-light-outline-variant"><?= e($report['status']) ?></span>
                      </td>
                      <td class="px-4 py-3 whitespace-nowrap text-right">
                        <div class="inline-flex items-center gap-1.5">
                          <a href="edit-item.php?id=<?= (int) $report['item_id'] ?>" class="px-2.5 py-1 rounded-sm bg-light-surface-container-low text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container font-label text-label-sm">Edit</a>

                          <?php if ($report['status'] === 'OPEN'): ?>
                            <form method="post" action="dashboard.php" class="inline">
                              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                              <input type="hidden" name="action" value="close_item">
                              <input type="hidden" name="item_id" value="<?= (int) $report['item_id'] ?>">
                              <button type="submit" class="px-2.5 py-1 rounded-sm bg-success-container text-on-success-container hover:opacity-90 font-label text-label-sm">Close</button>
                            </form>
                          <?php endif; ?>

                          <form method="post" action="dashboard.php" class="inline" onsubmit="return confirm('Delete this item report?');">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="delete_item">
                            <input type="hidden" name="item_id" value="<?= (int) $report['item_id'] ?>">
                            <button type="submit" class="px-2.5 py-1 rounded-sm bg-light-error-container text-light-on-error-container hover:opacity-90 font-label text-label-sm">Delete</button>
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

        <!-- My Claims Table -->
        <div class="bg-light-surface-container-lowest rounded-lg border border-light-outline-variant overflow-hidden">
          <div class="px-6 py-4 border-b border-light-outline-variant">
            <h2 class="font-headline text-headline-sm text-light-on-surface">My Submitted Claims</h2>
          </div>

          <?php if (empty($my_claims)): ?>
            <div class="p-8 text-center text-light-on-surface-variant font-body text-body-md">
              You have not submitted any claim requests yet. <a href="../browse-item.php?type=FOUND" class="text-light-primary underline font-semibold">Browse found items</a>.
            </div>
          <?php else: ?>
            <div class="overflow-x-auto">
              <table class="w-full text-left border-collapse">
                <thead class="bg-light-surface-container-low border-b border-light-outline-variant">
                  <tr>
                    <th class="px-4 py-3 font-label text-label-sm text-light-on-surface-variant">Item</th>
                    <th class="px-4 py-3 font-label text-label-sm text-light-on-surface-variant">Your Reason</th>
                    <th class="px-4 py-3 font-label text-label-sm text-light-on-surface-variant">Submitted</th>
                    <th class="px-4 py-3 font-label text-label-sm text-light-on-surface-variant">Status</th>
                    <th class="px-4 py-3 font-label text-label-sm text-light-on-surface-variant">Admin Remarks</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-light-surface-container-low">
                  <?php foreach ($my_claims as $claim):
                      $status_cls = 'bg-warning-container text-on-warning-container';
                      if ($claim['claim_status'] === 'APPROVED') {
                          $status_cls = 'bg-success-container text-on-success-container';
                      } elseif ($claim['claim_status'] === 'REJECTED' || $claim['claim_status'] === 'REMOVED') {
                          $status_cls = 'bg-light-error-container text-light-on-error-container';
                      }
                  ?>
                    <tr>
                      <td class="px-4 py-3">
                        <a href="../item-detail.php?id=<?= (int) $claim['item_id'] ?>" class="font-title text-title-md text-light-primary hover:underline"><?= e($claim['item_name']) ?></a>
                        <div class="font-mono text-mono-sm text-light-on-surface-variant"><?= e(format_item_ref($claim['item_id'])) ?> · <?= e($claim['location']) ?></div>
                      </td>
                      <td class="px-4 py-3 font-body text-body-md text-light-on-surface-variant max-w-xs"><?= e($claim['claim_reason']) ?></td>
                      <td class="px-4 py-3 font-body text-body-md text-light-on-surface-variant whitespace-nowrap tabular-nums"><?= e(date('M j, Y', strtotime($claim['created_at']))) ?></td>
                      <td class="px-4 py-3 whitespace-nowrap">
                        <span class="inline-flex px-2.5 py-0.5 rounded-full font-label text-label-sm <?= $status_cls ?>"><?= e($claim['claim_status']) ?></span>
                      </td>
                      <td class="px-4 py-3 font-body text-body-md text-light-on-surface-variant max-w-xs"><?= e($claim['admin_remarks'] ?: '—') ?></td>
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
