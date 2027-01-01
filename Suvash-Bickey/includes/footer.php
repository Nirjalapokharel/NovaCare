<?php
// Shared footer layout.
$base_path = $base_path ?? '';
?>
    <!-- Footer -->
    <footer class="border-t border-light-outline-variant bg-light-surface-container-lowest mt-8">
      <div class="max-w-7xl mx-auto px-page-margin py-8 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-gutter-md">
        <div class="flex items-center gap-gutter-sm">
          <span class="inline-flex items-center justify-center w-7 h-7 rounded-sm bg-light-primary text-light-on-primary">
            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">travel_explore</span>
          </span>
          <span class="font-body text-body-md text-light-on-surface-variant">Campus Hub · College Lost &amp; Found Portal</span>
        </div>
        <div class="flex flex-wrap items-center gap-gutter-lg">
          <a href="<?= e($base_path) ?>browse-item.php" class="font-label text-label-sm text-light-on-surface-variant hover:text-light-on-surface hover:underline">Browse Items</a>
          <a href="<?= e($base_path) ?>index.php#how-it-works" class="font-label text-label-sm text-light-on-surface-variant hover:text-light-on-surface hover:underline">How It Works</a>
          <a href="<?= e($base_path) ?>user/dashboard.php" class="font-label text-label-sm text-light-on-surface-variant hover:text-light-on-surface hover:underline">User Dashboard</a>
          <a href="<?= e($base_path) ?>admin/dashboard.php" class="font-label text-label-sm text-light-on-surface-variant hover:text-light-on-surface hover:underline">Admin Portal</a>
        </div>
      </div>
    </footer>

  </div>
</body>
</html>
