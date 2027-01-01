<?php
// Shared header and HTML <head> layout.
// Set $page_title, $base_path, $active_nav, $extra_css, and $extra_js before including.
$page_title = $page_title ?? 'Lost and Found Hub — College Portal';
$base_path = $base_path ?? '';
$active_nav = $active_nav ?? '';
$extra_css = $extra_css ?? [];
$extra_js = $extra_js ?? [];
$flash = get_flash();
$dashboard_url = is_admin() ? $base_path . 'admin/dashboard.php' : $base_path . 'user/dashboard.php';
$active_link_class = 'font-label text-label-lg text-light-primary border-b-2 border-light-secondary py-5 whitespace-nowrap';
$idle_link_class = 'font-label text-label-lg text-light-on-surface-variant hover:text-light-on-surface py-5 whitespace-nowrap transition-colors duration-state-change ease-state-change';
$mobile_active_class = 'px-3 py-2 rounded-sm bg-light-surface-container-low font-label text-label-lg text-light-primary';
$mobile_idle_class = 'px-3 py-2 rounded-sm font-label text-label-lg text-light-on-surface-variant hover:bg-light-surface-container-low';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($page_title) ?></title>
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
  <link rel="stylesheet" href="<?= e($base_path) ?>css/style.css">
  <?php foreach ($extra_css as $css_file): ?>
    <link rel="stylesheet" href="<?= e($base_path . $css_file) ?>">
  <?php endforeach; ?>
  <?php foreach ($extra_js as $js_file): ?>
    <script src="<?= e($base_path . $js_file) ?>" defer></script>
  <?php endforeach; ?>
