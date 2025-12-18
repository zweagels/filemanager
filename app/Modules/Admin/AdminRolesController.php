<?php
// app/Modules/Admin/AdminRolesController.php

require_once __DIR__ . '/../../Core/Auth.php';
require_once __DIR__ . '/RoleModel.php';

class AdminRolesController {
    private $roleModel;

    public function __construct() {
        $this->roleModel = new RoleModel();
    }

    /**
     * Lijst van alle rollen
     */
    public function index() {
        Auth::requireLogin();
        if (!Auth::can('admin.roles.manage')) {
            die("Geen toegang.");
        }

        $roles = $this->roleModel->getAllRoles();
        
        // Views laden
        require_once __DIR__ . '/../../Views/layouts/header.php';
        require_once __DIR__ . '/../../Views/admin/roles/index.php';
        require_once __DIR__ . '/../../Views/layouts/footer.php';
    }

    /**
     * Formulier voor nieuwe rol
     */
    public function create() {
        Auth::requireLogin();
        if (!Auth::can('admin.roles.manage')) die("Geen toegang.");

        $permissionsGrouped = $this->roleModel->getAllPermissionsGrouped();
        
        require_once __DIR__ . '/../../Views/layouts/header.php';
        require_once __DIR__ . '/../../Views/admin/roles/form.php';
        require_once __DIR__ . '/../../Views/layouts/footer.php';
    }

    /**
     * Rol Opslaan (POST)
     */
    public function store() {
        Auth::requireLogin();
        if (!Auth::can('admin.roles.manage')) die("Geen toegang.");

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Auth::validateCsrfToken($_POST['csrf_token'] ?? '');

            $name = trim($_POST['name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            
            // Opslag limiet omrekenen van MB naar Bytes (of -1)
            $limitMB = (int)($_POST['storage_limit'] ?? 512);
            $limitBytes = ($limitMB === -1) ? -1 : ($limitMB * 1024 * 1024);

            $permissions = $_POST['permissions'] ?? []; // Array van keys

            if (!empty($name)) {
                $this->roleModel->createRole($name, $description, $limitBytes, $permissions);
                Auth::logActivity(Auth::id(), 'ROLE_CREATE', "Nieuwe rol aangemaakt: $name");
                header("Location: " . APP_URL . "/admin/roles?msg=created");
                exit;
            }
        }
        header("Location: " . APP_URL . "/admin/roles/create?error=invalid");
    }

    /**
     * Formulier voor bewerken
     */
    public function edit() {
        Auth::requireLogin();
        if (!Auth::can('admin.roles.manage')) die("Geen toegang.");

        $id = $_GET['id'] ?? null;
        if (!$id) {
            header("Location: " . APP_URL . "/admin/roles");
            exit;
        }

        $role = $this->roleModel->getRoleById($id);
        if (!$role) die("Rol niet gevonden.");

        $permissionsGrouped = $this->roleModel->getAllPermissionsGrouped();
        
        // Converteer bytes terug naar MB voor weergave
        $role['storage_limit_mb'] = ($role['storage_limit'] == -1) ? -1 : round($role['storage_limit'] / 1024 / 1024);

        require_once __DIR__ . '/../../Views/layouts/header.php';
        require_once __DIR__ . '/../../Views/admin/roles/form.php';
        require_once __DIR__ . '/../../Views/layouts/footer.php';
    }

    /**
     * Rol Updaten (POST)
     */
    public function update() {
        Auth::requireLogin();
        if (!Auth::can('admin.roles.manage')) die("Geen toegang.");

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Auth::validateCsrfToken($_POST['csrf_token'] ?? '');

            $id = $_POST['id'] ?? null;
            $name = trim($_POST['name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            
            $limitMB = (int)($_POST['storage_limit'] ?? 512);
            $limitBytes = ($limitMB === -1) ? -1 : ($limitMB * 1024 * 1024);

            $permissions = $_POST['permissions'] ?? [];

            if ($id) {
                $this->roleModel->updateRole($id, $name, $description, $limitBytes, $permissions);
                Auth::logActivity(Auth::id(), 'ROLE_UPDATE', "Rol gewijzigd: $name (ID: $id)");
                header("Location: " . APP_URL . "/admin/roles?msg=updated");
                exit;
            }
        }
        header("Location: " . APP_URL . "/admin/roles");
    }

    /**
     * Rol Verwijderen
     */
    public function delete() {
        Auth::requireLogin();
        if (!Auth::can('admin.roles.manage')) die("Geen toegang.");

        $id = $_GET['id'] ?? null;
        if ($id) {
            $result = $this->roleModel->deleteRole($id);
            if ($result) {
                Auth::logActivity(Auth::id(), 'ROLE_DELETE', "Rol verwijderd ID: $id");
                header("Location: " . APP_URL . "/admin/roles?msg=deleted");
            } else {
                // Systeemrol
                header("Location: " . APP_URL . "/admin/roles?error=system_role");
            }
            exit;
        }
        header("Location: " . APP_URL . "/admin/roles");
    }
}