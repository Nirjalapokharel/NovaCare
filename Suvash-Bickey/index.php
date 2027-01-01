<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth_helpers.php';

// Load categories for the filter chips
$categories = $pdo->query('SELECT category_id, category_name FROM categories ORDER BY category_name ASC')->fetchAll();

// Load the 6 most recent active (OPEN) items
$stmt = $pdo->prepare(
    'SELECT i.item_id, i.item_name, i.type, i.description, i.location, i.item_date,
            i.image_path, i.status, i.category_id, c.category_name
     FROM items i
     JOIN categories c ON i.category_id = c.category_id
     WHERE i.status = ?
     ORDER BY i.created_at DESC, i.item_id DESC
     LIMIT 6'
);
$stmt->execute(['OPEN']);
$items = $stmt->fetchAll();

// Fetch popular locations from existing records (fallback to common spots if empty)
$spot_rows = $pdo->query("SELECT DISTINCT location FROM items WHERE status = 'OPEN' ORDER BY location ASC LIMIT 3")->fetchAll();
$popular_spots = [];
foreach ($spot_rows as $row) {
    $popular_spots[] = $row['location'];
}
if (empty($popular_spots)) {
    $popular_spots = ['Main Library', 'Computer Lab', 'Cafeteria'];
}

$page_title = 'Lost and Found Hub — College Portal';
$base_path = '';
$active_nav = 'home';
$extra_css = [];
$extra_js = ['js/main.js'];

