<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth_helpers.php';

// Read GET filter values
$q = trim($_GET['q'] ?? '');
$type = strtoupper(trim($_GET['type'] ?? 'ALL'));
$category = trim($_GET['category'] ?? 'all');
$location = trim($_GET['location'] ?? 'all');
$sort = strtolower(trim($_GET['sort'] ?? 'newest'));

if (!in_array($type, ['ALL', 'LOST', 'FOUND'], true)) {
    $type = 'ALL';
}
if (!in_array($sort, ['newest', 'oldest'], true)) {
    $sort = 'newest';
}

// Fetch filter options from database
$categories = $pdo->query('SELECT category_id, category_name FROM categories ORDER BY category_name ASC')->fetchAll();
$location_rows = $pdo->query("SELECT DISTINCT location FROM items WHERE status = 'OPEN' ORDER BY location ASC")->fetchAll();

// Build prepared SQL query with dynamic filters
$sql = 'SELECT i.item_id, i.item_name, i.type, i.description, i.location, i.item_date,
               i.image_path, i.status, i.category_id, c.category_name
        FROM items i
        JOIN categories c ON i.category_id = c.category_id
        WHERE i.status = ?';
$params = ['OPEN'];

if ($type === 'LOST' || $type === 'FOUND') {
    $sql .= ' AND i.type = ?';
    $params[] = $type;
}

if ($category !== 'all' && ctype_digit($category)) {
    $sql .= ' AND i.category_id = ?';
    $params[] = (int) $category;
}

if ($location !== 'all' && $location !== '') {
    $sql .= ' AND i.location = ?';
    $params[] = $location;
}

