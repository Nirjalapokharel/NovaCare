<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_helpers.php';

$base_path = '../';
require_login($base_path);

$categories = $pdo->query('SELECT category_id, category_name FROM categories ORDER BY category_name ASC')->fetchAll();
$errors = [];

$default_type = strtoupper(trim($_GET['type'] ?? 'LOST'));
if (!in_array($default_type, ['LOST', 'FOUND'], true)) {
    $default_type = 'LOST';
}

$form = [
    'item_name' => '',
    'type' => $default_type,
    'category_id' => '',
    'location' => '',
    'item_date' => date('Y-m-d'),
    'description' => '',
    'identifying_details' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form session. Please refresh and try again.';
    }

    $form['item_name'] = trim($_POST['item_name'] ?? '');
    $form['type'] = strtoupper(trim($_POST['type'] ?? 'LOST'));
    $form['category_id'] = trim($_POST['category_id'] ?? '');
    $form['location'] = trim($_POST['location'] ?? '');
    $form['item_date'] = trim($_POST['item_date'] ?? '');
    $form['description'] = trim($_POST['description'] ?? '');
    $form['identifying_details'] = trim($_POST['identifying_details'] ?? '');

    if ($form['item_name'] === '' || strlen($form['item_name']) < 2) {
        $errors[] = 'Please enter the item name.';
    }
    if (!in_array($form['type'], ['LOST', 'FOUND'], true)) {
        $errors[] = 'Please select Lost or Found.';
    }
    if (!ctype_digit($form['category_id'])) {
        $errors[] = 'Please select a valid category.';
    } else {
        $cat_chk = $pdo->prepare('SELECT category_id FROM categories WHERE category_id = ? LIMIT 1');
        $cat_chk->execute([(int) $form['category_id']]);
        if (!$cat_chk->fetch()) {
            $errors[] = 'Selected category does not exist.';
        }
    }
    if ($form['location'] === '') {
        $errors[] = 'Please enter the campus location.';
    }
    if ($form['item_date'] === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $form['item_date'])) {
        $errors[] = 'Please choose a valid date.';
    }
    if ($form['description'] === '') {
        $errors[] = 'Please provide a brief description.';
    }
    if ($form['identifying_details'] === '') {
        $errors[] = 'Please provide identifying details to help verify ownership.';
    }

    $image_path = null;
    if (empty($errors)) {
        $upload = handle_item_image_upload('image', $base_path);
        if (!$upload['ok']) {
            $errors[] = $upload['error'];
        } else {
            $image_path = $upload['path'];
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'INSERT INTO items (reporter_user_id, category_id, item_name, type, description, location, item_date, identifying_details, image_path, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            current_user_id(),
            (int) $form['category_id'],
            $form['item_name'],
            $form['type'],
            $form['description'],
            $form['location'],
            $form['item_date'],
            $form['identifying_details'],
            $image_path,
            'OPEN',
        ]);

        $new_id = (int) $pdo->lastInsertId();
        set_flash('success', 'Your report ' . format_item_ref($new_id) . ' has been submitted.');
        header('Location: ../item-detail.php?id=' . $new_id);
        exit;
    }
}

$page_title = 'Report Item — Lost and Found Hub';
$active_nav = 'dashboard';
$extra_css = [];
$extra_js = ['js/main.js'];

