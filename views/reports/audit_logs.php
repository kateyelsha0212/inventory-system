<?php
Session::requireRole('admin', 'inventory_officer');
$pageTitle = 'Audit Logs';
$extraHead = '<meta name="csrf-token" content="' . Security::generateCsrfToken() . '">';
include VIEWS_PATH . '/partials/head.php';
?>

<div class="app-layout">
  <?php include VIEWS_PATH . '/partials/sidebar.php'; ?>
  <div style="display:contents">
    <?php include VIEWS_PATH . '/partials/topbar.php'; ?>

    <main class="main-content">
      <div class="page-header">
        <div class="page-header-left">
          <h1>Audit Logs</h1>
          <p>Complete trail of all system actions and changes</p>
        </div>
      </div>

      <div class="filter-bar mb-16">
        <form method="get" class="filter-bar" style="flex-wrap:wrap;">
          <div class="form-group">
            <label class="form-label">Date From</label>
            <input type="date" name="date_from" class="form-control" value="<?= e($_GET['date_from'] ?? date('Y-m-01')) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Date To</label>
            <input type="date" name="date_to" class="form-control" value="<?= e($_GET['date_to'] ?? date('Y-m-d')) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Module</label>
            <select name="module" class="form-control">
              <option value="">All Modules</option>
              <?php foreach (['auth','items','stock_in','stock_out','users'] as $m): ?>
              <option value="<?= $m ?>" <?= ($_GET['module']??'')===$m?'selected':'' ?>><?= ucfirst(str_replace('_',' ',$m)) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group" style="align-self:flex-end;">
            <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-funnel"></i> Filter</button>
            <a href="/inventory-system/audit-logs.php" class="btn btn-ghost btn-sm">Reset</a>
          </div>
        </form>
      </div>

      <div class="card">
        <div class="card-body" style="padding:0;">
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>#</th>
                  <th>User</th>
                  <th>Action</th>
                  <th>Module</th>
                  <th>Record ID</th>
                  <th>IP Address</th>
                  <th>Date &amp; Time</th>
                  <th>Details</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($logs as $log): ?>
                <tr>
                  <td class="text-xs text-muted"><?= $log['id'] ?></td>
                  <td>
                    <div class="text-sm fw-600"><?= e($log['user_name'] ?? 'System') ?></div>
                    <div class="item-sub"><?= e($log['email'] ?? '') ?></div>
                  </td>
                  <td>
                    <?php
                      $actionCls = match(true) {
                        str_contains($log['action'], 'DELETE') => 'badge-danger',
                        str_contains($log['action'], 'CREATE') => 'badge-success',
                        str_contains($log['action'], 'LOGIN')  => 'badge-info',
                        str_contains($log['action'], 'LOGOUT') => 'badge-neutral',
                        default => 'badge-warning',
                      };
                    ?>
                    <span class="badge <?= $actionCls ?>"><?= e($log['action']) ?></span>
                  </td>
                  <td class="text-sm font-mono"><?= e($log['module']) ?></td>
                  <td class="text-xs text-muted"><?= $log['target_id'] ?: '—' ?></td>
                  <td class="text-xs font-mono"><?= e($log['ip_address'] ?? '—') ?></td>
                  <td class="text-xs text-muted"><?= date('M j, Y H:i:s', strtotime($log['created_at'])) ?></td>
                  <td>
                    <?php if ($log['old_values'] || $log['new_values']): ?>
                    <button class="btn btn-ghost btn-sm btn-icon" onclick="showAuditDetail(this)"
                            data-old='<?= e($log['old_values'] ?? '{}') ?>'
                            data-new='<?= e($log['new_values'] ?? '{}') ?>'
                            title="View changes">
                      <i class="bi bi-eye"></i>
                    </button>
                    <?php endif; ?>
                  </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($logs)): ?>
                <tr><td colspan="8"><div class="empty-state"><i class="bi bi-file-earmark-text"></i><p>No audit records found</p></div></td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </main>
  </div>
</div>

<!-- Detail Modal -->
<div class="modal-overlay" id="auditDetailModal">
  <div class="modal wide">
    <div class="modal-header">
      <div class="modal-title"><i class="bi bi-eye"></i> Change Details</div>
      <button class="modal-close" aria-label="Close"><i class="bi bi-x-lg"></i></button>
    </div>
    <div class="modal-body">
      <div class="grid-2">
        <div>
          <div class="form-label mb-16">Before</div>
          <pre id="auditOldVals" style="background:var(--danger-light);border:1px solid var(--danger-border);border-radius:var(--radius);padding:14px;font-size:.78rem;font-family:var(--font-mono);overflow:auto;max-height:300px;color:var(--text-primary);"></pre>
        </div>
        <div>
          <div class="form-label mb-16">After</div>
          <pre id="auditNewVals" style="background:var(--success-light);border:1px solid var(--success-border);border-radius:var(--radius);padding:14px;font-size:.78rem;font-family:var(--font-mono);overflow:auto;max-height:300px;color:var(--text-primary);"></pre>
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="Modal.close('auditDetailModal')">Close</button>
    </div>
  </div>
</div>

<?php
$extraScripts = "
<script>
function showAuditDetail(btn) {
  try {
    const old_ = JSON.parse(btn.dataset.old || '{}');
    const new_ = JSON.parse(btn.dataset.new || '{}');
    document.getElementById('auditOldVals').textContent = JSON.stringify(old_, null, 2);
    document.getElementById('auditNewVals').textContent = JSON.stringify(new_, null, 2);
  } catch {
    document.getElementById('auditOldVals').textContent = btn.dataset.old || '—';
    document.getElementById('auditNewVals').textContent = btn.dataset.new || '—';
  }
  Modal.open('auditDetailModal');
}
</script>";
include VIEWS_PATH . '/partials/footer.php';
?>