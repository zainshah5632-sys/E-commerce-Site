<?php
declare(strict_types=1);

$errors = $errors ?? [];
$success = $success ?? false;
?>
<div class="container auth-wrapper">
  <div class="auth-card glass--strong">
    <div class="auth-header">
      <div style="display: inline-flex; padding: var(--s-3); border-radius: var(--r-pill); background: var(--grad-brand-soft); margin-bottom: var(--s-3); color: var(--brand-600);">
        <?= icon('shield') ?>
      </div>
      <h1>Reset Password</h1>
      <p>Enter your account email address to receive password recovery instructions.</p>
    </div>

    <?php if ($success): ?>
      <div class="alert alert--success glass--strong" style="margin-bottom: var(--s-5); display: flex; flex-direction: column; gap: 8px;">
        <span style="font-weight: 600;">Recovery link dispatched!</span>
        <span style="font-size: 0.92rem; line-height: 1.5;">If an account exists for that email, recovery instructions have been sent. Please check your inbox (and spam or junk folder).</span>
        <span style="font-size: 0.85rem; color: var(--text-2); margin-top: 4px;">Click the button in your email to securely choose a new password. Recovery links expire in 1 hour.</span>
      </div>
      <div style="display: flex; flex-direction: column; gap: 10px; margin-top: var(--s-4);">
        <a href="<?= url('/reset-password' . (!empty($email) ? '?email=' . urlencode($email) : '')) ?>" class="btn btn--primary btn--block btn--lg">Enter New Password / Code &rarr;</a>
        <a href="<?= url('/login') ?>" class="btn btn--outline btn--block">Return to Sign In</a>
        <a href="<?= url('/forgot-password') ?>" class="btn btn--ghost btn--block btn--sm" style="text-align: center; color: var(--text-3); text-decoration: none;">Try another email address</a>
      </div>
    <?php else: ?>
      <?php if (!empty($errors['email'])): ?>
        <div class="alert alert--error glass--strong">
          <span><?= e($errors['email']) ?></span>
        </div>
      <?php endif; ?>

      <form action="<?= url('/forgot-password') ?>" method="POST" novalidate>
        <?= csrf_field() ?>

        <div class="form-group">
          <label for="reset-email" class="form-label">Email Address</label>
          <div class="input-with-icon-wrap">
            <span class="input-icon-left"><?= icon('at-sign') ?></span>
            <input
              type="email"
              id="reset-email"
              name="email"
              class="form-input form-input--with-icon"
              value="<?= ea(old('email')) ?>"
              required
              autocomplete="email"
              placeholder="you@example.com"
              autofocus
            >
          </div>
        </div>

        <div style="margin-top: var(--s-5);">
          <button type="submit" class="btn btn--primary btn--block btn--lg">
            <span>Send Recovery Instructions</span>
            <?= icon('arrow-right') ?>
          </button>
        </div>
      </form>

      <div class="auth-footer">
        Remember your password?
        <a href="<?= url('/login') ?>">Sign In</a>
      </div>
    <?php endif; ?>
  </div>
</div>
