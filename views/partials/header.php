<?php
declare(strict_types=1);

use App\Core\Session;
use App\Services\CartService;

$session = Session::instance();
$cartCount = CartService::count();
$announcement = settings('announcement', 'Free shipping on orders over $75');
?>
<?php if ($announcement): ?>
  <div class="announcement-bar">
    <?= e($announcement) ?>
  </div>
<?php endif; ?>

<header class="site-header">
  <div class="container header__inner">
    <!-- Brand Logo -->
    <a href="<?= url('/') ?>" class="header__logo" aria-label="GlassCart Home">
      <img src="<?= asset('assets/img/logo.svg') ?>" alt="" width="28" height="28">
      <span>GlassCart</span>
    </a>

    <!-- Navigation -->
    <nav class="header__nav" aria-label="Main Navigation">
      <ul class="nav__list">
        <li><a href="<?= url('/') ?>" class="nav__link <?= is_active('/') ?>">Home</a></li>
        <li><a href="<?= url('/shop') ?>" class="nav__link <?= is_active('/shop') ?>">Shop</a></li>
        <li><a href="<?= url('/category/living-room') ?>" class="nav__link <?= is_active('/category/living-room') ?>">Living Room</a></li>
        <li><a href="<?= url('/category/bedroom') ?>" class="nav__link <?= is_active('/category/bedroom') ?>">Bedroom</a></li>
        <li><a href="<?= url('/category/dining-office') ?>" class="nav__link <?= is_active('/category/dining-office') ?>">Dining &amp; Office</a></li>
        <li><a href="<?= url('/category/storage-dressing') ?>" class="nav__link <?= is_active('/category/storage-dressing') ?>">Storage &amp; Dressing</a></li>
      </ul>
    </nav>

    <!-- Header Actions -->
    <div class="header__actions">
      <!-- Accessibility Font-Size Scaler (A- / A / A+) -->
      <div class="a11y-font-scale" role="group" aria-label="Text size scaling controls">
        <button type="button" class="btn-a11y-scale" data-action="font-scale" data-scale="sm" title="Decrease font size" aria-label="Decrease font size">A-</button>
        <button type="button" class="btn-a11y-scale is-active" data-action="font-scale" data-scale="md" title="Default font size" aria-label="Default font size">A</button>
        <button type="button" class="btn-a11y-scale" data-action="font-scale" data-scale="lg" title="Increase font size" aria-label="Increase font size">A+</button>
      </div>

      <!-- Theme Switcher -->
      <button type="button" class="btn btn--ghost btn--icon" data-action="toggle-theme" aria-label="Toggle Light/Dark Theme">
        <span class="theme-icon-light"><?= icon('sun') ?></span>
      </button>

      <!-- User Auth State -->
      <?php if ($session->isAuthenticated()): ?>
        <a href="<?= url('/account') ?>" class="btn btn--ghost btn--sm header-auth-btn" aria-label="My Account">
          <?= icon('user') ?>
          <span><?= e($session->userName() ?: 'Account') ?></span>
        </a>

        <!-- Sign Out Form (POST per AR §5 & T5.1) -->
        <form action="<?= url('/logout') ?>" method="POST" class="header-logout-form" style="display: inline;">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn--ghost btn--icon" title="Sign Out" aria-label="Sign Out">
            <?= icon('logout') ?>
          </button>
        </form>
      <?php else: ?>
        <a href="<?= url('/login') ?>" class="btn btn--ghost btn--sm header-auth-btn">Sign In</a>
        <a href="<?= url('/register') ?>" class="btn btn--primary btn--sm header-auth-btn">Register</a>
      <?php endif; ?>

      <!-- Shopping Cart Trigger -->
      <button type="button" class="btn btn--ghost btn--icon cart-btn" data-action="open-cart" aria-label="Open Shopping Cart">
        <?= icon('cart') ?>
        <span class="cart-badge" style="<?= $cartCount > 0 ? 'display:flex;' : 'display:none;' ?>">
          <?= $cartCount ?>
        </span>
      </button>

      <!-- Mobile Hamburger Menu Toggle -->
      <button type="button" class="btn btn--ghost btn--icon mobile-nav-toggle" data-action="open-mobile-nav" aria-label="Open Navigation Menu" aria-expanded="false">
        <?= icon('menu') ?>
      </button>
    </div>
  </div>
</header>
