<?php
Session::start();
Session::requireAuth();
$pageTitle = 'Dashboard';
$itemModel  = new ItemModel();
$stockModel = new StockModel();

$stats   = $itemModel->getDashboardStats();
$lowStock= $itemModel->getLowStockItems();
$recent  = $stockModel->getRecentTransactions(12);
$weekly  = $stockModel->getWeeklyMovement();
$catDist = $stockModel->getCategoryDistribution();

// Expiry summary for dashboard alerts
$db = Database::getInstance();
$expiryCounts = $db->query(
    "SELECT
       SUM(expiry_date < CURDATE())                                            AS expired,
       SUM(expiry_date >= CURDATE() AND DATEDIFF(expiry_date,CURDATE()) <= 30) AS expiring_soon,
       SUM(DATEDIFF(expiry_date,CURDATE()) BETWEEN 31 AND 90)                 AS expiring_3months
     FROM stock_in WHERE expiry_date IS NOT NULL"
)->fetch();

$extraHead = '
<meta name="csrf-token" content="' . Security::generateCsrfToken() . '">
<meta name="pusher-key"     content="' . e(Env::get('PUSHER_KEY','')) . '">
<meta name="pusher-cluster" content="' . e(Env::get('PUSHER_CLUSTER','')) . '">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>
<style>
/* ── Top dashboard grid: stats left, category chart right ── */
.dashboard-top-grid {
  display: grid;
  grid-template-columns: 2fr 1fr;
  gap: 24px;
  margin-bottom: 24px;
  align-items: start;
}
.dashboard-stats {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 18px;
}
.category-card { height: 100%; }
.category-chart-wrap { height: 230px; }

@media (max-width: 1200px) {
  .dashboard-top-grid { grid-template-columns: 1fr; }
  .dashboard-stats    { grid-template-columns: repeat(2, 1fr); }
  .category-chart-wrap { height: 320px; }
}
@media (max-width: 768px) {
  .dashboard-stats { grid-template-columns: 1fr; }
}
</style>';

include VIEWS_PATH . '/partials/head.php';
?>

