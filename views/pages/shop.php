<?php
declare(strict_types=1);

$products = $products ?? [];
$categories = $categories ?? [];
$activeCategory = $activeCategory ?? null;
$q = $q ?? '';
$minPrice = $minPrice ?? '';
$maxPrice = $maxPrice ?? '';
$sort = $sort ?? 'newest';
$page = $page ?? 1;
$pages = $pages ?? 1;
$total = $total ?? 0;
$categoryCounts = $categoryCounts ?? [];
$allTotal = $allTotal ?? $total;

$activeFilterCount = 0;
if (!empty($q)) $activeFilterCount++;
if ($activeCategory) $activeFilterCount++;
if (!empty($minPrice) || !empty($maxPrice)) $activeFilterCount++;

$sortLabels = [
    'newest' => 'Newest Arrivals',
    'price_asc' => 'Price: Low to High',
    'price_desc' => 'Price: High to Low',
    'name' => 'Alphabetical (A–Z)',
];
$currentSortLabel = $sortLabels[$sort] ?? 'Newest Arrivals';
?>

<div class="container shop-container">
  <!-- Shop Header with Breadcrumbs and Collection Title -->
  <header class="shop-header">
    <nav class="breadcrumbs shop-breadcrumbs" aria-label="Breadcrumbs">
      <a href="<?= url('/') ?>">Home</a>
      <span class="breadcrumbs__sep" aria-hidden="true">/</span>
      <?php if ($activeCategory): ?>
        <a href="<?= url('/shop') ?>">Shop</a>
        <span class="breadcrumbs__sep" aria-hidden="true">/</span>
        <span class="breadcrumbs__current" aria-current="page"><?= e($activeCategory['name']) ?></span>
      <?php else: ?>
        <span class="breadcrumbs__current" aria-current="page">Shop</span>
      <?php endif; ?>
    </nav>

    <div class="shop-title-row">
      <h1 class="shop-title">
        <?= e($activeCategory ? $activeCategory['name'] : 'Luxury Furniture Collection') ?>
      </h1>
      <span class="shop-count-pill" aria-label="<?= (int)$total ?> products in collection">
        <?= (int)$total ?> <?= $total === 1 ? 'Piece' : 'Pieces' ?>
      </span>
    </div>

    <?php if ($activeCategory && !empty($activeCategory['description'])): ?>
      <p class="shop-desc"><?= e($activeCategory['description']) ?></p>
    <?php endif; ?>
  </header>

  <!-- Mobile Sticky Controls Bar (Visible ONLY on mobile / tablet < 992px) -->
  <div class="shop-mobile-bar" role="toolbar" aria-label="Product listing tools">
    <!-- Filter Drawer Trigger Button -->
    <button
      type="button"
      class="shop-mobile-bar__btn shop-mobile-bar__btn--filter <?= $activeFilterCount > 0 ? 'is-active' : '' ?>"
      data-action="open-shop-filters"
      aria-label="Filter products<?= $activeFilterCount > 0 ? " ({$activeFilterCount} active)" : '' ?>"
      aria-expanded="false"
      aria-controls="shop-filter-drawer"
    >
      <?= icon('filter', 16) ?>
      <span>Filters</span>
      <?php if ($activeFilterCount > 0): ?>
        <span class="shop-mobile-filter-badge"><?= $activeFilterCount ?></span>
      <?php endif; ?>
    </button>

    <span class="shop-mobile-bar__divider" aria-hidden="true"></span>

    <!-- Mobile Sort Button with direct native select overlay -->
    <form action="<?= url('/shop') ?>" method="GET" class="shop-mobile-sort-form">
      <?php if (!empty($q)): ?><input type="hidden" name="q" value="<?= ea($q) ?>"><?php endif; ?>
      <?php if ($activeCategory): ?><input type="hidden" name="category" value="<?= ea($activeCategory['slug']) ?>"><?php endif; ?>
      <?php if (!empty($minPrice)): ?><input type="hidden" name="min_price" value="<?= ea($minPrice) ?>"><?php endif; ?>
      <?php if (!empty($maxPrice)): ?><input type="hidden" name="max_price" value="<?= ea($maxPrice) ?>"><?php endif; ?>

      <label for="shop-mobile-sort-select" class="shop-mobile-bar__btn shop-mobile-bar__btn--sort">
        <?= icon('sliders', 16) ?>
        <span class="shop-mobile-sort-text"><?= e($currentSortLabel) ?></span>
        <select id="shop-mobile-sort-select" name="sort" class="shop-mobile-sort-select" data-auto-submit aria-label="Sort product collection">
          <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest Arrivals</option>
          <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
          <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
          <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Alphabetical (A–Z)</option>
        </select>
      </label>
    </form>
  </div>

  <!-- Active Filter Chips (Clearable tags) -->
  <?php if (!empty($q) || !empty($minPrice) || !empty($maxPrice) || $activeCategory): ?>
    <div class="shop-active-filters" aria-label="Active Filters">
      <span class="shop-active-filters__label">Active:</span>
      <div class="shop-active-filters__list">
        <?php if (!empty($q)): ?>
          <a
            href="<?= url('/shop?' . http_build_query(array_filter(['category' => $activeCategory['slug'] ?? null, 'min_price' => $minPrice, 'max_price' => $maxPrice, 'sort' => $sort !== 'newest' ? $sort : null]))) ?>"
            class="badge badge--brand shop-active-chip"
            title="Remove search query filter"
          >
            <span>Search: "<?= e($q) ?>"</span>
            <?= icon('close', 12) ?>
          </a>
        <?php endif; ?>

        <?php if ($activeCategory): ?>
          <a
            href="<?= url('/shop?' . http_build_query(array_filter(['q' => $q, 'min_price' => $minPrice, 'max_price' => $maxPrice, 'sort' => $sort !== 'newest' ? $sort : null]))) ?>"
            class="badge badge--brand shop-active-chip"
            title="Remove category filter"
          >
            <span><?= e($activeCategory['name']) ?></span>
            <?= icon('close', 12) ?>
          </a>
        <?php endif; ?>

        <?php if (!empty($minPrice) || !empty($maxPrice)): ?>
          <a
            href="<?= url('/shop?' . http_build_query(array_filter(['q' => $q, 'category' => $activeCategory['slug'] ?? null, 'sort' => $sort !== 'newest' ? $sort : null]))) ?>"
            class="badge badge--brand shop-active-chip"
            title="Remove price range filter"
          >
            <span>Rs <?= e($minPrice ?: '30,000') ?> &ndash; <?= e($maxPrice ?: '200,000') ?></span>
            <?= icon('close', 12) ?>
          </a>
        <?php endif; ?>

        <a href="<?= url('/shop') ?>" class="shop-active-clear-all" title="Reset all applied filters">Clear all</a>
      </div>
    </div>
  <?php endif; ?>

  <div class="shop-layout">
    <!-- Desktop Filters Sidebar (Visible ONLY on desktop >= 992px) -->
    <aside class="shop-sidebar glass" aria-label="Product Filters">
      <div class="shop-sidebar__title">
        <strong>Filters</strong>
        <?php if ($activeFilterCount > 0): ?>
          <span class="badge badge--brand" style="font-size: 0.72rem;"><?= $activeFilterCount ?> active</span>
        <?php endif; ?>
      </div>

      <form action="<?= url('/shop') ?>" method="GET" id="desktop-filter-form">
        <!-- Search query -->
        <div class="filter-group">
          <label for="shop-q" class="filter-group__title">Search Collection</label>
          <div style="position: relative;">
            <input
              type="search"
              id="shop-q"
              name="q"
              class="form-input"
              value="<?= ea($q) ?>"
              placeholder="Search sofas, beds, tables..."
              autocomplete="off"
            >
          </div>
        </div>

        <!-- Categories Section -->
        <div class="filter-group">
          <div class="category-filter-header">Category</div>
          <div class="category-nav" role="radiogroup" aria-label="Product Categories">
            <!-- All Categories -->
            <label class="category-nav__item <?= empty($activeCategory) ? 'is-active' : '' ?>">
              <input
                type="radio"
                name="category"
                value=""
                class="category-nav__radio"
                <?= empty($activeCategory) ? 'checked' : '' ?>
              >
              <span class="category-nav__label">All Categories</span>
              <span class="category-nav__badge"><?= (int)$allTotal ?></span>
            </label>

            <!-- Dynamic Furniture Categories -->
            <?php foreach ($categories as $cat): ?>
              <?php
                $isActive = ($activeCategory && $activeCategory['slug'] === $cat['slug']);
                $catCount = $categoryCounts[$cat['id']] ?? null;
              ?>
              <label class="category-nav__item <?= $isActive ? 'is-active' : '' ?>">
                <input
                  type="radio"
                  name="category"
                  value="<?= ea($cat['slug']) ?>"
                  class="category-nav__radio"
                  <?= $isActive ? 'checked' : '' ?>
                >
                <span class="category-nav__label"><?= e($cat['name']) ?></span>
                <?php if ($catCount !== null): ?>
                  <span class="category-nav__badge"><?= (int)$catCount ?></span>
                <?php endif; ?>
              </label>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Price Range -->
        <div class="filter-group">
          <div class="filter-group__title">Price Range (<?= e(settings('currency_symbol', 'Rs')) ?>)</div>
          <div class="filter-price-range">
            <input
              type="number"
              id="desktop-min-price"
              name="min_price"
              class="form-input filter-price-input"
              placeholder="Min"
              value="<?= ea($minPrice) ?>"
              min="0"
              step="500"
              aria-label="Minimum price in Rs"
            >
            <span class="filter-price-sep" aria-hidden="true">&ndash;</span>
            <input
              type="number"
              id="desktop-max-price"
              name="max_price"
              class="form-input filter-price-input"
              placeholder="Max"
              value="<?= ea($maxPrice) ?>"
              min="0"
              step="500"
              aria-label="Maximum price in Rs"
            >
          </div>
        </div>

        <!-- Preserved Sort -->
        <input type="hidden" name="sort" value="<?= ea($sort) ?>">

        <div style="display: flex; flex-direction: column; gap: var(--s-2); margin-top: var(--s-4);">
          <button type="submit" class="btn btn--primary btn--block btn--sm">Apply Filters</button>
          <?php if (!empty($q) || !empty($minPrice) || !empty($maxPrice) || $activeCategory): ?>
            <a href="<?= url('/shop') ?>" class="btn btn--ghost btn--block btn--sm" style="text-align: center;">Reset Filters</a>
          <?php endif; ?>
        </div>
      </form>
    </aside>

    <!-- Main Catalog View -->
    <main class="shop-main" id="shop-catalog-view">
      <!-- Desktop Controls Topbar (Visible ONLY on desktop >= 992px) -->
      <div class="glass--subtle shop-desktop-controls">
        <div class="shop-desktop-count">
          Showing <strong><?= count($products) ?></strong> of <strong><?= (int)$total ?></strong> handcrafted furniture pieces
        </div>

        <!-- Desktop Sort Select -->
        <form action="<?= url('/shop') ?>" method="GET" class="shop-desktop-sort-form">
          <?php if (!empty($q)): ?><input type="hidden" name="q" value="<?= ea($q) ?>"><?php endif; ?>
          <?php if ($activeCategory): ?><input type="hidden" name="category" value="<?= ea($activeCategory['slug']) ?>"><?php endif; ?>
          <?php if (!empty($minPrice)): ?><input type="hidden" name="min_price" value="<?= ea($minPrice) ?>"><?php endif; ?>
          <?php if (!empty($maxPrice)): ?><input type="hidden" name="max_price" value="<?= ea($maxPrice) ?>"><?php endif; ?>

          <label for="shop-sort" class="shop-desktop-sort-label">Sort By:</label>
          <select id="shop-sort" name="sort" class="form-select shop-desktop-sort-select" data-auto-submit>
            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest Arrivals</option>
            <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
            <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
            <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Alphabetical (A–Z)</option>
          </select>
        </form>
      </div>

      <!-- Products Grid -->
      <?php if (empty($products)): ?>
        <div class="glass shop-empty-state">
          <div class="shop-empty-state__icon"><?= icon('search') ?></div>
          <h2>No matching furniture found</h2>
          <p>Try adjusting your search criteria, clearing filters, or browsing all categories.</p>
          <a href="<?= url('/shop') ?>" class="btn btn--primary btn--sm">View All Products</a>
        </div>
      <?php else: ?>
        <div class="product-grid shop-product-grid">
          <?php foreach ($products as $product): ?>
            <?php require dirname(__DIR__) . '/partials/product-card.php'; ?>
          <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php require dirname(__DIR__) . '/partials/pagination.php'; ?>
      <?php endif; ?>
    </main>
  </div>
