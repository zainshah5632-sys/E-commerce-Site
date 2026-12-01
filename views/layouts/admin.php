<?php
declare(strict_types=1);

use App\Core\Session;

$session = Session::instance();
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title ?? 'Admin — GlassCart') ?></title>
  <meta name="robots" content="noindex, nofollow">
  <meta name="csrf-token" content="<?= ea(csrf_token()) ?>">
  <link rel="icon" type="image/svg+xml" href="<?= asset('assets/img/favicon.svg') ?>">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= asset('assets/css/tokens.css') ?>">
  <link rel="stylesheet" href="<?= asset('assets/css/base.css') ?>">
  <link rel="stylesheet" href="<?= asset('assets/css/components.css') ?>">
  <link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">

  <script src="<?= asset('assets/js/theme-init.js') ?>"></script>
</head>
<body>
  <!-- Mobile / Tablet Sticky Topbar (Visible <= 960px) -->
  <header class="admin-mobile-topbar">
    <div class="admin-mobile-topbar__left">
      <button
        type="button"
        id="admin-sidebar-toggle"
        class="admin-mobile-menu-btn"
        aria-label="Open admin navigation menu"
        aria-controls="admin-sidebar-drawer"
        aria-expanded="false"
      >
        <?= icon('menu', 20) ?>
      </button>
      <a href="<?= url('/admin') ?>" class="admin-sidebar__brand-link admin-sidebar__brand-link--compact">
        <span class="admin-sidebar__logo-mark">G</span>
        <span class="admin-sidebar__logo-title">GlassCart</span>
      </a>
    </div>
    <div class="admin-mobile-topbar__controls">
      <div class="a11y-font-scale" role="group" aria-label="Text size scaling controls">
        <button type="button" class="btn-a11y-scale" data-action="font-scale" data-scale="sm" title="Decrease font size" aria-label="Decrease font size">A-</button>
        <button type="button" class="btn-a11y-scale is-active" data-action="font-scale" data-scale="md" title="Default font size" aria-label="Default font size">A</button>
        <button type="button" class="btn-a11y-scale" data-action="font-scale" data-scale="lg" title="Increase font size" aria-label="Increase font size">A+</button>
      </div>
      <button type="button" class="admin-sidebar__theme-btn" data-action="toggle-theme" aria-label="Toggle Theme" title="Toggle Theme">
        <?= icon('sun', 16) ?>
      </button>
    </div>
  </header>

  <div id="admin-sidebar-backdrop" class="admin-sidebar-backdrop" hidden></div>

  <div class="admin-shell">
    <!-- Admin Sidebar / Collapsible Drawer -->
    <aside id="admin-sidebar-drawer" class="admin-sidebar" aria-label="Admin Sidebar Navigation">
      <div class="admin-sidebar__header">
        <div class="admin-sidebar__brand-row">
          <a href="<?= url('/admin') ?>" class="admin-sidebar__brand-link">
            <span class="admin-sidebar__logo-mark">G</span>
            <div class="admin-sidebar__logo-text">
              <span class="admin-sidebar__logo-title">GlassCart</span>
              <span class="admin-sidebar__logo-sub">Console v2.4</span>
            </div>
          </a>
          <button
            type="button"
            id="admin-sidebar-close"
            class="admin-sidebar__close-btn"
            aria-label="Close navigation menu"
          >
            <?= icon('close', 18) ?>
          </button>
        </div>
        <div class="admin-sidebar__controls">
          <div class="a11y-font-scale" role="group" aria-label="Text size scaling controls">
            <button type="button" class="btn-a11y-scale" data-action="font-scale" data-scale="sm" title="Decrease font size" aria-label="Decrease font size">A-</button>
            <button type="button" class="btn-a11y-scale is-active" data-action="font-scale" data-scale="md" title="Default font size" aria-label="Default font size">A</button>
            <button type="button" class="btn-a11y-scale" data-action="font-scale" data-scale="lg" title="Increase font size" aria-label="Increase font size">A+</button>
          </div>
          <button type="button" class="admin-sidebar__theme-btn" data-action="toggle-theme" aria-label="Toggle Theme" title="Toggle Theme">
            <?= icon('sun', 16) ?>
          </button>
        </div>
      </div>

      <nav aria-label="Admin Navigation" class="admin-sidebar__nav-wrap">
        <div class="admin-nav__group-label">Platform Core</div>
        <ul class="admin-nav">
          <li>
            <a href="<?= url('/admin') ?>" class="admin-nav__link <?= is_active('/admin', 'admin-nav__link--active') ?>">
              <span class="admin-nav__icon"><?= icon('layout-dashboard', 18) ?></span>
              <span class="admin-nav__label">Overview</span>
            </a>
          </li>
          <?php if ($session->hasPermission('products')): ?>
          <li>
            <a href="<?= url('/admin/products') ?>" class="admin-nav__link <?= is_active('/admin/products', 'admin-nav__link--active') ?>">
              <span class="admin-nav__icon"><?= icon('package', 18) ?></span>
              <span class="admin-nav__label">Products</span>
            </a>
          </li>
          <?php endif; ?>
          <?php if ($session->hasPermission('categories')): ?>
          <li>
            <a href="<?= url('/admin/categories') ?>" class="admin-nav__link <?= is_active('/admin/categories', 'admin-nav__link--active') ?>">
              <span class="admin-nav__icon"><?= icon('folder', 18) ?></span>
              <span class="admin-nav__label">Categories</span>
            </a>
          </li>
          <?php endif; ?>
          <?php if ($session->hasPermission('orders')): ?>
          <li>
            <a href="<?= url('/admin/orders') ?>" class="admin-nav__link <?= is_active('/admin/orders', 'admin-nav__link--active') ?>">
              <span class="admin-nav__icon"><?= icon('cart', 18) ?></span>
              <span class="admin-nav__label">Orders</span>
            </a>
          </li>
          <?php endif; ?>
        </ul>

        <?php if ($session->hasPermission('customers') || $session->hasPermission('staff') || $session->hasPermission('settings')): ?>
          <div class="admin-nav__group-label admin-nav__group-label--spaced">Accounts &amp; System</div>
          <ul class="admin-nav">
            <?php if ($session->hasPermission('customers')): ?>
            <li>
              <a href="<?= url('/admin/customers') ?>" class="admin-nav__link <?= is_active('/admin/customers', 'admin-nav__link--active') ?>">
                <span class="admin-nav__icon"><?= icon('user', 18) ?></span>
                <span class="admin-nav__label">Customers</span>
              </a>
            </li>
            <?php endif; ?>
            <?php if ($session->hasPermission('staff')): ?>
            <li>
              <a href="<?= url('/admin/staff') ?>" class="admin-nav__link <?= is_active('/admin/staff', 'admin-nav__link--active') ?>">
                <span class="admin-nav__icon"><?= icon('shield', 18) ?></span>
                <span class="admin-nav__label">Staff</span>
              </a>
            </li>
            <?php endif; ?>
            <?php if ($session->hasPermission('settings')): ?>
            <li>
              <a href="<?= url('/admin/settings') ?>" class="admin-nav__link <?= is_active('/admin/settings', 'admin-nav__link--active') ?>">
                <span class="admin-nav__icon"><?= icon('settings', 18) ?></span>
                <span class="admin-nav__label">Store Settings</span>
              </a>
            </li>
            <?php endif; ?>
          </ul>
        <?php endif; ?>
      </nav>

      <!-- Sidebar User Section & Footer -->
      <div class="admin-sidebar__user-box">
        <div class="admin-sidebar__user-meta">
          <div class="admin-sidebar__user-avatar">
            <?= strtoupper(substr($session->userName() ?: 'A', 0, 1)) ?>
          </div>
          <div class="admin-sidebar__user-info">
            <span class="admin-sidebar__user-name"><?= e($session->userName() ?: 'Administrator') ?></span>
            <span class="admin-sidebar__user-role"><?= e($session->staffRoleLabel()) ?></span>
          </div>
        </div>
        <div class="admin-sidebar__user-actions">
          <a href="<?= url('/') ?>" target="_blank" class="admin-sidebar__btn-store">
            <?= icon('external-link', 13) ?>
            <span>Storefront</span>
          </a>
          <form action="<?= url('/admin/logout') ?>" method="POST" style="display: inline; margin: 0;">
            <?= csrf_field() ?>
            <button type="submit" class="admin-sidebar__btn-logout" title="Sign Out" aria-label="Sign Out">
              <?= icon('logout', 14) ?>
            </button>
          </form>
        </div>
      </div>
    </aside>

    <!-- Main Content Area -->
    <main class="admin-main">
      <?php require dirname(__DIR__) . '/partials/flash.php'; ?>
      <?= $content ?? '' ?>
    </main>
  </div>

  <div class="toast-container" aria-live="polite"></div>

  <script src="<?= asset('assets/js/ui.js') ?>" defer></script>
  <script src="<?= asset('assets/js/admin.js') ?>" defer></script>
</body>
</html>
