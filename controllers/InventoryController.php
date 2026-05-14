<?php
/**
 * Inventory Controller
 */
class InventoryController
{
    private ItemModel  $items;
    private StockModel $stock;

    public function __construct()
    {
        $this->items = new ItemModel();
        $this->stock = new StockModel();
    }

    // ---------------------------------------------------------------
    // Items CRUD
    // ---------------------------------------------------------------
   public function listItems(): void
{
    Session::requireAuth();
    $filters    = [
        'search'       => $_GET['search']      ?? '',
        'category_id'  => $_GET['category_id'] ?? '',
        'stock_status' => $_GET['stock_status'] ?? '',
    ];
    $items      = $this->items->getAll($filters);
    $categories = $this->items->getCategories();
    $lowStock   = $this->items->getLowStockItems();

    // Make sure variables are always arrays
    $items      = $items      ?: [];
    $categories = $categories ?: [];
    $lowStock   = $lowStock   ?: [];

    include VIEWS_PATH . '/inventory/list.php';
}

    public function createItem(): void
    {
        Session::requireRole('admin', 'inventory_officer');
        Security::requireCsrf();

        $data = $_POST;
        if (empty($data['name'])) {
            jsonResponse(['success' => false, 'message' => 'Item name is required.'], 422);
        }

        $id = $this->items->create($data);
        logAudit('CREATE', 'items', $id, null, $data);

        PusherService::dashboardRefresh(['event' => 'item_created', 'item_id' => $id]);

        jsonResponse(['success' => true, 'message' => 'Item created successfully.', 'id' => $id]);
    }

    public function updateItem(): void
    {
        Session::requireRole('admin', 'inventory_officer');
        Security::requireCsrf();

        $id   = Security::sanitizeInt($_POST['id'] ?? 0);
        $item = $this->items->findById($id);
        if (!$item) {
            jsonResponse(['success' => false, 'message' => 'Item not found.'], 404);
        }

        $this->items->update($id, $_POST);
        logAudit('UPDATE', 'items', $id, $item, $_POST);

        jsonResponse(['success' => true, 'message' => 'Item updated successfully.']);
    }

    public function deleteItem(): void
    {
        Session::requireRole('admin');
        Security::requireCsrf();

        $id = Security::sanitizeInt($_POST['id'] ?? 0);
        $this->items->softDelete($id);
        logAudit('DELETE', 'items', $id);

        jsonResponse(['success' => true, 'message' => 'Item removed from inventory.']);
    }

    public function getItemByBarcode(): void
    {
        Session::requireAuth();
        $barcode = Security::sanitizeString($_GET['barcode'] ?? '');
        if (empty($barcode)) {
            jsonResponse(['success' => false, 'message' => 'Barcode required.'], 422);
        }

        $item = $this->items->findByBarcode($barcode);
        if (!$item) {
            jsonResponse(['success' => false, 'message' => 'Item not found.'], 404);
        }

        jsonResponse(['success' => true, 'item' => $item]);
    }

    public function getItemJson(): void
    {
        Session::requireAuth();
        $id   = Security::sanitizeInt($_GET['id'] ?? 0);
        $item = $this->items->findById($id);
        if (!$item) {
            jsonResponse(['success' => false, 'message' => 'Item not found.'], 404);
        }
        jsonResponse(['success' => true, 'item' => $item]);
    }

    // ---------------------------------------------------------------
    // Stock In
    // ---------------------------------------------------------------
    public function showStockIn(): void
    {
        Session::requireAuth();
        $items     = $this->items->getAll();
        $suppliers = $this->stock->getSuppliers();
        $recent    = $this->stock->getStockInList(['limit' => 20]);
        include VIEWS_PATH . '/inventory/stock_in.php';
    }

    public function processStockIn(): void
    {
        Session::requireRole('admin', 'inventory_officer', 'staff');
        Security::requireCsrf();

        $result = $this->stock->addStockIn($_POST);

        if (!$result['success']) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }

        $item = $this->items->findById(Security::sanitizeInt($_POST['item_id']));

        // Real-time events
        PusherService::stockUpdated([
            'item_id'    => (int) $_POST['item_id'],
            'item_name'  => $item['name'] ?? '',
            'new_stock'  => $result['new_stock'],
            'type'       => 'in',
            'quantity'   => (int) $_POST['quantity'],
        ]);
        PusherService::activityFeed([
            'message'  => 'Stock-in: ' . ($item['name'] ?? '') . ' +' . (int)$_POST['quantity'] . ' ' . ($item['unit'] ?? ''),
            'type'     => 'in',
            'time'     => date('H:i'),
        ]);
        PusherService::dashboardRefresh(['event' => 'stock_in']);

