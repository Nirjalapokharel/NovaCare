<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth_helpers.php';

$item_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$item = null;

if ($item_id > 0) {
    $stmt = $pdo->prepare(
        'SELECT i.*, c.category_name, u.name AS reporter_name
         FROM items i
         JOIN categories c ON i.category_id = c.category_id
         JOIN users u ON i.reporter_user_id = u.user_id
         WHERE i.item_id = ?
         LIMIT 1'
    );
    $stmt->execute([$item_id]);
    $item = $stmt->fetch();
}

$claim_errors = [];
$claim_submitted = false;
$existing_claim = null;
$user_id = current_user_id();
$is_owner = ($item && $user_id > 0 && (int) $item['reporter_user_id'] === $user_id);

// Check if the logged-in user already submitted a claim on this item
if ($item && $user_id > 0) {
    $check_stmt = $pdo->prepare(
        'SELECT claim_id, claim_status, admin_remarks, created_at
         FROM claims
         WHERE item_id = ? AND claimant_user_id = ? AND claim_status IN (?, ?)
         ORDER BY claim_id DESC
         LIMIT 1'
    );
    $check_stmt->execute([$item_id, $user_id, 'PENDING', 'APPROVED']);
    $existing_claim = $check_stmt->fetch();
}

// Handle POST claim submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $item) {
    if (!is_logged_in()) {
        set_flash('error', 'Please sign in to submit a claim.');
        header('Location: auth.php');
        exit;
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $claim_errors[] = 'Invalid form session. Please refresh and try again.';
    } elseif ($item['type'] !== 'FOUND') {
        $claim_errors[] = 'Claims can only be submitted for found items.';
    } elseif ($item['status'] !== 'OPEN') {
        $claim_errors[] = 'This item is no longer available for claims.';
    } elseif ($is_owner) {
        $claim_errors[] = 'You cannot submit a claim for your own report.';
    } elseif ($existing_claim) {
        $claim_errors[] = 'You already have an active claim for this item.';
    } else {
        $claim_reason = trim($_POST['claim_reason'] ?? '');
        if ($claim_reason === '' || strlen($claim_reason) < 10) {
            $claim_errors[] = 'Please provide at least 10 characters explaining why this item belongs to you.';
        } else {
            $insert = $pdo->prepare(
                'INSERT INTO claims (item_id, claimant_user_id, claim_reason, claim_status) VALUES (?, ?, ?, ?)'
            );
            $insert->execute([$item_id, $user_id, $claim_reason, 'PENDING']);
            $claim_submitted = true;
            $existing_claim = [
                'claim_id' => (int) $pdo->lastInsertId(),
                'claim_status' => 'PENDING',
                'admin_remarks' => null,
            ];
        }
    }
}

$page_title = $item
    ? $item['item_name'] . ' — Lost and Found Hub'
    : 'Item Not Found — Lost and Found Hub';
$base_path = '';
$active_nav = 'browse';
$extra_css = ['css/item-detail.css'];
$extra_js = ['js/item-detail.js'];

