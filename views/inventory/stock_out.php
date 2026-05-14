<?php
Session::requireAuth();
$pageTitle = 'Stock Out';
$preselect    = Security::sanitizeInt($_GET['item_id'] ?? 0);
$prefillQty   = Security::sanitizeInt($_GET['qty']     ?? 0);
$prefillPurpose = in_array($_GET['purpose'] ?? '', ['patient_use','expiry_disposal','transfer','adjustment','other'])
                  ? $_GET['purpose'] : '';
$prefillLot   = $_GET['lot'] ?? '';
$prefillStockInId = Security::sanitizeInt($_GET['stock_in_id'] ?? 0);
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
          <h1>Stock Out</h1>
          <p>Record vaccine and supply dispensing to patients</p>
        </div>
        <div class="page-header-actions">
          <a href="/inventory-system/inventory.php" class="btn btn-ghost btn-sm"><i class="bi bi-arrow-left"></i> Back to Inventory</a>
        </div>
      </div>

      <div class="grid-cols-main">
        <!-- Form -->
        <div class="card">
          <div class="card-header">
            <div class="card-title"><i class="bi bi-box-arrow-up"></i> New Stock-Out Entry</div>
            <button class="btn btn-ghost btn-sm" id="soScanBtn"><i class="bi bi-upc-scan"></i> Scan Barcode</button>
          </div>

          <div id="soScanPanel" style="display:none;padding:16px 22px 0;">
            <div class="scanner-wrap" id="soScannerWrap" style="max-height:200px;">
              <video id="scanner-video" autoplay muted playsinline></video>
              <canvas id="scanner-canvas"></canvas>
              <div class="scanner-overlay"><div class="scanner-reticle"></div></div>
              <div class="scanner-status">Align barcode within the frame</div>
            </div>
          </div>

          <div class="card-body">
                <?php if ($prefillPurpose === 'expiry_disposal'): ?>
                <div style="background:#fff5f5;border:1px solid #d94f4f;border-radius:8px;padding:12px 16px;margin-bottom:18px;display:flex;align-items:center;gap:10px;">
                  <i class="bi bi-trash3" style="color:#d94f4f;font-size:1.1rem;"></i>
                  <div>
                    <div style="font-weight:600;font-size:.875rem;color:#d94f4f;">Expiry Disposal — Pre-filled from Expiry Tracking</div>
                    <div style="font-size:.75rem;color:#888;">Quantity and purpose have been set automatically. Please verify before submitting.</div>
                  </div>
                </div>
                <?php endif; ?>
            <form action="/inventory-system/api/stock.php" method="post" data-ajax-form>
              <?= Security::csrfField() ?>
              <input type="hidden" name="action" value="stock_out">
              <?php if ($prefillStockInId): ?>
              <input type="hidden" name="stock_in_id" value="<?= $prefillStockInId ?>">
              <?php endif; ?>

              <div class="form-group">
                <label class="form-label">Item / Vaccine <span class="required">*</span></label>
                <select name="item_id" id="soItemSelect" class="form-control" required onchange="soLoadItem(this.value)">
                  <option value="">-- Select Item --</option>
                  <?php foreach ($items as $item): ?>
                  <option value="<?= $item['id'] ?>"
                    data-stock="<?= $item['current_stock'] ?>"
                    data-unit="<?= e($item['unit']) ?>"
                    data-reorder="<?= $item['reorder_level'] ?>"
                    <?= $preselect === $item['id'] ? 'selected' : '' ?>>
                    <?= e($item['name']) ?> <?= $item['brand'] ? '(' . e($item['brand']) . ')' : '' ?>
                    — Stock: <?= fmtNum($item['current_stock']) ?> <?= e($item['unit']) ?>
                  </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div id="soItemCard" style="display:none;background:var(--sage-100);border:1px solid var(--accent-border);border-radius:var(--radius);padding:14px 16px;margin-bottom:18px;">
                <div class="d-flex align-center gap-12">
                  <div>
                    <div class="fw-600 text-sm" id="soInfoName">—</div>
                    <div class="text-xs text-muted" id="soInfoStatus">—</div>
                  </div>
                  <div style="margin-left:auto;text-align:right;">
                    <div class="text-xs text-muted">Available</div>
                    <div class="fw-bold" id="soInfoStock" style="font-size:1.4rem;color:var(--accent);">—</div>
                  </div>
                </div>
                <div class="stock-bar" style="margin-top:10px;">
                  <div class="stock-bar-fill" id="soStockBar" style="width:0%"></div>
                </div>
              </div>

              <div class="form-row">
                <div class="form-group">
                  <label class="form-label">Quantity <span class="required">*</span></label>
                  <input type="number" name="quantity" id="soQty" class="form-control" min="1" required placeholder="0"
                         value="<?= $prefillQty > 0 ? $prefillQty : '' ?>">
                </div>
                <div class="form-group">
                  <label class="form-label">Purpose <span class="required">*</span></label>
                  <select name="purpose" class="form-control" required>
                    <option value="patient_use"      <?= $prefillPurpose==='patient_use'      ? 'selected':'' ?>>Patient Use</option>
                    <option value="expiry_disposal"  <?= $prefillPurpose==='expiry_disposal'  ? 'selected':'' ?>>Expiry / Disposal</option>
                    <option value="transfer"         <?= $prefillPurpose==='transfer'         ? 'selected':'' ?>>Transfer</option>
                    <option value="adjustment"       <?= $prefillPurpose==='adjustment'       ? 'selected':'' ?>>Adjustment</option>
                    <option value="other"            <?= $prefillPurpose==='other'            ? 'selected':'' ?>>Other</option>
                  </select>
                </div>
              </div>

              <div class="form-row">
                <div class="form-group">
                  <label class="form-label">Patient Name</label>
                  <input type="text" name="patient_name" class="form-control" placeholder="Full name">
                </div>
                <div class="form-group">
                  <label class="form-label">Patient ID / Case No.</label>
                  <input type="text" name="patient_id_no" class="form-control" placeholder="e.g. AB-2024-001">
                </div>
              </div>

              <div class="form-group">
                <label class="form-label">Remarks</label>
                <textarea name="remarks" class="form-control" rows="2" placeholder="Additional notes"><?= $prefillPurpose === 'expiry_disposal' && $prefillLot ? 'Expired batch disposal — Lot: ' . e($prefillLot) : '' ?></textarea>
              </div>

              <div class="d-flex gap-12" style="margin-top:8px;">
                <button type="submit" class="btn btn-primary">
                  <i class="bi bi-check-lg"></i> Record Stock Out
                </button>
                <button type="reset" class="btn btn-ghost" onclick="soReset()">
                  <i class="bi bi-arrow-counterclockwise"></i> Reset
                </button>
              </div>
            </form>
          </div>
        </div>

        <!-- Recent -->
        <div class="card" style="align-self:start;">
          <div class="card-header">
            <div class="card-title"><i class="bi bi-clock-history"></i> Recent Stock-Out</div>
          </div>
          <div class="table-wrap" style="max-height:560px;overflow-y:auto;">
            <table>
              <thead>
                <tr>
                  <th>Item</th>
                  <th>Qty</th>
                  <th>Patient</th>
                  <th>Date</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($recent as $row): ?>
                <tr>
                  <td>
                    <div class="item-name text-sm"><?= e($row['item_name']) ?></div>
                    <div class="item-sub"><?= e($row['purpose'] ?? '') ?></div>
                  </td>
                  <td><span class="tx-badge out"><i class="bi bi-arrow-up"></i> <?= fmtNum($row['quantity']) ?></span></td>
                  <td class="text-xs text-muted"><?= e($row['patient_name'] ?? '—') ?></td>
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
const soItems = " . json_encode(array_column($items, null, 'id')) . ";

