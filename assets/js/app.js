/* ============================================================
   ABTC Inventory System - Main Application JS
   ============================================================ */

'use strict';

/* ---- CSRF helper ------------------------------------------ */
const CSRF = {
  token: () => document.querySelector('meta[name="csrf-token"]')?.content || '',
};

/* ---- Toast ------------------------------------------------ */
const Toast = {
  container: null,
  init() {
    this.container = document.getElementById('toastContainer');
  },
  show(message, type = 'success', duration = 4000) {
    if (!this.container) this.init();
    const icons = {
      success: 'bi-check-circle-fill',
      error:   'bi-x-circle-fill',
      warning: 'bi-exclamation-triangle-fill',
      info:    'bi-info-circle-fill'
    };
    const t = document.createElement('div');
    t.className = `toast ${type}`;
    t.innerHTML = `
      <i class="bi ${icons[type] || icons.info} toast-icon"></i>
      <span class="toast-msg">${escHtml(message)}</span>
      <button class="toast-close" aria-label="Close"><i class="bi bi-x"></i></button>`;
    t.querySelector('.toast-close').onclick = () => this.remove(t);
    this.container.appendChild(t);
    if (duration > 0) setTimeout(() => this.remove(t), duration);
    return t;
  },
  remove(t) {
    t.classList.add('out');
    t.addEventListener('animationend', () => t.remove(), { once: true });
  },
  success: (m, d) => Toast.show(m, 'success', d),
  error:   (m, d) => Toast.show(m, 'error', d),
  warning: (m, d) => Toast.show(m, 'warning', d),
};

/* ---- Modal ------------------------------------------------ */
const Modal = {
  open(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.classList.add('open');
    document.body.style.overflow = 'hidden';
    el.querySelector('.modal-close')?.focus();
  },
  close(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.classList.remove('open');
    document.body.style.overflow = '';
  },
  closeAll() {
    document.querySelectorAll('.modal-overlay.open').forEach(m => {
      m.classList.remove('open');
    });
    document.body.style.overflow = '';
  },
};

/* ---- AJAX helper ------------------------------------------ */
async function apiPost(url, data = {}) {
  data.csrf_token = CSRF.token();
  const body = data instanceof FormData ? data : (() => {
    const fd = new FormData();
    Object.entries(data).forEach(([k, v]) => fd.append(k, v ?? ''));
    fd.set('csrf_token', CSRF.token());
    return fd;
  })();

  const res = await fetch(url, {
    method: 'POST',
    headers: { 'X-Requested-With': 'XMLHttpRequest' },
    body,
  });
  return res.json();
}

async function apiGet(url, params = {}) {
  const qs = new URLSearchParams(params).toString();
  const res = await fetch(qs ? `${url}?${qs}` : url, {
    headers: { 'X-Requested-With': 'XMLHttpRequest' },
  });
  const text = await res.text();
  try {
    return JSON.parse(text);
  } catch {
    console.error('apiGet non-JSON response from', url, ':', text);
    return { success: false, message: 'Server error. Check console (F12) for details.' };
  }
}

/* ---- XSS escape ------------------------------------------- */
function escHtml(str) {
  const d = document.createElement('div');
  d.textContent = String(str ?? '');
  return d.innerHTML;
}

/* ---- Number format ---------------------------------------- */
function fmtNum(n) { return Number(n).toLocaleString('en-PH'); }
function fmtMoney(n) {
  return '&#8369; ' + Number(n).toLocaleString('en-PH', { minimumFractionDigits: 2 });
}

/* ---- Sidebar toggle --------------------------------------- */
function initSidebar() {
  const toggle = document.getElementById('sidebarToggle');
  const sidebar = document.getElementById('sidebar');
  if (!toggle || !sidebar) return;

  // Restore saved collapsed state on desktop
  const isCollapsed = localStorage.getItem('sidebar_collapsed') === 'true';
  if (isCollapsed && window.innerWidth > 768) {
    sidebar.classList.add('collapsed');
    document.querySelector('.app-layout')?.classList.add('sidebar-collapsed');
  }

  // Toggle on button click
  toggle.addEventListener('click', () => {
    if (window.innerWidth <= 768) {
      // Mobile: slide in/out
      sidebar.classList.toggle('open');
    } else {
      // Desktop: collapse/expand
      sidebar.classList.toggle('collapsed');
      document.querySelector('.app-layout')?.classList.toggle('sidebar-collapsed');
      localStorage.setItem('sidebar_collapsed',
        sidebar.classList.contains('collapsed') ? 'true' : 'false'
      );
    }
  });

  // Close sidebar on outside click (mobile only)
  document.addEventListener('click', (e) => {
    if (
      window.innerWidth <= 768 &&
      sidebar.classList.contains('open') &&
      !sidebar.contains(e.target) &&
      !toggle.contains(e.target)
    ) {
      sidebar.classList.remove('open');
    }
  });
}