if ($q !== '') {
    $like = '%' . $q . '%';
    $sql .= ' AND (i.item_name LIKE ? OR i.description LIKE ? OR i.location LIKE ? OR c.category_name LIKE ? OR CONCAT("#LF-", LPAD(i.item_id, 4, "0")) LIKE ?)';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql .= ($sort === 'oldest')
    ? ' ORDER BY i.item_date ASC, i.item_id ASC'
    : ' ORDER BY i.item_date DESC, i.item_id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

// Count total open items for context
$total_open = (int) $pdo->query("SELECT COUNT(*) FROM items WHERE status = 'OPEN'")->fetchColumn();

// Helper to keep current filters when changing type/category links
function build_browse_url($overrides = [])
{
    $params = [
        'q' => trim($_GET['q'] ?? ''),
        'type' => strtoupper(trim($_GET['type'] ?? 'ALL')),
        'category' => trim($_GET['category'] ?? 'all'),
        'location' => trim($_GET['location'] ?? 'all'),
        'sort' => strtolower(trim($_GET['sort'] ?? 'newest')),
    ];
    foreach ($overrides as $k => $v) {
        $params[$k] = $v;
    }
    return 'browse-item.php?' . http_build_query($params);
}

$page_title = 'Browse Items — Lost and Found Hub';
$base_path = '';
$active_nav = 'browse';
$extra_css = ['css/browse-item.css'];
$extra_js = ['js/browse-item.js'];

require __DIR__ . '/includes/header.php';
?>

    <main id="top" class="flex-1">
      <section class="max-w-7xl mx-auto px-page-margin pt-8 pb-12 flex flex-col gap-gutter-lg">

        <!-- Page Header -->
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-gutter-md">
          <div class="flex flex-col gap-1">
            <h1 class="font-headline text-headline-lg text-light-on-surface text-balance">Browse lost &amp; found items</h1>
            <p class="font-body text-body-md text-light-on-surface-variant text-pretty">Filter reported belongings by type, category, or college location.</p>
          </div>
          <p class="font-body text-body-md text-light-on-surface-variant tabular-nums">Showing <?= count($items) ?> of <?= $total_open ?> open items</p>
        </div>

        <!-- Search & Filter Toolbar (PHP GET Form) -->
        <form id="browse-filter-form" method="get" action="browse-item.php" class="bg-light-surface-container-lowest rounded-lg border border-light-outline-variant p-4 flex flex-col gap-gutter-md">
          <input type="hidden" name="type" value="<?= e($type) ?>">
          <input type="hidden" name="category" value="<?= e($category) ?>">

          <div class="grid grid-cols-1 md:grid-cols-12 gap-gutter-md items-center">
            <!-- Keyword Search -->
            <div class="md:col-span-5 relative flex items-center">
              <span class="material-symbols-outlined text-[20px] text-light-on-surface-variant absolute left-3 pointer-events-none" aria-hidden="true">search</span>
              <input id="search-input" name="q" type="search" value="<?= e($q) ?>" aria-label="Search by keyword or reference ID" placeholder="Search item name, location, or #LF ID..." class="w-full pl-10 pr-3 py-2 rounded-sm bg-light-surface border border-light-outline-variant font-body text-body-md text-light-on-surface placeholder:text-light-on-surface-variant focus:border-light-primary focus:ring-2 focus:ring-light-primary/15">
            </div>

            <!-- Building / Location Select -->
            <div class="md:col-span-3">
              <label for="location-select" class="sr-only">Filter by location</label>
              <select id="location-select" name="location" class="w-full py-2 px-3 rounded-sm bg-light-surface border border-light-outline-variant font-body text-body-md text-light-on-surface focus:border-light-primary focus:ring-2 focus:ring-light-primary/15">
                <option value="all">All Locations</option>
                <?php foreach ($location_rows as $loc_row): ?>
                  <option value="<?= e($loc_row['location']) ?>" <?= $location === $loc_row['location'] ? 'selected' : '' ?>><?= e($loc_row['location']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <!-- Sort Select -->
            <div class="md:col-span-2">
              <label for="sort-select" class="sr-only">Sort listings</label>
              <select id="sort-select" name="sort" class="w-full py-2 px-3 rounded-sm bg-light-surface border border-light-outline-variant font-body text-body-md text-light-on-surface focus:border-light-primary focus:ring-2 focus:ring-light-primary/15">
                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest First</option>
                <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest First</option>
              </select>
            </div>

            <!-- Submit & Reset Buttons -->
            <div class="md:col-span-2 flex gap-2">
              <button type="submit" class="flex-1 inline-flex items-center justify-center px-3 py-2 rounded-sm bg-light-primary text-light-on-primary hover:bg-light-primary-container font-label text-label-sm transition-colors duration-state-change ease-state-change">
                Apply
              </button>
              <a href="browse-item.php" class="flex-1 inline-flex items-center justify-center gap-1 px-3 py-2 rounded-sm bg-light-surface-container-low text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container font-label text-label-sm transition-colors duration-state-change ease-state-change">
                Reset
              </a>
            </div>
          </div>

          <!-- Type Toggle & Category Chips -->
          <div class="pt-3 border-t border-light-surface-container-low flex flex-col lg:flex-row lg:items-center justify-between gap-gutter-md">
            <!-- Report Type -->
            <div class="inline-flex self-start items-center p-1 rounded-full bg-light-surface-container-low border border-light-outline-variant" role="group" aria-label="Filter by report type">
              <?php foreach (['ALL' => 'All', 'FOUND' => 'Found', 'LOST' => 'Lost'] as $t_val => $t_label):
                  $is_active = ($type === $t_val);
                  $t_cls = $is_active
                      ? 'px-4 py-1.5 rounded-full bg-light-primary text-light-on-primary font-label text-label-sm transition-colors duration-state-change ease-state-change'
                      : 'px-4 py-1.5 rounded-full text-light-on-surface-variant hover:text-light-on-surface font-label text-label-sm transition-colors duration-state-change ease-state-change';
              ?>
                <a href="<?= e(build_browse_url(['type' => $t_val])) ?>" <?= $is_active ? 'aria-current="true"' : '' ?> class="<?= $t_cls ?>"><?= e($t_label) ?></a>
              <?php endforeach; ?>
            </div>

            <!-- Category Chips -->
            <div class="flex flex-wrap items-center gap-gutter-sm" role="group" aria-label="Filter by category">
              <?php $all_cat_active = ($category === 'all'); ?>
              <a href="<?= e(build_browse_url(['category' => 'all'])) ?>" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full font-label text-label-sm transition-colors duration-state-change ease-state-change <?= $all_cat_active ? 'bg-light-primary text-light-on-primary border border-light-primary' : 'bg-light-surface-container-lowest text-light-on-surface-variant border border-light-outline-variant hover:bg-light-surface-container-low hover:text-light-on-surface' ?>">
                All Categories
              </a>
              <?php foreach ($categories as $cat):
                  $cat_active = ((string) $cat['category_id'] === $category);
              ?>
                <a href="<?= e(build_browse_url(['category' => (string) $cat['category_id']])) ?>" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full font-label text-label-sm transition-colors duration-state-change ease-state-change <?= $cat_active ? 'bg-light-primary text-light-on-primary border border-light-primary' : 'bg-light-surface-container-lowest text-light-on-surface-variant border border-light-outline-variant hover:bg-light-surface-container-low hover:text-light-on-surface' ?>">
                  <span class="material-symbols-outlined text-[16px]" aria-hidden="true"><?= e(category_icon($cat['category_name'])) ?></span>
                  <span><?= e($cat['category_name']) ?></span>
                </a>
              <?php endforeach; ?>
            </div>
          </div>
        </form>

        <?php if (!empty($items)): ?>
          <!-- 3-Column Item Card Grid -->
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-gutter-lg items-stretch">
            <?php foreach ($items as $item):
                $is_found = ($item['type'] === 'FOUND');
                $badge_class = $is_found
                    ? 'bg-success-container text-on-success-container'
                    : 'bg-warning-container text-on-warning-container';
                $img_src = item_image_src($item['image_path'], $base_path);
                $date_label = date('M j, Y', strtotime($item['item_date']));
            ?>
              <article class="flex flex-col h-full bg-light-surface-container-lowest rounded-lg border border-light-outline-variant overflow-hidden hover:border-light-primary/50 transition-colors duration-state-change ease-state-change">
                <div class="p-3 pb-0">
                  <div class="relative aspect-[4/3] w-full rounded-md overflow-hidden bg-light-surface-container-low flex items-center justify-center">
                    <?php if ($img_src !== ''): ?>
                      <img src="<?= e($img_src) ?>" alt="<?= e($item['item_name']) ?>" class="w-full h-full object-cover">
                    <?php else: ?>
                      <span class="material-symbols-outlined text-[48px] text-light-on-surface-variant" aria-hidden="true">inventory_2</span>
                    <?php endif; ?>
                    <span class="absolute top-2.5 left-2.5 inline-flex items-center gap-1 px-2.5 py-1 rounded-full <?= $badge_class ?> font-label text-label-sm">
                      <?= e($is_found ? 'Found' : 'Lost') ?>
                    </span>
                  </div>
                </div>
                <div class="p-4 flex flex-col flex-1 gap-2">
                  <header class="flex items-start justify-between gap-2">
                    <h2 class="font-headline text-headline-sm text-light-on-surface"><?= e($item['item_name']) ?></h2>
                    <span class="font-mono text-mono-sm text-light-on-surface-variant tabular-nums shrink-0"><?= e(format_item_ref($item['item_id'])) ?></span>
                  </header>
                  <p class="font-body text-body-md text-light-on-surface-variant text-pretty"><?= e($item['description']) ?></p>
                  <div class="mt-auto pt-3 flex items-center justify-between gap-2 border-t border-light-surface-container-low">
                    <span class="inline-flex items-center gap-1 font-label text-label-sm text-light-on-surface-variant">
                      <span class="material-symbols-outlined text-[16px]" aria-hidden="true">location_on</span>
                      <span><?= e($item['location']) ?> · <?= e($date_label) ?></span>
                    </span>
                    <a href="item-detail.php?id=<?= (int) $item['item_id'] ?>" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-sm bg-light-surface-container-low text-light-primary border border-light-outline-variant hover:bg-light-primary hover:text-light-on-primary hover:border-light-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary font-label text-label-sm shrink-0 transition-colors duration-state-change ease-state-change">
                      View Details
                    </a>
                  </div>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <!-- Empty Search State -->
          <div class="bg-light-surface-container-lowest rounded-lg border border-light-outline-variant p-10 text-center flex flex-col items-center gap-gutter-md">
            <span class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-light-surface-container-low text-light-on-surface-variant">
              <span class="material-symbols-outlined text-[24px]" aria-hidden="true">search_off</span>
            </span>
            <div class="flex flex-col gap-1 max-w-md">
              <h2 class="font-headline text-headline-sm text-light-on-surface">No matching items found</h2>
              <p class="font-body text-body-md text-light-on-surface-variant">Try clearing your filters or searching with a broader keyword.</p>
            </div>
            <a href="browse-item.php" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-sm bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low font-label text-label-lg transition-colors duration-state-change ease-state-change">
              Clear All Filters
            </a>
          </div>
        <?php endif; ?>

      </section>
    </main>

<?php require __DIR__ . '/includes/footer.php'; ?>
