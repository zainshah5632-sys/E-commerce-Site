<?php
declare(strict_types=1);

$categories = $categories ?? [];
$featured = $featured ?? [];
$newArrivals = $newArrivals ?? [];
?>

<!-- Hero Section -->
<section class="hero">
  <div class="container hero__content">
    <span class="hero__badge">
      <span class="hero__badge-dot"></span>
      <span>Handcrafted Luxury Furniture 2026</span>
    </span>
    <h1 class="hero__title">
      Crafted for <span class="hero__gradient-text">Timeless Elegance</span> &amp; Modern Comfort
    </h1>
    <p class="hero__desc">
      Masterfully handcrafted solid Sheesham wood, Italian leather recliners, plush velvet Chesterfields, and architectural office suites engineered for bespoke living.
    </p>
    <div class="hero__cta-group">
      <a href="<?= url('/shop') ?>" class="hero__cta-primary btn btn--primary btn--lg">
        <span>Explore Collection</span>
        <?= icon('arrow-right') ?>
      </a>
      <a href="<?= url('/category/living-room') ?>" class="hero__cta-secondary btn btn--ghost btn--lg">
        <span>Living Room</span>
      </a>
    </div>
  </div>

  <!-- Hero Visual Showcase Banner -->
  <div class="container hero__showcase-wrap" style="max-width: 1140px; margin: 2.5rem auto 0; position: relative;">
    <div class="hero__banner-card" style="border-radius: var(--r-xl); overflow: hidden; position: relative; box-shadow: var(--shadow-xl); border: 1px solid var(--glass-border); aspect-ratio: 16/7; min-height: 280px; max-height: 480px;">
      <img src="<?= asset('assets/img/hero-furniture.jpg') ?>" alt="GlassCart Luxury Furniture Showroom" style="width: 100%; height: 100%; object-fit: cover;">
      <div style="position: absolute; inset: 0; background: linear-gradient(180deg, rgba(0,0,0,0.05) 0%, rgba(18,17,16,0.65) 100%); display: flex; align-items: flex-end; padding: var(--s-5);">
        <div style="backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px); background: rgba(30, 25, 20, 0.45); border: 1px solid rgba(255,255,255,0.2); border-radius: var(--r-lg); padding: var(--s-3) var(--s-5); color: #fff; max-width: 580px;">
          <span style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.12em; color: #d4af37; font-weight: 700;">Showroom Spotlight</span>
          <h3 style="color: #fff; margin: 0.25rem 0 0; font-size: clamp(1.1rem, 2.2vw, 1.5rem); font-weight: 700;">The Royal Velvet &amp; Solid Sheesham Living Room Collection</h3>
          <p style="color: #e2d9cf; font-size: 0.85rem; margin-top: 0.25rem; line-height: 1.4;">Experience heirloom craftsmanship with hand-selected teak framing and plush velvet upholstery.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Trust / Value Propositions Bar -->
<section class="trust-bar-section">
  <div class="container max-w-6xl mx-auto">
    <div class="trust-bar bg-white/70 backdrop-blur-md rounded-2xl border border-slate-200/80 p-6 shadow-sm my-12">
      <div class="trust-grid grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Feature 1: White-Glove Delivery -->
        <div class="trust-item flex items-center gap-4">
          <div class="trust-item__badge w-12 h-12 rounded-xl bg-amber-50 border border-amber-200 flex items-center justify-center text-amber-800 text-lg flex-shrink-0">
            <?= icon('truck', 22) ?>
          </div>
          <div>
            <div class="trust-item__title text-sm sm:text-base font-bold text-slate-900">White-Glove Delivery</div>
            <div class="trust-item__desc text-xs text-slate-500 mt-0.5 leading-snug">Complimentary room placement across Pakistan over Rs 50,000</div>
          </div>
        </div>

        <!-- Feature 2: 10-Year Craftsmanship Guarantee -->
        <div class="trust-item flex items-center gap-4">
          <div class="trust-item__badge w-12 h-12 rounded-xl bg-amber-50 border border-amber-200 flex items-center justify-center text-amber-800 text-lg flex-shrink-0">
            <?= icon('shield', 22) ?>
          </div>
          <div>
            <div class="trust-item__title text-sm sm:text-base font-bold text-slate-900">10-Year Guarantee</div>
            <div class="trust-item__desc text-xs text-slate-500 mt-0.5 leading-snug">Handcrafted seasoned hardwoods &amp; heavy-duty joinery</div>
          </div>
        </div>

        <!-- Feature 3: Bespoke Dimensions & Swatches -->
        <div class="trust-item flex items-center gap-4">
          <div class="trust-item__badge w-12 h-12 rounded-xl bg-amber-50 border border-amber-200 flex items-center justify-center text-amber-800 text-lg flex-shrink-0">
            <?= icon('check', 22) ?>
          </div>
          <div>
            <div class="trust-item__title text-sm sm:text-base font-bold text-slate-900">Bespoke Customization</div>
            <div class="trust-item__desc text-xs text-slate-500 mt-0.5 leading-snug">Free velvet/leather swatches &amp; custom sizing options</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Category Tiles / Curated Living Spaces -->
