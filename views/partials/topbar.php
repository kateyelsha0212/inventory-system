<?php $user = currentUser(); ?>
<header class="topbar">
  <button class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle sidebar">
    <i class="bi bi-list"></i>
  </button>

  <div class="topbar-title"><?= e($pageTitle ?? '') ?></div>

  <div class="topbar-right">

    <!-- Alerts bell — app.js initDropdowns() handles open/close -->
    <div class="topbar-btn" id="alertBellWrap">
      <button class="icon-btn" id="alertBell" aria-label="Alerts">
        <i class="bi bi-bell"></i>
        <span class="badge-dot" id="alertDot" style="display:none"></span>
      </button>
      <div class="dropdown-card alerts-dropdown" id="alertsDropdown">
        <div class="dropdown-header">
          <span>Stock Alerts</span>
          <span class="text-muted text-sm" id="alertCount">Loading...</span>
        </div>
        <div id="alertsList"><div class="dropdown-empty">No alerts</div></div>
      </div>
    </div>

    <!-- Profile dropdown — app.js initDropdowns() handles open/close -->
    <div class="topbar-btn" id="profileWrap">
      <button class="profile-btn" id="profileBtn">
        <?php if (!empty($user['avatar'])): ?>
          <img src="/inventory-system/<?= e($user['avatar']) ?>"
               alt="<?= e($user['name']) ?>"
               class="user-avatar sm user-avatar-img">
        <?php else: ?>
          <div class="user-avatar sm"><?= strtoupper(substr($user['name'] ?? 'U', 0, 2)) ?></div>
        <?php endif; ?>
        <div class="profile-info">
          <span class="profile-name"><?= e($user['name'] ?? 'User') ?></span>
          <span class="profile-role"><?= e($user['role_label'] ?? '') ?></span>
        </div>
        <i class="bi bi-chevron-down chev"></i>
      </button>

      <div class="dropdown-card profile-dropdown" id="profileDropdown">
        <div class="dropdown-header" style="display:flex;align-items:center;gap:10px;padding:12px 16px;">
          <?php if (!empty($user['avatar'])): ?>
            <img src="/inventory-system/<?= e($user['avatar']) ?>"
                 alt="avatar" class="user-avatar user-avatar-img"
                 style="width:38px;height:38px;">
          <?php else: ?>
            <div class="user-avatar" style="width:38px;height:38px;font-size:14px;">
              <?= strtoupper(substr($user['name'] ?? 'U', 0, 2)) ?>
            </div>
          <?php endif; ?>
          <div>
            <div style="font-weight:600;font-size:13px;"><?= e($user['name'] ?? '') ?></div>
            <div style="font-size:11px;color:var(--text-muted);"><?= e($user['email'] ?? '') ?></div>
            <div style="font-size:11px;color:var(--text-muted);"><?= e($user['role_label'] ?? '') ?></div>
          </div>
        </div>
        <a href="/inventory-system/logout.php" class="dropdown-item text-danger">
          <i class="bi bi-box-arrow-right"></i> Sign Out
        </a>
      </div>
    </div>

  </div>
</header>

<!-- Toast container -->
<div class="toast-container" id="toastContainer"></div>