/* ---- Dropdown menus --------------------------------------- */
function initDropdowns() {
  document.querySelectorAll('[data-dropdown-trigger]').forEach(trigger => {
    const targetId = trigger.dataset.dropdownTrigger;
    const menu = document.getElementById(targetId);
    if (!menu) return;
    trigger.addEventListener('click', (e) => {
      e.stopPropagation();
      const isOpen = menu.classList.contains('open');
      closeAllDropdowns();
      if (!isOpen) menu.classList.add('open');
    });
  });

  // ID-based dropdowns
  const pairs = [
    ['alertBell', 'alertsDropdown'],
    ['profileBtn', 'profileDropdown'],
  ];
  pairs.forEach(([btnId, menuId]) => {
    const btn  = document.getElementById(btnId);
    const menu = document.getElementById(menuId);
    if (!btn || !menu) return;
    btn.addEventListener('click', (e) => {
      e.stopPropagation();
      const isOpen = menu.classList.contains('open');
      closeAllDropdowns();
      if (!isOpen) {
        menu.classList.add('open');
        if (menuId === 'alertsDropdown') loadAlerts();
      }
    });
  });

  document.addEventListener('click', closeAllDropdowns);
}

function closeAllDropdowns() {
  document.querySelectorAll('.dropdown-card.open').forEach(d => d.classList.remove('open'));
}

/* ---- Load low-stock alerts into topbar -------------------- */
async function loadAlerts() {
  const list  = document.getElementById('alertsList');
  const count = document.getElementById('alertCount');
  const dot   = document.getElementById('alertDot');
  if (!list) return;

  try {
    const data = await apiGet('/inventory-system/api/alerts.php');
    if (!data.alerts || !data.alerts.length) {
      list.innerHTML = '<div class="dropdown-empty">No active alerts</div>';
      if (count) count.textContent = '0 alerts';
      if (dot)   dot.style.display = 'none';
      return;
    }

    if (count) count.textContent = data.alerts.length + ' alert(s)';
    if (dot)   dot.style.display = '';

    list.innerHTML = data.alerts.map(a => {
      const cls  = a.stock_at_alert === 0 ? 'danger'        : 'warning';
      const icon = a.stock_at_alert === 0 ? 'bi-slash-circle': 'bi-exclamation-triangle';
      return `<div class="alert-item">
        <div class="alert-icon ${cls}"><i class="bi ${icon}"></i></div>
        <div class="alert-body">
          <div class="alert-name">${escHtml(a.item_name)}</div>
          <div class="alert-detail">
            Stock: ${fmtNum(a.stock_at_alert)} / Reorder: ${fmtNum(a.reorder_level)}
          </div>
        </div>
      </div>`;
    }).join('');
  } catch {
    list.innerHTML = '<div class="dropdown-empty">Failed to load alerts</div>';
  }
}

/* ---- Pusher real-time ------------------------------------- */
function initPusher(key, cluster) {
  if (!key || key === 'your_key_here') return;

  const script  = document.createElement('script');
  script.src    = 'https://js.pusher.com/8.2.0/pusher.min.js';
  script.onload = () => {
    Pusher.logToConsole = false;
    const pusher = new Pusher(key, { cluster });

    const invCh = pusher.subscribe('inventory-channel');
    invCh.bind('stock-updated', (data) => {
  Toast.show(
    `Stock ${data.type === 'in' ? 'received' : 'dispensed'}: ${data.item_name} ` +
    `(${data.type === 'in' ? '+' : '-'}${fmtNum(data.quantity)})`,
    data.type === 'in' ? 'success' : 'warning'
  );
  updateStockDisplay(data);
  // Refresh recent transactions table on other devices
  if (typeof refreshRecentTable === 'function') refreshRecentTable(data.type);
});

    const alertCh = pusher.subscribe('alerts-channel');
    alertCh.bind('low-stock-alert', (data) => {
      Toast.warning(`Low stock: ${data.item_name} — only ${fmtNum(data.stock)} left!`, 6000);
      const dot = document.getElementById('alertDot');
      if (dot) dot.style.display = '';
    });

    const actCh = pusher.subscribe('activity-channel');
    actCh.bind('new-activity', (data) => { prependActivityItem(data); });

    const dashCh = pusher.subscribe('dashboard-channel');
    dashCh.bind('dashboard-refresh', () => {
      if (typeof refreshDashboardStats === 'function') refreshDashboardStats();
    });
  };
  document.head.appendChild(script);
}