</head>
<body class="bg-light-surface text-light-on-surface font-body antialiased">
  <div class="min-h-screen flex flex-col">

    <!-- Minimalist Sticky Header -->
    <header class="sticky top-0 z-30 bg-light-surface-container-lowest border-b border-light-outline-variant">
      <div class="max-w-7xl mx-auto px-page-margin h-16 flex items-center justify-between gap-gutter-md">
        <!-- Brand Mark -->
        <a href="<?= e($base_path) ?>index.php" class="inline-flex items-center gap-gutter-sm shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary rounded-sm">
          <span class="inline-flex items-center justify-center w-8 h-8 rounded-sm bg-light-primary text-light-on-primary">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">travel_explore</span>
          </span>
          <span class="flex flex-col leading-none">
            <span class="font-headline text-title-md text-light-on-surface">Campus Hub</span>
            <span class="font-label text-label-sm text-light-on-surface-variant">Lost &amp; Found</span>
          </span>
        </a>

        <!-- Desktop Navigation -->
        <nav aria-label="Primary navigation" class="hidden lg:flex items-center gap-gutter-md xl:gap-gutter-lg">
          <a href="<?= e($base_path) ?>index.php" <?= $active_nav === 'home' ? 'aria-current="page"' : '' ?> class="<?= $active_nav === 'home' ? $active_link_class : $idle_link_class ?>">Home</a>
          <a href="<?= e($base_path) ?>browse-item.php" <?= $active_nav === 'browse' ? 'aria-current="page"' : '' ?> class="<?= $active_nav === 'browse' ? $active_link_class : $idle_link_class ?>">Browse Items</a>
          <a href="<?= e($base_path) ?>index.php#how-it-works" class="<?= $idle_link_class ?>">How It Works</a>
          <?php if (is_logged_in()): ?>
            <a href="<?= e($base_path) ?>user/dashboard.php" <?= $active_nav === 'dashboard' ? 'aria-current="page"' : '' ?> class="<?= $active_nav === 'dashboard' ? $active_link_class : $idle_link_class ?>">My Dashboard</a>
            <?php if (is_admin()): ?>
              <a href="<?= e($base_path) ?>admin/dashboard.php" <?= $active_nav === 'admin' ? 'aria-current="page"' : '' ?> class="<?= $active_nav === 'admin' ? $active_link_class : $idle_link_class ?>">Admin Panel</a>
            <?php endif; ?>
          <?php endif; ?>
        </nav>

        <!-- Header Actions -->
        <div class="flex items-center gap-gutter-xs sm:gap-gutter-sm shrink-0">
          <?php if (is_logged_in()): ?>
            <a href="<?= e($dashboard_url) ?>" class="hidden sm:inline-flex items-center gap-1.5 px-3 py-2 rounded-sm bg-light-surface-container-low text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container font-label text-label-sm transition-colors duration-state-change ease-state-change">
              <span class="material-symbols-outlined text-[16px]" aria-hidden="true">person</span>
              <span><?= e($_SESSION['user_name'] ?? 'Account') ?></span>
            </a>
            <form method="post" action="<?= e($base_path) ?>auth.php" class="hidden sm:inline-flex">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="logout">
              <button type="submit" class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-sm bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low font-label text-label-lg transition-colors duration-state-change ease-state-change">
                <span>Sign Out</span>
              </button>
            </form>
          <?php else: ?>
            <a href="<?= e($base_path) ?>auth.php" class="hidden sm:inline-flex items-center justify-center gap-2 px-4 py-2 rounded-sm bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary transition-colors duration-state-change ease-state-change font-label text-label-lg">
              Sign In
            </a>
          <?php endif; ?>

          <a href="<?= e($base_path) ?>user/report-item.php" class="inline-flex items-center justify-center gap-1.5 sm:gap-2 px-3 sm:px-4 py-2 rounded-sm bg-light-primary text-light-on-primary hover:bg-light-primary-container focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary focus-visible:ring-offset-2 transition-colors duration-state-change ease-state-change font-label text-label-lg">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add_circle</span>
            <span>Report Item</span>
          </a>

          <button id="mobile-menu-btn" type="button" aria-label="Toggle navigation menu" aria-expanded="false" class="lg:hidden inline-flex items-center justify-center w-9 h-9 rounded-full bg-light-surface-container-low text-light-on-surface hover:bg-light-surface-container focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary transition-colors duration-state-change ease-state-change">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">menu</span>
          </button>
        </div>
      </div>

      <!-- Mobile Navigation Drawer -->
      <div id="mobile-menu" hidden class="lg:hidden border-t border-light-outline-variant bg-light-surface-container-lowest px-page-margin py-4">
        <nav aria-label="Mobile navigation" class="flex flex-col gap-gutter-sm">
          <a href="<?= e($base_path) ?>index.php" class="<?= $active_nav === 'home' ? $mobile_active_class : $mobile_idle_class ?>">Home</a>
          <a href="<?= e($base_path) ?>browse-item.php" class="<?= $active_nav === 'browse' ? $mobile_active_class : $mobile_idle_class ?>">Browse Items</a>
          <a href="<?= e($base_path) ?>index.php#how-it-works" class="<?= $mobile_idle_class ?>">How It Works</a>
          <?php if (is_logged_in()): ?>
            <a href="<?= e($base_path) ?>user/dashboard.php" class="<?= $active_nav === 'dashboard' ? $mobile_active_class : $mobile_idle_class ?>">My Dashboard</a>
            <?php if (is_admin()): ?>
              <a href="<?= e($base_path) ?>admin/dashboard.php" class="<?= $active_nav === 'admin' ? $mobile_active_class : $mobile_idle_class ?>">Admin Panel</a>
            <?php endif; ?>
            <form method="post" action="<?= e($base_path) ?>auth.php">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="logout">
              <button type="submit" class="w-full px-3 py-2 rounded-sm border border-light-outline-variant font-label text-label-lg text-light-on-surface text-center hover:bg-light-surface-container-low">Sign Out</button>
            </form>
          <?php else: ?>
            <a href="<?= e($base_path) ?>auth.php" class="sm:hidden px-3 py-2 rounded-sm border border-light-outline-variant font-label text-label-lg text-light-on-surface text-center hover:bg-light-surface-container-low">Sign In</a>
          <?php endif; ?>
        </nav>
      </div>
    </header>

    <?php if ($flash): ?>
      <div class="max-w-7xl w-full mx-auto px-page-margin pt-4">
        <div role="status" class="rounded-md px-4 py-3 flex items-center gap-2 border <?= $flash['type'] === 'success' ? 'bg-success-container text-on-success-container border-success/20' : 'bg-light-error-container text-light-on-error-container border-light-error/20' ?>">
          <span class="material-symbols-outlined text-[20px] shrink-0" aria-hidden="true"><?= $flash['type'] === 'success' ? 'check_circle' : 'error' ?></span>
          <span class="font-body text-body-md"><?= e($flash['message']) ?></span>
        </div>
      </div>
    <?php endif; ?>
