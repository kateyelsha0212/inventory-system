<?php
Session::requireAuth();
$pageTitle = 'Expiry Tracking';
$user      = currentUser();
$extraHead = '<meta name="csrf-token" content="' . Security::generateCsrfToken() . '">
<meta name="pusher-key"     content="' . e(Env::get('PUSHER_KEY','')) . '">
<meta name="pusher-cluster" content="' . e(Env::get('PUSHER_CLUSTER','')) . '">';
include VIEWS_PATH . '/partials/head.php';

$statusFilter = $_GET['status'] ?? '';

function expiryBadge(string $status, int $days): string {
    return match ($status) {
        'expired'         => '<span class="badge badge-danger"><i class="bi bi-x-circle"></i> Expired</span>',
        'expiring_soon'   => '<span class="badge badge-danger"><i class="bi bi-exclamation-triangle"></i> Exp. in ' . $days . 'd</span>',
        'expiring_3months'=> '<span class="badge badge-warning"><i class="bi bi-clock-history"></i> Exp. in ' . $days . 'd</span>',
        default           => '<span class="badge badge-success"><i class="bi bi-check-circle"></i> ' . $days . 'd left</span>',
    };
}
?>

<div class="app-layout">
  <?php include VIEWS_PATH . '/partials/sidebar.php'; ?>
  <div style="display:contents">
    <?php include VIEWS_PATH . '/partials/topbar.php'; ?>

    <main class="main-content">
      <div class="page-header">
        <div class="page-header-left">
          <h1>Expiry Tracking</h1>
          <p>Monitor vaccine and supply batch expiration dates</p>
        </div>
        <div class="page-header-actions">
          <a href="/inventory-system/stock-in.php" class="btn btn-primary btn-sm">
            <i class="bi bi-box-arrow-in-down"></i> New Stock In
          </a>
        </div>
      </div>

      <!-- Summary Cards -->
      <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:18px;margin-bottom:24px;">

        <a href="?status=expired" class="stat-card danger" style="text-decoration:none;cursor:pointer;<?= $statusFilter==='expired' ? 'outline:2px solid var(--danger);' : '' ?>">
          <div class="stat-header">
            <span class="stat-label">Expired</span>
            <div class="stat-icon-wrap danger"><i class="bi bi-x-octagon"></i></div>
          </div>
          <div class="stat-value"><?= fmtNum($counts['expired'] ?? 0) ?></div>
          <div class="stat-sub">Batches past expiry date</div>
        </a>

        <a href="?status=expiring_soon" class="stat-card danger" style="text-decoration:none;cursor:pointer;<?= $statusFilter==='expiring_soon' ? 'outline:2px solid var(--danger);' : '' ?>">
          <div class="stat-header">
            <span class="stat-label">Expiring ≤ 30 days</span>
            <div class="stat-icon-wrap danger"><i class="bi bi-exclamation-triangle"></i></div>
          </div>
          <div class="stat-value"><?= fmtNum($counts['expiring_soon'] ?? 0) ?></div>
          <div class="stat-sub">Immediate attention needed</div>
        </a>

        <a href="?status=expiring_3months" class="stat-card warning" style="text-decoration:none;cursor:pointer;<?= $statusFilter==='expiring_3months' ? 'outline:2px solid var(--warning);' : '' ?>">
          <div class="stat-header">
            <span class="stat-label">Expiring ≤ 90 days</span>
            <div class="stat-icon-wrap warning"><i class="bi bi-clock-history"></i></div>
          </div>
          <div class="stat-value"><?= fmtNum($counts['expiring_3months'] ?? 0) ?></div>
          <div class="stat-sub">Plan for use or return</div>
        </a>

        <a href="?status=ok" class="stat-card success" style="text-decoration:none;cursor:pointer;<?= $statusFilter==='ok' ? 'outline:2px solid var(--success);' : '' ?>">
          <div class="stat-header">
            <span class="stat-label">Good Stock</span>
            <div class="stat-icon-wrap success"><i class="bi bi-check-circle"></i></div>
          </div>
          <div class="stat-value"><?= fmtNum($counts['ok'] ?? 0) ?></div>
          <div class="stat-sub">More than 90 days remaining</div>
        </a>

      </div>

      <!-- Filter / search -->
      <div class="filter-bar">
        <div class="form-group">
          <input type="text" class="form-control" placeholder="Search item, lot number, supplier…"
                 data-table-search="expiryTable">
        </div>
        <div class="form-group">
          <select class="form-control" onchange="location.href='?status='+this.value">
            <option value=""   <?= $statusFilter===''              ? 'selected':'' ?>>All Batches</option>
            <option value="expired"         <?= $statusFilter==='expired'         ? 'selected':'' ?>>Expired</option>
            <option value="expiring_soon"   <?= $statusFilter==='expiring_soon'   ? 'selected':'' ?>>≤ 30 days</option>
            <option value="expiring_3months"<?= $statusFilter==='expiring_3months'? 'selected':'' ?>>31–90 days</option>
            <option value="ok"              <?= $statusFilter==='ok'              ? 'selected':'' ?>>Good (>90 days)</option>
          </select>
        </div>
        <?php if ($statusFilter): ?>
        <a href="?" class="btn btn-ghost btn-sm"><i class="bi bi-x"></i> Clear Filter</a>
        <?php endif; ?>
      </div>

      <!-- Table -->
      <div class="card">
        <div class="card-body" style="padding:0;">
          <div class="table-wrap">
            <table id="expiryTable">
              <thead>
                <tr>
                  <th>Item / Vaccine</th>
                  <th>Category</th>
                  <th>Lot Number</th>
                  <th>Supplier</th>
                  <th>Qty (batch)</th>
                  <th>Expiry Date</th>
                  <th>Status</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($batches as $b): ?>
                <?php $days = (int)$b['days_until_expiry']; ?>
                <tr>
                  <td>
                    <div class="item-name"><?= e($b['item_name']) ?></div>
                    <?php if ($b['barcode']): ?>
                    <div class="item-sub"><code class="font-mono text-xs"><?= e($b['barcode']) ?></code></div>
                    <?php endif; ?>
                  </td>
                  <td class="text-sm text-muted"><?= e($b['category']) ?></td>
                  <td class="text-sm">
                    <?= $b['lot_number'] ? '<code class="font-mono text-xs">'.e($b['lot_number']).'</code>' : '<span class="text-muted">—</span>' ?>
                  </td>
                  <td class="text-sm"><?= e($b['supplier_name'] ?? '—') ?></td>
                  <td class="text-sm fw-600"><?= fmtNum($b['quantity']) ?> <?= e($b['unit']) ?></td>
                  <td class="text-sm fw-600 <?= $b['expiry_status'] === 'ok' ? '' : 'text-danger' ?>">
                    <?= htmlspecialchars(date('M d, Y', strtotime($b['expiry_date']))) ?>
                  </td>
                  <td><?= expiryBadge($b['expiry_status'], $days) ?></td>
                  <td>
                    <?php
                      $justDisposed = isset($_GET['disposed']) && (int)$_GET['disposed'] === (int)$b['id'];
                    ?>
                    <?php if ($justDisposed): ?>
                    <span class="badge badge-success"><i class="bi bi-check-circle"></i> Disposed</span>
                    <?php elseif (in_array($b['expiry_status'], ['expired', 'expiring_soon', 'expiring_3months'])): ?>
                    <a href="/inventory-system/stock-out.php?item_id=<?= urlencode($b['item_id']) ?>&qty=<?= urlencode($b['quantity']) ?>&purpose=expiry_disposal&lot=<?= urlencode($b['lot_number'] ?? '') ?>&stock_in_id=<?= urlencode($b['id']) ?>"
                       class="btn btn-sm <?= $b['expiry_status'] === 'expired' ? 'btn-danger' : 'btn-outline' ?>"
                       title="Record disposal for this batch">
                      <i class="bi bi-trash3"></i> Dispose
                    </a>
                    <?php else: ?>
                    <span class="text-muted text-xs">—</span>
                    <?php endif; ?>
                  </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($batches)): ?>
                <tr>
                  <td colspan="8" class="text-center text-muted" style="padding:32px;">
                    No batches found for this filter.
                    <?php if ($statusFilter): ?>
                    <a href="?">View all batches.</a>
                    <?php endif; ?>
                  </td>
                </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
        <?php if (!empty($batches)): ?>
        <div class="card-footer text-sm text-muted" style="padding:12px 22px;">
          Showing <?= count($batches) ?> batch<?= count($batches) !== 1 ? 'es' : '' ?>.
          Only stock-in records with an expiry date are shown.
        </div>
        <?php endif; ?>
      </div>
    </main>
  </div>
</div>

<?php include VIEWS_PATH . '/partials/footer.php'; ?>