function soLoadItem(id) {
  const card = document.getElementById('soItemCard');
  if (!id) { card.style.display='none'; return; }
  const item = soItems[id];
  if (!item) { card.style.display='none'; return; }
  const stock   = parseInt(item.current_stock);
  const reorder = parseInt(item.reorder_level);
  const pct = reorder > 0 ? Math.min(100, Math.round((stock/(reorder*3))*100)) : (stock>0?100:0);
  const cls = stock===0 ? 'danger' : stock<=reorder ? 'warning' : '';

  document.getElementById('soInfoName').textContent   = item.name + (item.brand ? ' ('+item.brand+')' : '');
  document.getElementById('soInfoStatus').textContent = item.category + ' | ' + item.unit;
  document.getElementById('soInfoStock').textContent  = stock.toLocaleString('en-PH') + ' ' + item.unit;
  document.getElementById('soInfoStock').className    = 'fw-bold' + (cls ? ' text-'+cls : '');
  const bar = document.getElementById('soStockBar');
  bar.style.width = pct + '%';
  bar.className = 'stock-bar-fill' + (cls ? ' '+cls : '');
  card.style.display='block';

  const qtyInput = document.getElementById('soQty');
  qtyInput.max = stock;
}

const soPreselect = " . ($preselect ?: 0) . ";
if (soPreselect) soLoadItem(soPreselect);

function soReset() { document.getElementById('soItemCard').style.display='none'; }

// Validate qty vs available stock
document.querySelector('[data-ajax-form]').addEventListener('submit', (e) => {
  const id  = document.getElementById('soItemSelect').value;
  const qty = parseInt(document.getElementById('soQty').value||0);
  if (!id) return;
  const item = soItems[id];
  if (item && qty > parseInt(item.current_stock)) {
    e.preventDefault();
    Toast.error('Quantity (' + qty + ') exceeds available stock (' + item.current_stock + ').');
  }
}, true);

// Scanner
let soScanActive = false;
document.getElementById('soScanBtn').addEventListener('click', () => {
  const panel = document.getElementById('soScanPanel');
  if (!soScanActive) {
    panel.style.display = 'block';
    Scanner.start('soScannerWrap', async (code) => {
      const data = await apiGet('/inventory-system/api/items.php', { action: 'barcode', barcode: code });
      if (data.success) {
        document.getElementById('soItemSelect').value = data.item.id;
        soLoadItem(data.item.id);
        Toast.success('Item loaded: ' + data.item.name);
      } else {
        Toast.warning('No item for barcode: ' + code);
      }
      panel.style.display='none';
      soScanActive=false;
      document.getElementById('soScanBtn').innerHTML='<i class=\"bi bi-upc-scan\"></i> Scan Barcode';
    });
    soScanActive=true;
    document.getElementById('soScanBtn').innerHTML='<i class=\"bi bi-x\"></i> Stop Scanner';
  } else {
    Scanner.stop(); panel.style.display='none'; soScanActive=false;
    document.getElementById('soScanBtn').innerHTML='<i class=\"bi bi-upc-scan\"></i> Scan Barcode';
  }
});

function onFormSuccess() { soReset(); setTimeout(() => location.reload(), 800); }
</script>";
include VIEWS_PATH . '/partials/footer.php';
?>