function updateStockDisplay(data) {
  document.querySelectorAll(`[data-item-stock="${data.item_id}"]`).forEach(el => {
    el.textContent = fmtNum(data.new_stock);
  });
  document.querySelectorAll(`[data-item-stock-bar="${data.item_id}"]`).forEach(el => {
    const reorder = parseInt(el.dataset.reorder || 0);
    const pct     = reorder > 0
      ? Math.min(100, Math.round((data.new_stock / (reorder * 3)) * 100))
      : 100;
    el.style.width  = pct + '%';
    el.className    = 'stock-bar-fill' +
      (data.new_stock === 0 ? ' danger' : data.new_stock <= reorder ? ' warning' : '');
  });
}

function prependActivityItem(data) {
  const feed = document.getElementById('activityFeed');
  if (!feed) return;
  const cls  = data.type === 'in' ? 'in' : data.type === 'out' ? 'out' : 'alert';
  const icon = data.type === 'in'
    ? 'bi-box-arrow-in-down'
    : data.type === 'out' ? 'bi-box-arrow-up' : 'bi-bell';
  const item = document.createElement('div');
  item.className = 'activity-item';
  item.innerHTML = `
    <div class="activity-dot ${cls}"><i class="bi ${icon}"></i></div>
    <div class="activity-body">
      <div class="activity-msg">${escHtml(data.message)}</div>
      <div class="activity-time">just now</div>
    </div>`;
  feed.prepend(item);
  const items = feed.querySelectorAll('.activity-item');
  if (items.length > 15) items[items.length - 1].remove();
}

/* ---- Form submission helper ------------------------------- */
function initForms() {
  document.querySelectorAll('[data-ajax-form]').forEach(form => {
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const btn          = form.querySelector('[type="submit"]');
      const originalText = btn?.innerHTML;
      if (btn) {
        btn.disabled  = true;
        btn.innerHTML = `<span class="spinner"></span> Processing...`;
      }

      try {
        const fd = new FormData(form);
        fd.set('csrf_token', CSRF.token());
        // Fix: use getAttribute to avoid form.action being clobbered by input[name="action"]
        if (form.dataset.action) fd.set('action', form.dataset.action);
        const actionUrl = form.getAttribute('action') || window.location.href;
        const res  = await fetch(actionUrl, {
          method:  'POST',
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
          body:    fd,
        });

        let data;
        const text = await res.text();
        try {
          data = JSON.parse(text);
        } catch {
          console.error('Non-JSON response from server:', text);
          Toast.error('Server error: unexpected response. Check browser console (F12) for details.');
          return;
        }

        if (data.success) {
          Toast.success(data.message || 'Saved successfully.');
          if (data.redirect) {
            setTimeout(() => location.href = data.redirect, 800);
            return;
          }
          if (form.dataset.closeModal) Modal.close(form.dataset.closeModal);
          if (form.dataset.reload)     setTimeout(() => location.reload(), 600);
          form.reset();
          if (typeof onFormSuccess === 'function') onFormSuccess(form, data);
        } else {
          Toast.error(data.message || 'An error occurred.');
        }
      } catch (err) {
        console.error('Form submit error:', err);
        Toast.error('Network error: ' + (err.message || 'Please try again.'));
      } finally {
        if (btn) {
          btn.disabled  = false;
          btn.innerHTML = originalText;
        }
      }
    });
  });
}

/* ---- Confirm delete --------------------------------------- */
function initDeleteButtons() {
  document.addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-delete]');
    if (!btn) return;
    if (!confirm(btn.dataset.confirm || 'Are you sure you want to delete this item?')) return;

    btn.disabled = true;
    try {
      const data = await apiPost(
        btn.dataset.deleteUrl || '/inventory-system/api/items.php',
        { action: 'delete', id: btn.dataset.delete }
      );
      if (data.success) {
        Toast.success(data.message || 'Deleted successfully.');
        const row = btn.closest('tr, .card');
        if (row) row.remove();
        if (typeof onDeleteSuccess === 'function') onDeleteSuccess(btn, data);
      } else {
        Toast.error(data.message || 'Delete failed.');
        btn.disabled = false;
      }
    } catch {
      Toast.error('Network error.');
      btn.disabled = false;
    }
  });
}

/* ---- Modal close on overlay click / ESC ------------------- */
function initModalEvents() {
  document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', (e) => {
      if (e.target === overlay) Modal.closeAll();
    });
    overlay.querySelectorAll('.modal-close').forEach(btn => {
      btn.addEventListener('click', () => Modal.closeAll());
    });
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') Modal.closeAll();
  });
}

