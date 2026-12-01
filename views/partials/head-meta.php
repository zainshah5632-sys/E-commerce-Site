<?php
declare(strict_types=1);

$pageTitle = $title ?? 'GlassCart — Handcrafted Luxury Furniture & Modern Living';
$pageDesc = $description ?? 'GlassCart: Handcrafted solid wood furniture, luxury Chesterfield sofas, Italian leather recliners, and bespoke living suites across Pakistan.';
$ogImg = $ogImage ?? asset('assets/img/og-default.svg');
$canonical = $canonicalUrl ?? url(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= ea($pageDesc) ?>">
<link rel="canonical" href="<?= ea($canonical) ?>">
<?php if (!empty($noindex)): ?>
<meta name="robots" content="noindex, nofollow">
<?php endif; ?>

<!-- Open Graph / Social Meta -->
<meta property="og:type" content="website">
<meta property="og:title" content="<?= ea($pageTitle) ?>">
<meta property="og:description" content="<?= ea($pageDesc) ?>">
<meta property="og:image" content="<?= ea($ogImg) ?>">
<meta name="twitter:card" content="summary_large_image">

<!-- CSRF Meta -->
<meta name="csrf-token" content="<?= ea(csrf_token()) ?>">

<!-- Favicon -->
<link rel="icon" type="image/svg+xml" href="<?= asset('assets/img/favicon.svg') ?>">

<!-- Preconnect & Google Fonts -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

<!-- Core Stylesheets -->
<link rel="stylesheet" href="<?= asset('assets/css/tokens.css') ?>">
<link rel="stylesheet" href="<?= asset('assets/css/base.css') ?>">
<link rel="stylesheet" href="<?= asset('assets/css/components.css') ?>">
<link rel="stylesheet" href="<?= asset('assets/css/pages.css') ?>">

<!-- Theme Initializer (blocking to prevent FOUC per D-012) -->
<script src="<?= asset('assets/js/theme-init.js') ?>"></script>

<!-- Global Supabase Recovery Redirect Interceptor -->
<script>
(function() {
  try {
    var h = window.location.hash || '';
    var s = window.location.search || '';
    var p = window.location.pathname || '';
    if (p !== '/reset-password') {
      // 1. Successful Supabase recovery redirect containing access_token & type=recovery
      if (h.indexOf('access_token=') !== -1 && h.indexOf('type=recovery') !== -1) {
        window.location.replace('/reset-password' + s + h);
        return;
      }
      // 2. Supabase recovery error (e.g. otp_expired, access_denied) landing on homepage
      var hasRecoveryErrHash = (h.indexOf('error=') !== -1 && (h.indexOf('recovery') !== -1 || h.indexOf('Email') !== -1 || h.indexOf('token') !== -1 || h.indexOf('expired') !== -1));
      var hasRecoveryErrQuery = (s.indexOf('oauth_error=') === -1 && (s.indexOf('?error=') !== -1 || s.indexOf('&error=') !== -1) && (s.indexOf('recovery') !== -1 || s.indexOf('expired') !== -1));
      if (h.indexOf('otp_expired') !== -1 || hasRecoveryErrHash) {
        window.location.replace('/reset-password' + s + h);
        return;
      }
      if (s.indexOf('otp_expired') !== -1 || hasRecoveryErrQuery) {
        window.location.replace('/reset-password' + s + h);
        return;
      }
    }
    if (p !== '/auth/oauth/callback' && p !== '/reset-password') {
      if (h.indexOf('access_token=') !== -1 && h.indexOf('type=recovery') === -1 && (h.indexOf('provider_token=') !== -1 || h.indexOf('token_type=') !== -1 || h.indexOf('refresh_token=') !== -1)) {
        window.location.replace('/auth/oauth/callback' + s + h);
        return;
      }
    }
  } catch(e) {}
})();
</script>
