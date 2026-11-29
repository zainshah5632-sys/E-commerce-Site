<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <?php require dirname(__DIR__) . '/partials/head-meta.php'; ?>
</head>
<body>
  <!-- Accessibility Skip Link (Design.md §2) -->
  <a href="#main-content" class="skip-link">Skip to main content</a>

  <!-- Global Header -->
  <?php require dirname(__DIR__) . '/partials/header.php'; ?>

  <!-- Flash Messages -->
  <?php require dirname(__DIR__) . '/partials/flash.php'; ?>

  <!-- Main Content Anchor -->
  <main id="main-content">
    <?= $content ?? '' ?>
  </main>

  <!-- Global Footer -->
  <?php require dirname(__DIR__) . '/partials/footer.php'; ?>

  <!-- Mobile Navigation Drawer Slide-out & Backdrop -->
  <div id="mobile-nav-backdrop" class="drawer-backdrop" aria-hidden="true"></div>
  <aside id="mobile-nav-drawer" class="drawer drawer--left" aria-label="Mobile Navigation Menu" role="dialog" aria-modal="true">
    <div class="drawer__header">
      <a href="<?= url('/') ?>" class="header__logo" aria-label="GlassCart Home">
        <img src="<?= asset('assets/img/logo.svg') ?>" alt="GlassCart" width="28" height="28">
        <span>GlassCart</span>
      </a>
      <button type="button" class="btn btn--ghost btn--icon" data-action="close-mobile-nav" aria-label="Close Menu">
        <?= icon('close') ?>
      </button>
    </div>
    <div class="drawer__body mobile-nav__body">
      <nav class="mobile-nav" aria-label="Mobile Navigation">
        <div class="mobile-nav__label">Explore Store</div>
        <ul class="mobile-nav__menu">
          <li><a href="<?= url('/') ?>" class="mobile-nav__link <?= is_active('/') ?>"><span>Home</span></a></li>
          <li><a href="<?= url('/shop') ?>" class="mobile-nav__link <?= is_active('/shop') ?>"><span>All Furniture</span></a></li>
          <li class="mobile-nav__heading">Furniture Categories</li>
          <li><a href="<?= url('/category/living-room') ?>" class="mobile-nav__link <?= is_active('/category/living-room') ?>"><?= icon('arrow-right', 14) ?><span>Living Room</span></a></li>
          <li><a href="<?= url('/category/bedroom') ?>" class="mobile-nav__link <?= is_active('/category/bedroom') ?>"><?= icon('arrow-right', 14) ?><span>Bedroom Suites</span></a></li>
          <li><a href="<?= url('/category/dining-office') ?>" class="mobile-nav__link <?= is_active('/category/dining-office') ?>"><?= icon('arrow-right', 14) ?><span>Dining &amp; Office</span></a></li>
          <li><a href="<?= url('/category/storage-dressing') ?>" class="mobile-nav__link <?= is_active('/category/storage-dressing') ?>"><?= icon('arrow-right', 14) ?><span>Storage &amp; Dressing</span></a></li>
          <li class="mobile-nav__heading">Customer Care &amp; Store</li>
          <li><a href="<?= url('/#our-location') ?>" class="mobile-nav__link"><?= icon('map-pin', 14) ?><span>Our Location</span></a></li>
          <li><a href="<?= url('/page/contact') ?>" class="mobile-nav__link"><?= icon('phone', 14) ?><span>Contact Us</span></a></li>
        </ul>
      </nav>

      <div class="mobile-nav__footer-box">
        <div class="mobile-nav__label">Account &amp; Access</div>
        <?php if ($session->isAuthenticated()): ?>
          <a href="<?= url('/account') ?>" class="btn btn--secondary btn--block btn--sm" style="margin-bottom: 8px;">
            <?= icon('user') ?>
            <span><?= e($session->userName() ?: 'My Account') ?></span>
          </a>
          <form action="<?= url('/logout') ?>" method="POST">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn--ghost btn--block btn--sm">
              <?= icon('logout') ?>
              <span>Sign Out</span>
            </button>
          </form>
        <?php else: ?>
          <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 8px;">
            <a href="<?= url('/login') ?>" class="btn btn--ghost btn--sm" style="justify-content: center;">Sign In</a>
            <a href="<?= url('/register') ?>" class="btn btn--primary btn--sm" style="justify-content: center;">Register</a>
          </div>
        <?php endif; ?>
        <div style="margin-top: 16px; padding-top: 12px; border-top: 1px solid var(--line); display: flex; align-items: center; justify-content: space-between;">
          <span style="font-size: 0.8rem; color: var(--text-3);">Text Scale:</span>
          <div class="a11y-font-scale" role="group" aria-label="Text size scaling controls">
            <button type="button" class="btn-a11y-scale" data-action="font-scale" data-scale="sm" title="Decrease font size" aria-label="Decrease font size">A-</button>
            <button type="button" class="btn-a11y-scale is-active" data-action="font-scale" data-scale="md" title="Default font size" aria-label="Default font size">A</button>
            <button type="button" class="btn-a11y-scale" data-action="font-scale" data-scale="lg" title="Increase font size" aria-label="Increase font size">A+</button>
          </div>
        </div>
      </div>
    </div>
  </aside>

  <!-- Cart Drawer Slide-out & Backdrop -->
  <div id="drawer-backdrop" class="drawer-backdrop" aria-hidden="true"></div>
  <aside id="cart-drawer" class="drawer" aria-label="Shopping Cart Drawer" role="dialog" aria-modal="true">
    <div class="drawer__header">
      <div style="display: flex; align-items: center; gap: var(--s-2); font-family: var(--font-display); font-weight: 700; font-size: 1.15rem;">
        <?= icon('cart') ?>
        <span>Your Shopping Cart</span>
      </div>
      <button type="button" class="btn btn--ghost btn--icon" data-action="close-cart" aria-label="Close Shopping Cart">
        <?= icon('close') ?>
      </button>
    </div>
    <div id="mini-cart-container" class="drawer__body">
      <?php require dirname(__DIR__) . '/partials/mini-cart.php'; ?>
    </div>
  </aside>

  <!-- Toast Container -->
  <div class="toast-container" aria-live="polite"></div>

  <!-- Cookie & Privacy Consent Component -->
  <?php require dirname(__DIR__) . '/partials/cookie-consent.php'; ?>

  <!-- Elfsight AI Chatbot | Untitled AI Chatbot -->
  <script src="https://elfsightcdn.com/platform.js" async></script>
  <div class="elfsight-app-b88fa5ae-6b55-4839-9f95-72bf026a2089" data-elfsight-app-lazy></div>

  <!-- Deferred Vanilla Scripts (CSP compliant, no inline scripts per D-012) -->
  <script src="<?= asset('assets/js/ui.js') ?>" defer></script>
  <script src="<?= asset('assets/js/cart.js') ?>" defer></script>
</body>
</html>
