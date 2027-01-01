<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth_helpers.php';

$errors = [];
$active_tab = 'signin';

// Handle form submissions (logout, login, register)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($token)) {
        $errors[] = 'Invalid form session. Please refresh the page and try again.';
    } elseif ($action === 'logout') {
        $_SESSION = [];
        session_destroy();
        session_start();
        set_flash('success', 'You have been signed out.');
        header('Location: index.php');
        exit;
    } elseif ($action === 'login') {
        $active_tab = 'signin';
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid college email address.';
        }
        if ($password === '') {
            $errors[] = 'Please enter your password.';
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare('SELECT user_id, name, email, password_hash, role, account_status FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, $user['password_hash'])) {
                $errors[] = 'Incorrect email or password.';
            } elseif ($user['account_status'] !== 'ACTIVE') {
                $errors[] = 'Your account has been deactivated. Please contact the campus administrator.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['user_id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['role'] = $user['role'];

                set_flash('success', 'Welcome back, ' . $user['name'] . '!');
                if ($user['role'] === 'ADMIN') {
                    header('Location: admin/dashboard.php');
                } else {
                    header('Location: user/dashboard.php');
                }
                exit;
            }
        }
    } elseif ($action === 'register') {
        $active_tab = 'register';
        $full_name = trim($_POST['full_name'] ?? '');
        $student_id = trim($_POST['student_id'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $phone = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($full_name === '' || strlen($full_name) < 2) {
            $errors[] = 'Please enter your full name.';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid college email address.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters long.';
        }

        if (empty($errors)) {
            // Check duplicate email (unique identifier per ERD)
            $check = $pdo->prepare('SELECT user_id FROM users WHERE email = ? LIMIT 1');
            $check->execute([$email]);
            if ($check->fetch()) {
                $errors[] = 'An account with this email already exists. Please sign in instead.';
            } else {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);

                // Always assign role USER on public registration (never ADMIN).
                $insert = $pdo->prepare(
                    'INSERT INTO users (name, student_id, email, password_hash, phone, role, account_status) VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $insert->execute([
                    $full_name,
                    $student_id !== '' ? $student_id : null,
                    $email,
                    $password_hash,
                    $phone !== '' ? $phone : null,
                    'USER',
                    'ACTIVE',
                ]);

                $new_user_id = (int) $pdo->lastInsertId();
                session_regenerate_id(true);
                $_SESSION['user_id'] = $new_user_id;
                $_SESSION['user_name'] = $full_name;
                $_SESSION['user_email'] = $email;
                $_SESSION['role'] = 'USER';

                set_flash('success', 'Account created successfully. Welcome to Campus Hub!');
                header('Location: user/dashboard.php');
                exit;
            }
        }
    }
} elseif (isset($_GET['tab']) && $_GET['tab'] === 'register') {
    $active_tab = 'register';
}

// Redirect logged-in users visiting auth.php directly
if (is_logged_in() && $_SERVER['REQUEST_METHOD'] === 'GET') {
    header('Location: ' . (is_admin() ? 'admin/dashboard.php' : 'user/dashboard.php'));
    exit;
}