<?php if (!empty($categories)): ?>
  <section class="disciplines-section mt-16 mb-8">
    <div class="container max-w-6xl mx-auto">
      <div class="disciplines-header mb-8">
        <span class="disciplines-badge text-[11px] font-bold uppercase tracking-wider text-amber-800 bg-amber-50 border border-amber-200 px-3 py-1 rounded-full inline-block mb-3">
          Explore by Room
        </span>
        <h2 class="disciplines-title text-3xl sm:text-4xl font-extrabold tracking-tight text-slate-900">
          Curated Living Spaces
        </h2>
      </div>

      <div class="category-grid grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <?php foreach ($categories as $cat): ?>
          <a href="<?= url('/category/' . rawurlencode($cat['slug'])) ?>" class="category-card bg-white/80 backdrop-blur-sm rounded-2xl border border-slate-200/80 p-0 shadow-sm hover:shadow-md hover:border-amber-300 hover:-translate-y-1 transition-all duration-200 flex flex-col justify-between group overflow-hidden">
            <?php if (!empty($cat['image_url'])): ?>
              <div class="category-card__thumb" style="aspect-ratio: 16/10; overflow: hidden; background: #e8e2d9;">
                <img src="<?= asset($cat['image_url']) ?>" alt="<?= e($cat['name']) ?>" style="width: 100%; height: 100%; object-fit: cover; transition: transform 0.4s ease;" class="group-hover:scale-105">
              </div>
            <?php endif; ?>
            <div style="padding: 1.25rem; display: flex; flex-direction: column; flex: 1; justify-content: space-between;">
              <div>
                <h3 class="category-card__name text-lg font-bold text-slate-900 mb-2"><?= e($cat['name']) ?></h3>
                <p class="category-card__desc text-xs sm:text-sm text-slate-600 leading-relaxed mb-4"><?= e($cat['description'] ?? '') ?></p>
              </div>
              <div class="category-card__link inline-flex items-center gap-1.5 text-xs font-semibold text-amber-800 group-hover:text-amber-900 transition">
                <span>View Collection</span>
                <?= icon('arrow-right', 14) ?>
              </div>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
<?php endif; ?>

<!-- Featured Products -->
<?php if (!empty($featured)): ?>
  <section class="section">
    <div class="container">
      <div class="section__header">
        <div>
          <span class="badge badge--brand">Spotlight</span>
          <h2 class="section__title" style="margin-top: var(--s-2);">Featured Masterpieces</h2>
        </div>
        <a href="<?= url('/shop') ?>" class="btn btn--ghost btn--sm">
          <span>View All Furniture</span>
          <?= icon('arrow-right') ?>
        </a>
      </div>

      <div class="product-grid">
        <?php foreach ($featured as $product): ?>
          <?php require dirname(__DIR__) . '/partials/product-card.php'; ?>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
<?php endif; ?>

<!-- New Arrivals -->
<?php if (!empty($newArrivals)): ?>
  <section class="section" style="padding-bottom: var(--s-9);">
    <div class="container">
      <div class="section__header">
        <div>
          <span class="badge badge--neutral">Fresh Releases</span>
          <h2 class="section__title" style="margin-top: var(--s-2);">New Living &amp; Bedroom Suites</h2>
        </div>
      </div>

      <div class="product-grid">
        <?php foreach ($newArrivals as $product): ?>
          <?php require dirname(__DIR__) . '/partials/product-card.php'; ?>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
<?php endif; ?>

<!-- Interactive Google Maps Location Section -->
<?php require dirname(__DIR__) . '/partials/store-location.php'; ?>