require __DIR__ . '/includes/header.php';
?>

    <main id="top" class="flex-1">

      <!-- Minimalist Search-First Hero -->
      <section class="max-w-7xl mx-auto px-page-margin pt-12 pb-8 lg:pt-16 lg:pb-12">
        <div class="max-w-3xl flex flex-col gap-gutter-lg">
          <div class="flex flex-col gap-gutter-md">
            <h1 class="font-headline text-display-lg-mobile md:text-display-lg text-light-on-surface text-balance">Reuniting campus belongings with their owners.</h1>
            <p class="font-body text-body-lg text-light-on-surface-variant text-pretty max-w-prose">Search lost and found reports across libraries, lecture halls, and common areas—or post an item you found in under a minute.</p>
          </div>

          <!-- Lost / Found Type Toggle + Search Bar -->
          <div class="flex flex-col gap-gutter-sm">
            <div class="inline-flex self-start items-center p-1 rounded-full bg-light-surface-container-low border border-light-outline-variant" role="group" aria-label="Filter by report type">
              <button type="button" data-type-filter="all" aria-pressed="true" class="type-toggle-btn px-4 py-1.5 rounded-full bg-light-primary text-light-on-primary font-label text-label-sm transition-colors duration-state-change ease-state-change">All Reports</button>
              <button type="button" data-type-filter="found" aria-pressed="false" class="type-toggle-btn px-4 py-1.5 rounded-full text-light-on-surface-variant hover:text-light-on-surface font-label text-label-sm transition-colors duration-state-change ease-state-change">Found Items</button>
              <button type="button" data-type-filter="lost" aria-pressed="false" class="type-toggle-btn px-4 py-1.5 rounded-full text-light-on-surface-variant hover:text-light-on-surface font-label text-label-sm transition-colors duration-state-change ease-state-change">Lost Items</button>
            </div>

            <form id="hero-search-form" method="get" action="browse-item.php" role="search" class="flex items-center gap-2 p-1.5 rounded-md bg-light-surface-container-lowest border border-light-outline-variant focus-within:border-light-primary focus-within:ring-2 focus-within:ring-light-primary/15 transition-colors duration-state-change ease-state-change">
              <span class="material-symbols-outlined text-[20px] text-light-on-surface-variant pl-3 shrink-0" aria-hidden="true">search</span>
              <input id="search-input" name="q" type="search" aria-label="Search lost and found items" placeholder="Search earbuds, keys, water bottle, Main Library..." class="w-full bg-transparent border-0 focus:ring-0 font-body text-body-lg text-light-on-surface placeholder:text-light-on-surface-variant py-2">
              <button type="submit" aria-label="Submit search" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-sm bg-light-primary text-light-on-primary hover:bg-light-primary-container focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary focus-visible:ring-offset-2 font-label text-label-lg shrink-0 transition-colors duration-state-change ease-state-change">
                Search
              </button>
            </form>

            <!-- Quick Location Prompts -->
            <div class="flex flex-wrap items-center gap-gutter-sm pt-1">
              <span class="font-label text-label-sm text-light-on-surface-variant">Popular spots:</span>
              <?php foreach ($popular_spots as $index => $spot): ?>
                <?php if ($index > 0): ?>
                  <span class="text-light-outline-variant" aria-hidden="true">·</span>
                <?php endif; ?>
                <button type="button" data-quick-query="<?= e($spot) ?>" class="quick-spot-btn font-label text-label-sm text-light-secondary hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary rounded-sm">
                  <?= e($spot) ?>
                </button>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </section>

      <!-- Filterable Recent Reports Grid -->
      <section id="listings" class="max-w-7xl mx-auto px-page-margin py-8 lg:py-12 flex flex-col gap-gutter-lg">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-gutter-md">
          <div class="flex flex-col gap-1">
            <h2 class="font-headline text-headline-lg text-light-on-surface">Recent campus reports</h2>
            <p id="results-count" class="font-body text-body-md text-light-on-surface-variant tabular-nums">Showing <?= count($items) ?> of <?= count($items) ?> recent items</p>
          </div>
          <a href="browse-item.php" class="inline-flex items-center gap-1 font-label text-label-lg text-light-primary hover:text-light-secondary hover:underline transition-colors duration-state-change ease-state-change">
            <span>View all listings</span>
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
          </a>
        </div>

        <!-- Category Filter Chips -->
        <div class="flex flex-wrap items-center gap-gutter-sm" role="group" aria-label="Filter by category">
          <button data-category="all" aria-pressed="true" type="button" class="category-chip inline-flex items-center gap-2 px-4 py-2 rounded-full bg-light-primary text-light-on-primary border border-light-primary transition-colors duration-state-change ease-state-change">
            <span class="font-label text-label-lg">All Categories</span>
          </button>
          <?php foreach ($categories as $cat): ?>
            <button data-category="<?= e((string) $cat['category_id']) ?>" aria-pressed="false" type="button" class="category-chip inline-flex items-center gap-2 px-4 py-2 rounded-full bg-light-surface-container-lowest text-light-on-surface-variant border border-light-outline-variant hover:bg-light-surface-container-low hover:text-light-on-surface transition-colors duration-state-change ease-state-change">
              <span class="material-symbols-outlined text-[18px]" aria-hidden="true"><?= e(category_icon($cat['category_name'])) ?></span>
              <span class="font-label text-label-lg"><?= e($cat['category_name']) ?></span>
            </button>
          <?php endforeach; ?>
        </div>

        <?php if (!empty($items)): ?>
          <!-- 3-Column Minimalist Item Card Grid -->
          <div id="items-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-gutter-lg items-stretch">
            <?php foreach ($items as $item):
                $is_found = ($item['type'] === 'FOUND');
                $badge_class = $is_found
                    ? 'bg-success-container text-on-success-container'
                    : 'bg-warning-container text-on-warning-container';
                $badge_label = $is_found ? 'Found' : 'Lost';
                $img_src = item_image_src($item['image_path'], $base_path);
                $search_text = strtolower($item['item_name'] . ' ' . $item['description'] . ' ' . $item['location'] . ' ' . $item['category_name'] . ' ' . format_item_ref($item['item_id']));
                $date_label = date('M j, Y', strtotime($item['item_date']));
            ?>
              <article data-type="<?= e(strtolower($item['type'])) ?>" data-category="<?= e((string) $item['category_id']) ?>" data-search="<?= e($search_text) ?>" class="item-card flex flex-col h-full bg-light-surface-container-lowest rounded-lg border border-light-outline-variant overflow-hidden hover:border-light-primary/50 transition-colors duration-state-change ease-state-change">
                <div class="p-3 pb-0">
                  <div class="relative aspect-[4/3] w-full rounded-md overflow-hidden bg-light-surface-container-low flex items-center justify-center">
                    <?php if ($img_src !== ''): ?>
                      <img src="<?= e($img_src) ?>" alt="<?= e($item['item_name']) ?>" class="w-full h-full object-cover">
                    <?php else: ?>
                      <span class="material-symbols-outlined text-[48px] text-light-on-surface-variant" aria-hidden="true">inventory_2</span>
                    <?php endif; ?>
                    <span class="absolute top-2.5 left-2.5 inline-flex items-center gap-1 px-2.5 py-1 rounded-full <?= $badge_class ?> font-label text-label-sm">
                      <?= e($badge_label) ?>
                    </span>
                  </div>
                </div>
                <div class="p-4 flex flex-col flex-1 gap-2">
                  <header class="flex items-start justify-between gap-2">
                    <h3 class="font-headline text-headline-sm text-light-on-surface"><?= e($item['item_name']) ?></h3>
                    <span class="font-mono text-mono-sm text-light-on-surface-variant tabular-nums shrink-0"><?= e(format_item_ref($item['item_id'])) ?></span>
                  </header>
                  <p class="font-body text-body-md text-light-on-surface-variant text-pretty"><?= e($item['description']) ?></p>
                  <div class="mt-auto pt-3 flex items-center justify-between gap-2 border-t border-light-surface-container-low">
                    <span class="inline-flex items-center gap-1 font-label text-label-sm text-light-on-surface-variant">
                      <span class="material-symbols-outlined text-[16px]" aria-hidden="true">location_on</span>
                      <span><?= e($item['location']) ?> · <?= e($date_label) ?></span>
                    </span>
                    <button type="button" data-item-id="<?= (int) $item['item_id'] ?>" class="view-details-btn inline-flex items-center gap-1 px-3 py-1.5 rounded-sm bg-light-surface-container-low text-light-primary border border-light-outline-variant hover:bg-light-primary hover:text-light-on-primary hover:border-light-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary font-label text-label-sm shrink-0 transition-colors duration-state-change ease-state-change">
                      View Details
                    </button>
                  </div>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <!-- Empty State (shown if DB has no items or client filters match nothing) -->
        <div id="empty-state" <?= !empty($items) ? 'hidden' : '' ?> class="bg-light-surface-container-lowest rounded-lg border border-light-outline-variant p-10 text-center flex flex-col items-center gap-gutter-md">
          <span class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-light-surface-container-low text-light-on-surface-variant">
            <span class="material-symbols-outlined text-[24px]" aria-hidden="true">search_off</span>
          </span>
          <div class="flex flex-col gap-1 max-w-md">
            <h3 class="font-headline text-headline-sm text-light-on-surface">No matching reports found</h3>
            <p class="font-body text-body-md text-light-on-surface-variant">Try clearing your category filter or be the first to report a lost or found item.</p>
          </div>
          <?php if (!empty($items)): ?>
            <button id="clear-filters-btn" type="button" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-sm bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low font-label text-label-lg transition-colors duration-state-change ease-state-change">
              Clear All Filters
            </button>
          <?php else: ?>
            <a href="user/report-item.php" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-sm bg-light-primary text-light-on-primary hover:bg-light-primary-container font-label text-label-lg transition-colors duration-state-change ease-state-change">
              Report an Item
            </a>
          <?php endif; ?>
        </div>
      </section>

      <!-- How Campus Recovery Works -->
      <section id="how-it-works" class="max-w-7xl mx-auto px-page-margin py-8 lg:py-12">
        <div class="bg-light-surface-container-low rounded-lg border border-light-outline-variant p-6 lg:p-8 flex flex-col gap-gutter-lg">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-gutter-md">
            <h2 class="font-headline text-headline-md text-light-on-surface">How recovery works</h2>
            <span class="font-body text-body-md text-light-on-surface-variant">Simple 3-step recovery process</span>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-3 gap-gutter-lg">
            <div class="flex items-start gap-gutter-md">
              <span class="inline-flex items-center justify-center w-10 h-10 rounded-md bg-light-surface-container-lowest border border-light-outline-variant text-light-secondary shrink-0">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">edit_note</span>
              </span>
              <div class="flex flex-col gap-1">
                <h3 class="font-title text-title-md text-light-on-surface">Report or search</h3>
                <p class="font-body text-body-md text-light-on-surface-variant">Browse recent listings or post a lost or found report with a photo and building location.</p>
              </div>
            </div>

            <div class="flex items-start gap-gutter-md">
              <span class="inline-flex items-center justify-center w-10 h-10 rounded-md bg-light-surface-container-lowest border border-light-outline-variant text-light-secondary shrink-0">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">fact_check</span>
              </span>
              <div class="flex flex-col gap-1">
                <h3 class="font-title text-title-md text-light-on-surface">Submit a claim</h3>
                <p class="font-body text-body-md text-light-on-surface-variant">Provide a brief description or identifying detail so an administrator can review your claim.</p>
              </div>
            </div>

            <div class="flex items-start gap-gutter-md">
              <span class="inline-flex items-center justify-center w-10 h-10 rounded-md bg-light-surface-container-lowest border border-light-outline-variant text-light-secondary shrink-0">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">handshake</span>
              </span>
              <div class="flex flex-col gap-1">
                <h3 class="font-title text-title-md text-light-on-surface">Coordinate pickup</h3>
                <p class="font-body text-body-md text-light-on-surface-variant">Once your claim is approved, collect your item at the college admin office with your student ID.</p>
              </div>
            </div>
          </div>
        </div>
      </section>

    </main>

    <!-- Quick-View Item Detail Modal -->
    <div id="item-modal" hidden class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-light-inverse-surface/50" role="dialog" aria-modal="true" aria-labelledby="modal-title">
      <div class="bg-light-surface-container-lowest rounded-lg border border-light-outline-variant max-w-lg w-full overflow-hidden shadow-xl">
        <div class="relative aspect-[16/9] w-full bg-light-surface-container-low flex items-center justify-center">
          <img id="modal-image" src="" alt="" class="w-full h-full object-cover">
          <button id="modal-close-btn" type="button" aria-label="Close item details" class="absolute top-3 right-3 inline-flex items-center justify-center w-9 h-9 rounded-full bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low transition-colors duration-state-change ease-state-change">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
          </button>
        </div>
        <div class="p-6 flex flex-col gap-gutter-md">
          <div class="flex items-center justify-between gap-2">
            <span id="modal-badge" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-success-container text-on-success-container font-label text-label-sm">Found</span>
            <span id="modal-ref" class="font-mono text-mono-sm text-light-on-surface-variant tabular-nums"></span>
          </div>
          <h3 id="modal-title" class="font-headline text-headline-md text-light-on-surface"></h3>
          <p id="modal-desc" class="font-body text-body-md text-light-on-surface-variant"></p>
          <div class="bg-light-surface-container-low rounded-md p-3 flex items-center gap-2 text-light-on-surface-variant border border-light-outline-variant">
            <span class="material-symbols-outlined text-[18px] text-light-secondary" aria-hidden="true">location_on</span>
            <span id="modal-location" class="font-label text-label-sm"></span>
          </div>
          <div class="flex items-center justify-end gap-gutter-sm pt-2">
            <button id="modal-secondary-btn" type="button" class="px-4 py-2.5 rounded-sm bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant hover:bg-light-surface-container-low font-label text-label-lg transition-colors duration-state-change ease-state-change">
              Close
            </button>
            <button id="modal-primary-btn" type="button" class="px-5 py-2.5 rounded-sm bg-light-primary text-light-on-primary hover:bg-light-primary-container font-label text-label-lg transition-colors duration-state-change ease-state-change">
              <span id="modal-cta-label">View Full Details</span>
            </button>
          </div>
        </div>
      </div>
    </div>

<?php require __DIR__ . '/includes/footer.php'; ?>