<div class="app-layout">
  <?php include VIEWS_PATH . '/partials/sidebar.php'; ?>

  <div style="display:contents">
    <?php include VIEWS_PATH . '/partials/topbar.php'; ?>

    <main class="main-content">
      <div class="page-header">
        <div class="page-header-left">
          <h1>Dashboard</h1>
          <p>Real-time vaccine inventory overview &mdash; <?= date('l, F j, Y') ?></p>
        </div>
        <div class="page-header-actions">
          <span class="realtime-dot">Live</span>
          <a href="/inventory-system/stock-in.php"  class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Stock In</a>
          <a href="/inventory-system/stock-out.php" class="btn btn-outline btn-sm"><i class="bi bi-dash-lg"></i> Stock Out</a>
        </div>
      </div>

      <!-- ── TOP GRID: Stats (left) + Category Chart (right) ───────────── -->
      <div class="dashboard-top-grid">

        <!-- LEFT: Stat Cards -->
        <div class="dashboard-stats" id="statsGrid">

          <div class="stat-card">
            <div class="stat-header">
              <span class="stat-label">Total Items</span>
              <div class="stat-icon-wrap"><i class="bi bi-box-seam"></i></div>
            </div>
            <div class="stat-value" id="statTotalItems"><?= fmtNum($stats['total_items'] ?? 0) ?></div>
            <div class="stat-sub">Active vaccine &amp; supply records</div>
          </div>

          <div class="stat-card info">
            <div class="stat-header">
              <span class="stat-label">Total Stock</span>
              <div class="stat-icon-wrap info"><i class="bi bi-layers"></i></div>
            </div>
            <div class="stat-value" id="statTotalStock"><?= fmtNum($stats['total_stock'] ?? 0) ?></div>
            <div class="stat-sub">Units across all items</div>
          </div>

          <div class="stat-card warning">
            <div class="stat-header">
              <span class="stat-label">Low Stock</span>
              <div class="stat-icon-wrap warning"><i class="bi bi-exclamation-triangle"></i></div>
            </div>
            <div class="stat-value" id="statLowStock"><?= fmtNum($stats['low_stock_count'] ?? 0) ?></div>
            <div class="stat-sub">Items at or below reorder level</div>
          </div>

          <div class="stat-card danger">
            <div class="stat-header">
              <span class="stat-label">Out of Stock</span>
              <div class="stat-icon-wrap danger"><i class="bi bi-slash-circle"></i></div>
            </div>
            <div class="stat-value" id="statOutOfStock"><?= fmtNum($stats['out_of_stock_count'] ?? 0) ?></div>
            <div class="stat-sub">Items with zero remaining</div>
          </div>

          <div class="stat-card success">
            <div class="stat-header">
              <span class="stat-label">Stock In Today</span>
              <div class="stat-icon-wrap success"><i class="bi bi-box-arrow-in-down"></i></div>
            </div>
            <div class="stat-value" id="statInToday"><?= fmtNum($stats['stock_in_today'] ?? 0) ?></div>
            <div class="stat-sub"><?= fmtNum($stats['stock_in_week'] ?? 0) ?> this week</div>
          </div>

          <div class="stat-card warning">
            <div class="stat-header">
              <span class="stat-label">Stock Out Today</span>
              <div class="stat-icon-wrap warning"><i class="bi bi-box-arrow-up"></i></div>
            </div>
            <div class="stat-value" id="statOutToday"><?= fmtNum($stats['stock_out_today'] ?? 0) ?></div>
            <div class="stat-sub"><?= fmtNum($stats['stock_out_week'] ?? 0) ?> this week</div>
          </div>

        </div>

        <!-- RIGHT: Category Distribution Chart -->
        <div class="card category-card">
          <div class="card-header">
            <div class="card-title"><i class="bi bi-pie-chart"></i> Stock by Category</div>
          </div>
          <div class="card-body">
            <div class="chart-wrap category-chart-wrap">
              <canvas id="catChart"></canvas>
            </div>
          </div>
        </div>

      </div>
      <!-- ── END TOP GRID ───────────────────────────────────────────────── -->

      <!-- ── EXPIRY ALERT BANNER (shows only if there are issues) ─────── -->
      <?php if (($expiryCounts['expired'] ?? 0) > 0 || ($expiryCounts['expiring_soon'] ?? 0) > 0): ?>
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin-bottom:24px;">
        <?php if (($expiryCounts['expired'] ?? 0) > 0): ?>
        <a href="/inventory-system/expiry.php?status=expired"
           class="stat-card danger" style="text-decoration:none;">
          <div class="stat-header">
            <span class="stat-label">Expired Batches</span>
            <div class="stat-icon-wrap danger"><i class="bi bi-x-octagon"></i></div>
          </div>
          <div class="stat-value"><?= fmtNum($expiryCounts['expired']) ?></div>
          <div class="stat-sub">Dispose immediately</div>
        </a>
        <?php endif; ?>
        <?php if (($expiryCounts['expiring_soon'] ?? 0) > 0): ?>
        <a href="/inventory-system/expiry.php?status=expiring_soon"
           class="stat-card warning" style="text-decoration:none;">
          <div class="stat-header">
            <span class="stat-label">Expiring ≤ 30 days</span>
            <div class="stat-icon-wrap warning"><i class="bi bi-exclamation-triangle"></i></div>
          </div>
          <div class="stat-value"><?= fmtNum($expiryCounts['expiring_soon']) ?></div>
          <div class="stat-sub">Use or return soon</div>
        </a>
        <?php endif; ?>
        <?php if (($expiryCounts['expiring_3months'] ?? 0) > 0): ?>
        <a href="/inventory-system/expiry.php?status=expiring_3months"
           class="stat-card" style="text-decoration:none;">
          <div class="stat-header">
            <span class="stat-label">Expiring ≤ 90 days</span>
            <div class="stat-icon-wrap"><i class="bi bi-clock-history"></i></div>
          </div>
          <div class="stat-value"><?= fmtNum($expiryCounts['expiring_3months']) ?></div>
          <div class="stat-sub">Plan ahead</div>
        </a>
        <?php endif; ?>
      </div>
      <?php endif; ?>
      <!-- ── END EXPIRY ALERTS ──────────────────────────────────────────── -->

      <!-- Charts + Activity -->
      <div class="grid-cols-main mb-24">

        <!-- Weekly Movement Chart -->
        <div class="card">
          <div class="card-header">
            <div class="card-title"><i class="bi bi-bar-chart-line"></i> Weekly Stock Movement</div>
            <span class="text-xs text-muted">Last 7 days</span>
          </div>
          <div class="card-body">
            <div class="chart-wrap">
              <canvas id="weeklyChart"></canvas>
            </div>
          </div>
        </div>

        <!-- Activity Feed -->
        <div class="card">
          <div class="card-header">
            <div class="card-title"><i class="bi bi-activity"></i> Activity Feed</div>
            <span class="realtime-dot text-xs">Live</span>
          </div>
          <div class="card-body" style="padding:14px 20px; max-height:320px; overflow-y:auto;">
            <div class="activity-list" id="activityFeed">
              <?php foreach ($recent as $tx): ?>
              <div class="activity-item">
                <div class="activity-dot <?= $tx['type'] ?>">
                  <i class="bi <?= $tx['type'] === 'in' ? 'bi-box-arrow-in-down' : 'bi-box-arrow-up' ?>"></i>
                </div>
                <div class="activity-body">
                  <div class="activity-msg">
                    <?= $tx['type'] === 'in' ? 'Stock-in' : 'Stock-out' ?>:
                    <?= e($tx['item_name']) ?>
                    <strong><?= $tx['type'] === 'in' ? '+' : '-' ?><?= fmtNum($tx['quantity']) ?></strong>
                  </div>
                  <div class="activity-time"><?= timeAgo($tx['transaction_date']) ?> &mdash; <?= e($tx['performed_by'] ?? 'System') ?></div>
                </div>
              </div>
              <?php endforeach; ?>
              <?php if (empty($recent)): ?>
              <div class="empty-state" style="padding:30px 0;">
                <i class="bi bi-inbox"></i><p>No transactions yet</p>
              </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>

      <!-- Low Stock Alerts -->
      <?php
        $outOfStockItems = array_filter($lowStock, fn($i) => $i['stock_status'] === 'out_of_stock');
        $lowStockOnly    = array_filter($lowStock, fn($i) => $i['stock_status'] === 'low_stock');
      ?>
      <?php if (!empty($lowStock)): ?>
      <div class="card mb-24">
        <div class="card-header">
          <div class="card-title"><i class="bi bi-exclamation-triangle text-warning"></i> Low Stock Alerts</div>
          <a href="/inventory-system/inventory.php?stock_status=low" class="btn btn-ghost btn-sm">View All</a>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Item</th>
                <th>Category</th>
                <th>Current Stock</th>
                <th>Reorder Level</th>
                <th>Status</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!empty($outOfStockItems)): ?>
              <tr style="background:var(--danger-bg,#fff5f5);">
                <td colspan="6" class="text-xs fw-600 text-danger" style="padding:6px 16px;letter-spacing:.05em;">
                  <i class="bi bi-slash-circle"></i> OUT OF STOCK
                </td>
              </tr>
              <?php foreach (array_slice($outOfStockItems, 0, 4) as $item): ?>
              <tr>
                <td>
                  <div class="item-name"><?= e($item['name']) ?></div>
                  <div class="item-sub"><?= e($item['barcode'] ?? '') ?></div>
                </td>
                <td class="text-sm text-muted"><?= e($item['category']) ?></td>
                <td>
                  <div class="stock-bar-wrap">
                    <div class="stock-bar"><div class="stock-bar-fill danger" style="width:0%" data-item-stock-bar="<?= $item['id'] ?>" data-reorder="<?= $item['reorder_level'] ?>"></div></div>
                    <span class="stock-val text-danger" data-item-stock="<?= $item['id'] ?>">0</span>
                  </div>
                </td>
                <td class="text-sm"><?= fmtNum($item['reorder_level']) ?></td>
                <td><?= stockStatusBadge($item['stock_status']) ?></td>
                <td>
                  <a href="/inventory-system/stock-in.php?item_id=<?= $item['id'] ?>" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg"></i> Restock
                  </a>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php endif; ?>
              <?php if (!empty($lowStockOnly)): ?>
              <tr style="background:var(--warning-bg,#fffbf0);">
                <td colspan="6" class="text-xs fw-600 text-warning" style="padding:6px 16px;letter-spacing:.05em;">
                  <i class="bi bi-exclamation-triangle"></i> LOW STOCK
                </td>
              </tr>
              <?php foreach (array_slice($lowStockOnly, 0, 4) as $item): ?>
              <tr>
                <td>
                  <div class="item-name"><?= e($item['name']) ?></div>
                  <div class="item-sub"><?= e($item['barcode'] ?? '') ?></div>
                </td>
                <td class="text-sm text-muted"><?= e($item['category']) ?></td>
                <td>
                  <div class="stock-bar-wrap">
                    <?php
                      $pct = $item['reorder_level'] > 0
                        ? min(100, round(($item['current_stock'] / ($item['reorder_level'] * 3)) * 100))
                        : 0;
                    ?>
                    <div class="stock-bar">
                      <div class="stock-bar-fill warning" style="width:<?= $pct ?>%"
                           data-item-stock-bar="<?= $item['id'] ?>" data-reorder="<?= $item['reorder_level'] ?>"></div>
                    </div>
                    <span class="stock-val text-warning" data-item-stock="<?= $item['id'] ?>"><?= fmtNum($item['current_stock']) ?></span>
                  </div>
                </td>
                <td class="text-sm"><?= fmtNum($item['reorder_level']) ?></td>
                <td><?= stockStatusBadge($item['stock_status']) ?></td>
                <td>
                  <a href="/inventory-system/stock-in.php?item_id=<?= $item['id'] ?>" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg"></i> Restock
                  </a>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
      <?php endif; ?>

      <!-- Recent Transactions (bottom) -->
      <div class="card mb-24">
        <div class="card-header">
          <div class="card-title"><i class="bi bi-clock-history"></i> Recent Transactions</div>
          <a href="/inventory-system/history.php" class="btn btn-ghost btn-sm">View All</a>
        </div>
        <div class="table-wrap" style="max-height:260px;overflow-y:auto;">
          <table>
            <thead>
              <tr>
                <th>Item</th>
                <th>Type</th>
                <th>Qty</th>
                <th>Time</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach (array_slice($recent, 0, 8) as $tx): ?>
              <tr>
                <td class="text-sm fw-600"><?= e($tx['item_name']) ?></td>
                <td>
                  <span class="tx-badge <?= $tx['type'] ?>">
                    <i class="bi <?= $tx['type'] === 'in' ? 'bi-arrow-down' : 'bi-arrow-up' ?>"></i>
                    <?= strtoupper($tx['type']) ?>
                  </span>
                </td>
                <td class="text-sm fw-600"><?= fmtNum($tx['quantity']) ?></td>
                <td class="text-xs text-muted"><?= timeAgo($tx['transaction_date']) ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    </main>
  </div>
