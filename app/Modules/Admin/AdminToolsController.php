<?php
// app/Modules/Admin/AdminToolsController.php

require_once __DIR__ . '/../../Core/Auth.php';
require_once __DIR__ . '/AdminToolsModel.php';

class AdminToolsController {
    private $toolsModel;

    public function __construct() {
        $this->toolsModel = new AdminToolsModel();
    }

    /**
     * Toon de Tools Pagina (Tabs voor Cleaner & Links)
     */
    public function index() {
        Auth::requireLogin();
        
        // Check permissie (admin.cleaner of admin.access)
        if (!Auth::can('admin.cleaner') && !Auth::can('admin.access')) {
            die("⛔ Geen toegang tot tools.");
        }

        // Data ophalen
        $orphans = $this->toolsModel->getOrphanFiles();
        $shares = $this->toolsModel->getAllShares();

        // Totale grootte van orphans berekenen
        $orphanSize = 0;
        foreach ($orphans as $f) $orphanSize += $f['size'];

        require_once __DIR__ . '/../../Views/layouts/header.php';
        require_once __DIR__ . '/../../Views/admin/tools/index.php';
        require_once __DIR__ . '/../../Views/layouts/footer.php';
    }

    /**
     * Verwijder een orphan file
     */
    public function deleteOrphan() {
        Auth::requireLogin();
        if (!Auth::can('admin.cleaner')) die("Geen toegang.");

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Auth::validateCsrfToken($_POST['csrf_token'] ?? '');
            
            $path = $_POST['path'] ?? '';
            
            if ($path) {
                if ($this->toolsModel->deleteOrphan($path)) {
                    Auth::logActivity(Auth::id(), 'TOOL_ORPHAN_DELETE', 'Weesbestand verwijderd: ' . basename($path));
                    header("Location: " . APP_URL . "/admin/tools?msg=orphan_deleted");
                } else {
                    header("Location: " . APP_URL . "/admin/tools?error=delete_failed");
                }
                exit;
            }
        }
    }

    /**
     * Verwijder (trek in) een publieke link
     */
    public function deleteShare() {
        Auth::requireLogin();
        if (!Auth::can('admin.access')) die("Geen toegang.");

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Auth::validateCsrfToken($_POST['csrf_token'] ?? '');
            
            $id = $_POST['id'] ?? null;
            
            if ($id) {
                $this->toolsModel->deleteShare($id);
                Auth::logActivity(Auth::id(), 'TOOL_SHARE_REVOKE', 'Publieke link ingetrokken ID: ' . $id);
                header("Location: " . APP_URL . "/admin/tools?msg=share_deleted");
                exit;
            }
        }
    }
}
?>