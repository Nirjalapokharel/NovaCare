<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_helpers.php';

$base_path = '../';
require_admin($base_path);

// Summary statistics
$total_users = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$total_lost = (int) $pdo->query("SELECT COUNT(*) FROM items WHERE type = 'LOST'")->fetchColumn();
$total_found = (int) $pdo->query("SELECT COUNT(*) FROM items WHERE type = 'FOUND'")->fetchColumn();
$pending_claims = (int) $pdo->query("SELECT COUNT(*) FROM claims WHERE claim_status = 'PENDING'")->fetchColumn();

// Detailed grouped reports (SRS FR5.1 & FR5.2)
$claimed_items = (int) $pdo->query("SELECT COUNT(*) FROM items WHERE status = 'CLAIMED'")->fetchColumn();
$closed_items = (int) $pdo->query("SELECT COUNT(*) FROM items WHERE status = 'CLOSED'")->fetchColumn();
$approved_claims = (int) $pdo->query("SELECT COUNT(*) FROM claims WHERE claim_status = 'APPROVED'")->fetchColumn();
$rejected_claims = (int) $pdo->query("SELECT COUNT(*) FROM claims WHERE claim_status = 'REJECTED'")->fetchColumn();
$removed_claims = (int) $pdo->query("SELECT COUNT(*) FROM claims WHERE claim_status = 'REMOVED'")->fetchColumn();

// Recent pending claims preview
$pending_rows = $pdo->query(
    "SELECT cl.claim_id, cl.claim_reason, cl.created_at,
            i.item_id, i.item_name, u.name AS claimant_name
     FROM claims cl
     JOIN items i ON cl.item_id = i.item_id
     JOIN users u ON cl.claimant_user_id = u.user_id
     WHERE cl.claim_status = 'PENDING'
     ORDER BY cl.created_at ASC
     LIMIT 5"
)->fetchAll();

$page_title = 'Admin Dashboard — Lost and Found Hub';
$active_nav = 'admin';
$extra_css = [];
$extra_js = ['js/main.js'];