$flash = get_flash();
$is_signin_tab = ($active_tab === 'signin');
$active_tab_class = 'auth-tab-btn py-2 rounded-sm bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant font-label text-label-lg transition-colors duration-state-change ease-state-change';
$idle_tab_class = 'auth-tab-btn py-2 rounded-sm text-light-on-surface-variant hover:text-light-on-surface font-label text-label-lg transition-colors duration-state-change ease-state-change';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign In &amp; Register — Lost and Found Hub</title>
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            'success': '#156E48',
            'on-success': '#FFFFFF',
            'success-container': '#D8F5E5',
            'on-success-container': '#0B462C',
            'warning': '#9B4500',
            'on-warning': '#FFFFFF',
            'warning-container': '#FFEDE5',
            'on-warning-container': '#532200',
            'light-primary': '#1D2B3E',
            'light-on-primary': '#FFFFFF',
            'light-primary-container': '#334155',
            'light-on-primary-container': '#F1F5F9',
            'light-secondary': '#9B4500',
            'light-on-secondary': '#FFFFFF',
            'light-secondary-container': '#FFEDE5',
            'light-on-secondary-container': '#532200',
            'light-error': '#BA1A1A',
            'light-on-error': '#FFFFFF',
            'light-error-container': '#FFDAD6',
            'light-on-error-container': '#93000A',
            'light-surface': '#F8FAFC',
            'light-surface-container-lowest': '#FFFFFF',
            'light-surface-container-low': '#F1F5F9',
            'light-surface-container': '#E2E8F0',
            'light-on-surface': '#0F172A',
            'light-on-surface-variant': '#475569',
            'light-outline': '#64748B',
            'light-outline-variant': '#CBD5E1',
            'light-inverse-surface': '#1E293B',
            'light-inverse-on-surface': '#F8FAFC',
          },
          borderRadius: {
            'sm': '6px',
            'DEFAULT': '8px',
            'md': '8px',
            'lg': '12px',
            'full': '9999px',
          },
          spacing: {
            'gutter-xs': '4px',
            'gutter-sm': '8px',
            'gutter-md': '16px',
            'gutter-lg': '24px',
            'gutter-xl': '32px',
            'section': '48px',
            'page-margin': '24px',
          },
          fontFamily: {
            'display': ['"Plus Jakarta Sans"', 'sans-serif'],
            'headline': ['"Plus Jakarta Sans"', 'sans-serif'],
            'title': ['"Inter"', 'sans-serif'],
            'body': ['"Inter"', 'sans-serif'],
            'label': ['"Inter"', 'sans-serif'],
            'mono': ['"JetBrains Mono"', 'monospace'],
          },
          fontSize: {
            'display-lg': ['46px', { lineHeight: '52px', letterSpacing: '-1px', fontWeight: '700' }],
            'display-lg-mobile': ['32px', { lineHeight: '38px', letterSpacing: '-0.5px', fontWeight: '700' }],
            'headline-lg': ['30px', { lineHeight: '36px', letterSpacing: '-0.5px', fontWeight: '700' }],
            'headline-md': ['22px', { lineHeight: '28px', letterSpacing: '-0.25px', fontWeight: '600' }],
            'headline-sm': ['18px', { lineHeight: '24px', letterSpacing: '-0.15px', fontWeight: '600' }],
            'title-md': ['15px', { lineHeight: '22px', letterSpacing: '0px', fontWeight: '600' }],
            'body-lg': ['16px', { lineHeight: '24px', letterSpacing: '0px', fontWeight: '400' }],
            'body-md': ['14px', { lineHeight: '20px', letterSpacing: '0px', fontWeight: '400' }],
            'label-lg': ['14px', { lineHeight: '20px', letterSpacing: '0px', fontWeight: '600' }],
            'label-sm': ['12px', { lineHeight: '16px', letterSpacing: '0.2px', fontWeight: '600' }],
            'mono-sm': ['12px', { lineHeight: '16px', letterSpacing: '0px', fontWeight: '400' }],
          },
          transitionDuration: {
            'state-change': '120ms',
          },
          transitionTimingFunction: {
            'state-change': 'ease-out',
          },
        },
      },
    };
  </script>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700&amp;display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&amp;display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500&amp;display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=block" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="css/auth.css">
  <script src="js/auth.js" defer></script>
