<?php
declare(strict_types=1);

$customers = $customers ?? [];
$total = $total ?? 0;
$page = $page ?? 1;
$pages = $pages ?? 1;
$filters = $filters ?? [];
$stats = $stats ?? ['total' => count($customers), 'active' => 0, 'blocked' => 0];
?>

<div class="admin-page-container">
  <!-- Breadcrumb -->
  <div class="admin-breadcrumb">
    <a href="<?= url('/admin') ?>">Admin</a>
    <span class="sep">/</span>
    <span class="current">Customers</span>
  </div>

  <!-- Page Header -->
  <div class="admin-header-row">
    <div>
      <h1 class="admin-title">Customer Accounts</h1>
      <p class="admin-subtitle">View, search, add, edit, block, or remove registered storefront customers.</p>
    </div>
    <div class="admin-header-actions">
      <a href="<?= url('/admin/customers/new') ?>" class="btn-admin-primary">
        <?= icon('user-plus') ?>
        <span>Add Customer</span>
      </a>
    </div>
  </div>

  <!-- Independent Customer Statistics -->
  <div class="admin-stats-strip">
    <div class="stat-chip">
      <span class="label">Total Customers</span>
      <span class="val"><?= (int)$stats['total'] ?></span>
    </div>
    <div class="stat-divider"></div>
    <div class="stat-chip">
      <span class="label">Active Accounts</span>
      <span class="val text-emerald"><?= (int)$stats['active'] ?></span>
    </div>
    <div class="stat-divider"></div>
    <div class="stat-chip">
      <span class="label">Blocked Accounts</span>
      <span class="val <?= (int)$stats['blocked'] > 0 ? 'text-danger' : '' ?>"><?= (int)$stats['blocked'] ?></span>
    </div>
  </div>

  <!-- Search & Status Filter Card -->
  <div class="admin-card filter-card">
    <form action="<?= url('/admin/customers') ?>" method="GET" class="filter-form">
      <div class="filter-input-wrap">
        <span class="search-icon"><?= icon('search') ?></span>
        <input
          type="search"
          name="q"
          value="<?= ea($filters['q'] ?? '') ?>"
          placeholder="Search customer name, email, or @username..."
          class="admin-input admin-input--search"
        >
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

      <?php if (!empty($filters['q']) || !empty($filters['status'])): ?>
        <a href="<?= url('/admin/customers') ?>" class="btn-admin-ghost">Clear Filters</a>
      <?php endif; ?>
    </form>
  </div>

  <!-- Customers Table Card -->
  <div class="admin-card table-card">
    <div class="admin-table-responsive">
      <table class="admin-table admin-table--cards">
        <thead>
          <tr>
            <th>Customer / Handle</th>
            <th>Email Address</th>
            <th>Phone Contact</th>
            <th>Status</th>
            <th>Joined Date</th>
            <th style="text-align: right; min-width: 240px;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($customers)): ?>
            <tr>
              <td colspan="6" class="empty-table-cell">
                <div class="empty-state-wrap">
                  <div class="empty-state-icon"><?= icon('user') ?></div>
                  <h3>No customers found</h3>
                  <p>Try adjusting your search or filter criteria, or create a new customer account.</p>
                  <a href="<?= url('/admin/customers/new') ?>" class="btn-admin-primary btn-admin-sm">
                    <?= icon('user-plus') ?>
                    <span>Add Customer</span>
                  </a>
                </div>
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($customers as $c): ?>
              <?php
                $initial = strtoupper(substr($c['full_name'] ?: ($c['username'] ?: 'C'), 0, 1));
                $isBlocked = !empty($c['is_blocked']);
                $joinedTs = !empty($c['created_at']) ? strtotime((string)$c['created_at']) : false;
              ?>
              <tr class="admin-table-row">
                <td data-label="Customer">
                  <div class="user-cell-wrap">
                    <div class="user-avatar-badge">
                      <?= e($initial) ?>
                    </div>
                    <div style="min-width: 0;">
                      <div class="font-semibold text-slate-900" style="overflow-wrap: anywhere;"><?= e($c['full_name'] ?: 'Unnamed Customer') ?></div>
                      <div class="text-xs text-slate-500">@<?= e($c['username'] ?: 'no_handle') ?></div>
                    </div>
                  </div>
                </td>
                <td data-label="Email">
                  <span class="user-email-text">
                    <?= e($c['email'] ?? '—') ?>
                  </span>
                </td>
                <td data-label="Phone">
                  <?php if (!empty($c['phone'])): ?>
                    <span class="text-sm text-slate-700" style="white-space: nowrap;">
                      <?= e($c['country_code'] ?? '+92') ?> <?= e($c['phone']) ?>
                    </span>
                  <?php else: ?>
                    <span class="text-xs text-slate-400 italic">Not provided</span>
                  <?php endif; ?>
                </td>
                <td data-label="Status">
                  <?php if ($isBlocked): ?>
                    <span class="admin-account-badge admin-account-badge--blocked">Blocked</span>
                  <?php else: ?>
                    <span class="admin-account-badge admin-account-badge--active">Active</span>
                  <?php endif; ?>
                </td>
                <td data-label="Joined Date">
                  <span class="text-sm text-slate-600" style="white-space: nowrap;">
                    <?= $joinedTs ? e(date('M j, Y', $joinedTs)) : '—' ?>
                  </span>
                </td>
                <td data-label="Actions" class="admin-actions-cell" style="text-align: right;">
                  <div class="admin-row-actions">
                    <a href="<?= url('/admin/customers/' . ea($c['id']) . '/edit') ?>" class="btn-admin-secondary btn-admin-sm">
                      <?= icon('pencil', 14) ?>
                      <span>Edit</span>
                    </a>
                    <form action="<?= url('/admin/customers/' . ea($c['id']) . '/block') ?>" method="POST" style="display:inline;" onsubmit="return confirm('<?= $isBlocked ? 'Unblock' : 'Block' ?> customer <?= ea($c['full_name'] ?: $c['email']) ?>?');">
                      <?= csrf_field() ?>
                      <button
                        type="submit"
                        class="btn-admin-secondary btn-admin-sm"
                        style="<?= $isBlocked ? 'color: #047857; border-color: #6ee7b7;' : 'color: #b45309; border-color: #fcd34d;' ?>"
                      >
                        <?= icon('shield', 14) ?>
                        <span><?= $isBlocked ? 'Unblock' : 'Block' ?></span>
                      </button>
                    </form>
                    <form action="<?= url('/admin/customers/' . ea($c['id']) . '/delete') ?>" method="POST" style="display:inline;" onsubmit="return confirm('Permanently delete customer <?= ea($c['full_name'] ?: $c['email']) ?>? This cannot be undone.');">
                      <?= csrf_field() ?>
                      <button type="submit" class="btn-admin-secondary btn-admin-sm" style="color: #dc2626; border-color: #fca5a5;">
                        <?= icon('trash', 14) ?>
                        <span>Delete</span>
                      </button>
                    </form>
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
