<?php
declare(strict_types=1);

use App\Core\RolePermissions;

$member = $member ?? null;
$errors = $errors ?? [];
$currentUserId = $currentUserId ?? '';
$isEdit = !empty($member['id']);
$isSelf = $isEdit && (($member['id'] ?? '') === $currentUserId);
$selectedCountry = old('country_code', $member['country_code'] ?? '+92');
$selectedRole = old('staff_role', $member['staff_role'] ?? 'manager');
$selectedStatus = old('account_status', !empty($member['is_blocked']) ? 'blocked' : 'active');
$selectedPerms = old('permissions', $member['permissions'] ?? RolePermissions::ROLE_DEFAULTS[$selectedRole] ?? ['dashboard']);
if (!is_array($selectedPerms)) {
    $selectedPerms = RolePermissions::normalizePermissions($selectedRole, null);
}
?>

<div class="admin-page-container">
  <!-- Breadcrumb -->
  <div class="admin-breadcrumb">
    <a href="<?= url('/admin') ?>">Admin</a>
    <span class="sep">/</span>
    <a href="<?= url('/admin/staff') ?>">Staff</a>
    <span class="sep">/</span>
    <span class="current"><?= $isEdit ? 'Edit Staff Member' : 'New Staff Member' ?></span>
  </div>

  <!-- Header -->
  <div class="admin-header-row">
    <div>
      <h1 class="admin-title"><?= $isEdit ? 'Edit Staff — ' . e($member['full_name'] ?: 'Staff Member') : 'Add Staff Member' ?></h1>
      <p class="admin-subtitle">Configure staff credentials, operational role, and granular backend module permissions.</p>
    </div>
    <div class="admin-header-actions">
      <a href="<?= url('/admin/staff') ?>" class="btn-admin-ghost">
        <?= icon('arrow-left') ?>
        <span>Back to Staff</span>
      </a>
    </div>
  </div>

  <?php if (!empty($errors['general'])): ?>
    <div class="alert alert--error" style="margin-bottom: var(--s-4);">
      <span><?= e($errors['general']) ?></span>
    </div>
  <?php endif; ?>

  <form
    action="<?= $isEdit ? url('/admin/staff/' . ea($member['id'])) : url('/admin/staff') ?>"
    method="POST"
    class="admin-editor-layout"
    style="max-width: 960px;"
    novalidate
  >
    <?= csrf_field() ?>

    <div class="admin-editor-main" style="flex: 1;">
      <div class="admin-card">
        <h2 class="card-section-title">Staff Identity &amp; Role</h2>
        <p class="card-section-desc">Account identity and administrative tier.</p>

        <div class="form-group">
          <label for="staff-name" class="admin-label">
            <span>Full Name <span class="required">*</span></span>
            <span class="text-xs text-slate-400 font-normal">(Alphabets only)</span>
          </label>
          <div class="admin-input-icon-wrap">
            <span class="icon-left"><?= icon('user') ?></span>
            <input
              type="text"
              id="staff-name"
              name="full_name"
              class="admin-input admin-input--iconed"
              value="<?= ea(old('full_name', $member['full_name'] ?? '')) ?>"
              required
              data-alpha-only="true"
              pattern="[A-Za-z\s\-']+"
              placeholder="Alex Mercer"
            >
          </div>
          <?php if (!empty($errors['full_name'])): ?>
            <span class="admin-field-error"><?= e($errors['full_name']) ?></span>
          <?php endif; ?>
        </div>

        <div class="form-grid-2">
          <div class="form-group">
            <label for="staff-username" class="admin-label">Username <span class="required">*</span></label>
            <div class="admin-input-icon-wrap">
              <span class="icon-left"><?= icon('at-sign') ?></span>
              <input
                type="text"
                id="staff-username"
                name="username"
                class="admin-input admin-input--iconed"
                value="<?= ea(old('username', $member['username'] ?? '')) ?>"
                required
                pattern="[A-Za-z0-9_]{3,30}"
                placeholder="alex_manager"
              >
            </div>
            <?php if (!empty($errors['username'])): ?>
              <span class="admin-field-error"><?= e($errors['username']) ?></span>
            <?php endif; ?>
          </div>

          <div class="form-group">
            <label for="staff-role-select" class="admin-label">Staff Role <span class="required">*</span></label>
            <select id="staff-role-select" name="staff_role" class="admin-select">
              <?php foreach (RolePermissions::STAFF_ROLES as $rKey => $rLabel): ?>
                <option value="<?= ea($rKey) ?>" <?= $selectedRole === $rKey ? 'selected' : '' ?>>
                  <?= e($rLabel) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <?php if ($isEdit): ?>
          <div class="form-group">
            <label for="staff-status" class="admin-label">Access Status</label>
            <select id="staff-status" name="account_status" class="admin-select" <?= $isSelf ? 'disabled' : '' ?>>
              <option value="active" <?= $selectedStatus === 'active' ? 'selected' : '' ?>>Active (Can Access Admin Console)</option>
              <option value="blocked" <?= $selectedStatus === 'blocked' ? 'selected' : '' ?>>Blocked (Suspended)</option>
            </select>
            <?php if ($isSelf): ?>
              <input type="hidden" name="account_status" value="active">
              <span class="admin-help-text">Your own active session cannot be blocked.</span>
            <?php endif; ?>
          </div>
        <?php endif; ?>

        <div class="form-group">
          <label for="staff-email" class="admin-label">Email Address <span class="required">*</span></label>
          <div class="admin-input-icon-wrap">
            <span class="icon-left"><?= icon('mail') ?></span>
            <input
              type="email"
              id="staff-email"
              name="email"
              class="admin-input admin-input--iconed"
              value="<?= ea(old('email', $member['email'] ?? '')) ?>"
              <?= $isEdit ? 'readonly style="background: #f1f5f9; cursor: not-allowed;"' : 'required' ?>
              placeholder="staff@glasscart.com"
            >
          </div>
          <?php if (!empty($errors['email'])): ?>
            <span class="admin-field-error"><?= e($errors['email']) ?></span>
          <?php elseif ($isEdit): ?>
            <span class="admin-help-text">Email address is bound to Supabase Auth identity and cannot be edited directly.</span>
          <?php endif; ?>
        </div>

        <div class="form-group" style="margin-bottom: 0;">
          <label for="staff-phone" class="admin-label">Phone Number <span class="text-xs text-slate-400 font-normal">(Country code + 11 digits)</span></label>
          <div class="form-grid-2">
            <select name="country_code" id="staff-country-code" class="admin-select" aria-label="Country Code">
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
                id="staff-phone"
                name="phone"
                class="admin-input admin-input--iconed"
                value="<?= ea(old('phone', $member['phone'] ?? '')) ?>"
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

      <!-- Module Access Permissions Card -->
      <div class="admin-card">
        <h2 class="card-section-title">Backend Module Permissions</h2>
        <p class="card-section-desc">Enforced directly by server middleware on every Admin route. Super Admin always retains unrestricted access.</p>

        <div class="admin-perm-grid" id="staff-permissions-grid">
          <?php foreach (RolePermissions::MODULES as $modKey => $modLabel): ?>
            <?php
              $checked = in_array($modKey, $selectedPerms, true) || $modKey === 'dashboard';
              $locked = ($modKey === 'dashboard') || ($isSelf && $modKey === 'staff');
            ?>
            <label class="admin-perm-option">
              <input
                type="checkbox"
                name="permissions[]"
                value="<?= ea($modKey) ?>"
                <?= $checked ? 'checked' : '' ?>
                <?= $locked ? 'onclick="return false;"' : '' ?>
              >
              <span>
                <strong><?= e($modLabel) ?></strong>
                <span class="text-xs text-slate-500" style="display:block;">Module: <code><?= e($modKey) ?></code></span>
              </span>
            </label>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Password Card -->
      <div class="admin-card">
        <h2 class="card-section-title"><?= $isEdit ? 'Reset Staff Password (Optional)' : 'Password & Security' ?></h2>
        <p class="card-section-desc"><?= $isEdit ? 'Leave blank to preserve the existing password.' : 'Enter a strong initial password (min 8 chars, letter, number, symbol).' ?></p>

        <div class="form-group" style="margin-bottom: 0;">
          <label for="staff-password" class="admin-label">
            <span><?= $isEdit ? 'New Password' : 'Password <span class="required">*</span>' ?></span>
          </label>
          <div class="password-input-wrap">
            <input
              type="password"
              id="staff-password"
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
          <span><?= $isEdit ? 'Save Staff & Permissions' : 'Create Staff Account' ?></span>
        </button>
        <a href="<?= url('/admin/staff') ?>" class="btn-admin-ghost">Cancel</a>
      </div>
    </div>
  </form>
</div>

<script>
  document.addEventListener('DOMContentLoaded', function() {
    var roleSelect = document.getElementById('staff-role-select');
    var roleDefaults = <?= json_encode(RolePermissions::ROLE_DEFAULTS) ?>;
    if (roleSelect) {
      roleSelect.addEventListener('change', function() {
        var defs = roleDefaults[roleSelect.value] || ['dashboard'];
        document.querySelectorAll('#staff-permissions-grid input[type="checkbox"]').forEach(function(cb) {
          if (cb.getAttribute('onclick')) return;
          cb.checked = defs.indexOf(cb.value) !== -1;
        });
      });
    }
  });
</script>