</head>
<body class="bg-light-surface text-light-on-surface font-body antialiased">
  <div class="min-h-screen flex flex-col justify-between px-page-margin py-8">

    <!-- Top Back Link & Brand -->
    <header class="max-w-md w-full mx-auto flex items-center justify-between gap-gutter-md">
      <a href="index.php" class="inline-flex items-center gap-gutter-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary rounded-sm">
        <span class="inline-flex items-center justify-center w-8 h-8 rounded-sm bg-light-primary text-light-on-primary">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">travel_explore</span>
        </span>
        <span class="flex flex-col leading-none">
          <span class="font-headline text-title-md text-light-on-surface">Campus Hub</span>
          <span class="font-label text-label-sm text-light-on-surface-variant">Lost &amp; Found</span>
        </span>
      </a>

      <a href="index.php" class="inline-flex items-center gap-1 font-label text-label-sm text-light-on-surface-variant hover:text-light-primary hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary rounded-sm">
        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_back</span>
        <span>Back to Home</span>
      </a>
    </header>

    <!-- Centered Auth Card -->
    <main class="max-w-md w-full mx-auto my-8">
      <div class="bg-light-surface-container-lowest rounded-lg border border-light-outline-variant p-6 sm:p-8 flex flex-col gap-gutter-lg">

        <?php if ($flash): ?>
          <div role="status" class="rounded-md px-4 py-3 flex items-start gap-2 border <?= $flash['type'] === 'success' ? 'bg-success-container text-on-success-container border-success/20' : 'bg-light-error-container text-light-on-error-container border-light-error/20' ?>">
            <span class="material-symbols-outlined text-[20px] shrink-0" aria-hidden="true"><?= $flash['type'] === 'success' ? 'check_circle' : 'error' ?></span>
            <span class="font-body text-body-md"><?= e($flash['message']) ?></span>
          </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
          <div role="alert" class="rounded-md bg-light-error-container text-light-on-error-container border border-light-error/20 px-4 py-3 flex flex-col gap-1">
            <?php foreach ($errors as $error): ?>
              <p class="font-body text-body-md"><?= e($error) ?></p>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <!-- Mode Switcher (Sign In / Register) -->
        <div class="grid grid-cols-2 p-1 rounded-sm bg-light-surface-container-low border border-light-outline-variant" role="tablist" aria-label="Account access">
          <button id="tab-signin" type="button" role="tab" aria-selected="<?= $is_signin_tab ? 'true' : 'false' ?>" aria-controls="panel-signin" class="<?= $is_signin_tab ? $active_tab_class : $idle_tab_class ?>">
            <span>Sign In</span>
          </button>
          <button id="tab-register" type="button" role="tab" aria-selected="<?= !$is_signin_tab ? 'true' : 'false' ?>" aria-controls="panel-register" class="<?= !$is_signin_tab ? $active_tab_class : $idle_tab_class ?>">
            <span>Register</span>
          </button>
        </div>

        <!-- Sign In Form -->
        <div id="panel-signin" role="tabpanel" aria-labelledby="tab-signin" <?= !$is_signin_tab ? 'hidden' : '' ?> class="flex flex-col gap-gutter-md">
          <div class="flex flex-col gap-1">
            <h1 class="font-headline text-headline-md text-light-on-surface">Welcome back</h1>
            <p class="font-body text-body-md text-light-on-surface-variant">Sign in to report items, manage listings, and track your claims.</p>
          </div>

          <form method="post" action="auth.php" class="flex flex-col gap-gutter-md">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="login">

            <div class="flex flex-col gap-1.5">
              <label for="login-email" class="font-label text-label-sm text-light-on-surface">College Email</label>
              <input id="login-email" name="email" type="email" required autocomplete="email" value="<?= $active_tab === 'signin' ? e($_POST['email'] ?? '') : '' ?>" placeholder="student@college.edu" class="w-full px-3 py-2 rounded-sm bg-light-surface border border-light-outline-variant font-body text-body-md text-light-on-surface placeholder:text-light-on-surface-variant focus:border-light-primary focus:ring-2 focus:ring-light-primary/15">
            </div>

            <div class="flex flex-col gap-1.5">
              <label for="login-password" class="font-label text-label-sm text-light-on-surface">Password</label>
              <input id="login-password" name="password" type="password" required autocomplete="current-password" placeholder="Enter your password" class="w-full px-3 py-2 rounded-sm bg-light-surface border border-light-outline-variant font-body text-body-md text-light-on-surface placeholder:text-light-on-surface-variant focus:border-light-primary focus:ring-2 focus:ring-light-primary/15">
            </div>

            <button type="submit" class="w-full inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-sm bg-light-primary text-light-on-primary hover:bg-light-primary-container focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary focus-visible:ring-offset-2 font-label text-label-lg transition-colors duration-state-change ease-state-change">
              <span>Sign In to Portal</span>
            </button>
          </form>
        </div>

        <!-- Register Form -->
        <div id="panel-register" role="tabpanel" aria-labelledby="tab-register" <?= $is_signin_tab ? 'hidden' : '' ?> class="flex flex-col gap-gutter-md">
          <div class="flex flex-col gap-1">
            <h1 class="font-headline text-headline-md text-light-on-surface">Create student account</h1>
            <p class="font-body text-body-md text-light-on-surface-variant">Register with your student ID and college email to get started.</p>
          </div>

          <form method="post" action="auth.php" class="flex flex-col gap-gutter-md">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="register">

            <div class="flex flex-col gap-1.5">
              <label for="reg-name" class="font-label text-label-sm text-light-on-surface">Full Name</label>
              <input id="reg-name" name="full_name" type="text" required autocomplete="name" value="<?= $active_tab === 'register' ? e($_POST['full_name'] ?? '') : '' ?>" placeholder="Enter your full name" class="w-full px-3 py-2 rounded-sm bg-light-surface border border-light-outline-variant font-body text-body-md text-light-on-surface placeholder:text-light-on-surface-variant focus:border-light-primary focus:ring-2 focus:ring-light-primary/15">
            </div>

            <div class="flex flex-col gap-1.5">
              <label for="reg-student-id" class="font-label text-label-sm text-light-on-surface">Student ID Number</label>
              <input id="reg-student-id" name="student_id" type="text" value="<?= $active_tab === 'register' ? e($_POST['student_id'] ?? '') : '' ?>" placeholder="e.g., STU-2027-041" class="w-full px-3 py-2 rounded-sm bg-light-surface border border-light-outline-variant font-body text-body-md text-light-on-surface placeholder:text-light-on-surface-variant focus:border-light-primary focus:ring-2 focus:ring-light-primary/15">
            </div>

            <div class="flex flex-col gap-1.5">
              <label for="reg-phone" class="font-label text-label-sm text-light-on-surface">Phone Number (optional)</label>
              <input id="reg-phone" name="phone" type="tel" autocomplete="tel" value="<?= $active_tab === 'register' ? e($_POST['phone'] ?? '') : '' ?>" placeholder="e.g., 98XXXXXXXX" class="w-full px-3 py-2 rounded-sm bg-light-surface border border-light-outline-variant font-body text-body-md text-light-on-surface placeholder:text-light-on-surface-variant focus:border-light-primary focus:ring-2 focus:ring-light-primary/15">
            </div>

            <div class="flex flex-col gap-1.5">
              <label for="reg-email" class="font-label text-label-sm text-light-on-surface">College Email</label>
              <input id="reg-email" name="email" type="email" required autocomplete="email" value="<?= $active_tab === 'register' ? e($_POST['email'] ?? '') : '' ?>" placeholder="student@college.edu" class="w-full px-3 py-2 rounded-sm bg-light-surface border border-light-outline-variant font-body text-body-md text-light-on-surface placeholder:text-light-on-surface-variant focus:border-light-primary focus:ring-2 focus:ring-light-primary/15">
            </div>

            <div class="flex flex-col gap-1.5">
              <label for="reg-password" class="font-label text-label-sm text-light-on-surface">Password</label>
              <input id="reg-password" name="password" type="password" required minlength="8" autocomplete="new-password" placeholder="Create a password (min. 8 characters)" class="w-full px-3 py-2 rounded-sm bg-light-surface border border-light-outline-variant font-body text-body-md text-light-on-surface placeholder:text-light-on-surface-variant focus:border-light-primary focus:ring-2 focus:ring-light-primary/15">
            </div>

            <button type="submit" class="w-full inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-sm bg-light-primary text-light-on-primary hover:bg-light-primary-container focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary focus-visible:ring-offset-2 font-label text-label-lg transition-colors duration-state-change ease-state-change">
              <span>Create Account</span>
            </button>
          </form>
        </div>

      </div>
    </main>

    <!-- Minimal Footer -->
    <footer class="max-w-md w-full mx-auto text-center">
      <p class="font-body text-body-md text-light-on-surface-variant">Campus Hub · College Lost &amp; Found Portal</p>
    </footer>

  </div>
</body>
</html>