        // Low stock resolved?
        if ($item && $result['new_stock'] > $item['reorder_level']) {
            // alert resolved by trigger
        }

        logAudit('STOCK_IN', 'stock_in', $result['new_id'], null, $_POST);
        jsonResponse([
            'success'   => true,
            'message'   => 'Stock-in recorded successfully.',
            'new_stock' => $result['new_stock'],
        ]);
    }

    // ---------------------------------------------------------------
    // Stock Out
    // ---------------------------------------------------------------
    public function showStockOut(): void
    {
        Session::requireAuth();
        $items  = $this->items->getAll();
        $recent = $this->stock->getStockOutList(['limit' => 20]);
        include VIEWS_PATH . '/inventory/stock_out.php';
    }

    public function processStockOut(): void
    {
        Session::requireRole('admin', 'inventory_officer', 'staff');
        Security::requireCsrf();

        $result = $this->stock->addStockOut($_POST);

        if (!$result['success']) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }

        $item = $this->items->findById(Security::sanitizeInt($_POST['item_id']));

        PusherService::stockUpdated([
            'item_id'   => (int) $_POST['item_id'],
            'item_name' => $item['name'] ?? '',
            'new_stock' => $result['new_stock'],
            'type'      => 'out',
            'quantity'  => (int) $_POST['quantity'],
        ]);
        PusherService::activityFeed([
            'message' => 'Stock-out: ' . ($item['name'] ?? '') . ' -' . (int)$_POST['quantity'] . ' ' . ($item['unit'] ?? ''),
            'type'    => 'out',
            'time'    => date('H:i'),
        ]);
        PusherService::dashboardRefresh(['event' => 'stock_out']);

        // Check if low stock alert needed
        if ($item && $result['new_stock'] <= $item['reorder_level']) {
            PusherService::lowStockAlert([
                'item_id'   => $item['id'],
                'item_name' => $item['name'],
                'stock'     => $result['new_stock'],
                'reorder'   => $item['reorder_level'],
            ]);
        }

        logAudit('STOCK_OUT', 'stock_out', $result['new_id'], null, $_POST);

        // If this was an expiry disposal, redirect back to the expiry page
        // with a ?disposed=<stock_in_id> param so the row shows as "Disposed"
        $purpose    = $_POST['purpose'] ?? '';
        $stockInId  = (int)($_POST['stock_in_id'] ?? 0);
        $redirect   = null;
        if ($purpose === 'expiry_disposal' && $stockInId > 0) {
            $redirect = '/inventory-system/expiry.php?disposed=' . $stockInId;
        }

        jsonResponse([
            'success'   => true,
            'message'   => 'Stock-out recorded successfully.',
            'new_stock' => $result['new_stock'],
        ] + ($redirect ? ['redirect' => $redirect] : []));
    }
    // ---------------------------------------------------------------
    // Recent transactions (AJAX for real-time refresh)
    // ---------------------------------------------------------------
    public function getRecentStockIn(): void
    {
        Session::requireAuth();
        $recent = $this->stock->getStockInList(['limit' => 20]);
        jsonResponse(['success' => true, 'rows' => $recent]);
    }

    public function getRecentStockOut(): void
    {
        Session::requireAuth();
        $recent = $this->stock->getStockOutList(['limit' => 20]);
        jsonResponse(['success' => true, 'rows' => $recent]);
    }

    // ---------------------------------------------------------------
    // Reports / Transaction History
    // ---------------------------------------------------------------
    public function showHistory(): void
    {
        Session::requireAuth();
        $filters = [
            'date_from' => $_GET['date_from'] ?? date('Y-m-01'),
            'date_to'   => $_GET['date_to']   ?? date('Y-m-d'),
        ];
        $stockIn  = $this->stock->getStockInList($filters);
        $stockOut = $this->stock->getStockOutList($filters);
        include VIEWS_PATH . '/inventory/history.php';
    }

    // ---------------------------------------------------------------
    // Dashboard data (AJAX)
    // ---------------------------------------------------------------
    public function getDashboardData(): void
    {
        Session::requireAuth();
        $stats     = $this->items->getDashboardStats();
        $lowStock  = $this->items->getLowStockItems();
        $recent    = $this->stock->getRecentTransactions(10);
        $weekly    = $this->stock->getWeeklyMovement();
        $catDist   = $this->stock->getCategoryDistribution();

        jsonResponse([
            'success'  => true,
            'stats'    => $stats,
            'low_stock'=> $lowStock,
            'recent'   => $recent,
            'weekly'   => $weekly,
            'cat_dist' => $catDist,
        ]);
    }
}
