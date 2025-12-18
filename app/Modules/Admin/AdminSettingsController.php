<?php
// app/Modules/Admin/AdminSettingsController.php

require_once __DIR__ . '/../../Core/Auth.php';
require_once __DIR__ . '/AdminSettingsModel.php';

class AdminSettingsController {
    private $settingsModel;

    public function __construct() {
        $this->settingsModel = new AdminSettingsModel();
    }

    /**
     * Toon instellingen pagina
     */
    public function index() {
        Auth::requireLogin();
        
        // RBAC Check (Alleen Admins met dit recht mogen erbij)
        if (!Auth::can('admin.settings')) {
            die("⛔ Geen toegang tot systeeminstellingen.");
        }

        // Instellingen ophalen uit DB
        $settings = $this->settingsModel->getAllSettings();

        require_once __DIR__ . '/../../Views/layouts/header.php';
        require_once __DIR__ . '/../../Views/admin/settings.php';
        require_once __DIR__ . '/../../Views/layouts/footer.php';
    }

    /**
     * Sla instellingen op
     */
    public function save() {
        Auth::requireLogin();
        if (!Auth::can('admin.settings')) die("Geen toegang.");

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Auth::validateCsrfToken($_POST['csrf_token'] ?? '');

            // Data voorbereiden
            $data = [
                'site_name' => trim($_POST['site_name'] ?? ''),
                'max_upload_size' => (int)($_POST['max_upload_size'] ?? 512),
                'allowed_extensions' => trim($_POST['allowed_extensions'] ?? ''),
                
                // Checkboxes: als niet gepost (uitgevinkt), dan '0' opslaan
                'allow_registration' => isset($_POST['allow_registration']) ? '1' : '0',
                'maintenance_mode' => isset($_POST['maintenance_mode']) ? '1' : '0'
            ];

            // Opslaan via Model
            $this->settingsModel->updateBatch($data);

            // Loggen
            Auth::logActivity(Auth::id(), 'SETTINGS_UPDATE', 'Systeeminstellingen bijgewerkt.');

            // Redirect
            header("Location: " . APP_URL . "/admin/settings?saved=1");
            exit;
        }
        
        // Fallback
        header("Location: " . APP_URL . "/admin/settings");
    }
}
?>