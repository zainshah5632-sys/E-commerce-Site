<?php
declare(strict_types=1);

$storeLocation = (string)settings('store_location', 'Bhalwal, Sargodha, Pakistan');
$storeAddress  = (string)settings('store_address', 'Bhalwal, District Sargodha, Punjab, Pakistan');
$storePhone    = (string)settings('store_phone', '0312-0246309');
$storeHours    = (string)settings('store_hours', 'Monday – Saturday: 10:00 AM – 8:00 PM PKT');
$storeMapZoom  = (int)settings('store_map_zoom', 14);

$encodedLocation = rawurlencode($storeLocation);
$mapEmbedSrc     = "https://maps.google.com/maps?q={$encodedLocation}&z={$storeMapZoom}&output=embed";
$directionsUrl   = "https://www.google.com/maps/dir/?api=1&destination={$encodedLocation}";
$viewMapUrl      = "https://www.google.com/maps/search/?api=1&query={$encodedLocation}";
?>

<!-- Our Location Section: Interactive Google Maps with Walnut/Beige Aesthetics -->
<section id="our-location" class="store-location-section" aria-label="Our Store Location">
  <div class="container store-location-container">

    <!-- Section Header -->
    <div class="store-location-header">
      <span class="store-location-badge">
        <?= icon('map-pin', 14) ?>
        <span>Experience Store &amp; Hub</span>
      </span>
      <h2 class="store-location-title">Our Location</h2>
      <p class="store-location-subtitle">
        Explore our handcrafted solid Sheesham, teak, and velvet living suites in person. Visit our Bhalwal experience store for bespoke consultations and tactile finishes.
      </p>
    </div>

    <!-- Content Grid: Storefront Details + Interactive Google Map -->
    <div class="store-location-grid">

      <!-- Left Column: Details & Directions Card -->
      <div class="store-location-card">
        <div class="store-location-card__content">
          <div class="store-location-brand">
            <div class="store-location-brand__icon-wrap">
              <img src="<?= asset('assets/img/logo.svg') ?>" alt="" width="26" height="26">
            </div>
            <div>
              <h3 class="store-location-brand__title">GlassCart Furniture Gallery</h3>
              <span class="store-location-brand__tag">Main Showroom &amp; Regional Distribution Hub</span>
            </div>
          </div>

          <div class="store-location-divider"></div>

          <!-- Contact Details List -->
          <ul class="store-location-details-list">
            <!-- Physical Location Address -->
            <li class="store-location-item">
              <div class="store-location-item__icon" aria-hidden="true">
                <?= icon('map-pin', 18) ?>
              </div>
              <div class="store-location-item__text">
                <span class="store-location-item__label">Store Location &amp; Address</span>
                <strong class="store-location-item__value"><?= e($storeAddress) ?></strong>
                <span class="store-location-item__sub">District Sargodha, Punjab, Pakistan</span>
              </div>
            </li>

            <!-- Visiting Hours -->
            <li class="store-location-item">
              <div class="store-location-item__icon" aria-hidden="true">
                <?= icon('clock', 18) ?>
              </div>
              <div class="store-location-item__text">
                <span class="store-location-item__label">Visiting &amp; Showroom Hours</span>
                <span class="store-location-item__value"><?= e($storeHours) ?></span>
                <span class="store-location-item__sub">Sunday: By Private Concierge Appointment</span>
              </div>
            </li>

            <!-- Concierge Phone -->
            <li class="store-location-item">
              <div class="store-location-item__icon" aria-hidden="true">
                <?= icon('phone', 18) ?>
              </div>
              <div class="store-location-item__text">
                <span class="store-location-item__label">Concierge &amp; Showroom Support</span>
                <a href="tel:<?= preg_replace('/[^0-9\+]/', '', $storePhone) ?>" class="store-location-item__link">
                  <?= e($storePhone) ?>
                </a>
                <span class="store-location-item__sub">WhatsApp or call for routing &amp; tailored catalog assistance</span>
              </div>
            </li>
          </ul>

          <div class="store-location-divider"></div>

          <!-- Action Buttons -->
          <div class="store-location-actions">
            <a
              href="<?= $directionsUrl ?>"
              target="_blank"
              rel="noopener noreferrer"
              class="btn btn--primary store-location-btn-primary"
              aria-label="Get Directions to GlassCart in Bhalwal via Google Maps (opens in a new tab)"
            >
              <?= icon('navigation', 16) ?>
              <span>Get Directions</span>
            </a>

            <a
              href="<?= $viewMapUrl ?>"
              target="_blank"
              rel="noopener noreferrer"
              class="btn btn--secondary store-location-btn-secondary"
              aria-label="View GlassCart on Google Maps in a new tab"
            >
              <?= icon('external-link', 14) ?>
              <span>View on Maps</span>
            </a>
          </div>
        </div>
      </div>

      <!-- Right Column: Interactive Embedded Map Frame -->
      <div class="store-location-map-wrap">
        <div class="store-location-map-header">
          <div class="store-location-map-status">
            <span class="store-location-status-dot"></span>
            <span>Live Interactive Map Marker</span>
          </div>
          <span class="store-location-map-city"><?= e($storeLocation) ?></span>
        </div>

        <div class="store-location-iframe-shell">
          <!-- Fallback layer displayed if iframe fails to load or is blocked by client adblockers -->
          <div class="store-location-iframe-fallback" aria-hidden="true">
            <div class="store-location-fallback-content">
              <div class="store-location-fallback-icon">
                <?= icon('map-pin', 36) ?>
              </div>
              <h4 class="store-location-fallback-title">GlassCart Experience Store &amp; Hub</h4>
              <p class="store-location-fallback-addr"><?= e($storeAddress) ?></p>
              <p class="store-location-fallback-note">Interactive map not displaying? Open directly in Google Maps for live GPS routing:</p>
              <div class="store-location-fallback-actions">
                <a
                  href="<?= $directionsUrl ?>"
                  target="_blank"
                  rel="noopener noreferrer"
                  class="btn btn--primary btn--sm"
                >
                  <?= icon('navigation', 14) ?>
                  <span>Get Directions</span>
                </a>
                <a
                  href="<?= $viewMapUrl ?>"
                  target="_blank"
                  rel="noopener noreferrer"
                  class="btn btn--secondary btn--sm"
                >
                  <?= icon('external-link', 14) ?>
                  <span>Open in Google Maps</span>
                </a>
              </div>
            </div>
          </div>

          <iframe
            class="store-location-iframe"
            title="Interactive Google Map showing GlassCart store in Bhalwal, District Sargodha, Punjab, Pakistan"
            src="<?= ea($mapEmbedSrc) ?>"
            width="100%"
            height="100%"
            style="border:0;"
            allowfullscreen=""
            loading="lazy"
            referrerpolicy="no-referrer-when-downgrade"
          ></iframe>
        </div>

        <div class="store-location-map-footer">
          <span class="store-location-map-footer-text">
            <?= icon('globe', 14) ?>
            <span>Direct Google Maps Navigation • Pinch/Scroll to Zoom</span>
          </span>
          <div class="store-location-map-footer-links">
            <a
              href="<?= $viewMapUrl ?>"
              target="_blank"
              rel="noopener noreferrer"
              class="store-location-map-quick-link"
              title="Open location on Google Maps in a new tab"
            >
              <span>View Map</span>
              <?= icon('external-link', 12) ?>
            </a>
            <span class="store-location-map-footer-sep" aria-hidden="true">•</span>
            <a
              href="<?= $directionsUrl ?>"
              target="_blank"
              rel="noopener noreferrer"
              class="store-location-map-quick-link"
              title="Get driving directions to GlassCart in Bhalwal"
            >
              <span>Get Directions</span>
              <?= icon('arrow-right', 12) ?>
            </a>
          </div>
        </div>
      </div>

    </div>
  </div>
</section>
