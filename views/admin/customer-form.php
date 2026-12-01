<?php
declare(strict_types=1);

$customer = $customer ?? null;
$errors = $errors ?? [];
$isEdit = !empty($customer['id']);
$selectedCountry = old('country_code', $customer['country_code'] ?? '+92');
$selectedStatus = old('account_status', !empty($customer['is_blocked']) ? 'blocked' : 'active');
?>

<div class="admin-page-container">
  <!-- Breadcrumb -->
  <div class="admin-breadcrumb">
    <a href="<?= url('/admin') ?>">Admin</a>
    <span class="sep">/</span>
    <a href="<?= url('/admin/customers') ?>">Customers</a>
    <span class="sep">/</span>
    <span class="current"><?= $isEdit ? 'Edit Customer' : 'New Customer' ?></span>
  </div>

  <!-- Header -->
  <div class="admin-header-row">
    <div>
      <h1 class="admin-title"><?= $isEdit ? 'Edit Customer — ' . e($customer['full_name'] ?: 'Customer') : 'Add Customer Account' ?></h1>
      <p class="admin-subtitle">Manage customer identity, contact information, and storefront account access.</p>
    </div>
    <div class="admin-header-actions">
      <a href="<?= url('/admin/customers') ?>" class="btn-admin-ghost">
        <?= icon('arrow-left') ?>
        <span>Back to Customers</span>
      </a>
    </div>
  </div>

  <?php if (!empty($errors['general'])): ?>
    <div class="alert alert--error" style="margin-bottom: var(--s-4);">
      <span><?= e($errors['general']) ?></span>
    </div>
  <?php endif; ?>

  <form
    action="<?= $isEdit ? url('/admin/customers/' . ea($customer['id'])) : url('/admin/customers') ?>"
    method="POST"
    class="admin-editor-layout"
    style="max-width: 900px;"
    novalidate
  >
    <?= csrf_field() ?>

    <div class="admin-editor-main" style="flex: 1;">
      <div class="admin-card">
        <h2 class="card-section-title">Customer Profile</h2>
        <p class="card-section-desc">Identity and storefront contact details for this customer.</p>

        <div class="form-group">
          <label for="cust-name" class="admin-label">
            <span>Full Name <span class="required">*</span></span>
            <span class="text-xs text-slate-400 font-normal">(Alphabets only)</span>
          </label>
          <div class="admin-input-icon-wrap">
            <span class="icon-left"><?= icon('user') ?></span>
            <input
              type="text"
              id="cust-name"
              name="full_name"
              class="admin-input admin-input--iconed"
              value="<?= ea(old('full_name', $customer['full_name'] ?? '')) ?>"
              required
              data-alpha-only="true"
              pattern="[A-Za-z\s\-']+"
              placeholder="Jane Doe"
            >
          </div>
          <?php if (!empty($errors['full_name'])): ?>
            <span class="admin-field-error"><?= e($errors['full_name']) ?></span>
          <?php endif; ?>
        </div>

        <div class="form-grid-2">
          <div class="form-group">
            <label for="cust-username" class="admin-label">Username <span class="required">*</span></label>
            <div class="admin-input-icon-wrap">
              <span class="icon-left"><?= icon('at-sign') ?></span>
              <input
                type="text"
                id="cust-username"
                name="username"
                class="admin-input admin-input--iconed"
                value="<?= ea(old('username', $customer['username'] ?? '')) ?>"
                required
                pattern="[A-Za-z0-9_]{3,30}"
                placeholder="janedoe99"
              >
            </div>
            <?php if (!empty($errors['username'])): ?>
              <span class="admin-field-error"><?= e($errors['username']) ?></span>
            <?php endif; ?>
          </div>

          <?php if ($isEdit): ?>
            <div class="form-group">
              <label for="cust-status" class="admin-label">Account Status</label>
              <select id="cust-status" name="account_status" class="admin-select">
                <option value="active" <?= $selectedStatus === 'active' ? 'selected' : '' ?>>Active (Allowed to Sign In)</option>
                <option value="blocked" <?= $selectedStatus === 'blocked' ? 'selected' : '' ?>>Blocked (Suspended)</option>
              </select>
            </div>
          <?php endif; ?>
        </div>

        <div class="form-group">
          <label for="cust-email" class="admin-label">Email Address <span class="required">*</span></label>
          <div class="admin-input-icon-wrap">
            <span class="icon-left"><?= icon('mail') ?></span>
            <input
              type="email"
              id="cust-email"
              name="email"
              class="admin-input admin-input--iconed"
              value="<?= ea(old('email', $customer['email'] ?? '')) ?>"
              <?= $isEdit ? 'readonly style="background: #f1f5f9; cursor: not-allowed;"' : 'required' ?>
              placeholder="customer@example.com"
            >
          </div>
          <?php if (!empty($errors['email'])): ?>
            <span class="admin-field-error"><?= e($errors['email']) ?></span>
          <?php elseif ($isEdit): ?>
            <span class="admin-help-text">Email address is bound to Supabase Auth identity and cannot be altered directly.</span>
          <?php endif; ?>
        </div>

        <div class="form-group" style="margin-bottom: 0;">
          <label for="cust-phone" class="admin-label">
            <span>Phone Number</span>
            <span class="text-xs text-slate-400 font-normal">(Country code + 11 digits)</span>
          </label>
          <div class="form-grid-2">
            <select name="country_code" id="cust-country-code" class="admin-select" aria-label="Country Code">
              <option value="+92" <?= $selectedCountry === '+92' ? 'selected' : '' ?>>+92 (PK)</option>
              <option value="+1" <?= $selectedCountry === '+1' ? 'selected' : '' ?>>+1 (US/CA)</option>
              <option value="+44" <?= $selectedCountry === '+44' ? 'selected' : '' ?>>+44 (UK)</option>
              <option value="+971" <?= $selectedCountry === '+971' ? 'selected' : '' ?>>+971 (AE)</option>
              <option value="+966" <?= $selectedCountry === '+966' ? 'selected' : '' ?>>+966 (SA)</option>
              <option value="+91" <?= $selectedCountry === '+91' ? 'selected' : '' ?>>+91 (IN)</option>
              <option value="+61" <?= $selectedCountry === '+61' ? 'selected' : '' ?>>+61 (AU)</option>
            </select>
            <div class="admin-input-icon-wrap">
              <span class="icon-left"><?= icon('phone') ?></span>
              <input
                type="tel"
                id="cust-phone"
                name="phone"
                class="admin-input admin-input--iconed"
                value="<?= ea(old('phone', $customer['phone'] ?? '')) ?>"
                data-phone-11="true"
                maxlength="11"
                pattern="[0-9]{11}"
                placeholder="03001234567"
              >
            </div>
          </div>
          <?php if (!empty($errors['phone'])): ?>
            <span class="admin-field-error"><?= e($errors['phone']) ?></span>
          <?php endif; ?>
        </div>
      </div>

      <div class="admin-card">
        <h2 class="card-section-title"><?= $isEdit ? 'Reset Customer Password (Optional)' : 'Password & Security' ?></h2>
        <p class="card-section-desc"><?= $isEdit ? 'Leave blank to keep the existing password.' : 'Set a strong initial password (min 8 chars, letter, number, symbol).' ?></p>

        <div class="form-group" style="margin-bottom: 0;">
          <label for="cust-password" class="admin-label">
            <span><?= $isEdit ? 'New Password' : 'Password <span class="required">*</span>' ?></span>
          </label>
          <div class="password-input-wrap">
            <input
              type="password"
              id="cust-password"
              name="password"
              class="admin-input"
              <?= $isEdit ? '' : 'required' ?>
              autocomplete="new-password"
              placeholder="<?= $isEdit ? 'Enter only if replacing current password' : 'Minimum 8 characters' ?>"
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
          <?php if (!empty($errors['password'])): ?>
            <span class="admin-field-error"><?= e($errors['password']) ?></span>
          <?php endif; ?>
        </div>
      </div>

      <div class="admin-card" style="display: flex; flex-wrap: wrap; gap: var(--s-3); align-items: center;">
        <button type="submit" class="btn-admin-primary">
          <?= icon('check') ?>
          <span><?= $isEdit ? 'Save Customer Changes' : 'Create Customer Account' ?></span>
        </button>
        <a href="<?= url('/admin/customers') ?>" class="btn-admin-ghost">Cancel</a>
      </div>
    </div>
  </form>
</div>
