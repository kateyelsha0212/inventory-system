<?php
Session::requireAuth();
$pageTitle  = 'Vaccines & Items';
$user       = currentUser();
$extraHead  = '<meta name="csrf-token" content="' . Security::generateCsrfToken() . '">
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
          <h1>Vaccines &amp; Items</h1>
          <p>Manage all vaccine and supply inventory records</p>
        </div>
        <div class="page-header-actions">
          <button class="btn btn-ghost btn-sm" id="scannerToggleBtn">
            <i class="bi bi-upc-scan"></i> Barcode Scan
          </button>
          <?php if (in_array($user['role'], ['admin','inventory_officer'])): ?>
          <button class="btn btn-primary btn-sm" onclick="Modal.open('addItemModal')">
            <i class="bi bi-plus-lg"></i> Add Item
          </button>
          <?php endif; ?>
        </div>
      </div>

      <!-- Filter Bar -->
      <div class="filter-bar">
        <div class="form-group">
          <input type="text" class="form-control" placeholder="Search name, barcode, brand..." data-table-search="itemsTable">
        </div>
        <div class="form-group">
          <select class="form-control" id="filterCategory" onchange="applyFilters()">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['id'] ?>" <?= ($_GET['category_id']??'') == $cat['id'] ? 'selected' : '' ?>>
              <?= e($cat['name']) ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <select class="form-control" id="filterStatus" onchange="applyFilters()">
            <option value="">All Status</option>
            <option value="ok"  <?= ($_GET['stock_status']??'')==='ok'  ?'selected':'' ?>>Adequate</option>
            <option value="low" <?= ($_GET['stock_status']??'')==='low' ?'selected':'' ?>>Low Stock</option>
            <option value="out" <?= ($_GET['stock_status']??'')==='out' ?'selected':'' ?>>Out of Stock</option>
          </select>
        </div>
      </div>

      <!-- Barcode Scanner Panel -->
      <div id="scannerPanel" style="display:none; margin-bottom:20px;">
        <div class="card">
          <div class="card-header">
            <div class="card-title"><i class="bi bi-upc-scan"></i> Barcode Scanner</div>
            <button class="btn btn-ghost btn-sm" onclick="stopScanner()"><i class="bi bi-x"></i> Close</button>
          </div>
          <div class="card-body" style="max-width:480px;">
            <div class="scanner-wrap" id="scannerWrap">
              <video id="scanner-video" autoplay muted playsinline></video>
              <canvas id="scanner-canvas"></canvas>
              <div class="scanner-overlay">
                <div class="scanner-reticle"></div>
              </div>
              <div class="scanner-status" id="scannerStatus">Align barcode within the frame</div>
            </div>
            <div class="mt-16">
              <label class="form-label">Or enter barcode manually</label>
              <div class="input-group">
                <input type="text" class="form-control" id="manualBarcode" placeholder="Scan or type barcode">
                <button class="btn btn-primary" onclick="lookupBarcode(document.getElementById('manualBarcode').value)">
                  <i class="bi bi-search"></i>
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Items Table -->
      <div class="card">
        <div class="card-body" style="padding:0;">
          <div class="table-wrap">
            <table id="itemsTable">
              <thead>
                <tr>
                  <th>Item</th>
                  <th>Category</th>
                  <th>Barcode</th>
                  <th>Unit</th>
                  <th>Current Stock</th>
                  <th>Reorder Level</th>
                  <th>Unit Cost</th>
                  <th>Storage</th>
                  <th>Status</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($items as $item): ?>
                <tr id="item-row-<?= $item['id'] ?>">
                  <td>
                    <div class="item-name"><?= e($item['name']) ?></div>
                    <div class="item-sub"><?= e($item['brand'] ?? '') ?></div>
                  </td>
                  <td class="text-sm text-muted"><?= e($item['category']) ?></td>
                  <td>
                    <?php if ($item['barcode']): ?>
                    <code class="font-mono text-xs"><?= e($item['barcode']) ?></code>
                    <?php else: ?>
                    <span class="text-muted text-xs">—</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-sm"><?= e($item['unit']) ?></td>
                  <td>
                    <?php
                      $reorder = $item['reorder_level'];
                      $stock   = $item['current_stock'];
                      $pct = $reorder > 0 ? min(100, round(($stock / ($reorder * 3)) * 100)) : ($stock > 0 ? 100 : 0);
                      $cls = $stock == 0 ? 'danger' : ($stock <= $reorder ? 'warning' : '');
                    ?>
                    <div class="stock-bar-wrap">
                      <div class="stock-bar">
                        <div class="stock-bar-fill <?= $cls ?>" style="width:<?= $pct ?>%"
                             data-item-stock-bar="<?= $item['id'] ?>" data-reorder="<?= $reorder ?>"></div>
                      </div>
                      <span class="stock-val <?= $cls ? 'text-'.$cls : '' ?>" data-item-stock="<?= $item['id'] ?>"><?= fmtNum($stock) ?></span>
                    </div>
                  </td>
                  <td class="text-sm"><?= fmtNum($item['reorder_level']) ?></td>
                  <td class="text-sm"><?= $item['unit_cost'] > 0 ? formatMoney($item['unit_cost']) : '—' ?></td>
                  <td class="text-xs text-muted"><?= e($item['storage_temp'] ?? '—') ?></td>
                  <td><?= stockStatusBadge($item['stock_status']) ?></td>
                  <td>
                    <div class="d-flex gap-8">
                      <a href="/inventory-system/stock-in.php?item_id=<?= $item['id'] ?>" class="btn btn-sm btn-outline" title="Stock In">
                        <i class="bi bi-box-arrow-in-down"></i>
                      </a>
                      <a href="/inventory-system/stock-out.php?item_id=<?= $item['id'] ?>" class="btn btn-sm btn-ghost" title="Stock Out">
                        <i class="bi bi-box-arrow-up"></i>
                      </a>
                      <?php if (in_array($user['role'], ['admin','inventory_officer'])): ?>
                      <button class="btn btn-sm btn-ghost" title="Edit" onclick="openEditModal(<?= $item['id'] ?>)">
                        <i class="bi bi-pencil"></i>
                      </button>
                      <?php endif; ?>
                      <?php if ($user['role'] === 'admin'): ?>
                      <button class="btn btn-sm btn-ghost text-danger" title="Remove"
                              data-delete="<?= $item['id'] ?>"
                              data-delete-url="/inventory-system/api/items.php"
                              data-confirm="Remove '<?= e(addslashes($item['name'])) ?>' from inventory?">
                        <i class="bi bi-trash"></i>
                      </button>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($items)): ?>
                <tr>
                  <td colspan="10">
                    <div class="empty-state">
                      <i class="bi bi-box-seam"></i>
                      <p>No items found. Add your first vaccine or supply item.</p>
                    </div>
                  </td>
                </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </main>
  </div>
