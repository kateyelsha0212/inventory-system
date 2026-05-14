<?php
/**
 * Purchase Order Controller
 */
class PurchaseOrderController
{
    private PurchaseOrderModel $po;
    private SupplierModel      $suppliers;
    private ItemModel          $items;

    public function __construct()
    {
        $this->po        = new PurchaseOrderModel();
        $this->suppliers = new SupplierModel();
        $this->items     = new ItemModel();
    }

    public function listPurchaseOrders(): void
    {
        Session::requireAuth();
        $filters = [
            'status'      => $_GET['status']      ?? '',
            'supplier_id' => $_GET['supplier_id'] ?? '',
        ];
        $orders    = $this->po->getAll($filters);
        $suppliers = $this->suppliers->getAll();
        $items     = $this->items->getAll();
        include VIEWS_PATH . '/inventory/purchase_orders.php';
    }

    public function createPurchaseOrder(): void
    {
        Session::requireRole('admin', 'inventory_officer');
        Security::requireCsrf();

        // Header
        $header = [
            'supplier_id' => Security::sanitizeInt($_POST['supplier_id'] ?? 0),
            'notes'       => Security::sanitizeString($_POST['notes'] ?? ''),
        ];
        if (!$header['supplier_id']) {
            jsonResponse(['success' => false, 'message' => 'Please select a supplier.'], 422);
        }

        // Lines — sent as item_id[], quantity[], unit_cost[], lot_number[], expiry_date[]
        $itemIds    = $_POST['item_id']      ?? [];
        $quantities = $_POST['quantity']     ?? [];
        $unitCosts  = $_POST['unit_cost']    ?? [];
        $lotNumbers = $_POST['lot_number']   ?? [];
        $expiryDates= $_POST['expiry_date']  ?? [];

        $lines = [];
        foreach ($itemIds as $i => $itemId) {
            $qty = Security::sanitizeInt($quantities[$i] ?? 0);
            if ($itemId && $qty > 0) {
                $lines[] = [
                    'item_id'     => Security::sanitizeInt($itemId),
                    'quantity'    => $qty,
                    'unit_cost'   => Security::sanitizeFloat($unitCosts[$i] ?? 0),
                    'lot_number'  => Security::sanitizeString($lotNumbers[$i] ?? ''),
                    'expiry_date' => !empty($expiryDates[$i]) ? $expiryDates[$i] : null,
                ];
            }
        }

        if (empty($lines)) {
            jsonResponse(['success' => false, 'message' => 'Add at least one item to the PO.'], 422);
        }

        $poId = $this->po->create($header, $lines);
        $po   = $this->po->findById($poId);
        logAudit('CREATE', 'purchase_orders', $poId, null, ['po_number' => $po['po_number'] ?? '']);

        PusherService::dashboardRefresh(['event' => 'po_created']);

        jsonResponse(['success' => true, 'message' => 'Purchase order ' . ($po['po_number'] ?? '') . ' created.', 'id' => $poId]);
    }

    public function approvePurchaseOrder(): void
    {
        Session::requireRole('admin', 'inventory_officer');
        Security::requireCsrf();

        $id = Security::sanitizeInt($_POST['id'] ?? 0);
        $this->po->approve($id);
        logAudit('APPROVE', 'purchase_orders', $id);

        jsonResponse(['success' => true, 'message' => 'Purchase order approved.']);
    }

    public function cancelPurchaseOrder(): void
    {
        Session::requireRole('admin', 'inventory_officer');
        Security::requireCsrf();

        $id = Security::sanitizeInt($_POST['id'] ?? 0);
        $this->po->cancel($id);
        logAudit('CANCEL', 'purchase_orders', $id);

        jsonResponse(['success' => true, 'message' => 'Purchase order cancelled.']);
    }

    public function markDelivered(): void
    {
        Session::requireRole('admin', 'inventory_officer', 'staff');
        Security::requireCsrf();

        $id     = Security::sanitizeInt($_POST['id'] ?? 0);
        $result = $this->po->markDelivered($id);

        if (!$result['success']) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }

        $po = $this->po->findById($id);
        logAudit('DELIVERED', 'purchase_orders', $id);

        PusherService::dashboardRefresh(['event' => 'po_delivered']);
        PusherService::activityFeed([
            'message' => 'PO delivered & stock updated: ' . ($po['po_number'] ?? ''),
            'type'    => 'in',
            'time'    => date('H:i'),
        ]);

        jsonResponse(['success' => true, 'message' => 'PO marked as delivered. Stock has been updated.']);
    }

    public function getPoJson(): void
    {
        Session::requireAuth();
        $id    = Security::sanitizeInt($_GET['id'] ?? 0);
        $po    = $this->po->findById($id);
        $lines = $this->po->getItems($id);
        if (!$po) {
            jsonResponse(['success' => false, 'message' => 'PO not found.'], 404);
        }
        jsonResponse(['success' => true, 'po' => $po, 'lines' => $lines]);
    }

    public function getItemsJson(): void
    {
        Session::requireAuth();
        $items = $this->items->getAll();
        jsonResponse(['success' => true, 'items' => $items]);
    }
}