require __DIR__ . '/includes/header.php';
?>

    <main class="flex-1">
      <section class="max-w-7xl mx-auto px-page-margin pt-8 pb-12 flex flex-col gap-gutter-lg">

        <!-- Contextual Back Link -->
        <div class="flex flex-wrap items-center justify-between gap-gutter-md">
          <a href="browse-item.php" class="inline-flex items-center gap-1.5 font-label text-label-lg text-light-on-surface-variant hover:text-light-primary hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary rounded-sm">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
            <span>Back to Browse Items</span>
          </a>

          <?php if ($item && ($is_owner || is_admin())): ?>
            <a href="user/edit-item.php?id=<?= (int) $item['item_id'] ?>" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-sm bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low font-label text-label-sm">
              <span class="material-symbols-outlined text-[16px]" aria-hidden="true">edit</span>
              <span>Edit Report</span>
            </a>
          <?php endif; ?>
        </div>

        <?php if (!$item): ?>
          <div class="bg-light-surface-container-lowest rounded-lg border border-light-outline-variant p-10 text-center flex flex-col items-center gap-gutter-md">
            <span class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-light-surface-container-low text-light-on-surface-variant">
              <span class="material-symbols-outlined text-[24px]" aria-hidden="true">search_off</span>
            </span>
            <h1 class="font-headline text-headline-md text-light-on-surface">Item report not found</h1>
            <p class="font-body text-body-md text-light-on-surface-variant">This report may have been removed or the link is invalid.</p>
            <a href="browse-item.php" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-sm bg-light-primary text-light-on-primary hover:bg-light-primary-container font-label text-label-lg">Browse Available Items</a>
          </div>
        <?php else:
            $is_found = ($item['type'] === 'FOUND');
            $img_src = item_image_src($item['image_path'], $base_path);
            $status_color = 'text-success';
            $status_label = 'Available for Claim';
            if (!$is_found && $item['status'] === 'OPEN') {
                $status_color = 'text-warning';
                $status_label = 'Actively Searching';
            } elseif ($item['status'] === 'CLAIMED') {
                $status_color = 'text-light-primary';
                $status_label = 'Claimed';
            } elseif ($item['status'] === 'CLOSED') {
                $status_color = 'text-light-on-surface-variant';
                $status_label = 'Closed / Recovered';
            }
        ?>
          <!-- 2-Column Item Detail Layout -->
          <div class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-xl items-start">

            <!-- Left Column: Item Photo & Details -->
            <div class="lg:col-span-7 flex flex-col gap-gutter-lg">
              <div class="bg-light-surface-container-lowest rounded-lg border border-light-outline-variant p-3">
                <div class="relative aspect-[4/3] w-full rounded-md overflow-hidden bg-light-surface-container-low flex items-center justify-center">
                  <?php if ($img_src !== ''): ?>
                    <img src="<?= e($img_src) ?>" alt="<?= e($item['item_name']) ?>" class="w-full h-full object-cover">
                  <?php else: ?>
                    <span class="material-symbols-outlined text-[64px] text-light-on-surface-variant" aria-hidden="true">inventory_2</span>
                  <?php endif; ?>
                  <span class="absolute top-3 left-3 inline-flex items-center gap-1 px-3 py-1 rounded-full <?= $is_found ? 'bg-success-container text-on-success-container' : 'bg-warning-container text-on-warning-container' ?> font-label text-label-sm">
                    <?= e($is_found ? 'Found Item' : 'Lost Item') ?>
                  </span>
                </div>
              </div>

              <!-- Item Description & Metadata -->
              <div class="bg-light-surface-container-lowest rounded-lg border border-light-outline-variant p-6 flex flex-col gap-gutter-md">
                <div class="flex flex-wrap items-center justify-between gap-2">
                  <span class="font-mono text-mono-sm text-light-on-surface-variant tabular-nums bg-light-surface-container-low px-2.5 py-1 rounded-sm border border-light-outline-variant">Report <?= e(format_item_ref($item['item_id'])) ?></span>
                  <span class="font-label text-label-sm text-light-secondary"><?= e($item['category_name']) ?></span>
                </div>

                <h1 class="font-headline text-headline-lg text-light-on-surface text-balance"><?= e($item['item_name']) ?></h1>

                <p class="font-body text-body-lg text-light-on-surface-variant text-pretty"><?= nl2br(e($item['description'])) ?></p>

                <?php if ($is_owner || is_admin()): ?>
                  <div class="rounded-md bg-light-surface-container-low border border-light-outline-variant p-4 flex flex-col gap-1">
                    <span class="font-label text-label-sm text-light-on-surface">Identifying Details (visible to reporter &amp; admin)</span>
                    <p class="font-body text-body-md text-light-on-surface-variant"><?= nl2br(e($item['identifying_details'])) ?></p>
                  </div>
                <?php endif; ?>

                <!-- Key Attributes Grid -->
                <dl class="grid grid-cols-1 sm:grid-cols-3 gap-gutter-md pt-4 border-t border-light-surface-container-low">
                  <div class="flex flex-col gap-1">
                    <dt class="font-label text-label-sm text-light-on-surface-variant">Location</dt>
                    <dd class="inline-flex items-center gap-1.5 font-title text-title-md text-light-on-surface">
                      <span class="material-symbols-outlined text-[18px] text-light-secondary" aria-hidden="true">location_on</span>
                      <span><?= e($item['location']) ?></span>
                    </dd>
                  </div>
                  <div class="flex flex-col gap-1">
                    <dt class="font-label text-label-sm text-light-on-surface-variant">Date Reported</dt>
                    <dd class="inline-flex items-center gap-1.5 font-title text-title-md text-light-on-surface tabular-nums">
                      <span class="material-symbols-outlined text-[18px] text-light-secondary" aria-hidden="true">calendar_today</span>
                      <span><?= e(date('M j, Y', strtotime($item['item_date']))) ?></span>
                    </dd>
                  </div>
                  <div class="flex flex-col gap-1">
                    <dt class="font-label text-label-sm text-light-on-surface-variant">Current Status</dt>
                    <dd class="inline-flex items-center gap-1.5 font-title text-title-md <?= $status_color ?>">
                      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">inventory_2</span>
                      <span><?= e($status_label) ?></span>
                    </dd>
                  </div>
                </dl>

                <p class="font-body text-body-md text-light-on-surface-variant pt-2 border-t border-light-surface-container-low">
                  Reported by <span class="font-label text-light-on-surface"><?= e($item['reporter_name']) ?></span>
                </p>
              </div>
            </div>

            <!-- Right Column: Submit Claim Panel -->
            <div class="lg:col-span-5">
              <div class="bg-light-surface-container-lowest rounded-lg border border-light-outline-variant p-6 flex flex-col gap-gutter-md">
                <div class="flex flex-col gap-1">
                  <h2 class="font-headline text-headline-md text-light-on-surface">Submit a claim</h2>
                  <p class="font-body text-body-md text-light-on-surface-variant text-pretty">
                    Think this belongs to you? Share a brief identifying detail so an administrator can review your request.
                  </p>
                </div>

                <?php if ($claim_submitted): ?>
                  <div class="rounded-md bg-success-container text-on-success-container p-4 flex items-start gap-2.5">
                    <span class="material-symbols-outlined text-[20px] shrink-0" aria-hidden="true">check_circle</span>
                    <div class="flex flex-col gap-0.5">
                      <span class="font-label text-label-lg">Claim request recorded</span>
                      <span class="font-body text-body-md">Track its status from your <a href="user/dashboard.php" class="underline font-semibold">User Dashboard</a>.</span>
                    </div>
                  </div>
                <?php endif; ?>

                <?php if (!empty($claim_errors)): ?>
                  <div role="alert" class="rounded-md bg-light-error-container text-light-on-error-container border border-light-error/20 p-4 flex flex-col gap-1">
                    <?php foreach ($claim_errors as $err): ?>
                      <p class="font-body text-body-md"><?= e($err) ?></p>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>

                <?php if (!$is_found): ?>
                  <div class="rounded-md bg-warning-container text-on-warning-container p-4 flex items-start gap-2.5">
                    <span class="material-symbols-outlined text-[20px] shrink-0" aria-hidden="true">info</span>
                    <p class="font-body text-body-md">This is a <strong>lost item report</strong>. Claims can only be submitted for found items. If you found this item, please <a href="user/report-item.php?type=FOUND" class="underline font-semibold">post a Found Item report</a>.</p>
                  </div>
                <?php elseif ($item['status'] !== 'OPEN'): ?>
                  <div class="rounded-md bg-light-surface-container-low text-light-on-surface-variant border border-light-outline-variant p-4 flex items-start gap-2.5">
                    <span class="material-symbols-outlined text-[20px] shrink-0" aria-hidden="true">lock</span>
                    <p class="font-body text-body-md">This item is currently marked as <strong><?= e($item['status']) ?></strong> and is no longer accepting new claims.</p>
                  </div>
                <?php elseif (!is_logged_in()): ?>
                  <div class="rounded-md bg-light-surface-container-low border border-light-outline-variant p-4 flex flex-col gap-gutter-sm">
                    <p class="font-body text-body-md text-light-on-surface-variant">You must be signed in to submit a claim for this item.</p>
                    <a href="auth.php" class="w-full inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-sm bg-light-primary text-light-on-primary hover:bg-light-primary-container font-label text-label-lg transition-colors duration-state-change ease-state-change">
                      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">login</span>
                      <span>Sign In to Submit Claim</span>
                    </a>
                  </div>
                <?php elseif ($is_owner): ?>
                  <div class="rounded-md bg-light-surface-container-low border border-light-outline-variant p-4 flex items-start gap-2.5">
                    <span class="material-symbols-outlined text-[20px] text-light-secondary shrink-0" aria-hidden="true">person</span>
                    <p class="font-body text-body-md text-light-on-surface-variant">You reported this item, so you cannot submit a claim for it. You can manage it from your <a href="user/dashboard.php" class="text-light-primary underline font-semibold">User Dashboard</a>.</p>
                  </div>
                <?php elseif ($existing_claim && !$claim_submitted): ?>
                  <div class="rounded-md bg-light-surface-container-low border border-light-outline-variant p-4 flex items-start gap-2.5">
                    <span class="material-symbols-outlined text-[20px] text-light-primary shrink-0" aria-hidden="true">fact_check</span>
                    <div class="flex flex-col gap-1">
                      <span class="font-label text-label-lg text-light-on-surface">Claim Status: <?= e($existing_claim['claim_status']) ?></span>
                      <p class="font-body text-body-md text-light-on-surface-variant">You already submitted a claim for this item. Check updates in your <a href="user/dashboard.php" class="text-light-primary underline font-semibold">User Dashboard</a>.</p>
                    </div>
                  </div>
                <?php elseif (!$claim_submitted): ?>
                  <form id="claim-form" method="post" action="item-detail.php?id=<?= (int) $item['item_id'] ?>" class="flex flex-col gap-gutter-md">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                    <div class="flex flex-col gap-1.5">
                      <label for="claim-reason" class="font-label text-label-sm text-light-on-surface">Identifying Details / Claim Reason</label>
                      <textarea id="claim-reason" name="claim_reason" rows="4" required minlength="10" placeholder="Describe any engraving, sticker, device name, serial number, or where you last used it..." class="w-full px-3 py-2 rounded-sm bg-light-surface border border-light-outline-variant font-body text-body-md text-light-on-surface placeholder:text-light-on-surface-variant focus:border-light-primary focus:ring-2 focus:ring-light-primary/15"><?= e($_POST['claim_reason'] ?? '') ?></textarea>
                    </div>

                    <button type="submit" class="w-full inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-sm bg-light-primary text-light-on-primary hover:bg-light-primary-container focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary focus-visible:ring-offset-2 font-label text-label-lg transition-colors duration-state-change ease-state-change">
                      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">send</span>
                      <span>Submit Claim Request</span>
                    </button>
                  </form>
                <?php endif; ?>

              </div>
            </div>

          </div>
        <?php endif; ?>

      </section>
    </main>

<?php require __DIR__ . '/includes/footer.php'; ?>