</div>

<!-- Add Item Modal -->
<div class="modal-overlay" id="addItemModal">
  <div class="modal wide">
    <div class="modal-header">
      <div class="modal-title"><i class="bi bi-plus-circle"></i> Add New Item</div>
      <button class="modal-close" aria-label="Close"><i class="bi bi-x-lg"></i></button>
    </div>
    <form action="/inventory-system/api/items.php" method="post" data-ajax-form data-close-modal="addItemModal" data-reload="1">
      <?= Security::csrfField() ?>
      <input type="hidden" name="form_action" value="create">
      <div class="modal-body">
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Item Name <span class="required">*</span></label>
            <input type="text" name="name" class="form-control" required placeholder="e.g. Rabies Vaccine (PCECV)">
          </div>
          <div class="form-group">
            <label class="form-label">Brand / Manufacturer</label>
            <input type="text" name="brand" class="form-control" placeholder="e.g. Rabipur">
          </div>
        </div>
        <div class="form-row three">
          <div class="form-group">
            <label class="form-label">Category <span class="required">*</span></label>
            <select name="category_id" class="form-control" required>
              <option value="">Select category</option>
              <?php foreach ($categories as $cat): ?>
              <option value="<?= $cat['id'] ?>"><?= e($cat['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Unit of Measure</label>
            <select name="unit" class="form-control">
              <option value="vial">Vial</option>
              <option value="ampule">Ampule</option>
              <option value="bottle">Bottle</option>
              <option value="piece">Piece</option>
              <option value="box">Box</option>
              <option value="pack">Pack</option>
              <option value="set">Set</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Barcode</label>
            <input type="text" name="barcode" class="form-control" id="addBarcode" placeholder="Scan or enter">
          </div>
        </div>
        <div class="form-row three">
          <div class="form-group">
            <label class="form-label">Reorder Level</label>
            <input type="number" name="reorder_level" class="form-control" value="10" min="0">
          </div>
          <div class="form-group">
            <label class="form-label">Unit Cost (PHP)</label>
            <input type="number" name="unit_cost" class="form-control" value="0" min="0" step="0.01">
          </div>
          <div class="form-group">
            <label class="form-label">Storage Temperature</label>
            <input type="text" name="storage_temp" class="form-control" placeholder="e.g. 2-8 C">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Description</label>
          <textarea name="description" class="form-control" rows="2" placeholder="Optional notes about this item"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" onclick="Modal.close('addItemModal')">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Add Item</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Item Modal -->
<div class="modal-overlay" id="editItemModal">
  <div class="modal wide">
    <div class="modal-header">
      <div class="modal-title"><i class="bi bi-pencil"></i> Edit Item</div>
      <button class="modal-close" aria-label="Close"><i class="bi bi-x-lg"></i></button>
    </div>
    <form action="/inventory-system/api/items.php" method="post" data-ajax-form data-close-modal="editItemModal" data-reload="1">
      <?= Security::csrfField() ?>
      <input type="hidden" name="form_action" value="update">
      <input type="hidden" name="id" id="editItemId">
      <div class="modal-body">
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Item Name <span class="required">*</span></label>
            <input type="text" name="name" id="editName" class="form-control" required>
          </div>
          <div class="form-group">
            <label class="form-label">Brand</label>
            <input type="text" name="brand" id="editBrand" class="form-control">
          </div>
        </div>
        <div class="form-row three">
          <div class="form-group">
            <label class="form-label">Category <span class="required">*</span></label>
            <select name="category_id" id="editCategory" class="form-control" required>
              <?php foreach ($categories as $cat): ?>
              <option value="<?= $cat['id'] ?>"><?= e($cat['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Unit</label>
            <select name="unit" id="editUnit" class="form-control">
              <?php foreach (['vial','ampule','bottle','piece','box','pack','set'] as $u): ?>
              <option value="<?= $u ?>"><?= ucfirst($u) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Barcode</label>
            <input type="text" name="barcode" id="editBarcode" class="form-control">
          </div>
        </div>
        <div class="form-row three">
          <div class="form-group">
            <label class="form-label">Reorder Level</label>
            <input type="number" name="reorder_level" id="editReorder" class="form-control" min="0">
          </div>
          <div class="form-group">
            <label class="form-label">Unit Cost (PHP)</label>
            <input type="number" name="unit_cost" id="editCost" class="form-control" min="0" step="0.01">
          </div>
          <div class="form-group">
            <label class="form-label">Storage Temp</label>
            <input type="text" name="storage_temp" id="editStorage" class="form-control">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Description</label>
          <textarea name="description" id="editDesc" class="form-control" rows="2"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" onclick="Modal.close('editItemModal')">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Save Changes</button>
      </div>
    </form>
  </div>
</div>

<?php
$extraScripts = "
<script>
function applyFilters() {
  const cat    = document.getElementById('filterCategory').value;
  const status = document.getElementById('filterStatus').value;
  const params = new URLSearchParams(window.location.search);
  cat    ? params.set('category_id',  cat)    : params.delete('category_id');
  status ? params.set('stock_status', status) : params.delete('stock_status');
  window.location.search = params.toString();
}

async function openEditModal(id) {
  const data = await apiGet('/inventory-system/api/items.php', { action: 'get', id });
  if (!data.success) { Toast.error('Failed to load item.'); return; }
  const i = data.item;
  document.getElementById('editItemId').value  = i.id;
  document.getElementById('editName').value    = i.name;
  document.getElementById('editBrand').value   = i.brand || '';
  document.getElementById('editBarcode').value = i.barcode || '';
  document.getElementById('editReorder').value = i.reorder_level;
  document.getElementById('editCost').value    = i.unit_cost;
  document.getElementById('editStorage').value = i.storage_temp || '';
  document.getElementById('editDesc').value    = i.description || '';
  document.getElementById('editCategory').value= i.category_id || '';
  document.getElementById('editUnit').value    = i.unit || 'vial';
  Modal.open('editItemModal');
}

// Barcode scanner toggle
let scannerActive = false;
document.getElementById('scannerToggleBtn').addEventListener('click', () => {
  const panel = document.getElementById('scannerPanel');
  if (!scannerActive) {
    panel.style.display = 'block';
    panel.scrollIntoView({ behavior: 'smooth' });
    Scanner.start('scannerWrap', lookupBarcode);
    scannerActive = true;
    document.getElementById('scannerToggleBtn').innerHTML = '<i class=\"bi bi-x-circle\"></i> Stop Scanner';
  } else {
    stopScanner();
  }
});

function stopScanner() {
  Scanner.stop();
  document.getElementById('scannerPanel').style.display = 'none';
  scannerActive = false;
  document.getElementById('scannerToggleBtn').innerHTML = '<i class=\"bi bi-upc-scan\"></i> Barcode Scan';
}

async function lookupBarcode(code) {
  if (!code) return;
  document.getElementById('scannerStatus').textContent = 'Looking up: ' + code;
  const data = await apiGet('/inventory-system/api/items.php', { action: 'get_by_barcode', barcode: code });
  if (data.success) {
    Toast.success('Item found: ' + data.item.name);
    // Scroll to row
    const row = document.getElementById('item-row-' + data.item.id);
    if (row) {
      row.style.background = 'var(--matcha-100)';
      row.scrollIntoView({ behavior: 'smooth', block: 'center' });
      setTimeout(() => row.style.background = '', 2000);
    }
  } else {
    Toast.warning('No item found for barcode: ' + code);
  }
}

function onDeleteSuccess(btn) {
  const row = btn.closest('tr');
  if (row) row.remove();
}
</script>";
include VIEWS_PATH . '/partials/footer.php';
?>