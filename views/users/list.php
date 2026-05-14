<?php
Session::requireRole('admin');
$pageTitle = 'User Management';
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
          <h1>User Management</h1>
          <p>Manage system users and role assignments</p>
        </div>
        <div class="page-header-actions">
          <button class="btn btn-primary btn-sm" onclick="Modal.open('addUserModal')">
            <i class="bi bi-person-plus"></i> Add User
          </button>
        </div>
      </div>

      <div class="card">
        <div class="card-header" style="padding:14px 22px;">
          <div class="form-group" style="margin:0;max-width:300px;">
            <input type="text" class="form-control" placeholder="Search users..." data-table-search="usersTable">
          </div>
        </div>
        <div class="card-body" style="padding:0;">
          <div class="table-wrap">
            <table id="usersTable">
              <thead>
                <tr>
                  <th>Name</th>
                  <th>Email</th>
                  <th>Role</th>
                  <th>Status</th>
                  <th>Last Login</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                  <td>
                    <div class="d-flex align-center gap-8">

                      <!-- Avatar: photo or initials -->
                      <label class="avatar-upload-wrap" title="Click to change photo"
                             onclick="triggerAvatarUpload(<?= $u['id'] ?>)">
                        <?php if (!empty($u['avatar'])): ?>
                          <img src="/inventory-system/<?= e($u['avatar']) ?>"
                               id="avatarImg<?= $u['id'] ?>"
                               class="user-avatar sm user-avatar-img"
                               style="width:32px;height:32px;">
                        <?php else: ?>
                          <div class="user-avatar sm" id="avatarImg<?= $u['id'] ?>">
                            <?= strtoupper(substr($u['first_name'],0,1) . substr($u['last_name'],0,1)) ?>
                          </div>
                        <?php endif; ?>
                        <div class="avatar-upload-overlay"><i class="bi bi-camera"></i></div>
                      </label>
                      <!-- Hidden file input per user -->
                      <input type="file" id="avatarInput<?= $u['id'] ?>"
                             accept="image/*" style="display:none"
                             onchange="uploadAvatar(<?= $u['id'] ?>, this)">

                      <div>
                        <div class="item-name"><?= e($u['first_name'].' '.$u['last_name']) ?></div>
                      </div>
                    </div>
                  </td>
                  <td class="text-sm"><?= e($u['email']) ?></td>
                  <td>
                    <?php
                      $roleCls = match($u['role_name']) {
                        'admin'              => 'badge-danger',
                        'inventory_officer'  => 'badge-warning',
                        default              => 'badge-info',
                      };
                    ?>
                    <span class="badge <?= $roleCls ?>"><?= e($u['role_label']) ?></span>
                  </td>
                  <td>
                    <?php if ($u['is_active']): ?>
                    <span class="badge badge-success"><i class="bi bi-check-circle"></i> Active</span>
                    <?php else: ?>
                    <span class="badge badge-neutral"><i class="bi bi-dash-circle"></i> Inactive</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-xs text-muted">
                    <?= $u['last_login'] ? date('M j, Y H:i', strtotime($u['last_login'])) : 'Never' ?>
                  </td>
                  <td>
                    <div class="d-flex gap-8">
                      <button class="btn btn-sm btn-ghost" onclick="openEditUser(<?= $u['id'] ?>)" title="Edit">
                        <i class="bi bi-pencil"></i>
                      </button>
                    </div>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </main>
  </div>
</div>

