<?php
/**
 * Supplier Controller
 */
class SupplierController
{
    private SupplierModel $suppliers;

    public function __construct()
    {
        $this->suppliers = new SupplierModel();
    }

    public function listSuppliers(): void
    {
        Session::requireAuth();
        $suppliers = $this->suppliers->getAll(false); // show active + inactive for management
        include VIEWS_PATH . '/inventory/suppliers.php';
    }

    public function createSupplier(): void
    {
        Session::requireRole('admin', 'inventory_officer');
        Security::requireCsrf();

        if (empty(trim($_POST['name'] ?? ''))) {
            jsonResponse(['success' => false, 'message' => 'Supplier name is required.'], 422);
        }

        $id = $this->suppliers->create($_POST);
        logAudit('CREATE', 'suppliers', $id, null, $_POST);

        jsonResponse(['success' => true, 'message' => 'Supplier created successfully.', 'id' => $id]);
    }

    public function updateSupplier(): void
    {
        Session::requireRole('admin', 'inventory_officer');
        Security::requireCsrf();

        $id       = Security::sanitizeInt($_POST['id'] ?? 0);
        $existing = $this->suppliers->findById($id);
        if (!$existing) {
            jsonResponse(['success' => false, 'message' => 'Supplier not found.'], 404);
        }

        if (empty(trim($_POST['name'] ?? ''))) {
            jsonResponse(['success' => false, 'message' => 'Supplier name is required.'], 422);
        }

        $this->suppliers->update($id, $_POST);
        logAudit('UPDATE', 'suppliers', $id, $existing, $_POST);

        jsonResponse(['success' => true, 'message' => 'Supplier updated successfully.']);
    }

    public function deleteSupplier(): void
    {
        Session::requireRole('admin');
        Security::requireCsrf();

        $id = Security::sanitizeInt($_POST['id'] ?? 0);

        $linked = $this->suppliers->getLinkedItemCount($id);
        if ($linked > 0) {
            jsonResponse([
                'success' => false,
                'message' => "Cannot delete — this supplier has {$linked} stock-in record(s). Deactivate it instead.",
            ], 422);
        }

        $this->suppliers->softDelete($id);
        logAudit('DELETE', 'suppliers', $id);

        jsonResponse(['success' => true, 'message' => 'Supplier removed.']);
    }

    public function toggleActive(): void
    {
        Session::requireRole('admin', 'inventory_officer');
        Security::requireCsrf();

        $id       = Security::sanitizeInt($_POST['id'] ?? 0);
        $existing = $this->suppliers->findById($id);
        if (!$existing) {
            jsonResponse(['success' => false, 'message' => 'Supplier not found.'], 404);
        }

        $newState = $existing['is_active'] ? 0 : 1;
        $this->db ?? ($this->db = Database::getInstance());
        Database::getInstance()
            ->prepare("UPDATE suppliers SET is_active = ? WHERE id = ?")
            ->execute([$newState, $id]);

        logAudit('UPDATE', 'suppliers', $id, ['is_active' => $existing['is_active']], ['is_active' => $newState]);
        jsonResponse(['success' => true, 'is_active' => $newState]);
    }

    public function getJson(): void
    {
        Session::requireAuth();
        $id       = Security::sanitizeInt($_GET['id'] ?? 0);
        $supplier = $this->suppliers->findById($id);
        if (!$supplier) {
            jsonResponse(['success' => false, 'message' => 'Not found.'], 404);
        }
        jsonResponse(['success' => true, 'supplier' => $supplier]);
    }
}
