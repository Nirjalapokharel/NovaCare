<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_helpers.php';

$base_path = '../';
require_login($base_path);

$user_id = current_user_id();
$stmt = $pdo->prepare('SELECT user_id, name, student_id, email, phone, role, account_status FROM users WHERE user_id = ? LIMIT 1');
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    $_SESSION = [];
    session_destroy();
    header('Location: ../auth.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form session. Please try again.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $student_id = trim($_POST['student_id'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if ($name === '' || strlen($name) < 2) {
            $errors[] = 'Please enter your full name.';
        }

        if (empty($errors)) {
            $upd = $pdo->prepare('UPDATE users SET name = ?, student_id = ?, phone = ? WHERE user_id = ?');
            $upd->execute([
                $name,
                $student_id !== '' ? $student_id : null,
                $phone !== '' ? $phone : null,
                $user_id,
            ]);
            $_SESSION['user_name'] = $name;
            set_flash('success', 'Your profile has been updated.');
            header('Location: profile.php');
            exit;
        }
    }
}

$page_title = 'My Profile — Lost and Found Hub';
$active_nav = 'dashboard';
$extra_css = [];
$extra_js = ['js/main.js'];

require __DIR__ . '/../includes/header.php';
?>

    <main class="flex-1">
      <section class="max-w-xl mx-auto px-page-margin pt-8 pb-12 flex flex-col gap-gutter-lg">

        <div class="flex flex-col gap-1">
          <a href="dashboard.php" class="inline-flex items-center gap-1.5 font-label text-label-sm text-light-on-surface-variant hover:text-light-primary hover:underline mb-2">
            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_back</span>
            <span>Back to Dashboard</span>
          </a>
          <h1 class="font-headline text-headline-lg text-light-on-surface">My Profile</h1>
          <p class="font-body text-body-md text-light-on-surface-variant">Update your contact details for campus recovery.</p>
        </div>

        <?php if (!empty($errors)): ?>
          <div role="alert" class="rounded-md bg-light-error-container text-light-on-error-container border border-light-error/20 p-4">
            <?php foreach ($errors as $error): ?>
              <p class="font-body text-body-md"><?= e($error) ?></p>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <form method="post" action="profile.php" class="bg-light-surface-container-lowest rounded-lg border border-light-outline-variant p-6 sm:p-8 flex flex-col gap-gutter-md">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

          <div class="flex flex-col gap-1.5">
            <label for="email" class="font-label text-label-sm text-light-on-surface">College Email (cannot be changed)</label>
            <input id="email" type="email" value="<?= e($user['email']) ?>" disabled class="w-full px-3 py-2 rounded-sm bg-light-surface-container-low border border-light-outline-variant font-body text-body-md text-light-on-surface-variant cursor-not-allowed">
          </div>

          <div class="flex flex-col gap-1.5">
            <label for="name" class="font-label text-label-sm text-light-on-surface">Full Name</label>
            <input id="name" name="name" type="text" required value="<?= e($user['name']) ?>" class="w-full px-3 py-2 rounded-sm bg-light-surface border border-light-outline-variant font-body text-body-md text-light-on-surface">
          </div>

          <div class="flex flex-col gap-1.5">
            <label for="student_id" class="font-label text-label-sm text-light-on-surface">Student ID Number</label>
            <input id="student_id" name="student_id" type="text" value="<?= e($user['student_id'] ?? '') ?>" class="w-full px-3 py-2 rounded-sm bg-light-surface border border-light-outline-variant font-body text-body-md text-light-on-surface">
          </div>

          <div class="flex flex-col gap-1.5">
            <label for="phone" class="font-label text-label-sm text-light-on-surface">Phone Number</label>
            <input id="phone" name="phone" type="tel" value="<?= e($user['phone'] ?? '') ?>" class="w-full px-3 py-2 rounded-sm bg-light-surface border border-light-outline-variant font-body text-body-md text-light-on-surface">
          </div>

          <div class="flex items-center justify-end gap-gutter-sm pt-2">
            <a href="dashboard.php" class="px-5 py-2.5 rounded-sm bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low font-label text-label-lg">Cancel</a>
            <button type="submit" class="px-5 py-2.5 rounded-sm bg-light-primary text-light-on-primary hover:bg-light-primary-container font-label text-label-lg">Save Profile</button>
          </div>
        </form>

      </section>
    </main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