</div>

<?php
$weeklyJson = json_encode($weekly);
$catJson    = json_encode($catDist);
$extraScripts = "
<script>
// ── Weekly Movement Chart ─────────────────────────────────────────
(function() {
  var d   = {$weeklyJson};
  var ctx = document.getElementById('weeklyChart').getContext('2d');
  new Chart(ctx, {
    type: 'bar',
    data: {
      labels: d.labels,
      datasets: [
        {
          label: 'Stock In',
          data: d.stock_in,
          backgroundColor: 'rgba(95,154,56,.75)',
          borderColor: '#5f9a38',
          borderWidth: 1,
          borderRadius: 5,
        },
        {
          label: 'Stock Out',
          data: d.stock_out,
          backgroundColor: 'rgba(217,79,79,.65)',
          borderColor: '#d94f4f',
          borderWidth: 1,
          borderRadius: 5,
        },
      ],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      animation: { duration: 800, easing: 'easeOutQuart' },
      plugins: {
        legend: { position: 'top', labels: { font: { family: 'DM Sans', size: 12 } } }
      },
      scales: {
        x: { grid: { display: false }, ticks: { font: { family: 'DM Sans' } } },
        y: { beginAtZero: true, grid: { color: '#eaf1e4' }, ticks: { font: { family: 'DM Sans' } } },
      },
    },
  });
})();

