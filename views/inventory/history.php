<?php
Session::requireAuth();
$pageTitle = 'Transaction History';
$extraHead = '<meta name="csrf-token" content="' . Security::generateCsrfToken() . '">
<meta name="pusher-key"     content="' . e(Env::get('PUSHER_KEY','')) . '">
<meta name="pusher-cluster" content="' . e(Env::get('PUSHER_CLUSTER','')) . '">';
include VIEWS_PATH . '/partials/head.php';
?>

<div class="app-layout">
  <?php include VIEWS_PATH . '/partials/sidebar.php'; ?>
  <div style="display:contents">
    <?php include VIEWS_PATH . '/partials/topbar.php'; ?>

    <main class="main-content">
      <div class="page-header">
        <div class="page-header-left">
          <h1>Transaction History</h1>
          <p>All stock-in and stock-out records</p>
        </div>
      </div>

      <!-- Filters -->
      <form method="get" class="filter-bar" style="margin-bottom:20px;">
        <div class="form-group">
          <label class="form-label">Date From</label>
          <input type="date" name="date_from" class="form-control" value="<?= e($filters['date_from']) ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Date To</label>
          <input type="date" name="date_to" class="form-control" value="<?= e($filters['date_to']) ?>">
        </div>
        <div class="form-group" style="align-self:flex-end;">
          <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-funnel"></i> Filter</button>
          <a href="/history.php" class="btn btn-ghost btn-sm">Reset</a>
        </div>
      </form>

      <!-- Tabs -->
      <div style="display:flex;gap:0;border-bottom:2px solid var(--border);margin-bottom:20px;">
        <button class="btn btn-ghost" id="tabInBtn"  onclick="switchTab('in')"
                style="border-radius:var(--radius-sm) var(--radius-sm) 0 0;border-bottom:2px solid var(--accent);margin-bottom:-2px;color:var(--accent);">
          <i class="bi bi-box-arrow-in-down"></i> Stock In (<?= count($stockIn) ?>)
        </button>
        <button class="btn btn-ghost" id="tabOutBtn" onclick="switchTab('out')"
                style="border-radius:var(--radius-sm) var(--radius-sm) 0 0;">
          <i class="bi bi-box-arrow-up"></i> Stock Out (<?= count($stockOut) ?>)
        </button>
      </div>

      <!-- Stock In Table -->
      <div id="tabIn">
        <div class="card">
          <div class="card-body" style="padding:0;">
            <div class="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Item</th>
                    <th>Quantity</th>
                    <th>Supplier</th>
                    <th>Lot No.</th>
                    <th>Expiry</th>
                    <th>Reference</th>
                    <th>Received By</th>
                    <th>Date &amp; Time</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($stockIn as $row): ?>
                  <tr>
                    <td class="text-xs text-muted"><?= $row['id'] ?></td>
                    <td>
                      <div class="item-name"><?= e($row['item_name']) ?></div>
                      <div class="item-sub font-mono"><?= e($row['barcode'] ?? '') ?></div>
                    </td>
                    <td><span class="tx-badge in"><i class="bi bi-arrow-down"></i> <?= fmtNum($row['quantity']) ?> <?= e($row['unit']) ?></span></td>
                    <td class="text-sm"><?= e($row['supplier_name'] ?? '—') ?></td>
                    <td class="text-xs font-mono"><?= e($row['lot_number'] ?? '—') ?></td>
                    <td class="text-xs"><?= $row['expiry_date'] ? date('M j, Y', strtotime($row['expiry_date'])) : '—' ?></td>
                    <td class="text-xs font-mono"><?= e($row['reference_no'] ?? '—') ?></td>
                    <td class="text-sm"><?= e($row['received_by_name'] ?? '—') ?></td>
                    <td class="text-xs text-muted"><?= date('M j, Y H:i', strtotime($row['transaction_date'])) ?></td>
                  </tr>
                  <?php endforeach; ?>
                  <?php if (empty($stockIn)): ?>
                  <tr><td colspan="9"><div class="empty-state"><i class="bi bi-inbox"></i><p>No stock-in records for this period</p></div></td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <!-- Stock Out Table -->
      <div id="tabOut" style="display:none;">
        <div class="card">
          <div class="card-body" style="padding:0;">
            <div class="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Item</th>
                    <th>Quantity</th>
                    <th>Purpose</th>
                    <th>Patient</th>
                    <th>Patient ID</th>
                    <th>Dispensed By</th>
                    <th>Date &amp; Time</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($stockOut as $row): ?>
                  <tr>
                    <td class="text-xs text-muted"><?= $row['id'] ?></td>
                    <td>
                      <div class="item-name"><?= e($row['item_name']) ?></div>
                      <div class="item-sub font-mono"><?= e($row['barcode'] ?? '') ?></div>
                    </td>
                    <td><span class="tx-badge out"><i class="bi bi-arrow-up"></i> <?= fmtNum($row['quantity']) ?> <?= e($row['unit']) ?></span></td>
                    <td><span class="badge badge-neutral"><?= e(ucwords(str_replace('_',' ',$row['purpose']))) ?></span></td>
                    <td class="text-sm"><?= e($row['patient_name'] ?? '—') ?></td>
                    <td class="text-xs font-mono"><?= e($row['patient_id_no'] ?? '—') ?></td>
                    <td class="text-sm"><?= e($row['dispensed_by_name'] ?? '—') ?></td>
                    <td class="text-xs text-muted"><?= date('M j, Y H:i', strtotime($row['transaction_date'])) ?></td>
                  </tr>
                  <?php endforeach; ?>
                  <?php if (empty($stockOut)): ?>
                  <tr><td colspan="8"><div class="empty-state"><i class="bi bi-inbox"></i><p>No stock-out records for this period</p></div></td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

    </main>
  </div>
</div>

<?php
$extraScripts = "
<script>
function switchTab(tab) {
  document.getElementById('tabIn').style.display  = tab === 'in'  ? '' : 'none';
  document.getElementById('tabOut').style.display = tab === 'out' ? '' : 'none';
  const inBtn  = document.getElementById('tabInBtn');
  const outBtn = document.getElementById('tabOutBtn');
  if (tab === 'in') {
    inBtn.style.borderBottom  = '2px solid var(--accent)'; inBtn.style.marginBottom  = '-2px'; inBtn.style.color = 'var(--accent)';
    outBtn.style.borderBottom = 'none'; outBtn.style.marginBottom = '0'; outBtn.style.color = '';
  } else {
    outBtn.style.borderBottom = '2px solid var(--accent)'; outBtn.style.marginBottom = '-2px'; outBtn.style.color = 'var(--accent)';
    inBtn.style.borderBottom  = 'none'; inBtn.style.marginBottom  = '0'; inBtn.style.color = '';
  }
}
</script>";
include VIEWS_PATH . '/partials/footer.php';
?>