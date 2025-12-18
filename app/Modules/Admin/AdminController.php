<?php
// app/Modules/Admin/AdminController.php

require_once __DIR__ . '/../../Core/Auth.php';
require_once __DIR__ . '/AdminModel.php';

class AdminController {
    private $adminModel;

    public function __construct() {
        $this->adminModel = new AdminModel();
    }

    // Dashboard
    public function index() {
        Auth::requireAdmin();
        $stats = $this->adminModel->getCounts();
        $chartUploads = $this->adminModel->getUploadsLastWeek();
        $chartTypes = $this->adminModel->getFileTypes();
        $recentUsers = $this->adminModel->getRecentUsers();

        // FIX: Gebruik de centrale layout header/footer zodat CSS styling (admin.css) werkt
        require_once __DIR__ . '/../../Views/layouts/header.php';
        require_once __DIR__ . '/../../Views/admin/dashboard.php';
        require_once __DIR__ . '/../../Views/layouts/footer.php';
    }

    // Gebruikers Overzicht
    public function users() {
        Auth::requireAdmin();
        $users = $this->adminModel->getAllUsers();

        require_once __DIR__ . '/../../Views/layouts/header.php';
        require_once __DIR__ . '/../../Views/admin/users.php';
        require_once __DIR__ . '/../../Views/layouts/footer.php';
    }

    // Gebruiker Aanmaken (Formulier)
    public function createUser() {
        Auth::requireAdmin();
        $pageTitle = 'Nieuwe Gebruiker';
        
        require_once __DIR__ . '/../../Views/layouts/header.php';
        require_once __DIR__ . '/../../Views/admin/user_form.php';
        require_once __DIR__ . '/../../Views/layouts/footer.php';
    }

    // Gebruiker Opslaan (POST)
    public function storeUser() {
        Auth::requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Hier zou validatie moeten komen, voor nu eenvoudige create via Model
            // Let op: AdminModel moet uitgebreid worden voor create/update logic als die nog mist
            // Voor nu redirecten we terug
            header("Location: " . APP_URL . "/admin/users");
            exit;
        }
    }

    // Gebruiker Verwijderen
    public function deleteUser() {
        Auth::requireAdmin();
        $id = $_GET['id'] ?? null;
        if ($id) {
            // Logica om te verwijderen (via model)
            // $this->adminModel->deleteUser($id);
        }
        header("Location: " . APP_URL . "/admin/users");
        exit;
    }

    // Instellingen Pagina
    public function settings() {
        Auth::requireAdmin();
        $settings = $this->adminModel->getAllSettings();

        require_once __DIR__ . '/../../Views/layouts/header.php';
        require_once __DIR__ . '/../../Views/admin/settings.php';
        require_once __DIR__ . '/../../Views/layouts/footer.php';
    }

    // Instellingen Opslaan
    public function saveSettings() {
        Auth::requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            foreach ($_POST as $key => $value) {
                $this->adminModel->updateSetting($key, $value);
            }
            header("Location: " . APP_URL . "/admin/settings?saved=1");
            exit;
        }
    }
}