// ── Category Distribution Chart (right side) ──────────────────────
(function() {
  var d = {$catJson};
  if (!d || !d.length) return;
  var ctx     = document.getElementById('catChart').getContext('2d');
  var palette = ['#5f9a38','#84b25e','#a8c98a','#cde0ba','#d97706','#0369a1','#7c3aed','#db2777'];
  new Chart(ctx, {
    type: 'doughnut',
    data: {
      labels: d.map(function(r){ return r.category; }),
      datasets: [{
        data: d.map(function(r){ return r.total; }),
        backgroundColor: palette,
        borderWidth: 2,
        borderColor: '#fff',
        hoverOffset: 6,
      }],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      animation: { animateRotate: true, animateScale: false, duration: 1200, easing: 'easeInOutQuart' },      plugins: {
        legend: {
          position: 'bottom',
          labels: { font: { family: 'DM Sans', size: 11 }, boxWidth: 12, padding: 14 }
        },
        tooltip: {
          callbacks: {
            label: function(ctx) {
              var total = ctx.dataset.data.reduce(function(a,b){ return a+b; }, 0);
              var pct   = total ? Math.round(ctx.raw / total * 100) : 0;
              return ' ' + ctx.label + ': ' + ctx.raw.toLocaleString('en-PH') + ' (' + pct + '%)';
            }
          }
        }
      },
      cutout: '60%',
    },
  });
})();

// ── Real-time stats refresh (every 30s) ──────────────────────────
function refreshDashboardStats() {
  fetch('/inventory-system/api/dashboard.php', {
    headers: { 'X-Requested-With': 'XMLHttpRequest' }
  })
  .then(function(r){ return r.json(); })
  .then(function(data) {
    if (!data.success) return;
    var s = data.stats;
    function set(id, val) {
      var el = document.getElementById(id);
      if (el) {
        el.textContent = Number(val || 0).toLocaleString('en-PH');
        el.classList.remove('updated');
        void el.offsetWidth; // reflow to restart animation
        el.classList.add('updated');
      }
    }
    set('statTotalItems',  s.total_items);
    set('statTotalStock',  s.total_stock);
    set('statLowStock',    s.low_stock_count);
    set('statOutOfStock',  s.out_of_stock_count);
    set('statInToday',     s.stock_in_today);
    set('statOutToday',    s.stock_out_today);
  }).catch(function(){});
}
setInterval(refreshDashboardStats, 30000);
</script>";
include VIEWS_PATH . '/partials/footer.php';
?>