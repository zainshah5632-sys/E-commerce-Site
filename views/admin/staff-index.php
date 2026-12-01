<?php
declare(strict_types=1);

use App\Core\RolePermissions;

$staff = $staff ?? [];
$total = $total ?? 0;
$page = $page ?? 1;
$pages = $pages ?? 1;
$filters = $filters ?? [];
$currentUserId = $currentUserId ?? '';
$stats = $stats ?? ['total' => count($staff), 'admins' => 0, 'limited_staff' => 0, 'blocked' => 0];
?>

<div class="admin-page-container">
  <!-- Breadcrumb -->
  <div class="admin-breadcrumb">
    <a href="<?= url('/admin') ?>">Admin</a>
    <span class="sep">/</span>
    <span class="current">Staff &amp; Access Control</span>
  </div>

  <!-- Page Header -->
  <div class="admin-header-row">
    <div>
      <h1 class="admin-title">Staff &amp; Permissions</h1>
      <p class="admin-subtitle">Manage administrators, store managers, support specialists, and backend module clearance.</p>
    </div>
    <div class="admin-header-actions">
      <a href="<?= url('/admin/staff/new') ?>" class="btn-admin-primary">
        <?= icon('user-plus') ?>
        <span>Add Staff Member</span>
      </a>
    </div>
  </div>

  <!-- Independent Staff Statistics -->
  <div class="admin-stats-strip">
    <div class="stat-chip">
      <span class="label">Total Staff</span>
      <span class="val"><?= (int)$stats['total'] ?></span>
    </div>
    <div class="stat-divider"></div>
    <div class="stat-chip">
      <span class="label">Admins &amp; Super Admins</span>
      <span class="val text-indigo"><?= (int)$stats['admins'] ?></span>
    </div>
    <div class="stat-divider"></div>
    <div class="stat-chip">
      <span class="label">Managers &amp; Support</span>
      <span class="val text-emerald"><?= (int)$stats['limited_staff'] ?></span>
    </div>
    <div class="stat-divider"></div>
    <div class="stat-chip">
      <span class="label">Blocked Staff</span>
      <span class="val <?= (int)$stats['blocked'] > 0 ? 'text-danger' : '' ?>"><?= (int)$stats['blocked'] ?></span>
    </div>
  </div>

  <!-- Search & Filters Card -->
  <div class="admin-card filter-card">
    <form action="<?= url('/admin/staff') ?>" method="GET" class="filter-form">
      <div class="filter-input-wrap">
        <span class="search-icon"><?= icon('search') ?></span>
        <input
          type="search"
          name="q"
          value="<?= ea($filters['q'] ?? '') ?>"
          placeholder="Search staff name, email, or @username..."
          class="admin-input admin-input--search"
        >
      </div>

      <div class="filter-select-wrap">
        <select name="staff_role" class="admin-select" onchange="this.form.submit()">
          <option value="">All Staff Roles</option>
          <?php foreach (RolePermissions::STAFF_ROLES as $rKey => $rLabel): ?>
            <option value="<?= ea($rKey) ?>" <?= ($filters['staff_role'] ?? '') === $rKey ? 'selected' : '' ?>>
              <?= e($rLabel) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="filter-select-wrap">
        <select name="status" class="admin-select" onchange="this.form.submit()">
          <option value="">All Statuses</option>
          <option value="active" <?= ($filters['status'] ?? '') === 'active' ? 'selected' : '' ?>>Active Only</option>
          <option value="blocked" <?= ($filters['status'] ?? '') === 'blocked' ? 'selected' : '' ?>>Blocked Only</option>
        </select>
      </div>

      <button type="submit" class="btn-admin-secondary">
        <?= icon('filter') ?>
        <span>Filter</span>
      </button>

      <?php if (!empty($filters['q']) || !empty($filters['staff_role']) || !empty($filters['status'])): ?>
        <a href="<?= url('/admin/staff') ?>" class="btn-admin-ghost">Clear Filters</a>
      <?php endif; ?>
    </form>
  </div>

  <!-- Staff Table Card -->
  <div class="admin-card table-card">
    <div class="admin-table-responsive">
      <table class="admin-table admin-table--cards">
        <thead>
          <tr>
            <th>Staff Member</th>
            <th>Email &amp; Phone</th>
            <th>Staff Role</th>
            <th>Access Permissions</th>
            <th>Status</th>
            <th style="text-align: right; min-width: 240px;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($staff)): ?>
            <tr>
              <td colspan="6" class="empty-table-cell">
                <div class="empty-state-wrap">
                  <div class="empty-state-icon"><?= icon('shield') ?></div>
                  <h3>No staff accounts found</h3>
                  <p>Adjust your search filters or invite a new staff administrator.</p>
                  <a href="<?= url('/admin/staff/new') ?>" class="btn-admin-primary btn-admin-sm">
                    <?= icon('user-plus') ?>
                    <span>Add Staff Member</span>
                  </a>
                </div>
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($staff as $s): ?>
              <?php
                $initial = strtoupper(substr($s['full_name'] ?: ($s['username'] ?: 'S'), 0, 1));
                $staffRole = (string)($s['staff_role'] ?? 'super_admin');
                $roleLabel = (string)($s['staff_role_label'] ?? RolePermissions::roleLabel($staffRole));
                $perms = is_array($s['permissions'] ?? null) ? $s['permissions'] : [];
                $isBlocked = !empty($s['is_blocked']);
                $isSelf = ($s['id'] ?? '') === $currentUserId;
                $roleBadgeClass = match ($staffRole) {
                    'manager' => 'admin-role-badge--manager',
                    'support' => 'admin-role-badge--support',
                    default   => 'admin-role-badge--admin',
                };
              ?>
              <tr class="admin-table-row">
                <td data-label="Staff Member">
                  <div class="user-cell-wrap">
                    <div class="user-avatar-badge user-avatar-badge--admin">
                      <?= e($initial) ?>
                    </div>
                    <div style="min-width: 0;">
                      <div class="font-semibold text-slate-900" style="overflow-wrap: anywhere;">
                        <?= e($s['full_name'] ?: 'Staff Member') ?>
                        <?php if ($isSelf): ?>
                          <span class="admin-perm-tag" style="margin-left: 4px;">You</span>
                        <?php endif; ?>
                      </div>
                      <div class="text-xs text-slate-500">@<?= e($s['username'] ?: 'staff') ?></div>
                    </div>
                  </div>
                </td>
                <td data-label="Contact">
                  <div style="min-width: 0;">
                    <div class="user-email-text"><?= e($s['email'] ?? '—') ?></div>
                    <?php if (!empty($s['phone'])): ?>
                      <div class="text-xs text-slate-500"><?= e($s['country_code'] ?? '+92') ?> <?= e($s['phone']) ?></div>
                    <?php endif; ?>
                  </div>
                </td>
                <td data-label="Role">
                  <span class="admin-role-badge <?= $roleBadgeClass ?>">
                    <?= icon('shield', 14) ?>
                    <span><?= e($roleLabel) ?></span>
                  </span>
                </td>
                <td data-label="Permissions">
                  <?php if ($staffRole === 'super_admin' || count($perms) >= count(RolePermissions::MODULES)): ?>
                    <span class="admin-perm-tag">Full Console Access</span>
                  <?php else: ?>
                    <div class="admin-perm-tags">
                      <?php foreach ($perms as $p): ?>
                        <span class="admin-perm-tag"><?= e($p) ?></span>
                      <?php endforeach; ?>
                    </div>
                  <?php endif; ?>
                </td>
                <td data-label="Status">
                  <?php if ($isBlocked): ?>
                    <span class="admin-account-badge admin-account-badge--blocked">Blocked</span>
                  <?php else: ?>
                    <span class="admin-account-badge admin-account-badge--active">Active</span>
                  <?php endif; ?>
                </td>
                <td data-label="Actions" class="admin-actions-cell" style="text-align: right;">
                  <div class="admin-row-actions">
                    <a href="<?= url('/admin/staff/' . ea($s['id']) . '/edit') ?>" class="btn-admin-secondary btn-admin-sm">
                      <?= icon('pencil', 14) ?>
                      <span>Edit &amp; Permissions</span>
                    </a>
                    <?php if (!$isSelf): ?>
                      <form action="<?= url('/admin/staff/' . ea($s['id']) . '/block') ?>" method="POST" style="display:inline;" onsubmit="return confirm('<?= $isBlocked ? 'Restore' : 'Block' ?> staff account <?= ea($s['full_name'] ?: $s['email']) ?>?');">
                        <?= csrf_field() ?>
                        <button
                          type="submit"
                          class="btn-admin-secondary btn-admin-sm"
                          style="<?= $isBlocked ? 'color: #047857; border-color: #6ee7b7;' : 'color: #b45309; border-color: #fcd34d;' ?>"
                        >
                          <span><?= $isBlocked ? 'Unblock' : 'Block' ?></span>
                        </button>
                      </form>
                      <form action="<?= url('/admin/staff/' . ea($s['id']) . '/delete') ?>" method="POST" style="display:inline;" onsubmit="return confirm('Permanently delete staff account <?= ea($s['full_name'] ?: $s['email']) ?>? This cannot be undone.');">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn-admin-secondary btn-admin-sm" style="color: #dc2626; border-color: #fca5a5;">
                          <?= icon('trash', 14) ?>
                          <span>Delete</span>
                        </button>
                      </form>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <?php if ($pages > 1): ?>
      <div class="admin-table-footer">
        <?php require dirname(__DIR__) . '/partials/pagination.php'; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
