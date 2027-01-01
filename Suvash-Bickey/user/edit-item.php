<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_helpers.php';

$base_path = '../';
require_login($base_path);

$item_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$stmt = $pdo->prepare('SELECT * FROM items WHERE item_id = ? LIMIT 1');
$stmt->execute([$item_id]);
$item = $stmt->fetch();

if (!$item) {
    set_flash('error', 'Item report not found.');
    header('Location: dashboard.php');
    exit;
}

// Only the report owner or an admin can edit this item
if ((int) $item['reporter_user_id'] !== current_user_id() && !is_admin()) {
    set_flash('error', 'You do not have permission to edit that report.');
    header('Location: dashboard.php');
    exit;
}

$categories = $pdo->query('SELECT category_id, category_name FROM categories ORDER BY category_name ASC')->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form session. Please refresh and try again.';
    }

    $item_name = trim($_POST['item_name'] ?? '');
    $type = strtoupper(trim($_POST['type'] ?? 'LOST'));
    $category_id = trim($_POST['category_id'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $item_date = trim($_POST['item_date'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $identifying_details = trim($_POST['identifying_details'] ?? '');
    $status = strtoupper(trim($_POST['status'] ?? $item['status']));

    if ($item_name === '' || strlen($item_name) < 2) {
        $errors[] = 'Please enter the item name.';
    }
    if (!in_array($type, ['LOST', 'FOUND'], true)) {
        $errors[] = 'Please select Lost or Found.';
    }
    if (!ctype_digit($category_id)) {
        $errors[] = 'Please select a valid category.';
    }
    if ($location === '') {
        $errors[] = 'Please enter the campus location.';
    }
    if ($item_date === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $item_date)) {
        $errors[] = 'Please choose a valid date.';
    }
    if ($description === '') {
        $errors[] = 'Please provide a brief description.';
    }
    if ($identifying_details === '') {
        $errors[] = 'Please provide identifying details.';
    }

    $allowed_statuses = is_admin() ? ['OPEN', 'CLAIMED', 'CLOSED'] : ['OPEN', 'CLOSED'];
    if (!in_array($status, $allowed_statuses, true)) {
        $status = $item['status'];
    }

    $new_image_path = $item['image_path'];
    if (empty($errors)) {
        $upload = handle_item_image_upload('image', $base_path);
        if (!$upload['ok']) {
            $errors[] = $upload['error'];
        } elseif ($upload['path'] !== null) {
            $new_image_path = $upload['path'];
        }
    }

    if (empty($errors)) {
        $upd = $pdo->prepare(
            'UPDATE items
             SET category_id = ?, item_name = ?, type = ?, description = ?, location = ?,
                 item_date = ?, identifying_details = ?, image_path = ?, status = ?
             WHERE item_id = ?'
        );
        $upd->execute([
            (int) $category_id,
            $item_name,
            $type,
            $description,
            $location,
            $item_date,
            $identifying_details,
            $new_image_path,
            $status,
            $item_id,
        ]);

        set_flash('success', 'Report ' . format_item_ref($item_id) . ' has been updated.');
        header('Location: ' . (is_admin() ? '../admin/items.php' : 'dashboard.php'));
        exit;
    }

    // Keep submitted values on error
    $item['item_name'] = $item_name;
    $item['type'] = $type;
    $item['category_id'] = $category_id;
    $item['location'] = $location;
    $item['item_date'] = $item_date;
    $item['description'] = $description;
    $item['identifying_details'] = $identifying_details;
    $item['status'] = $status;
}

$page_title = 'Edit Report ' . format_item_ref($item_id) . ' — Lost and Found Hub';
$active_nav = is_admin() ? 'admin' : 'dashboard';
$extra_css = [];
$extra_js = ['js/main.js'];

require __DIR__ . '/../includes/header.php';
?>

    <main class="flex-1">
      <section class="max-w-3xl mx-auto px-page-margin pt-8 pb-12 flex flex-col gap-gutter-lg">

        <div class="flex flex-col gap-1">
          <a href="<?= is_admin() ? '../admin/items.php' : 'dashboard.php' ?>" class="inline-flex items-center gap-1.5 font-label text-label-sm text-light-on-surface-variant hover:text-light-primary hover:underline mb-2">
            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_back</span>
            <span>Back</span>
          </a>
          <h1 class="font-headline text-headline-lg text-light-on-surface">Edit Report <?= e(format_item_ref($item_id)) ?></h1>
          <p class="font-body text-body-md text-light-on-surface-variant">Update item details or close the report once the item is recovered.</p>
        </div>

        <?php if (!empty($errors)): ?>
          <div role="alert" class="rounded-md bg-light-error-container text-light-on-error-container border border-light-error/20 p-4 flex flex-col gap-1">
            <?php foreach ($errors as $error): ?>
              <p class="font-body text-body-md"><?= e($error) ?></p>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <form method="post" action="edit-item.php?id=<?= (int) $item_id ?>" enctype="multipart/form-data" class="bg-light-surface-container-lowest rounded-lg border border-light-outline-variant p-6 sm:p-8 flex flex-col gap-gutter-md">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-gutter-md">
            <div class="flex flex-col gap-1.5">
              <label for="type" class="font-label text-label-sm text-light-on-surface">Report Type</label>
              <select id="type" name="type" required class="w-full px-3 py-2 rounded-sm bg-light-surface border border-light-outline-variant font-body text-body-md text-light-on-surface">
                <option value="LOST" <?= $item['type'] === 'LOST' ? 'selected' : '' ?>>Lost</option>
                <option value="FOUND" <?= $item['type'] === 'FOUND' ? 'selected' : '' ?>>Found</option>
              </select>
            </div>

            <div class="flex flex-col gap-1.5">
              <label for="category_id" class="font-label text-label-sm text-light-on-surface">Category</label>
              <select id="category_id" name="category_id" required class="w-full px-3 py-2 rounded-sm bg-light-surface border border-light-outline-variant font-body text-body-md text-light-on-surface">
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= (int) $cat['category_id'] ?>" <?= (string) $cat['category_id'] === (string) $item['category_id'] ? 'selected' : '' ?>><?= e($cat['category_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="flex flex-col gap-1.5">
              <label for="status" class="font-label text-label-sm text-light-on-surface">Status</label>
              <select id="status" name="status" class="w-full px-3 py-2 rounded-sm bg-light-surface border border-light-outline-variant font-body text-body-md text-light-on-surface">
                <option value="OPEN" <?= $item['status'] === 'OPEN' ? 'selected' : '' ?>>Open</option>
                <?php if (is_admin()): ?>
                  <option value="CLAIMED" <?= $item['status'] === 'CLAIMED' ? 'selected' : '' ?>>Claimed</option>
                <?php endif; ?>
                <option value="CLOSED" <?= $item['status'] === 'CLOSED' ? 'selected' : '' ?>>Closed / Recovered</option>
              </select>
            </div>
          </div>

          <div class="flex flex-col gap-1.5">
            <label for="item_name" class="font-label text-label-sm text-light-on-surface">Item Name</label>
            <input id="item_name" name="item_name" type="text" required value="<?= e($item['item_name']) ?>" class="w-full px-3 py-2 rounded-sm bg-light-surface border border-light-outline-variant font-body text-body-md text-light-on-surface">
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-gutter-md">
            <div class="flex flex-col gap-1.5">
              <label for="location" class="font-label text-label-sm text-light-on-surface">Location</label>
              <input id="location" name="location" type="text" required value="<?= e($item['location']) ?>" class="w-full px-3 py-2 rounded-sm bg-light-surface border border-light-outline-variant font-body text-body-md text-light-on-surface">
            </div>

            <div class="flex flex-col gap-1.5">
              <label for="item_date" class="font-label text-label-sm text-light-on-surface">Date Lost / Found</label>
              <input id="item_date" name="item_date" type="date" required value="<?= e($item['item_date']) ?>" class="w-full px-3 py-2 rounded-sm bg-light-surface border border-light-outline-variant font-body text-body-md text-light-on-surface">
            </div>
          </div>

          <div class="flex flex-col gap-1.5">
            <label for="description" class="font-label text-label-sm text-light-on-surface">Public Description</label>
            <textarea id="description" name="description" rows="3" required class="w-full px-3 py-2 rounded-sm bg-light-surface border border-light-outline-variant font-body text-body-md text-light-on-surface"><?= e($item['description']) ?></textarea>
          </div>

          <div class="flex flex-col gap-1.5">
            <label for="identifying_details" class="font-label text-label-sm text-light-on-surface">Identifying Details</label>
            <textarea id="identifying_details" name="identifying_details" rows="3" required class="w-full px-3 py-2 rounded-sm bg-light-surface border border-light-outline-variant font-body text-body-md text-light-on-surface"><?= e($item['identifying_details']) ?></textarea>
          </div>

          <div class="flex flex-col gap-1.5">
            <label for="image" class="font-label text-label-sm text-light-on-surface">Replace Image (optional, JPG/PNG/WebP/GIF, max 2 MB)</label>
            <?php $cur_img = item_image_src($item['image_path'], $base_path); ?>
            <?php if ($cur_img !== ''): ?>
              <img src="<?= e($cur_img) ?>" alt="<?= e($item['item_name']) ?>" class="w-40 h-28 object-cover rounded-md border border-light-outline-variant mb-2">
            <?php endif; ?>
            <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp,image/gif" class="w-full text-body-md text-light-on-surface-variant file:mr-3 file:py-2 file:px-4 file:rounded-sm file:border file:border-light-outline-variant file:bg-light-surface-container-low file:text-light-on-surface file:font-label file:text-label-sm">
          </div>

          <div class="flex items-center justify-end gap-gutter-sm pt-2">
            <a href="<?= is_admin() ? '../admin/items.php' : 'dashboard.php' ?>" class="px-5 py-2.5 rounded-sm bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low font-label text-label-lg">Cancel</a>
            <button type="submit" class="px-5 py-2.5 rounded-sm bg-light-primary text-light-on-primary hover:bg-light-primary-container font-label text-label-lg">Save Changes</button>
          </div>
        </form>

      </section>
    </main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
