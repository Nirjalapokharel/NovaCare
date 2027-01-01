<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_helpers.php';

$base_path = '../';
require_admin($base_path);

// Handle approve / reject / remove actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Invalid form session. Please try again.');
        header('Location: claims.php');
        exit;
    }

    $claim_id = isset($_POST['claim_id']) ? (int) $_POST['claim_id'] : 0;
    $decision = $_POST['decision'] ?? '';
    $remarks = trim($_POST['admin_remarks'] ?? '');
    $reviewer_id = current_user_id();

    if ($claim_id > 0 && in_array($decision, ['approve', 'reject', 'remove'], true)) {
        $claim_stmt = $pdo->prepare('SELECT claim_id, item_id, claim_status FROM claims WHERE claim_id = ? LIMIT 1');
        $claim_stmt->execute([$claim_id]);
        $claim = $claim_stmt->fetch();

        if (!$claim) {
            set_flash('error', 'Claim record not found.');
        } else {
            try {
                $pdo->beginTransaction();

                if ($decision === 'approve') {
                    // 1. Approve this claim
                    $upd = $pdo->prepare(
                        "UPDATE claims SET claim_status = 'APPROVED', reviewed_by_user_id = ?, admin_remarks = ?, reviewed_at = NOW() WHERE claim_id = ?"
                    );
                    $upd->execute([$reviewer_id, $remarks !== '' ? $remarks : 'Claim approved by administrator.', $claim_id]);

                    // 2. Mark item status as CLAIMED
                    $item_upd = $pdo->prepare("UPDATE items SET status = 'CLAIMED' WHERE item_id = ?");
                    $item_upd->execute([(int) $claim['item_id']]);

                    // 3. Reject any other pending claims on the same item
                    $other_upd = $pdo->prepare(
                        "UPDATE claims SET claim_status = 'REJECTED', reviewed_by_user_id = ?, admin_remarks = 'Another claim was approved for this item.', reviewed_at = NOW()
                         WHERE item_id = ? AND claim_id <> ? AND claim_status = 'PENDING'"
                    );
                    $other_upd->execute([$reviewer_id, (int) $claim['item_id'], $claim_id]);

                    set_flash('success', 'Claim approved. Item status updated to CLAIMED.');
                } elseif ($decision === 'reject') {
                    $upd = $pdo->prepare(
                        "UPDATE claims SET claim_status = 'REJECTED', reviewed_by_user_id = ?, admin_remarks = ?, reviewed_at = NOW() WHERE claim_id = ?"
                    );
                    $upd->execute([$reviewer_id, $remarks !== '' ? $remarks : 'Claim rejected by administrator.', $claim_id]);

                    // Leave item OPEN so other claims can still be submitted
                    $item_chk = $pdo->prepare("SELECT COUNT(*) FROM claims WHERE item_id = ? AND claim_status = 'APPROVED'");
                    $item_chk->execute([(int) $claim['item_id']]);
                    if ((int) $item_chk->fetchColumn() === 0) {
                        $item_upd = $pdo->prepare("UPDATE items SET status = 'OPEN' WHERE item_id = ? AND status <> 'CLOSED'");
                        $item_upd->execute([(int) $claim['item_id']]);
                    }

                    set_flash('success', 'Claim rejected. The item remains available for other claims.');
                } elseif ($decision === 'remove') {
                    // Retain the claim record with REMOVED status per SRS FR4.5
                    $upd = $pdo->prepare(
                        "UPDATE claims SET claim_status = 'REMOVED', reviewed_by_user_id = ?, admin_remarks = ?, reviewed_at = NOW() WHERE claim_id = ?"
                    );
                    $upd->execute([$reviewer_id, $remarks !== '' ? $remarks : 'Removed as invalid claim.', $claim_id]);
                    set_flash('success', 'Invalid claim marked as REMOVED (record retained).');
                }

                $pdo->commit();
            } catch (PDOException $e) {
                $pdo->rollBack();
                set_flash('error', 'Could not update claim status. Please try again.');
            }
        }
    }

    $redirect_status = $_POST['current_status'] ?? 'ALL';
    header('Location: claims.php?status=' . urlencode($redirect_status));
    exit;
}

