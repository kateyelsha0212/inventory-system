<?php
Session::requireAuth();
$pageTitle = 'Stock In';
$preselect = Security::sanitizeInt($_GET['item_id'] ?? 0);
$extraHead = '<meta name="csrf-token" content="' . Security::generateCsrfToken() . '">
<meta name="pusher-key"     content="' . e(Env::get('PUSHER_KEY','')) . '">
<meta name="pusher-cluster" content="' . e(Env::get('PUSHER_CLUSTER','')) . '">
<script src="https://cdnjs.cloudflare.com/ajax/libs/quagga/0.12.1/quagga.min.js"></script>';
include VIEWS_PATH . '/partials/head.php';
?>

<div class="app-layout">
  <?php include VIEWS_PATH . '/partials/sidebar.php'; ?>
  <div style="display:contents">
    <?php include VIEWS_PATH . '/partials/topbar.php'; ?>

    <main class="main-content">
      <div class="page-header">
        <div class="page-header-left">
          <h1>Stock In</h1>
          <p>Record incoming vaccine and supply deliveries</p>
        </div>
        <div class="page-header-actions">
          <a href="/inventory-system/inventory.php" class="btn btn-ghost btn-sm"><i class="bi bi-arrow-left"></i> Back to Inventory</a>
        </div>
      </div>

      <div class="grid-cols-main">
        <!-- Form -->
        <div class="card">
          <div class="card-header">
            <div class="card-title"><i class="bi bi-box-arrow-in-down"></i> New Stock-In Entry</div>
            <button class="btn btn-ghost btn-sm" id="scanBarcodeBtn">
              <i class="bi bi-upc-scan"></i> Scan Barcode
            </button>
          </div>

          <!-- Scanner -->
          <div id="inlineScannerPanel" style="display:none;padding:16px 22px 0;">
            <div class="scanner-wrap" id="siScannerWrap" style="max-height:200px;">
              <video id="scanner-video" autoplay muted playsinline></video>
              <canvas id="scanner-canvas"></canvas>
              <div class="scanner-overlay"><div class="scanner-reticle"></div></div>
              <div class="scanner-status">Align barcode within the frame</div>
            </div>
          </div>

          <div class="card-body">
            <form action="/inventory-system/api/stock.php" method="post" id="stockInForm" data-ajax-form>
              <?= Security::csrfField() ?>
              <input type="hidden" name="form_action" value="stock_in">

              <div class="form-row">
                <div class="form-group" style="grid-column:1/-1;">
                  <label class="form-label">Item / Vaccine <span class="required">*</span></label>
                  <select name="item_id" id="itemSelect" class="form-control" required onchange="loadItemInfo(this.value)">
                    <option value="">-- Select Item --</option>
                    <?php foreach ($items as $item): ?>
                    <option value="<?= $item['id'] ?>" <?= $preselect === $item['id'] ? 'selected' : '' ?>>
                      <?= e($item['name']) ?> <?= $item['brand'] ? '(' . e($item['brand']) . ')' : '' ?>
                      — Stock: <?= fmtNum($item['current_stock']) ?> <?= e($item['unit']) ?>
                    </option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>

              <!-- Item info card -->
              <div id="itemInfoCard" style="display:none;background:var(--sage-100);border:1px solid var(--accent-border);border-radius:var(--radius);padding:14px 16px;margin-bottom:18px;">
                <div class="d-flex gap-12 align-center">
                  <div>
                    <div class="fw-600 text-sm" id="infoName">—</div>
                    <div class="text-xs text-muted" id="infoDetails">—</div>
                  </div>
                  <div class="ml-auto" style="margin-left:auto;text-align:right;">
                    <div class="text-xs text-muted">Current Stock</div>
                    <div class="fw-bold" id="infoStock" style="font-size:1.4rem;color:var(--accent);">—</div>
                  </div>
                </div>
              </div>

              <div class="form-row">
                <div class="form-group">
                  <label class="form-label">Quantity Received <span class="required">*</span></label>
                  <input type="number" name="quantity" id="qty" class="form-control" min="1" required placeholder="0">
                </div>
                <div class="form-group">
                  <label class="form-label">Unit Cost (PHP)</label>
                  <input type="number" name="unit_cost" class="form-control" min="0" step="0.01" placeholder="0.00">
                </div>
              </div>

              <div class="form-row">
                <div class="form-group">
                  <label class="form-label">Supplier</label>
                  <select name="supplier_id" class="form-control">
                    <option value="">-- Select Supplier --</option>
                    <?php foreach ($suppliers as $s): ?>
                    <option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="form-group">
                  <label class="form-label">Reference / DR Number</label>
                  <input type="text" name="reference_no" class="form-control" placeholder="e.g. DR-2024-001">
                </div>
              </div>

              <div class="form-row">
                <div class="form-group">
                  <label class="form-label">Lot / Batch Number</label>
                  <input type="text" name="lot_number" class="form-control" placeholder="e.g. LOT-20240901">
                </div>
                <div class="form-group">
                  <label class="form-label">Expiry Date</label>
                  <input type="date" name="expiry_date" class="form-control">
                </div>
              </div>

              <div class="form-group">
                <label class="form-label">Remarks</label>
                <textarea name="remarks" class="form-control" rows="2" placeholder="Optional notes about this delivery"></textarea>
              </div>

              <div class="d-flex gap-12" style="margin-top:8px;">
                <button type="submit" class="btn btn-primary">
                  <i class="bi bi-check-lg"></i> Record Stock In
                </button>
                <button type="reset" class="btn btn-ghost" onclick="resetForm()">
                  <i class="bi bi-arrow-counterclockwise"></i> Reset
                </button>
              </div>
            </form>
          </div>
        </div>

        <!-- Recent stock-in log -->
        <div class="card" style="align-self:start;">
          <div class="card-header">
            <div class="card-title"><i class="bi bi-clock-history"></i> Recent Stock-In</div>
          </div>
          <div class="table-wrap" style="max-height:560px;overflow-y:auto;">
            <table>
              <thead>
                <tr>
                  <th>Item</th>
                  <th>Qty</th>
                  <th>By</th>
                  <th>Date</th>
                </tr>
              </thead>
              <tbody id="recentStockInTbody">
                <?php foreach ($recent as $row): ?>
                <tr>
                  <td>
                    <div class="item-name text-sm"><?= e($row['item_name']) ?></div>
                    <div class="item-sub"><?= e($row['supplier_name'] ?? '') ?></div>
                  </td>
                  <td><span class="tx-badge in"><i class="bi bi-arrow-down"></i> <?= fmtNum($row['quantity']) ?></span></td>
                  <td class="text-xs text-muted"><?= e($row['received_by_name'] ?? '—') ?></td>
                  <td class="text-xs text-muted"><?= timeAgo($row['transaction_date']) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($recent)): ?>
                <tr><td colspan="4"><div class="empty-state" style="padding:24px 0;"><i class="bi bi-inbox"></i><p>No records yet</p></div></td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </main>
  </div>
