<?php
declare(strict_types=1);

$token = $token ?? '';
$accessToken = $access_token ?? '';
$tokenHash = $token_hash ?? '';
$code = $code ?? '';
$errors = $errors ?? [];
$errorDescription = $error_description ?? '';
?>
<div class="container auth-wrapper">
  <div class="auth-card glass--strong" id="reset-password-card">
    <div class="auth-header">
      <div style="display: inline-flex; padding: var(--s-3); border-radius: var(--r-pill); background: var(--grad-brand-soft); margin-bottom: var(--s-3); color: var(--brand-600);">
        <?= icon('shield') ?>
      </div>
      <h1>Set New Password</h1>
      <p>Enter a secure, unique new password for your GlassCart account.</p>
    </div>

    <!-- Server or Client-side Error Notice -->
    <div id="reset-error-box" class="alert alert--error glass--strong" style="<?= empty($errors['reset']) ? 'display: none;' : '' ?> margin-bottom: var(--s-5);">
      <div style="display: flex; flex-direction: column; gap: 8px; width: 100%;">
        <span id="reset-error-message"><?= !empty($errors['reset']) ? e($errors['reset']) : '' ?></span>
        <div style="margin-top: 6px;">
          <a href="<?= url('/forgot-password') ?>" class="btn btn--outline btn--sm" style="display: inline-flex; align-items: center; gap: 6px; text-decoration: none; font-size: 0.85rem;">
            <?= icon('refresh') ?>
            <span>Request New Recovery Link</span>
          </a>
        </div>
      </div>
    </div>

    <!-- Token Missing Notice (Only if neither server token nor hash token exists) -->
    <div id="token-missing-banner" class="alert alert--warning glass--strong" style="display: none; margin-bottom: var(--s-5);">
      <div style="display: flex; flex-direction: column; gap: 8px; width: 100%;">
        <span><strong>No active recovery session found.</strong> If you clicked a link from your email, please ensure the complete link was opened, or request a new recovery email.</span>
        <div style="margin-top: 4px;">
          <a href="<?= url('/forgot-password') ?>" class="btn btn--primary btn--sm" style="display: inline-flex; align-items: center; gap: 6px; text-decoration: none;">
            <span>Request Password Reset Email</span>
            <?= icon('arrow-right') ?>
          </a>
        </div>
      </div>
    </div>

    <!-- Password Reset Form -->
    <form id="reset-password-form" action="<?= url('/reset-password') ?>" method="POST" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="token" id="hidden-token" value="<?= ea($token) ?>">
      <input type="hidden" name="access_token" id="hidden-access-token" value="<?= ea($accessToken) ?>">
      <input type="hidden" name="token_hash" id="hidden-token-hash" value="<?= ea($tokenHash) ?>">
      <input type="hidden" name="code" id="hidden-code" value="<?= ea($code) ?>">

      <!-- New Password Field -->
      <div class="form-group">
        <label for="new-password" class="form-label">
          <span>New Password</span>
          <span style="color: var(--brand-500); font-size: 0.82rem; font-weight: normal; margin-left: auto;" id="strength-text">Minimum 8 characters</span>
        </label>
        <div class="password-input-wrap">
          <input
            type="password"
            id="new-password"
            name="password"
            class="form-input"
            required
            autocomplete="new-password"
            placeholder="Enter your new password"
            autofocus
          >
          <button
            type="button"
            class="btn-toggle-password"
            data-action="toggle-password"
            aria-label="Toggle password visibility"
            tabindex="-1"
          >
            <span class="icon-eye"><?= icon('eye') ?></span>
            <span class="icon-eye-off" style="display: none;"><?= icon('eye-off') ?></span>
          </button>
        </div>

        <!-- Password Strength Meter Bar -->
        <div class="password-strength-container" style="margin-top: 8px;">
          <div class="password-strength-meter" id="password-strength-meter" style="display: flex; gap: 4px; height: 4px; width: 100%; border-radius: 2px; overflow: hidden; background: rgba(0,0,0,0.06);">
            <div class="strength-bar" style="flex: 1; height: 100%; background: #e5e7eb; border-radius: 2px; transition: background 0.25s ease;"></div>
            <div class="strength-bar" style="flex: 1; height: 100%; background: #e5e7eb; border-radius: 2px; transition: background 0.25s ease;"></div>
            <div class="strength-bar" style="flex: 1; height: 100%; background: #e5e7eb; border-radius: 2px; transition: background 0.25s ease;"></div>
            <div class="strength-bar" style="flex: 1; height: 100%; background: #e5e7eb; border-radius: 2px; transition: background 0.25s ease;"></div>
          </div>
        </div>

        <!-- Requirements Checklist -->
        <div class="password-requirements" style="margin-top: 10px; font-size: 0.8rem; color: var(--text-3); display: flex; flex-direction: column; gap: 4px;">
          <div class="req-item" id="req-len" style="display: flex; align-items: center; gap: 6px;">
            <span class="req-dot" style="display: inline-block; width: 6px; height: 6px; border-radius: 50%; background: #9ca3af;"></span>
            <span>At least 8 characters long</span>
          </div>
          <div class="req-item" id="req-upper" style="display: flex; align-items: center; gap: 6px;">
            <span class="req-dot" style="display: inline-block; width: 6px; height: 6px; border-radius: 50%; background: #9ca3af;"></span>
            <span>Contains uppercase letter (A-Z)</span>
          </div>
          <div class="req-item" id="req-lower" style="display: flex; align-items: center; gap: 6px;">
            <span class="req-dot" style="display: inline-block; width: 6px; height: 6px; border-radius: 50%; background: #9ca3af;"></span>
            <span>Contains lowercase letter (a-z)</span>
          </div>
          <div class="req-item" id="req-num" style="display: flex; align-items: center; gap: 6px;">
            <span class="req-dot" style="display: inline-block; width: 6px; height: 6px; border-radius: 50%; background: #9ca3af;"></span>
            <span>Contains at least one number (0-9)</span>
          </div>
          <div class="req-item" id="req-special" style="display: flex; align-items: center; gap: 6px;">
            <span class="req-dot" style="display: inline-block; width: 6px; height: 6px; border-radius: 50%; background: #9ca3af;"></span>
            <span>Contains a symbol or special character (!@#$%^&*)</span>
          </div>
        </div>

        <?php if (!empty($errors['password'])): ?>
          <span class="form-error" style="display: block; margin-top: 6px; color: var(--c-error); font-size: 0.85rem;"><?= e($errors['password']) ?></span>
        <?php endif; ?>
      </div>

      <!-- Confirm New Password Field -->
      <div class="form-group" style="margin-top: var(--s-4);">
        <div style="display: flex; justify-content: space-between; align-items: center;">
          <label for="confirm-new-password" class="form-label" style="margin-bottom: 0;">Confirm New Password</label>
          <span id="match-status" style="font-size: 0.8rem; font-weight: 500;"></span>
        </div>
        <div class="password-input-wrap" style="margin-top: 6px;">
          <input
            type="password"
            id="confirm-new-password"
            name="password_confirmation"
            class="form-input"
            required
            autocomplete="new-password"
            placeholder="Repeat your new password"
          >
          <button
            type="button"
            class="btn-toggle-password"
            data-action="toggle-password"
            aria-label="Toggle password visibility"
            tabindex="-1"
          >
            <span class="icon-eye"><?= icon('eye') ?></span>
            <span class="icon-eye-off" style="display: none;"><?= icon('eye-off') ?></span>
          </button>
        </div>
        <?php if (!empty($errors['password_confirmation'])): ?>
          <span class="form-error" style="display: block; margin-top: 6px; color: var(--c-error); font-size: 0.85rem;"><?= e($errors['password_confirmation']) ?></span>
        <?php endif; ?>
      </div>

      <div style="margin-top: var(--s-6);">
        <button type="submit" id="btn-submit-reset" class="btn btn--primary btn--block btn--lg" style="display: flex; justify-content: center; align-items: center; gap: 8px;">
          <span>Reset Password &amp; Sign In</span>
          <?= icon('arrow-right') ?>
        </button>
      </div>

      <div class="auth-footer" style="margin-top: var(--s-5); display: flex; justify-content: space-between; align-items: center; font-size: 0.9rem;">
        <a href="<?= url('/login') ?>" style="color: var(--brand-600); text-decoration: none;">&larr; Return to Sign In</a>
        <a href="<?= url('/forgot-password') ?>" style="color: var(--text-3); text-decoration: none;">Request new link</a>
      </div>
    </form>
  </div>
</div>

<script>
(function() {
  'use strict';

  // 1. Supabase Implicit Grant & Query Parameter Handler
  const hiddenToken = document.getElementById('hidden-token');
  const hiddenAccessToken = document.getElementById('hidden-access-token');
  const hiddenTokenHash = document.getElementById('hidden-token-hash');
  const hiddenCode = document.getElementById('hidden-code');
  const errorBox = document.getElementById('reset-error-box');
  const errorMessage = document.getElementById('reset-error-message');
  const tokenMissingBanner = document.getElementById('token-missing-banner');
  const resetForm = document.getElementById('reset-password-form');

  // Check URL Hash (#access_token=... or #error=...)
  const hash = window.location.hash.startsWith('#') ? window.location.hash.substring(1) : window.location.hash;
  const hashParams = new URLSearchParams(hash);
  const hashAccessToken = hashParams.get('access_token');
  const hashError = hashParams.get('error');
  const hashErrorDescription = hashParams.get('error_description');

  // Check Query String (?code=... or ?token=... or ?error=...)
  const queryParams = new URLSearchParams(window.location.search);
  const queryCode = queryParams.get('code');
  const queryToken = queryParams.get('token') || queryParams.get('token_hash');
  const queryError = queryParams.get('error');
  const queryErrorDescription = queryParams.get('error_description');

  // Handle Supabase error callback
  if (hashError || queryError) {
    const rawDesc = hashErrorDescription || queryErrorDescription || 'The password reset link is invalid or has expired.';
    const cleanDesc = decodeURIComponent(rawDesc.replace(/\+/g, ' '));
    if (errorMessage && errorBox) {
      errorMessage.textContent = cleanDesc + ' Please request a fresh recovery email.';
      errorBox.style.display = 'block';
    }
  }

  // Populate access token from hash fragment if present
  if (hashAccessToken) {
    if (hiddenAccessToken) hiddenAccessToken.value = hashAccessToken;
    if (hiddenToken && !hiddenToken.value) hiddenToken.value = hashAccessToken;
    // Remove the hash fragment from the browser URL for security
    if (window.history && window.history.replaceState) {
      window.history.replaceState(null, '', window.location.pathname + (window.location.search || ''));
    }
  }

  // Populate code from query param
  if (queryCode && hiddenCode && !hiddenCode.value) {
    hiddenCode.value = queryCode;
  }

  // Populate token hash from query param
  if (queryToken && hiddenTokenHash && !hiddenTokenHash.value) {
    hiddenTokenHash.value = queryToken;
    if (hiddenToken && !hiddenToken.value) hiddenToken.value = queryToken;
  }

  // If no credentials anywhere (neither PHP server rendered token, nor hash token, nor query code)
  const hasCredential = (hiddenAccessToken && hiddenAccessToken.value)
    || (hiddenToken && hiddenToken.value)
    || (hiddenTokenHash && hiddenTokenHash.value)
    || (hiddenCode && hiddenCode.value);

  if (!hasCredential && (!hashError && !queryError)) {
    // Only show informational warning if no explicit error is displayed
    if (tokenMissingBanner) {
      tokenMissingBanner.style.display = 'block';
    }
  }

  // 2. Real-time Password Strength Validation
  const newPasswordInput = document.getElementById('new-password');
  const confirmPasswordInput = document.getElementById('confirm-new-password');
  const strengthMeter = document.getElementById('password-strength-meter');
  const strengthText = document.getElementById('strength-text');
  const matchStatus = document.getElementById('match-status');

  const reqLen = document.getElementById('req-len');
  const reqUpper = document.getElementById('req-upper');
  const reqLower = document.getElementById('req-lower');
  const reqNum = document.getElementById('req-num');
  const reqSpecial = document.getElementById('req-special');

  function updateReq(el, met) {
    if (!el) return;
    const dot = el.querySelector('.req-dot');
    if (met) {
      el.style.color = 'var(--text-1)';
      el.style.fontWeight = '500';
      if (dot) dot.style.background = '#16a34a'; // green
    } else {
      el.style.color = 'var(--text-3)';
      el.style.fontWeight = 'normal';
      if (dot) dot.style.background = '#9ca3af'; // gray
    }
  }

  function evaluateStrength(pwd) {
    const hasLen = pwd.length >= 8;
    const hasUpper = /[A-Z]/.test(pwd);
    const hasLower = /[a-z]/.test(pwd);
    const hasNum = /[0-9]/.test(pwd);
    const hasSpecial = /[^A-Za-z0-9]/.test(pwd);

    updateReq(reqLen, hasLen);
    updateReq(reqUpper, hasUpper);
    updateReq(reqLower, hasLower);
    updateReq(reqNum, hasNum);
    updateReq(reqSpecial, hasSpecial);

    if (!pwd) {
      return { score: 0, label: 'Minimum 8 characters', color: '#e5e7eb' };
    }

    let passedCount = 0;
    if (hasLen) passedCount++;
    if (hasUpper) passedCount++;
    if (hasLower) passedCount++;
    if (hasNum) passedCount++;
    if (hasSpecial) passedCount++;

    if (pwd.length < 8) {
      return { score: 1, label: 'Weak (too short)', color: '#dc2626' };
    }

    if (passedCount <= 2) {
      return { score: 1, label: 'Weak', color: '#dc2626' };
    } else if (passedCount === 3) {
      return { score: 2, label: 'Fair', color: '#d97706' };
    } else if (passedCount === 4) {
      return { score: 3, label: 'Good', color: '#0284c7' };
    } else {
      return { score: 4, label: 'Strong', color: '#16a34a' };
    }
  }

  function renderStrength() {
    if (!newPasswordInput || !strengthMeter) return;
    const pwd = newPasswordInput.value;
    const result = evaluateStrength(pwd);
    const bars = strengthMeter.querySelectorAll('.strength-bar');

    bars.forEach((bar, idx) => {
      if (pwd.length === 0) {
        bar.style.background = '#e5e7eb';
      } else if (idx < result.score) {
        bar.style.background = result.color;
      } else {
        bar.style.background = '#e5e7eb';
      }
    });

    if (strengthText) {
      strengthText.textContent = result.label;
      strengthText.style.color = pwd.length > 0 ? result.color : 'var(--brand-500)';
    }

    checkMatch();
  }

  function checkMatch() {
    if (!confirmPasswordInput || !newPasswordInput || !matchStatus) return;
    const p1 = newPasswordInput.value;
    const p2 = confirmPasswordInput.value;

    if (!p2) {
      matchStatus.textContent = '';
      return;
    }

    if (p1 === p2) {
      matchStatus.textContent = 'Passwords match';
      matchStatus.style.color = '#16a34a';
    } else {
      matchStatus.textContent = 'Passwords do not match';
      matchStatus.style.color = '#dc2626';
    }
  }

  if (newPasswordInput) {
    newPasswordInput.addEventListener('input', renderStrength);
  }

  if (confirmPasswordInput) {
    confirmPasswordInput.addEventListener('input', checkMatch);
  }

  // 3. Form Submit Feedback
  if (resetForm) {
    resetForm.addEventListener('submit', function(e) {
      const submitBtn = document.getElementById('btn-submit-reset');
      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span>Updating Password...</span>';
      }
    });
  }
})();
</script>
