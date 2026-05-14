<?php
// barcode_labels.php — already guarded by barcode-labels.php (admin-only)
?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jsbarcode/3.11.6/JsBarcode.all.min.js"></script>
<style>
/* ── Screen controls ── */
.bc-controls {
  background: var(--card-bg, #fff);
  border: 1px solid var(--border-color, #e5e7eb);
  border-radius: 10px;
  padding: 20px 24px;
  margin-bottom: 24px;
  display: flex;
  flex-wrap: wrap;
  gap: 16px;
  align-items: flex-end;
}
.bc-controls h2 {
  flex: 1 1 100%;
  font-size: 15px;
  font-weight: 700;
  margin-bottom: 4px;
  color: var(--text-primary, #111);
}
.bc-controls .form-group { margin-bottom: 0; }
.bc-controls label.bc-label {
  font-size: 12px;
  color: var(--text-secondary, #666);
  display: flex;
  flex-direction: column;
  gap: 4px;
}
.item-checkboxes {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  flex: 1 1 100%;
}
.item-checkboxes .cb-pill {
  display: flex;
  align-items: center;
  gap: 6px;
  background: var(--surface-2, #f9fafb);
  border: 1px solid var(--border-color, #e5e7eb);
  border-radius: 20px;
  padding: 4px 12px;
  font-size: 12px;
  color: var(--text-primary, #222);
  cursor: pointer;
  transition: background .15s, border-color .15s;
  user-select: none;
}
.item-checkboxes .cb-pill:hover { background: var(--matcha-50, #f0f7ee); }
.item-checkboxes .cb-pill input[type=checkbox] {
  accent-color: var(--matcha-600, #4a7c59);
  width: 14px; height: 14px; cursor: pointer;
}
.item-checkboxes .cb-pill.checked {
  background: var(--matcha-50, #f0f7ee);
  border-color: var(--matcha-400, #6fa37d);
}

.bc-actions { margin-left: auto; display: flex; gap: 8px; align-items: flex-end; }

/* ── Label sheet ── */
#bc-label-sheet {
  display: grid;
  gap: 6px;
  justify-content: center;
  margin-top: 4px;
}

/* ── Individual label ── */
.bc-label-card {
  background: #fff;
  border: 1.5px solid #333;
  border-radius: 4px;
  padding: 6px 8px 4px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 2px;
  overflow: hidden;
  page-break-inside: avoid;
  break-inside: avoid;
}
.bc-label-org {
  font-size: 6px;
  font-weight: 700;
  color: #555;
  letter-spacing: 0.8px;
  text-transform: uppercase;
  text-align: center;
  border-bottom: 0.5px solid #ddd;
  width: 100%;
  padding-bottom: 2px;
  margin-bottom: 1px;
  font-family: 'Courier New', monospace;
}
.bc-label-name {
  font-size: 8.5px;
  font-weight: 700;
  color: #111;
  text-align: center;
  line-height: 1.2;
  max-width: 100%;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  font-family: 'Courier New', monospace;
}
.bc-label-brand {
  font-size: 7px;
  color: #666;
  text-align: center;
  font-style: italic;
  font-family: 'Courier New', monospace;
}
.bc-label-card svg { max-width: 100%; height: auto; }
.bc-label-code {
  font-size: 7.5px;
  font-weight: 700;
  color: #111;
  letter-spacing: 1.5px;
  text-align: center;
  font-family: 'Courier New', monospace;
}
.bc-label-unit {
  font-size: 6.5px;
  color: #888;
  text-align: center;
  font-family: 'Courier New', monospace;
}
.bc-empty {
  padding: 60px 20px;
  text-align: center;
  color: var(--text-secondary, #888);
  font-size: 14px;
}

/* ── Print ── */
@media print {
  @page { margin: 8mm; size: A4; }
  body { background: #fff !important; padding: 0 !important; }
  .app-layout { display: block !important; }
  .sidebar, .topbar, .page-header, .bc-controls, .main-content > *:not(#bc-sheet-wrap) {
    display: none !important;
  }
  #bc-sheet-wrap { display: block !important; }
  #bc-label-sheet { gap: 4px; }
  .bc-label-card { border: 1px solid #333; }
}
</style>

<div class="app-layout">
  <?php include VIEWS_PATH . '/partials/sidebar.php'; ?>
  <div style="display:contents">
    <?php include VIEWS_PATH . '/partials/topbar.php'; ?>

    <main class="main-content">
      <div class="page-header">
        <div class="page-header-left">
          <h1>Barcode Labels</h1>
          <p>Generate and print barcode labels for inventory items</p>
        </div>
        <div class="page-header-actions">
          <button class="btn btn-primary btn-sm" onclick="window.print()">
            <i class="bi bi-printer"></i> Print Labels
          </button>
        </div>
      </div>

      <!-- Controls -->
      <div class="bc-controls" id="bcControls">
        <h2><i class="bi bi-tag"></i> Label Settings</h2>

        <!-- Item checkboxes (auto-populated from PHP) -->
        <div style="flex:1 1 100%">
          <div style="font-size:12px; color:var(--text-secondary,#666); margin-bottom:8px; font-weight:600;">
            SELECT ITEMS
            <button class="btn btn-ghost btn-sm" style="font-size:11px;padding:2px 8px;margin-left:8px;" onclick="toggleAll(true)">All</button>
            <button class="btn btn-ghost btn-sm" style="font-size:11px;padding:2px 8px;" onclick="toggleAll(false)">None</button>
          </div>
          <div class="item-checkboxes" id="itemCheckboxes">
            <?php foreach ($items as $item): ?>
            <?php if (!$item['barcode']) continue; ?>
            <label class="cb-pill checked" id="pill-<?= $item['id'] ?>">
              <input type="checkbox" value="<?= $item['id'] ?>" checked
                     onchange="updatePill(this); render()">
              <span><?= e($item['barcode']) ?></span>
              <span style="color:var(--text-secondary,#888);">– <?= e($item['brand']) ?></span>
            </label>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Layout controls -->
        <label class="bc-label">
          Copies per item
          <input type="number" id="bcCopies" class="form-control" value="1" min="1" max="20" style="width:80px;" oninput="render()">
        </label>
        <label class="bc-label">
          Columns
          <select id="bcCols" class="form-control" style="width:120px;" onchange="render()">
            <option value="2">2 per row</option>
            <option value="3" selected>3 per row</option>
            <option value="4">4 per row</option>
            <option value="5">5 per row</option>
          </select>
        </label>
        <label class="bc-label">
          Label size
          <select id="bcSize" class="form-control" style="width:180px;" onchange="render()">
            <option value="small">Small (50×28mm)</option>
            <option value="medium" selected>Medium (65×38mm)</option>
            <option value="large">Large (90×50mm)</option>
          </select>
        </label>
      </div>

      <!-- Label Sheet -->
      <div id="bc-sheet-wrap">
        <div id="bc-label-sheet"></div>
      </div>
    </main>
  </div>
</div>

<script>
// Items data from PHP — auto-synced from database
const BC_ITEMS = <?= json_encode(array_values(array_filter($items, fn($i) => !empty($i['barcode']))), JSON_HEX_TAG) ?>;

const BC_SIZES = {
  small:  { w: '50mm',  h: '28mm', bw: 1.2, bh: 22 },
  medium: { w: '65mm',  h: '38mm', bw: 1.6, bh: 30 },
  large:  { w: '90mm',  h: '50mm', bw: 2.2, bh: 40 },
};

function updatePill(cb) {
  const pill = document.getElementById('pill-' + cb.value);
  if (pill) pill.classList.toggle('checked', cb.checked);
}

function toggleAll(state) {
  document.querySelectorAll('#itemCheckboxes input[type=checkbox]').forEach(cb => {
    cb.checked = state;
    updatePill(cb);
  });
  render();
}

function render() {
  const cols    = parseInt(document.getElementById('bcCols').value);
  const copies  = Math.max(1, parseInt(document.getElementById('bcCopies').value) || 1);
  const sizeKey = document.getElementById('bcSize').value;
  const size    = BC_SIZES[sizeKey];

  const checkedIds = new Set(
    [...document.querySelectorAll('#itemCheckboxes input:checked')].map(cb => parseInt(cb.value))
  );

  const sheet = document.getElementById('bc-label-sheet');
  sheet.innerHTML = '';

  const selected = BC_ITEMS.filter(item => checkedIds.has(item.id));
  if (!selected.length) {
    sheet.innerHTML = '<div class="bc-empty"><i class="bi bi-tag" style="font-size:32px;display:block;margin-bottom:8px;"></i>Select items above to generate labels</div>';
    return;
  }

  sheet.style.gridTemplateColumns = `repeat(${cols}, ${size.w})`;

  const toRender = [];
  selected.forEach(item => {
    for (let c = 0; c < copies; c++) toRender.push(item);
  });

  toRender.forEach((item, idx) => {
    const div = document.createElement('div');
    div.className = 'bc-label-card';
    div.style.width  = size.w;
    div.style.height = size.h;

    const svgId = 'bc-svg-' + idx;
    div.innerHTML = `
      <div class="bc-label-org">Animal Bite Treatment Center</div>
      <div class="bc-label-name" title="${item.name}">${item.name}</div>
      <div class="bc-label-brand">${item.brand || ''}</div>
      <svg id="${svgId}"></svg>
      <div class="bc-label-code">${item.barcode}</div>
      <div class="bc-label-unit">${item.unit} · ${item.category}</div>
    `;
    sheet.appendChild(div);

    requestAnimationFrame(() => {
      try {
        JsBarcode('#' + svgId, item.barcode, {
          format: 'CODE128',
          width: size.bw,
          height: size.bh,
          displayValue: false,
          margin: 2,
        });
      } catch(e) { console.warn('Barcode error:', e); }
    });
  });
}

render();
</script>
