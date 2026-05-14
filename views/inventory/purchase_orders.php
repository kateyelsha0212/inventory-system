<?php
Session::requireAuth();
$pageTitle = 'Purchase Orders';
$user      = currentUser();
$extraHead = '<meta name="csrf-token" content="' . Security::generateCsrfToken() . '">
<meta name="pusher-key"     content="' . e(Env::get('PUSHER_KEY','')) . '">
<meta name="pusher-cluster" content="' . e(Env::get('PUSHER_CLUSTER','')) . '">';
include VIEWS_PATH . '/partials/head.php';

$statusFilter = $_GET['status'] ?? '';

function poStatusBadge(string $status): string {
    return match ($status) {
        'pending'   => '<span class="badge badge-warning">Pending</span>',
        'approved'  => '<span class="badge badge-info">Approved</span>',
        'delivered' => '<span class="badge badge-success">Delivered</span>',
        'cancelled' => '<span class="badge badge-secondary">Cancelled</span>',
        default     => '<span class="badge">' . htmlspecialchars($status) . '</span>',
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
          <h1>Purchase Orders</h1>
          <p>Create and track orders from suppliers</p>
        </div>
        <div class="page-header-actions">
          <?php if (in_array($user['role'], ['admin','inventory_officer'], true)): ?>
          <button class="btn btn-primary btn-sm" onclick="openCreatePO()">
            <i class="bi bi-file-earmark-plus"></i> New PO
          </button>
          <?php endif; ?>
        </div>
      </div>

      <!-- Filter bar -->
      <div class="filter-bar">
        <div class="form-group">
          <input type="text" class="form-control" placeholder="Search PO number, supplier…"
                 data-table-search="poTable">
        </div>
        <div class="form-group">
          <select class="form-control" onchange="applyPoFilter('status', this.value)">
            <option value="" <?= $statusFilter==='' ? 'selected':'' ?>>All Status</option>
            <option value="pending"   <?= $statusFilter==='pending'   ? 'selected':'' ?>>Pending</option>
            <option value="approved"  <?= $statusFilter==='approved'  ? 'selected':'' ?>>Approved</option>
            <option value="delivered" <?= $statusFilter==='delivered' ? 'selected':'' ?>>Delivered</option>
            <option value="cancelled" <?= $statusFilter==='cancelled' ? 'selected':'' ?>>Cancelled</option>
          </select>
        </div>
        <div class="form-group">
          <select class="form-control" onchange="applyPoFilter('supplier_id', this.value)">
            <option value="">All Suppliers</option>
            <?php foreach ($suppliers as $s): ?>
            <option value="<?= $s['id'] ?>" <?= ($_GET['supplier_id']??'')==$s['id'] ? 'selected':'' ?>>
              <?= e($s['name']) ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <!-- Table -->
      <div class="card">
        <div class="card-body" style="padding:0;">
          <div class="table-wrap">
            <table id="poTable">
              <thead>
                <tr>
                  <th>PO Number</th>
                  <th>Supplier</th>
                  <th>Items</th>
                  <th>Est. Total</th>
                  <th>Status</th>
                  <th>Created By</th>
                  <th>Date</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($orders as $po): ?>
                <tr>
                  <td>
                    <button class="btn btn-link btn-sm fw-600"
                            onclick="viewPO(<?= $po['id'] ?>)" style="padding:0;text-align:left;">
                      <?= e($po['po_number']) ?>
                    </button>
                  </td>
                  <td class="text-sm"><?= e($po['supplier_name']) ?></td>
                  <td class="text-sm"><?= fmtNum($po['item_count']) ?> item<?= $po['item_count']!=1?'s':'' ?></td>
                  <td class="text-sm fw-600">
                    <?= $po['total_cost'] > 0 ? '₱ ' . number_format($po['total_cost'],2) : '—' ?>
                  </td>
                  <td><?= poStatusBadge($po['status']) ?></td>
                  <td class="text-sm text-muted"><?= e($po['created_by_name'] ?? '—') ?></td>
                  <td class="text-sm text-muted"><?= date('M d, Y', strtotime($po['created_at'])) ?></td>
                  <td>
                    <div class="d-flex gap-8">
                      <button class="btn btn-ghost btn-xs" onclick="viewPO(<?= $po['id'] ?>)" title="View Details">
                        <i class="bi bi-eye"></i>
                      </button>
                      <?php if (in_array($po['status'], ['pending','approved']) && in_array($user['role'],['admin','inventory_officer','staff'], true)): ?>
                      <button class="btn btn-ghost btn-xs text-success"
                              onclick="markDelivered(<?= $po['id'] ?>, '<?= e($po['po_number']) ?>')"
                              title="Mark as Delivered">
                        <i class="bi bi-truck"></i>
                      </button>
                      <?php endif; ?>
                      <?php if ($po['status'] === 'pending' && in_array($user['role'],['admin','inventory_officer'], true)): ?>
                      <button class="btn btn-ghost btn-xs text-info"
                              onclick="approvePO(<?= $po['id'] ?>, '<?= e($po['po_number']) ?>')"
                              title="Approve">
                        <i class="bi bi-check2-circle"></i>
                      </button>
                      <?php endif; ?>
                      <?php if (in_array($po['status'],['pending','approved']) && $user['role']==='admin'): ?>
                      <button class="btn btn-ghost btn-xs text-danger"
                              onclick="cancelPO(<?= $po['id'] ?>, '<?= e($po['po_number']) ?>')"
                              title="Cancel">
                        <i class="bi bi-x-circle"></i>
                      </button>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($orders)): ?>
                <tr>
                  <td colspan="8" class="text-center text-muted" style="padding:32px;">
                    No purchase orders found.
                    <?php if (in_array($user['role'],['admin','inventory_officer'], true)): ?>
                    <button class="btn btn-link btn-sm" onclick="openCreatePO()">Create the first PO.</button>
                    <?php endif; ?>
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

<!-- ── CREATE PO MODAL ────────────────────────────────────────────────── -->
<div class="modal-overlay" id="createPoModal" onclick="if(event.target===this)Modal.close('createPoModal')">
  <div class="modal" style="max-width:1100px; width:95vw;">
    <div class="modal-header">
      <h3 class="modal-title"><i class="bi bi-file-earmark-plus"></i> New Purchase Order</h3>
      <button class="modal-close" onclick="Modal.close('createPoModal')"><i class="bi bi-x-lg"></i></button>
    </div>
    <form id="createPoForm">
      <?= Security::csrfField() ?>
      <input type="hidden" name="form_action" value="create">
      <div class="modal-body">

        <!-- Header fields -->
        <div class="form-row">
          <div class="form-group" style="grid-column:1/-1;">
            <label class="form-label">Supplier <span class="required">*</span></label>
            <select name="supplier_id" class="form-control" required>
              <option value="">— Select Supplier —</option>
              <?php foreach ($suppliers as $s): ?>
              <option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Notes / Instructions</label>
          <textarea name="notes" class="form-control" rows="2" placeholder="Optional notes for this order…"></textarea>
        </div>

        <!-- Line items -->
        <div style="margin-top:16px;">
          <div class="d-flex align-center" style="justify-content:space-between;margin-bottom:10px;">
            <label class="form-label" style="margin:0;font-weight:600;">Order Items</label>
            <button type="button" class="btn btn-ghost btn-xs" onclick="addPoLine()">
              <i class="bi bi-plus-lg"></i> Add Item
            </button>
          </div>
          <div class="table-wrap" style="max-height:280px;overflow-y:auto;">
            <table id="poLinesTable" style="min-width:560px;">
              <thead>
                <tr>
                  <th style="width:28%;">Item / Vaccine</th>
                  <th style="width:15%;">Qty</th>
                  <th style="width:16%;">Unit Cost (PHP)</th>
                  <th style="width:18%;">Lot No.</th>
                  <th style="width:18%;">Expiry Date</th>
                  <th style="width:8%;"></th>
                </tr>
              </thead>
              <tbody id="poLinesBody">
                <!-- Lines added dynamically -->
              </tbody>
            </table>
          </div>
          <div id="poLinesTotalRow" class="text-sm fw-600" style="text-align:right;margin-top:8px;color:var(--accent);"></div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" onclick="Modal.close('createPoModal')">Cancel</button>
        <button type="submit" class="btn btn-primary" id="createPoBtn">
          <i class="bi bi-send"></i> Create PO
        </button>
      </div>
    </form>
  </div>
</div>

<!-- ── VIEW PO MODAL ──────────────────────────────────────────────────── -->
<div class="modal-overlay" id="viewPoModal" onclick="if(event.target===this)Modal.close('viewPoModal')">
  <div class="modal" style="max-width:620px;">
    <div class="modal-header">
      <h3 class="modal-title" id="viewPoTitle"><i class="bi bi-file-earmark-text"></i> PO Details</h3>
      <button class="modal-close" onclick="Modal.close('viewPoModal')"><i class="bi bi-x-lg"></i></button>
    </div>
    <div class="modal-body" id="viewPoBody" style="min-height:200px;">
      <div class="text-center text-muted" style="padding:32px;">Loading…</div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-ghost" onclick="Modal.close('viewPoModal')">Close</button>
    </div>
  </div>
</div>

<script>
const PO_API      = '/inventory-system/api/purchase_orders.php';
const CSRF_TOKEN  = document.querySelector('meta[name="csrf-token"]').content;

// All items for the line-item dropdown
const ALL_ITEMS = <?= json_encode(array_map(fn($i) => [
    'id'   => $i['id'],
    'name' => $i['name'] . ($i['brand'] ? ' (' . $i['brand'] . ')' : ''),
    'unit' => $i['unit'],
    'cost' => $i['unit_cost'] ?? 0,
], $items)) ?>;

// ── Filter helpers ────────────────────────────────────────────────────
function applyPoFilter(key, val) {
  const url = new URL(location.href);
  if (val) url.searchParams.set(key, val);
  else     url.searchParams.delete(key);
  location.href = url.toString();
}

// ── Create PO ─────────────────────────────────────────────────────────
function openCreatePO() {
  // Reset form
  document.getElementById('createPoForm').reset();
  document.getElementById('poLinesBody').innerHTML = '';
  document.getElementById('poLinesTotalRow').textContent = '';
  addPoLine(); // start with one empty line
  Modal.open('createPoModal');
}

let lineIdx = 0;
function addPoLine() {
  lineIdx++;
  const idx = lineIdx;
  const options = ALL_ITEMS.map(i =>
    `<option value="${i.id}" data-unit="${i.unit}" data-cost="${i.cost}">${i.name}</option>`
  ).join('');

  const tr = document.createElement('tr');
  tr.id = 'po-line-' + idx;
  tr.innerHTML = `
    <td>
      <select name="item_id[]" class="form-control po-item-sel" required onchange="onItemChange(${idx})">
        <option value="">— Select —</option>
        ${options}
      </select>
    </td>
    <td>
      <input type="number" name="quantity[]" class="form-control po-qty" min="1" required
             placeholder="0" oninput="recalcTotal()" style="min-width:90px; width:100%;">
    </td>
    <td>
      <input type="number" name="unit_cost[]" id="po-cost-${idx}" class="form-control po-cost"
             min="0" step="0.01" placeholder="0.00" oninput="recalcTotal()">
    </td>
    <td>
      <input type="text" name="lot_number[]" class="form-control" placeholder="e.g. LOT-001"
             maxlength="100">
    </td>
    <td>
      <input type="date" name="expiry_date[]" class="form-control">
    </td>
    <td>
      <button type="button" class="btn btn-ghost btn-xs text-danger"
              onclick="removePoLine(${idx})"><i class="bi bi-trash"></i></button>
    </td>
  `;
  document.getElementById('poLinesBody').appendChild(tr);
}

function onItemChange(idx) {
  const sel  = document.querySelector(`#po-line-${idx} .po-item-sel`);
  const opt  = sel.options[sel.selectedIndex];
  const cost = opt.dataset.cost || 0;
  document.getElementById('po-cost-' + idx).value = parseFloat(cost).toFixed(2);
  recalcTotal();
}

function removePoLine(idx) {
  document.getElementById('po-line-' + idx)?.remove();
  recalcTotal();
}

function recalcTotal() {
  const qtys  = [...document.querySelectorAll('#poLinesBody .po-qty')];
  const costs = [...document.querySelectorAll('#poLinesBody .po-cost')];
  let total   = 0;
  qtys.forEach((q, i) => {
    total += (parseFloat(q.value) || 0) * (parseFloat(costs[i]?.value) || 0);
  });
  const el = document.getElementById('poLinesTotalRow');
  el.textContent = total > 0 ? 'Estimated Total: ₱ ' + total.toLocaleString('en-PH', {minimumFractionDigits:2}) : '';
}

document.getElementById('createPoForm').addEventListener('submit', async function(e) {
  e.preventDefault();
  const btn  = document.getElementById('createPoBtn');
  const orig = btn.innerHTML;
  btn.disabled = true;
  btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Creating…';

  try {
    const res  = await fetch(PO_API, { method:'POST', body: new FormData(this) });
    const data = await res.json();
    if (data.success) {
      showToast(data.message, 'success');
      Modal.close('createPoModal');
      setTimeout(() => location.reload(), 600);
    } else {
      showToast(data.message, 'error');
    }
  } catch (err) {
    showToast('Network error.', 'error');
  } finally {
    btn.disabled = false;
    btn.innerHTML = orig;
  }
});

// ── View PO ────────────────────────────────────────────────────────────
async function viewPO(id) {
  document.getElementById('viewPoBody').innerHTML = '<div class="text-center text-muted" style="padding:32px;">Loading…</div>';
  Modal.open('viewPoModal');

  const res  = await fetch(PO_API + '?action=get&id=' + id);
  const data = await res.json();
  if (!data.success) {
    document.getElementById('viewPoBody').innerHTML = '<p class="text-danger">Failed to load PO.</p>';
    return;
  }

  const po    = data.po;
  const lines = data.lines;
  document.getElementById('viewPoTitle').innerHTML = `<i class="bi bi-file-earmark-text"></i> ${po.po_number}`;

  const statusColors = { pending:'warning', approved:'info', delivered:'success', cancelled:'secondary' };
  const badgeClass   = statusColors[po.status] || '';

  let linesHtml = lines.map(l => `
    <tr>
      <td class="text-sm">${escHtml(l.item_name)} <span class="text-muted text-xs">(${escHtml(l.unit)})</span></td>
      <td class="text-sm fw-600">${fmtNum(l.quantity_ordered)}</td>
      <td class="text-sm">${l.unit_cost > 0 ? '₱ ' + parseFloat(l.unit_cost).toLocaleString('en-PH',{minimumFractionDigits:2}) : '—'}</td>
      <td class="text-sm fw-600">${l.unit_cost > 0 ? '₱ ' + (l.quantity_ordered*l.unit_cost).toLocaleString('en-PH',{minimumFractionDigits:2}) : '—'}</td>
      <td class="text-sm">${l.lot_number ? escHtml(l.lot_number) : '<span class="text-muted">—</span>'}</td>
      <td class="text-sm">${l.expiry_date ? l.expiry_date : '<span class="text-muted">—</span>'}</td>
    </tr>
  `).join('');

  document.getElementById('viewPoBody').innerHTML = `
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px;">
      <div>
        <div class="text-xs text-muted" style="margin-bottom:2px;">Supplier</div>
        <div class="fw-600">${escHtml(po.supplier_name)}</div>
      </div>
      <div>
        <div class="text-xs text-muted" style="margin-bottom:2px;">Status</div>
        <span class="badge badge-${badgeClass}">${po.status.charAt(0).toUpperCase()+po.status.slice(1)}</span>
      </div>
      <div>
        <div class="text-xs text-muted" style="margin-bottom:2px;">Created By</div>
        <div class="text-sm">${escHtml(po.created_by_name || '—')}</div>
      </div>
      <div>
        <div class="text-xs text-muted" style="margin-bottom:2px;">Created At</div>
        <div class="text-sm">${new Date(po.created_at).toLocaleDateString('en-PH',{year:'numeric',month:'short',day:'numeric'})}</div>
      </div>
      ${po.notes ? `<div style="grid-column:1/-1;">
        <div class="text-xs text-muted" style="margin-bottom:2px;">Notes</div>
        <div class="text-sm">${escHtml(po.notes)}</div>
      </div>` : ''}
    </div>
    <table style="width:100%;">
      <thead><tr><th>Item</th><th>Qty</th><th>Unit Cost</th><th>Subtotal</th><th>Lot No.</th><th>Expiry</th></tr></thead>
      <tbody>${linesHtml}</tbody>
    </table>
  `;
}

// ── Approve / Cancel / Deliver ─────────────────────────────────────────
async function poAction(action, id, poNumber, confirmMsg) {
  if (!confirm(confirmMsg)) return;
  const fd = new FormData();
  fd.append('form_action', action);
  fd.append('id', id);
  fd.append('csrf_token', CSRF_TOKEN);

  const res  = await fetch(PO_API, { method:'POST', body: fd });
  const data = await res.json();
  if (data.success) {
    showToast(data.message, 'success');
    setTimeout(() => location.reload(), 600);
  } else {
    showToast(data.message, 'error');
  }
}

function approvePO(id, poNumber) {
  poAction('approve', id, poNumber, `Approve purchase order ${poNumber}?`);
}
function cancelPO(id, poNumber) {
  poAction('cancel', id, poNumber, `Cancel purchase order ${poNumber}? This cannot be undone.`);
}
function markDelivered(id, poNumber) {
  poAction('mark_delivered', id, poNumber,
    `Mark ${poNumber} as delivered?\n\nThis will automatically create Stock-In records for all items in this order.`);
}

// ── Helpers ────────────────────────────────────────────────────────────
function escHtml(str) {
  return String(str||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
function fmtNum(n) {
  return Number(n).toLocaleString();
}
</script>

<?php include VIEWS_PATH . '/partials/footer.php'; ?>
