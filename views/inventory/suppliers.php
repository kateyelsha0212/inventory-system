<?php
Session::requireAuth();
$pageTitle = 'Suppliers';
$user      = currentUser();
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
          <h1>Suppliers</h1>
          <p>Manage vaccine and supply vendors</p>
        </div>
        <div class="page-header-actions">
          <?php if (in_array($user['role'], ['admin','inventory_officer'], true)): ?>
          <button class="btn btn-primary btn-sm" onclick="Modal.open('addSupplierModal')">
            <i class="bi bi-plus-lg"></i> Add Supplier
          </button>
          <?php endif; ?>
        </div>
      </div>

      <!-- Filter bar -->
      <div class="filter-bar">
        <div class="form-group">
          <input type="text" class="form-control" placeholder="Search name, contact, email…"
                 data-table-search="suppliersTable">
        </div>
        <div class="form-group">
          <select class="form-control" id="filterStatus" onchange="filterSuppliers()">
            <option value="">All Status</option>
            <option value="1">Active</option>
            <option value="0">Inactive</option>
          </select>
        </div>
      </div>

      <!-- Table -->
      <div class="card">
        <div class="card-body" style="padding:0;">
          <div class="table-wrap">
            <table id="suppliersTable">
              <thead>
                <tr>
                  <th>Supplier Name</th>
                  <th>Contact Person</th>
                  <th>Phone</th>
                  <th>Email</th>
                  <th>Address</th>
                  <th>Status</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($suppliers as $s): ?>
                <tr data-supplier-status="<?= $s['is_active'] ?>">
                  <td>
                    <div class="item-name"><?= e($s['name']) ?></div>
                  </td>
                  <td class="text-sm"><?= e($s['contact'] ?? '—') ?></td>
                  <td class="text-sm"><?= e($s['phone']   ?? '—') ?></td>
                  <td class="text-sm"><?= e($s['email']   ?? '—') ?></td>
                  <td class="text-sm text-muted" style="max-width:180px;white-space:normal;"><?= e($s['address'] ?? '—') ?></td>
                  <td>
                    <?php if ($s['is_active']): ?>
                      <span class="badge badge-success">Active</span>
                    <?php else: ?>
                      <span class="badge badge-secondary">Inactive</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <div class="d-flex gap-8">
                      <?php if (in_array($user['role'], ['admin','inventory_officer'], true)): ?>
                      <button class="btn btn-ghost btn-xs"
                              onclick="openEditSupplier(<?= $s['id'] ?>, <?= htmlspecialchars(json_encode($s), ENT_QUOTES) ?>)"
                              title="Edit">
                        <i class="bi bi-pencil"></i>
                      </button>
                      <?php endif; ?>
                      <?php if ($user['role'] === 'admin'): ?>
                      <button class="btn btn-ghost btn-xs"
                              onclick="toggleSupplierStatus(<?= $s['id'] ?>, <?= $s['is_active'] ?>)"
                              title="<?= $s['is_active'] ? 'Deactivate' : 'Activate' ?>">
                        <i class="bi bi-<?= $s['is_active'] ? 'toggle-on text-success' : 'toggle-off text-muted' ?>"></i>
                      </button>
                      
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($suppliers)): ?>
                <tr>
                  <td colspan="7" class="text-center text-muted" style="padding:32px;">
                    No suppliers found. <button class="btn btn-link btn-sm" onclick="Modal.open('addSupplierModal')">Add the first one.</button>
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

<!-- ── ADD SUPPLIER MODAL ───────────────────────────────────────────── -->
<div class="modal-overlay" id="addSupplierModal" onclick="if(event.target===this)Modal.close('addSupplierModal')">
  <div class="modal" style="max-width:540px;">
    <div class="modal-header">
      <h3 class="modal-title"><i class="bi bi-truck"></i> Add Supplier</h3>
      <button class="modal-close" onclick="Modal.close('addSupplierModal')"><i class="bi bi-x-lg"></i></button>
    </div>
    <form id="addSupplierForm">
      <?= Security::csrfField() ?>
      <input type="hidden" name="form_action" value="create">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Supplier Name <span class="required">*</span></label>
          <input type="text" name="name" class="form-control" required placeholder="e.g. DOH Central Warehouse">
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Contact Person</label>
            <input type="text" name="contact" class="form-control" placeholder="Full name">
          </div>
          <div class="form-group">
            <label class="form-label">Phone</label>
            <input type="text" name="phone" class="form-control" placeholder="02-xxxx-xxxx">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control" placeholder="contact@supplier.com">
        </div>
        <div class="form-group">
          <label class="form-label">Address</label>
          <textarea name="address" class="form-control" rows="2" placeholder="Full address"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" onclick="Modal.close('addSupplierModal')">Cancel</button>
        <button type="submit" class="btn btn-primary" id="addSupplierBtn">
          <i class="bi bi-plus-lg"></i> Add Supplier
        </button>
      </div>
    </form>
  </div>
</div>