$status_filter = strtoupper(trim($_GET['status'] ?? 'ALL'));
$allowed_filters = ['ALL', 'PENDING', 'APPROVED', 'REJECTED', 'REMOVED'];
if (!in_array($status_filter, $allowed_filters, true)) {
    $status_filter = 'ALL';
}

$sql = "SELECT cl.*, i.item_name, i.location, i.identifying_details, i.status AS item_status,
               claimant.name AS claimant_name, claimant.email AS claimant_email,
               reviewer.name AS reviewer_name
        FROM claims cl
        JOIN items i ON cl.item_id = i.item_id
        JOIN users claimant ON cl.claimant_user_id = claimant.user_id
        LEFT JOIN users reviewer ON cl.reviewed_by_user_id = reviewer.user_id";
$params = [];
if ($status_filter !== 'ALL') {
    $sql .= ' WHERE cl.claim_status = ?';
    $params[] = $status_filter;
}
$sql .= ' ORDER BY FIELD(cl.claim_status, "PENDING", "APPROVED", "REJECTED", "REMOVED"), cl.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$claims = $stmt->fetchAll();

$page_title = 'Manage Claims — Admin Panel';
$active_nav = 'admin';
$extra_css = [];
$extra_js = ['js/main.js'];

require __DIR__ . '/../includes/header.php';
?>

    <main class="flex-1">
      <section class="max-w-7xl mx-auto px-page-margin pt-8 pb-12 flex flex-col gap-gutter-lg">

        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-gutter-md">
          <div class="flex flex-col gap-1">
            <h1 class="font-headline text-headline-lg text-light-on-surface">Manage Claims</h1>
            <p class="font-body text-body-md text-light-on-surface-variant">Review ownership explanations, compare against item identifying details, and decide claims.</p>
          </div>
          <nav class="flex flex-wrap gap-gutter-sm" aria-label="Admin sections">
            <a href="dashboard.php" class="px-3.5 py-2 rounded-sm bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low font-label text-label-sm">Overview</a>
            <a href="claims.php" class="px-3.5 py-2 rounded-sm bg-light-primary text-light-on-primary font-label text-label-sm">Claims</a>
            <a href="items.php" class="px-3.5 py-2 rounded-sm bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low font-label text-label-sm">Items</a>
            <a href="users.php" class="px-3.5 py-2 rounded-sm bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low font-label text-label-sm">Users</a>
            <a href="categories.php" class="px-3.5 py-2 rounded-sm bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low font-label text-label-sm">Categories</a>
          </nav>
        </div>

        <!-- Status Filter Chips -->
        <div class="flex flex-wrap items-center gap-gutter-sm">
          <?php foreach ($allowed_filters as $f): ?>
            <a href="claims.php?status=<?= e($f) ?>" class="px-3.5 py-1.5 rounded-full font-label text-label-sm <?= $status_filter === $f ? 'bg-light-primary text-light-on-primary border border-light-primary' : 'bg-light-surface-container-lowest text-light-on-surface-variant border border-light-outline-variant hover:bg-light-surface-container-low' ?>"><?= e($f) ?></a>
          <?php endforeach; ?>
        </div>

        <?php if (empty($claims)): ?>
          <div class="bg-light-surface-container-lowest rounded-lg border border-light-outline-variant p-8 text-center text-light-on-surface-variant font-body text-body-md">
            No claims found for the selected filter.
          </div>
        <?php else: ?>
          <div class="flex flex-col gap-gutter-md">
            <?php foreach ($claims as $cl):
                $badge_cls = 'bg-warning-container text-on-warning-container';
                if ($cl['claim_status'] === 'APPROVED') $badge_cls = 'bg-success-container text-on-success-container';
                elseif ($cl['claim_status'] === 'REJECTED' || $cl['claim_status'] === 'REMOVED') $badge_cls = 'bg-light-error-container text-light-on-error-container';
            ?>
              <article class="bg-light-surface-container-lowest rounded-lg border border-light-outline-variant p-5 flex flex-col gap-gutter-md">
                <div class="flex flex-wrap items-start justify-between gap-gutter-md">
                  <div>
                    <a href="../item-detail.php?id=<?= (int) $cl['item_id'] ?>" class="font-headline text-headline-sm text-light-primary hover:underline"><?= e($cl['item_name']) ?></a>
                    <p class="font-mono text-mono-sm text-light-on-surface-variant mt-0.5">Claim #<?= (int) $cl['claim_id'] ?> · <?= e(format_item_ref($cl['item_id'])) ?> · Item Status: <?= e($cl['item_status']) ?></p>
                  </div>
                  <span class="inline-flex px-3 py-1 rounded-full font-label text-label-sm <?= $badge_cls ?>"><?= e($cl['claim_status']) ?></span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-gutter-md">
                  <div class="rounded-md bg-light-surface-container-low p-3 border border-light-outline-variant/60">
                    <p class="font-label text-label-sm text-light-on-surface">Claimant: <?= e($cl['claimant_name']) ?> (<?= e($cl['claimant_email']) ?>)</p>
                    <p class="font-body text-body-md text-light-on-surface-variant mt-1"><?= e($cl['claim_reason']) ?></p>
                  </div>
                  <div class="rounded-md bg-light-surface-container-low p-3 border border-light-outline-variant/60">
                    <p class="font-label text-label-sm text-light-on-surface">Reporter's Identifying Details (for comparison)</p>
                    <p class="font-body text-body-md text-light-on-surface-variant mt-1"><?= e($cl['identifying_details']) ?></p>
                  </div>
                </div>

                <?php if ($cl['claim_status'] === 'PENDING'): ?>
                  <form method="post" action="claims.php" class="flex flex-col sm:flex-row sm:items-center gap-gutter-sm pt-2 border-t border-light-surface-container-low">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="claim_id" value="<?= (int) $cl['claim_id'] ?>">
                    <input type="hidden" name="current_status" value="<?= e($status_filter) ?>">
                    <input type="text" name="admin_remarks" placeholder="Optional admin remarks (e.g., bring student ID to Room 102)" class="flex-1 px-3 py-2 rounded-sm bg-light-surface border border-light-outline-variant font-body text-body-md text-light-on-surface">
                    <div class="flex flex-wrap gap-2">
                      <button type="submit" name="decision" value="approve" class="px-4 py-2 rounded-sm bg-success text-on-success hover:opacity-90 font-label text-label-sm">Approve</button>
                      <button type="submit" name="decision" value="reject" class="px-4 py-2 rounded-sm bg-warning text-on-warning hover:opacity-90 font-label text-label-sm">Reject</button>
                      <button type="submit" name="decision" value="remove" class="px-4 py-2 rounded-sm bg-light-error-container text-light-on-error-container hover:opacity-90 font-label text-label-sm" onclick="return confirm('Mark this claim as REMOVED?');">Remove Invalid</button>
                    </div>
                  </form>
                <?php else: ?>
                  <p class="font-body text-body-md text-light-on-surface-variant pt-2 border-t border-light-surface-container-low">
                    <strong>Reviewed by:</strong> <?= e($cl['reviewer_name'] ?: 'Admin') ?>
                    <?php if ($cl['reviewed_at']): ?> on <?= e(date('M j, Y H:i', strtotime($cl['reviewed_at']))) ?><?php endif; ?>
                    <?php if ($cl['admin_remarks']): ?> · <strong>Remarks:</strong> <?= e($cl['admin_remarks']) ?><?php endif; ?>
                  </p>
                <?php endif; ?>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

      </section>
    </main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