</div>

<?php
$extraScripts = "
<script>
const itemData = " . json_encode(array_column($items, null, 'id')) . ";

function loadItemInfo(id) {
  var card = document.getElementById('itemInfoCard');
  if (!id) { card.style.display='none'; return; }
  var item = itemData[id];
  if (!item) { card.style.display='none'; return; }
  document.getElementById('infoName').textContent    = item.name + (item.brand ? ' (' + item.brand + ')' : '');
  document.getElementById('infoDetails').textContent = item.category + ' | ' + item.unit + (item.storage_temp ? ' | ' + item.storage_temp : '');
  document.getElementById('infoStock').textContent   = parseInt(item.current_stock).toLocaleString('en-PH') + ' ' + item.unit;
  card.style.display = 'block';
}

var preselect = " . ($preselect ?: 0) . ";
if (preselect) { loadItemInfo(preselect); }

function resetForm() {
  document.getElementById('itemInfoCard').style.display = 'none';
}

// Scanner
var siScannerActive = false;
document.getElementById('scanBarcodeBtn').addEventListener('click', function() {
  var panel = document.getElementById('inlineScannerPanel');
  if (!siScannerActive) {
    panel.style.display = 'block';
    Scanner.start('siScannerWrap', async function(code) {
      var data = await apiGet('/inventory-system/api/items.php', { action: 'get_by_barcode', barcode: code });
      if (data.success) {
        document.getElementById('itemSelect').value = data.item.id;
        loadItemInfo(data.item.id);
        Toast.success('Item loaded: ' + data.item.name);
      } else {
        Toast.warning('No item for barcode: ' + code);
      }
      panel.style.display = 'none';
      siScannerActive = false;
      document.getElementById('scanBarcodeBtn').innerHTML = '<i class=\"bi bi-upc-scan\"></i> Scan Barcode';
    });
    siScannerActive = true;
    document.getElementById('scanBarcodeBtn').innerHTML = '<i class=\"bi bi-x\"></i> Stop Scanner';
  } else {
    Scanner.stop();
    panel.style.display = 'none';
    siScannerActive = false;
    document.getElementById('scanBarcodeBtn').innerHTML = '<i class=\"bi bi-upc-scan\"></i> Scan Barcode';
  }
});

function escHtml(s) {
  var d = document.createElement('div');
  d.appendChild(document.createTextNode(String(s || '')));
  return d.innerHTML;
}

function timeAgo(dateStr) {
  var diff = Math.floor((Date.now() - new Date(dateStr)) / 1000);
  if (diff < 60) return 'just now';
  if (diff < 3600) return Math.floor(diff / 60) + 'm ago';
  if (diff < 86400) return Math.floor(diff / 3600) + 'h ago';
  return Math.floor(diff / 86400) + 'd ago';
}

function refreshRecentTable(type) {
  if (type && type !== 'in') return;
  fetch('/inventory-system/api/stock.php?action=recent_in', {
    headers: { 'X-Requested-With': 'XMLHttpRequest' }
  })
  .then(function(r) { return r.json(); })
  .then(function(data) {
    if (!data.success) return;
    var tbody = document.getElementById('recentStockInTbody');
    if (!tbody) return;
    if (data.rows.length === 0) {
      tbody.innerHTML = '<tr><td colspan=\"4\"><div class=\"empty-state\" style=\"padding:24px 0;\"><i class=\"bi bi-inbox\"></i><p>No records yet</p></div></td></tr>';
      return;
    }
    var html = '';
    for (var i = 0; i < data.rows.length; i++) {
      var row = data.rows[i];
      html += '<tr>' +
        '<td>' +
          '<div class=\"item-name text-sm\">' + escHtml(row.item_name) + '</div>' +
          '<div class=\"item-sub\">' + escHtml(row.supplier_name || '') + '</div>' +
        '</td>' +
        '<td><span class=\"tx-badge in\"><i class=\"bi bi-arrow-down\"></i> ' + fmtNum(row.quantity) + '</span></td>' +
        '<td class=\"text-xs text-muted\">' + escHtml(row.received_by_name || '\u2014') + '</td>' +
        '<td class=\"text-xs text-muted\">' + timeAgo(row.transaction_date) + '</td>' +
      '</tr>';
    }
    tbody.innerHTML = html;
  });
}

function onFormSuccess(form, data) {
  resetForm();
  document.getElementById('itemSelect').value = '';
  refreshRecentTable('in');
}
</script>";
include VIEWS_PATH . '/partials/footer.php';
?>