</div>

<!-- =====================================================================
     Mobile Filter Drawer & Backdrop (Slide-in Sheet)
     ===================================================================== -->
<div id="shop-filter-backdrop" class="drawer-backdrop" aria-hidden="true"></div>

<aside
  id="shop-filter-drawer"
  class="drawer drawer--right shop-filter-drawer"
  aria-label="Filter Furniture Collection"
  role="dialog"
  aria-modal="true"
  aria-hidden="true"
>
  <div class="drawer__header shop-filter-drawer__header">
    <div class="shop-filter-drawer__title-wrap">
      <?= icon('filter', 18) ?>
      <h3 class="shop-filter-drawer__title">Filters</h3>
      <?php if ($activeFilterCount > 0): ?>
        <span class="badge badge--brand"><?= $activeFilterCount ?> active</span>
      <?php endif; ?>
    </div>
    <button
      type="button"
      class="btn btn--ghost btn--icon shop-filter-drawer__close"
      data-action="close-shop-filters"
      aria-label="Close Filters"
    >
      <?= icon('close') ?>
    </button>
  </div>

  <form action="<?= url('/shop') ?>" method="GET" id="mobile-filter-form" class="shop-filter-drawer__form">
    <!-- Preserved Sort -->
    <input type="hidden" name="sort" value="<?= ea($sort) ?>">

    <div class="drawer__body shop-filter-drawer__body">
      <!-- Search Input -->
      <div class="filter-group">
        <label for="mobile-shop-q" class="filter-group__title">Search Collection</label>
        <div style="position: relative;">
          <input
            type="search"
            id="mobile-shop-q"
            name="q"
            class="form-input"
            value="<?= ea($q) ?>"
            placeholder="Search sofa, bed, table..."
            autocomplete="off"
          >
        </div>
      </div>

      <!-- Categories Section (Mobile Touch Cards / Radios) -->
      <div class="filter-group">
        <div class="category-filter-header">Category</div>
        <div class="category-nav" role="radiogroup" aria-label="Product Categories">
          <label class="category-nav__item <?= empty($activeCategory) ? 'is-active' : '' ?>">
            <input
              type="radio"
              name="category"
              value=""
              class="category-nav__radio"
              <?= empty($activeCategory) ? 'checked' : '' ?>
            >
            <span class="category-nav__label">All Categories</span>
            <span class="category-nav__badge"><?= (int)$allTotal ?></span>
          </label>

          <?php foreach ($categories as $cat): ?>
            <?php
              $isActive = ($activeCategory && $activeCategory['slug'] === $cat['slug']);
              $catCount = $categoryCounts[$cat['id']] ?? null;
            ?>
            <label class="category-nav__item <?= $isActive ? 'is-active' : '' ?>">
              <input
                type="radio"
                name="category"
                value="<?= ea($cat['slug']) ?>"
                class="category-nav__radio"
                <?= $isActive ? 'checked' : '' ?>
              >
              <span class="category-nav__label"><?= e($cat['name']) ?></span>
              <?php if ($catCount !== null): ?>
                <span class="category-nav__badge"><?= (int)$catCount ?></span>
              <?php endif; ?>
            </label>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Price Range Inputs -->
      <div class="filter-group">
        <div class="filter-group__title">Price Range (<?= e(settings('currency_symbol', 'Rs')) ?>)</div>
        <div class="filter-price-range">
          <input
            type="number"
            id="mobile-min-price"
            name="min_price"
            class="form-input filter-price-input"
            placeholder="Min"
            value="<?= ea($minPrice) ?>"
            min="0"
            step="1000"
            aria-label="Minimum price in Rs"
          >
          <span class="filter-price-sep" aria-hidden="true">&ndash;</span>
          <input
            type="number"
            id="mobile-max-price"
            name="max_price"
            class="form-input filter-price-input"
            placeholder="Max"
            value="<?= ea($maxPrice) ?>"
            min="0"
            step="1000"
            aria-label="Maximum price in Rs"
          >
        </div>

        <!-- Quick Budget Filter Pills (Poshish style) -->
        <div class="shop-quick-budgets">
          <span class="shop-quick-budgets__title">Quick Budgets:</span>
          <div class="shop-quick-budgets__row">
            <button type="button" class="btn-budget-pill" data-min="30000" data-max="50000">Under 50k</button>
            <button type="button" class="btn-budget-pill" data-min="50000" data-max="100000">50k – 100k</button>
            <button type="button" class="btn-budget-pill" data-min="100000" data-max="200000">100k – 200k</button>
          </div>
        </div>
      </div>

      <!-- Sort Selection in Drawer (Alternative direct picker) -->
      <div class="filter-group">
        <label for="mobile-drawer-sort" class="filter-group__title">Sort Order</label>
        <select id="mobile-drawer-sort" name="sort" class="form-select" style="width: 100%; font-size: 0.9rem;">
          <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest Arrivals</option>
          <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
          <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
          <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Alphabetical (A–Z)</option>
        </select>
      </div>
    </div>

    <!-- Sticky Drawer Footer with Reset and Apply Buttons -->
    <div class="drawer__footer shop-filter-drawer__footer">
      <a href="<?= url('/shop') ?>" class="btn btn--ghost btn--sm shop-filter-drawer__btn-reset">
        Reset
      </a>
      <button type="submit" class="btn btn--primary btn--sm shop-filter-drawer__btn-apply">
        <span>Apply Filters</span>
        <?= icon('arrow-right', 14) ?>
      </button>
    </div>
  </form>
</aside>