require __DIR__ . '/../includes/header.php';
?>

    <main class="flex-1">
      <section class="max-w-7xl mx-auto px-page-margin pt-8 pb-12 flex flex-col gap-gutter-lg">

        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-gutter-md">
          <div class="flex flex-col gap-1">
            <h1 class="font-headline text-headline-lg text-light-on-surface">Admin Dashboard</h1>
            <p class="font-body text-body-md text-light-on-surface-variant">Overview of users, item reports, categories, and claim requests.</p>
          </div>
          <nav class="flex flex-wrap gap-gutter-sm" aria-label="Admin sections">
            <a href="dashboard.php" class="px-3.5 py-2 rounded-sm bg-light-primary text-light-on-primary font-label text-label-sm">Overview</a>
            <a href="claims.php" class="px-3.5 py-2 rounded-sm bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low font-label text-label-sm">Claims (<?= $pending_claims ?>)</a>
            <a href="items.php" class="px-3.5 py-2 rounded-sm bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low font-label text-label-sm">Items</a>
            <a href="users.php" class="px-3.5 py-2 rounded-sm bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low font-label text-label-sm">Users</a>
            <a href="categories.php" class="px-3.5 py-2 rounded-sm bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low font-label text-label-sm">Categories</a>
          </nav>
        </div>

        <!-- Primary KPI Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-gutter-md">
          <a href="users.php" class="bg-light-surface-container-lowest rounded-lg border border-light-outline-variant p-5 hover:border-light-primary/50 transition-colors">
            <p class="font-label text-label-sm text-light-on-surface-variant">Total Users</p>
            <p class="font-headline text-headline-lg text-light-on-surface tabular-nums mt-1"><?= $total_users ?></p>
          </a>
          <a href="items.php?type=LOST" class="bg-light-surface-container-lowest rounded-lg border border-light-outline-variant p-5 hover:border-light-primary/50 transition-colors">
            <p class="font-label text-label-sm text-light-on-surface-variant">Total Lost Reports</p>
            <p class="font-headline text-headline-lg text-warning tabular-nums mt-1"><?= $total_lost ?></p>
          </a>
          <a href="items.php?type=FOUND" class="bg-light-surface-container-lowest rounded-lg border border-light-outline-variant p-5 hover:border-light-primary/50 transition-colors">
            <p class="font-label text-label-sm text-light-on-surface-variant">Total Found Reports</p>
            <p class="font-headline text-headline-lg text-success tabular-nums mt-1"><?= $total_found ?></p>
          </a>
          <a href="claims.php?status=PENDING" class="bg-light-surface-container-lowest rounded-lg border border-light-outline-variant p-5 hover:border-light-primary/50 transition-colors">
            <p class="font-label text-label-sm text-light-on-surface-variant">Pending Claims</p>
            <p class="font-headline text-headline-lg text-light-secondary tabular-nums mt-1"><?= $pending_claims ?></p>
          </a>
        </div>

        <!-- Basic Status Breakdown -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-gutter-lg">
          <div class="bg-light-surface-container-lowest rounded-lg border border-light-outline-variant p-6 flex flex-col gap-3">
            <h2 class="font-headline text-headline-sm text-light-on-surface">Item Status Summary</h2>
            <dl class="grid grid-cols-2 gap-3 font-body text-body-md">
              <div class="p-3 rounded-sm bg-light-surface-container-low">
                <dt class="text-light-on-surface-variant font-label text-label-sm">Lost</dt>
                <dd class="font-headline text-headline-md text-light-on-surface tabular-nums"><?= $total_lost ?></dd>
              </div>
              <div class="p-3 rounded-sm bg-light-surface-container-low">
                <dt class="text-light-on-surface-variant font-label text-label-sm">Found</dt>
                <dd class="font-headline text-headline-md text-light-on-surface tabular-nums"><?= $total_found ?></dd>
              </div>
              <div class="p-3 rounded-sm bg-light-surface-container-low">
                <dt class="text-light-on-surface-variant font-label text-label-sm">Claimed</dt>
                <dd class="font-headline text-headline-md text-light-on-surface tabular-nums"><?= $claimed_items ?></dd>
              </div>
              <div class="p-3 rounded-sm bg-light-surface-container-low">
                <dt class="text-light-on-surface-variant font-label text-label-sm">Closed</dt>
                <dd class="font-headline text-headline-md text-light-on-surface tabular-nums"><?= $closed_items ?></dd>
              </div>
            </dl>
          </div>

          <div class="bg-light-surface-container-lowest rounded-lg border border-light-outline-variant p-6 flex flex-col gap-3">
            <h2 class="font-headline text-headline-sm text-light-on-surface">Claim Status Summary</h2>
            <dl class="grid grid-cols-2 gap-3 font-body text-body-md">
              <div class="p-3 rounded-sm bg-light-surface-container-low">
                <dt class="text-light-on-surface-variant font-label text-label-sm">Pending</dt>
                <dd class="font-headline text-headline-md text-light-secondary tabular-nums"><?= $pending_claims ?></dd>
              </div>
              <div class="p-3 rounded-sm bg-light-surface-container-low">
                <dt class="text-light-on-surface-variant font-label text-label-sm">Approved</dt>
                <dd class="font-headline text-headline-md text-success tabular-nums"><?= $approved_claims ?></dd>
              </div>
              <div class="p-3 rounded-sm bg-light-surface-container-low">
                <dt class="text-light-on-surface-variant font-label text-label-sm">Rejected</dt>
                <dd class="font-headline text-headline-md text-light-error tabular-nums"><?= $rejected_claims ?></dd>
              </div>
              <div class="p-3 rounded-sm bg-light-surface-container-low">
                <dt class="text-light-on-surface-variant font-label text-label-sm">Removed</dt>
                <dd class="font-headline text-headline-md text-light-on-surface-variant tabular-nums"><?= $removed_claims ?></dd>
              </div>
            </dl>
          </div>
        </div>

        <!-- Pending Claims Queue Preview -->
        <div class="bg-light-surface-container-lowest rounded-lg border border-light-outline-variant overflow-hidden">
          <div class="px-6 py-4 border-b border-light-outline-variant flex items-center justify-between">
            <h2 class="font-headline text-headline-sm text-light-on-surface">Pending Claims Awaiting Review</h2>
            <a href="claims.php?status=PENDING" class="font-label text-label-sm text-light-primary hover:underline">Manage all claims →</a>
          </div>
          <?php if (empty($pending_rows)): ?>
            <div class="p-8 text-center text-light-on-surface-variant font-body text-body-md">No pending claims right now.</div>
          <?php else: ?>
            <div class="overflow-x-auto">
              <table class="w-full text-left border-collapse">
                <thead class="bg-light-surface-container-low border-b border-light-outline-variant">
                  <tr>
                    <th class="px-4 py-3 font-label text-label-sm text-light-on-surface-variant">Item</th>
                    <th class="px-4 py-3 font-label text-label-sm text-light-on-surface-variant">Claimant</th>
                    <th class="px-4 py-3 font-label text-label-sm text-light-on-surface-variant">Reason</th>
                    <th class="px-4 py-3 font-label text-label-sm text-light-on-surface-variant">Submitted</th>
                    <th class="px-4 py-3 font-label text-label-sm text-light-on-surface-variant text-right">Action</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-light-surface-container-low">
                  <?php foreach ($pending_rows as $row): ?>
                    <tr>
                      <td class="px-4 py-3">
                        <a href="../item-detail.php?id=<?= (int) $row['item_id'] ?>" class="font-title text-title-md text-light-primary hover:underline"><?= e($row['item_name']) ?></a>
                        <div class="font-mono text-mono-sm text-light-on-surface-variant"><?= e(format_item_ref($row['item_id'])) ?></div>
                      </td>
                      <td class="px-4 py-3 font-body text-body-md text-light-on-surface whitespace-nowrap"><?= e($row['claimant_name']) ?></td>
                      <td class="px-4 py-3 font-body text-body-md text-light-on-surface-variant max-w-md"><?= e($row['claim_reason']) ?></td>
                      <td class="px-4 py-3 font-body text-body-md text-light-on-surface-variant whitespace-nowrap tabular-nums"><?= e(date('M j, Y', strtotime($row['created_at']))) ?></td>
                      <td class="px-4 py-3 text-right whitespace-nowrap">
                        <a href="claims.php?status=PENDING" class="px-3 py-1 rounded-sm bg-light-primary text-light-on-primary font-label text-label-sm">Review</a>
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