/* ---- Barcode scanner (QuaggaJS) --------------------------- */
const Scanner = {
  active:   false,
  callback: null,
  stream:   null,

  async start(containerId, onDetect) {
    this.callback = onDetect;
    const container = document.getElementById(containerId);
    if (!container) return;

    // Check if camera API exists
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      this.showManualOnly(container);
      Toast.warning('Camera not available. Use manual barcode entry below.');
      return;
    }

    // Request camera permission
    try {
      const testStream = await navigator.mediaDevices.getUserMedia({
        video: { facingMode: 'environment', width: 640, height: 480 },
      });
      // Stop test stream immediately
      testStream.getTracks().forEach(t => t.stop());
    } catch (err) {
      this.showManualOnly(container);
      Toast.warning('Camera access denied. Use manual barcode entry below.');
      return;
    }

    // Load Quagga
    if (!window.Quagga) {
      Toast.error('Scanner library not loaded.');
      return;
    }

    this.active = true;

    Quagga.init({
      inputStream: {
        name: 'Live',
        type: 'LiveStream',
        target: container,
        constraints: {
          facingMode: 'environment',
          width:  640,
          height: 480,
        },
      },
      locator:      { patchSize: 'medium', halfSample: true },
      numOfWorkers: navigator.hardwareConcurrency || 2,
      frequency:    10,
      decoder: {
        readers: [
          'code_128_reader',
          'ean_reader',
          'ean_8_reader',
          'code_39_reader',
          'upc_reader',
          'upc_e_reader',
        ],
      },
      locate: true,
    }, (err) => {
      if (err) {
        Toast.error('Scanner failed to start: ' + (err.message || err));
        this.active = false;
        return;
      }
      Quagga.start();
      const status = container.querySelector('.scanner-status');
      if (status) status.textContent = 'Scanner active — align barcode within the frame';
    });

    Quagga.onDetected((result) => {
      const code = result.codeResult?.code;
      if (code && this.callback) {
        this.stop();
        this.callback(code);
      }
    });

    Quagga.onProcessed((result) => {
      const canvas = container.querySelector('canvas');
      if (!canvas || !result) return;
      const ctx = canvas.getContext('2d');
      ctx.clearRect(0, 0, canvas.width, canvas.height);
      if (result.boxes) {
        result.boxes.filter(b => b !== result.box).forEach(box => {
          Quagga.ImageDebug.drawPath(box, { x: 0, y: 1 }, ctx,
            { color: 'rgba(132,178,94,.4)', lineWidth: 1 });
        });
      }
      if (result.box) {
        Quagga.ImageDebug.drawPath(result.box, { x: 0, y: 1 }, ctx,
          { color: '#84b25e', lineWidth: 2 });
      }
    });
  },

  showManualOnly(container) {
    container.innerHTML = `
      <div style="
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        height: 180px;
        background: var(--matcha-900);
        border-radius: var(--radius-lg);
        text-align: center;
        padding: 24px;
      ">
        <i class="bi bi-camera-video-off"
           style="font-size:2rem; color:var(--matcha-400); margin-bottom:12px;"></i>
        <p style="color:var(--matcha-300); font-size:.85rem; margin-bottom:4px;">
          Camera unavailable
        </p>
        <p style="color:var(--matcha-400); font-size:.75rem;">
          Use the manual barcode entry field below
        </p>
      </div>`;
  },

  stop() {
    if (!this.active) return;
    try { Quagga.stop(); } catch (e) {}
    this.active = false;
    if (this.stream) {
      this.stream.getTracks().forEach(t => t.stop());
      this.stream = null;
    }
  },
};

/* ---- Table search filter ---------------------------------- */
function initTableSearch() {
  document.querySelectorAll('[data-table-search]').forEach(input => {
    const targetId = input.dataset.tableSearch;
    const table    = document.getElementById(targetId);
    if (!table) return;
    input.addEventListener('input', () => {
      const q = input.value.toLowerCase();
      table.querySelectorAll('tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
      });
    });
  });
}

/* ---- showToast alias (shorthand used in view scripts) ----- */
function showToast(message, type = 'info') { Toast.show(message, type); }

/* ---- Initialize everything -------------------------------- */
document.addEventListener('DOMContentLoaded', () => {
  Toast.init();
  initSidebar();
  initDropdowns();
  initForms();
  initDeleteButtons();
  initModalEvents();
  initTableSearch();

  // Init Pusher if credentials available
  const pusherKey     = document.querySelector('meta[name="pusher-key"]')?.content;
  const pusherCluster = document.querySelector('meta[name="pusher-cluster"]')?.content;
  if (pusherKey && pusherKey !== 'your_key_here') initPusher(pusherKey, pusherCluster);
});