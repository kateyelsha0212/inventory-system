<?php
$user    = currentUser();
$current = basename($_SERVER['PHP_SELF']);
?>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <div class="brand-icon"><i class="bi bi-shield-plus"></i></div>
    <div class="brand-text">
      <span class="brand-name">ABTC</span>
      <span class="brand-sub">Inventory System</span>
    </div>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section-label">Main</div>
    <a href="/inventory-system/dashboard.php"
       class="nav-item <?= $current === 'dashboard.php' ? 'active' : '' ?>"
       data-tooltip="Dashboard">
      <i class="bi bi-grid-1x2-fill nav-icon"></i>
      <span>Dashboard</span>
    </a>

    <div class="nav-section-label">Inventory</div>
    <a href="/inventory-system/inventory.php"
       class="nav-item <?= $current === 'inventory.php' ? 'active' : '' ?>"
       data-tooltip="Vaccines & Items">
      <i class="bi bi-box-seam nav-icon"></i>
      <span>Vaccines &amp; Items</span>
    </a>
    <a href="/inventory-system/stock-in.php"
       class="nav-item <?= $current === 'stock-in.php' ? 'active' : '' ?>"
       data-tooltip="Stock In">
      <i class="bi bi-box-arrow-in-down nav-icon"></i>
      <span>Stock In</span>
    </a>
    <a href="/inventory-system/stock-out.php"
       class="nav-item <?= $current === 'stock-out.php' ? 'active' : '' ?>"
       data-tooltip="Stock Out">
      <i class="bi bi-box-arrow-up nav-icon"></i>
      <span>Stock Out</span>
    </a>
    <a href="/inventory-system/history.php"
       class="nav-item <?= $current === 'history.php' ? 'active' : '' ?>"
       data-tooltip="Transactions">
      <i class="bi bi-clock-history nav-icon"></i>
      <span>Transactions</span>
    </a>
    <a href="/inventory-system/expiry.php"
       class="nav-item <?= $current === 'expiry.php' ? 'active' : '' ?>"
       data-tooltip="Expiry Tracking">
      <i class="bi bi-calendar-x nav-icon"></i>
      <span>Expiry Tracking</span>
    </a>
    <a href="/inventory-system/suppliers.php"
       class="nav-item <?= $current === 'suppliers.php' ? 'active' : '' ?>"
       data-tooltip="Suppliers">
      <i class="bi bi-truck nav-icon"></i>
      <span>Suppliers</span>
    </a>
    <a href="/inventory-system/purchase-orders.php"
       class="nav-item <?= $current === 'purchase-orders.php' ? 'active' : '' ?>"
       data-tooltip="Purchase Orders">
      <i class="bi bi-file-earmark-text nav-icon"></i>
      <span>Purchase Orders</span>
    </a>

    <?php
    // ── Use 'user_role' (set by fixed auth.php). Fallback to legacy key. ──
    $role = $user['role'] ?? ($_SESSION['user']['role'] ?? '');
    ?>

    <?php if (in_array($role, ['admin', 'inventory_officer'], true)): ?>
    <div class="nav-section-label">Reports</div>
    <a href="/inventory-system/audit-logs.php"
       class="nav-item <?= $current === 'audit-logs.php' ? 'active' : '' ?>"
       data-tooltip="Audit Logs">
      <i class="bi bi-file-earmark-text nav-icon"></i>
      <span>Audit Logs</span>
    </a>
    <?php endif; ?>

    <?php if ($role === 'admin'): ?>
    <div class="nav-section-label">Administration</div>
    <a href="/inventory-system/users.php"
       class="nav-item <?= $current === 'users.php' ? 'active' : '' ?>"
       data-tooltip="Users">
      <i class="bi bi-people nav-icon"></i>
      <span>Users</span>
    </a>
    <a href="/inventory-system/barcode-labels.php"
       class="nav-item <?= $current === 'barcode-labels.php' ? 'active' : '' ?>"
       data-tooltip="Barcode Labels">
      <i class="bi bi-tag nav-icon"></i>
      <span>Barcode Labels</span>
    </a>
    <?php endif; ?>
  </nav>

  <!-- ── Sidebar footer: shows avatar photo or initials ─────────────────── -->
  <div class="sidebar-footer">
    <div class="sidebar-user">
      <?php if (!empty($user['avatar'])): ?>
        <img src="/inventory-system/<?= e($user['avatar']) ?>"
             alt="<?= e($user['name']) ?>"
             class="user-avatar user-avatar-img">
      <?php else: ?>
        <div class="user-avatar"><?= strtoupper(substr($user['name'] ?? 'U', 0, 2)) ?></div>
      <?php endif; ?>
      <div class="user-info">
        <span class="user-name"><?= e($user['name'] ?? '') ?></span>
        <span class="user-role"><?= e($user['role_label'] ?? '') ?></span>
      </div>
    </div>
  </div>
</aside>