require __DIR__ . '/../includes/header.php';
?>

    <main class="flex-1">
      <section class="max-w-3xl mx-auto px-page-margin pt-8 pb-12 flex flex-col gap-gutter-lg">

        <div class="flex flex-col gap-1">
          <a href="dashboard.php" class="inline-flex items-center gap-1.5 font-label text-label-sm text-light-on-surface-variant hover:text-light-primary hover:underline mb-2">
            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_back</span>
            <span>Back to Dashboard</span>
          </a>
          <h1 class="font-headline text-headline-lg text-light-on-surface">Report a lost or found item</h1>
          <p class="font-body text-body-md text-light-on-surface-variant">Provide accurate details so the owner can find and verify their belonging.</p>
        </div>

        <?php if (!empty($errors)): ?>
          <div role="alert" class="rounded-md bg-light-error-container text-light-on-error-container border border-light-error/20 p-4 flex flex-col gap-1">
            <?php foreach ($errors as $error): ?>
              <p class="font-body text-body-md"><?= e($error) ?></p>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <form method="post" action="report-item.php" enctype="multipart/form-data" class="bg-light-surface-container-lowest rounded-lg border border-light-outline-variant p-6 sm:p-8 flex flex-col gap-gutter-md">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-gutter-md">
            <div class="flex flex-col gap-1.5">
              <label for="type" class="font-label text-label-sm text-light-on-surface">Report Type</label>
              <select id="type" name="type" required class="w-full px-3 py-2 rounded-sm bg-light-surface border border-light-outline-variant font-body text-body-md text-light-on-surface focus:border-light-primary focus:ring-2 focus:ring-light-primary/15">
                <option value="LOST" <?= $form['type'] === 'LOST' ? 'selected' : '' ?>>Lost Item (I lost this)</option>
                <option value="FOUND" <?= $form['type'] === 'FOUND' ? 'selected' : '' ?>>Found Item (I found this)</option>
              </select>
            </div>

            <div class="flex flex-col gap-1.5">
              <label for="category_id" class="font-label text-label-sm text-light-on-surface">Category</label>
              <select id="category_id" name="category_id" required class="w-full px-3 py-2 rounded-sm bg-light-surface border border-light-outline-variant font-body text-body-md text-light-on-surface focus:border-light-primary focus:ring-2 focus:ring-light-primary/15">
                <option value="">Select a category</option>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= (int) $cat['category_id'] ?>" <?= (string) $cat['category_id'] === $form['category_id'] ? 'selected' : '' ?>><?= e($cat['category_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="flex flex-col gap-1.5">
            <label for="item_name" class="font-label text-label-sm text-light-on-surface">Item Name</label>
            <input id="item_name" name="item_name" type="text" required value="<?= e($form['item_name']) ?>" placeholder="e.g., Blue Hydro Flask Water Bottle" class="w-full px-3 py-2 rounded-sm bg-light-surface border border-light-outline-variant font-body text-body-md text-light-on-surface placeholder:text-light-on-surface-variant focus:border-light-primary focus:ring-2 focus:ring-light-primary/15">
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-gutter-md">
            <div class="flex flex-col gap-1.5">
              <label for="location" class="font-label text-label-sm text-light-on-surface">Location</label>
              <input id="location" name="location" type="text" required value="<?= e($form['location']) ?>" placeholder="e.g., Main Library, 2nd Floor" class="w-full px-3 py-2 rounded-sm bg-light-surface border border-light-outline-variant font-body text-body-md text-light-on-surface placeholder:text-light-on-surface-variant focus:border-light-primary focus:ring-2 focus:ring-light-primary/15">
            </div>

            <div class="flex flex-col gap-1.5">
              <label for="item_date" class="font-label text-label-sm text-light-on-surface">Date Lost / Found</label>
              <input id="item_date" name="item_date" type="date" required value="<?= e($form['item_date']) ?>" class="w-full px-3 py-2 rounded-sm bg-light-surface border border-light-outline-variant font-body text-body-md text-light-on-surface focus:border-light-primary focus:ring-2 focus:ring-light-primary/15">
            </div>
          </div>

          <div class="flex flex-col gap-1.5">
            <label for="description" class="font-label text-label-sm text-light-on-surface">Public Description</label>
            <textarea id="description" name="description" rows="3" required placeholder="Describe color, size, brand, and where it was seen..." class="w-full px-3 py-2 rounded-sm bg-light-surface border border-light-outline-variant font-body text-body-md text-light-on-surface placeholder:text-light-on-surface-variant focus:border-light-primary focus:ring-2 focus:ring-light-primary/15"><?= e($form['description']) ?></textarea>
          </div>

          <div class="flex flex-col gap-1.5">
            <label for="identifying_details" class="font-label text-label-sm text-light-on-surface">Identifying Details (for verification)</label>
            <textarea id="identifying_details" name="identifying_details" rows="3" required placeholder="Engraving, sticker, contents, scratches, or unique marks. Only shown to you and the admin." class="w-full px-3 py-2 rounded-sm bg-light-surface border border-light-outline-variant font-body text-body-md text-light-on-surface placeholder:text-light-on-surface-variant focus:border-light-primary focus:ring-2 focus:ring-light-primary/15"><?= e($form['identifying_details']) ?></textarea>
          </div>

          <div class="flex flex-col gap-1.5">
            <label for="image" class="font-label text-label-sm text-light-on-surface">Item Image (optional, JPG/PNG/WebP/GIF, max 2 MB)</label>
            <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp,image/gif" class="w-full text-body-md text-light-on-surface-variant file:mr-3 file:py-2 file:px-4 file:rounded-sm file:border file:border-light-outline-variant file:bg-light-surface-container-low file:text-light-on-surface file:font-label file:text-label-sm">
          </div>

          <div class="flex items-center justify-end gap-gutter-sm pt-2">
            <a href="dashboard.php" class="px-5 py-2.5 rounded-sm bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low font-label text-label-lg">Cancel</a>
            <button type="submit" class="px-5 py-2.5 rounded-sm bg-light-primary text-light-on-primary hover:bg-light-primary-container font-label text-label-lg">Submit Report</button>
          </div>
        </form>

      </section>
    </main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