<!-- Add User Modal -->
<div class="modal-overlay" id="addUserModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title"><i class="bi bi-person-plus"></i> Add New User</div>
      <button class="modal-close"><i class="bi bi-x-lg"></i></button>
    </div>
    <form action="/inventory-system/api/users.php" method="post" data-ajax-form data-close-modal="addUserModal" data-reload="1" data-action="create">
      <input type="hidden" name="form_action" value="create">
      <?= Security::csrfField() ?>
      <div class="modal-body">
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">First Name <span class="required">*</span></label>
            <input type="text" name="first_name" class="form-control" required>
          </div>
          <div class="form-group">
            <label class="form-label">Last Name <span class="required">*</span></label>
            <input type="text" name="last_name" class="form-control" required>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Email Address <span class="required">*</span></label>
          <input type="email" name="email" class="form-control" required>
        </div>
        <div class="form-group">
          <label class="form-label">Role <span class="required">*</span></label>
          <select name="role_id" class="form-control" required>
            <?php foreach ($roles as $role): ?>
            <option value="<?= $role['id'] ?>"><?= e($role['label']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Password <span class="required">*</span></label>
            <input type="password" name="password" class="form-control" required minlength="8" placeholder="Min. 8 characters">
          </div>
          <div class="form-group">
            <label class="form-label">Confirm Password</label>
            <input type="password" name="password_confirm" class="form-control" placeholder="Repeat password">
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" onclick="Modal.close('addUserModal')">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Create User</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit User Modal -->
<div class="modal-overlay" id="editUserModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title"><i class="bi bi-pencil"></i> Edit User</div>
      <button class="modal-close"><i class="bi bi-x-lg"></i></button>
    </div>
    <form action="/inventory-system/api/users.php" method="post" data-ajax-form data-close-modal="editUserModal" data-reload="1">
      <?= Security::csrfField() ?>
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="id" id="editUserId">
      <div class="modal-body">
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">First Name</label>
            <input type="text" name="first_name" id="editUserFirst" class="form-control" required>
          </div>
          <div class="form-group">
            <label class="form-label">Last Name</label>
            <input type="text" name="last_name" id="editUserLast" class="form-control" required>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Email</label>
          <input type="email" name="email" id="editUserEmail" class="form-control" required>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Role</label>
            <select name="role_id" id="editUserRole" class="form-control">
              <?php foreach ($roles as $role): ?>
              <option value="<?= $role['id'] ?>"><?= e($role['label']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Status</label>
            <select name="is_active" id="editUserActive" class="form-control">
              <option value="1">Active</option>
              <option value="0">Inactive</option>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">New Password <span class="text-muted" style="font-weight:400;">(leave blank to keep current)</span></label>
          <input type="password" name="password" class="form-control" minlength="8" placeholder="Min. 8 characters">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" onclick="Modal.close('editUserModal')">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Save Changes</button>
      </div>
    </form>
  </div>
</div>

<?php
$extraScripts = "
<script>
// ── Open edit modal ──────────────────────────────────────────────────────────
async function openEditUser(id) {
  const data = await apiGet('/inventory-system/api/users.php', { action: 'get', id });
  if (!data.success) { Toast.error('Failed to load user.'); return; }
  const u = data.user;
  document.getElementById('editUserId').value     = u.id;
  document.getElementById('editUserFirst').value  = u.first_name;
  document.getElementById('editUserLast').value   = u.last_name;
  document.getElementById('editUserEmail').value  = u.email;
  document.getElementById('editUserRole').value   = u.role_id;
  document.getElementById('editUserActive').value = u.is_active;
  Modal.open('editUserModal');
}

// ── Avatar upload ────────────────────────────────────────────────────────────
function triggerAvatarUpload(userId) {
  document.getElementById('avatarInput' + userId).click();
}

async function uploadAvatar(userId, input) {
  if (!input.files.length) return;
  const fd = new FormData();
  fd.append('action', 'upload_avatar');
  fd.append('avatar', input.files[0]);

  const res  = await fetch('/inventory-system/api/profile.php', { method:'POST', body: fd });
  const data = await res.json();

  if (data.success) {
    const el = document.getElementById('avatarImg' + userId);
    if (el.tagName === 'IMG') {
      el.src = data.avatar + '?t=' + Date.now();
    } else {
      // Replace initials div with img
      const img = document.createElement('img');
      img.src       = data.avatar;
      img.id        = 'avatarImg' + userId;
      img.className = 'user-avatar sm user-avatar-img';
      img.style     = 'width:32px;height:32px;';
      el.replaceWith(img);
    }
    if (typeof Toast !== 'undefined') Toast.success('Profile photo updated!');
  } else {
    if (typeof Toast !== 'undefined') Toast.error(data.message || 'Upload failed.');
  }
}
</script>";
include VIEWS_PATH . '/partials/footer.php';
?>