<!-- ── EDIT SUPPLIER MODAL ──────────────────────────────────────────── -->
<div class="modal-overlay" id="editSupplierModal" onclick="if(event.target===this)Modal.close('editSupplierModal')">
  <div class="modal" style="max-width:540px;">
    <div class="modal-header">
      <h3 class="modal-title"><i class="bi bi-pencil-square"></i> Edit Supplier</h3>
      <button class="modal-close" onclick="Modal.close('editSupplierModal')"><i class="bi bi-x-lg"></i></button>
    </div>
    <form id="editSupplierForm">
      <?= Security::csrfField() ?>
      <input type="hidden" name="form_action" value="update">
      <input type="hidden" name="id" id="editSupplierId">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Supplier Name <span class="required">*</span></label>
          <input type="text" name="name" id="editSupplierName" class="form-control" required>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Contact Person</label>
            <input type="text" name="contact" id="editSupplierContact" class="form-control">
          </div>
          <div class="form-group">
            <label class="form-label">Phone</label>
            <input type="text" name="phone" id="editSupplierPhone" class="form-control">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Email</label>
          <input type="email" name="email" id="editSupplierEmail" class="form-control">
        </div>
        <div class="form-group">
          <label class="form-label">Address</label>
          <textarea name="address" id="editSupplierAddress" class="form-control" rows="2"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" onclick="Modal.close('editSupplierModal')">Cancel</button>
        <button type="submit" class="btn btn-primary" id="editSupplierBtn">
          <i class="bi bi-check-lg"></i> Save Changes
        </button>
      </div>
    </form>
  </div>
</div>

<script>
const SUPPLIER_API = '/inventory-system/api/suppliers.php';

// ── Add ─────────────────────────────────────────────────────────────
document.getElementById('addSupplierForm').addEventListener('submit', async function(e) {
  e.preventDefault();
  const btn  = document.getElementById('addSupplierBtn');
  const orig = btn.innerHTML;
  btn.disabled = true;
  btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Saving…';

  try {
    const res  = await fetch(SUPPLIER_API, { method:'POST', body: new FormData(this) });
    const data = await res.json();
    if (data.success) {
      showToast(data.message, 'success');
      Modal.close('addSupplierModal');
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

// ── Edit ─────────────────────────────────────────────────────────────
function openEditSupplier(id, s) {
  document.getElementById('editSupplierId').value       = id;
  document.getElementById('editSupplierName').value     = s.name    || '';
  document.getElementById('editSupplierContact').value  = s.contact || '';
  document.getElementById('editSupplierPhone').value    = s.phone   || '';
  document.getElementById('editSupplierEmail').value    = s.email   || '';
  document.getElementById('editSupplierAddress').value  = s.address || '';
  Modal.open('editSupplierModal');
}

document.getElementById('editSupplierForm').addEventListener('submit', async function(e) {
  e.preventDefault();
  const btn  = document.getElementById('editSupplierBtn');
  const orig = btn.innerHTML;
  btn.disabled = true;
  btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Saving…';

  try {
    const res  = await fetch(SUPPLIER_API, { method:'POST', body: new FormData(this) });
    const data = await res.json();
    if (data.success) {
      showToast(data.message, 'success');
      Modal.close('editSupplierModal');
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

// ── Toggle active ────────────────────────────────────────────────────
async function toggleSupplierStatus(id, currentState) {
  const action = currentState ? 'deactivate' : 'activate';
  if (!confirm(`${action.charAt(0).toUpperCase() + action.slice(1)} this supplier?`)) return;

  const fd = new FormData();
  fd.append('form_action', 'toggle_active');
  fd.append('id', id);
  fd.append('csrf_token', document.querySelector('meta[name="csrf-token"]').content);

  const res  = await fetch(SUPPLIER_API, { method:'POST', body: fd });
  const data = await res.json();
  if (data.success) {
    showToast('Status updated.', 'success');
    setTimeout(() => location.reload(), 500);
  } else {
    showToast(data.message, 'error');
  }
}

// ── Delete ───────────────────────────────────────────────────────────
async function deleteSupplier(id, name) {
  if (!confirm(`Delete supplier "${name}"?\n\nThis will fail if the supplier has stock-in records.`)) return;

  const fd = new FormData();
  fd.append('form_action', 'delete');
  fd.append('id', id);
  fd.append('csrf_token', document.querySelector('meta[name="csrf-token"]').content);

  const res  = await fetch(SUPPLIER_API, { method:'POST', body: fd });
  const data = await res.json();
  if (data.success) {
    showToast(data.message, 'success');
    setTimeout(() => location.reload(), 500);
  } else {
    showToast(data.message, 'error');
  }
}

// ── Status filter ─────────────────────────────────────────────────────
function filterSuppliers() {
  const val  = document.getElementById('filterStatus').value;
  document.querySelectorAll('#suppliersTable tbody tr[data-supplier-status]').forEach(row => {
    if (val === '') {
      row.style.display = '';
    } else {
      row.style.display = row.dataset.supplierStatus === val ? '' : 'none';
    }
  });
}
</script>

<?php include VIEWS_PATH . '/partials/footer.php'; ?>
