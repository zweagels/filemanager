<?php
// app/Modules/Admin/AdminUsersController.php

require_once __DIR__ . '/../../Core/Auth.php';
require_once __DIR__ . '/AdminUserModel.php';
require_once __DIR__ . '/RoleModel.php'; // Nodig voor de rol-dropdown

class AdminUsersController {
    private $userModel;
    private $roleModel;

    public function __construct() {
        $this->userModel = new AdminUserModel();
        $this->roleModel = new RoleModel();
    }

    /**
     * Overzicht Gebruikers
     */
    public function index() {
        Auth::requireLogin();
        if (!Auth::can('admin.users.view')) die("Geen toegang.");

        $users = $this->userModel->getAllUsers();
        
        require_once __DIR__ . '/../../Views/layouts/header.php';
        require_once __DIR__ . '/../../Views/admin/users/index.php';
        require_once __DIR__ . '/../../Views/layouts/footer.php';
    }

    /**
     * Nieuwe Gebruiker Formulier
     */
    public function create() {
        Auth::requireLogin();
        if (!Auth::can('admin.users.manage')) die("Geen toegang.");

        $roles = $this->roleModel->getAllRoles();
        
        require_once __DIR__ . '/../../Views/layouts/header.php';
        require_once __DIR__ . '/../../Views/admin/users/form.php';
        require_once __DIR__ . '/../../Views/layouts/footer.php';
    }

    /**
     * Gebruiker Opslaan
     */
    public function store() {
        Auth::requireLogin();
        if (!Auth::can('admin.users.manage')) die("Geen toegang.");

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Auth::validateCsrfToken($_POST['csrf_token'] ?? '');

            // Data verzamelen
            $username = trim($_POST['username']);
            $email = trim($_POST['email']);
            $password = $_POST['password'];
            $first = trim($_POST['first_name']);
            $last = trim($_POST['last_name']);
            $roleId = (int)$_POST['role_id'];
            
            // Opslag limiet (Custom of Rol default)
            // Als het veld leeg is of -1, kijken we naar de rol, of slaan we custom op.
            // Eenvoudigheidshalve: we slaan op wat er in het formulier staat.
            $limitMB = (int)($_POST['storage_limit'] ?? 512);
            $limitBytes = ($limitMB === -1) ? -1 : ($limitMB * 1024 * 1024);

            try {
                $this->userModel->createUser($username, $email, $password, $first, $last, $roleId, $limitBytes);
                Auth::logActivity(Auth::id(), 'USER_CREATE', "Gebruiker aangemaakt: $username");
                header("Location: " . APP_URL . "/admin/users?msg=created");
                exit;
            } catch (Exception $e) {
                // Duplicate entry etc.
                header("Location: " . APP_URL . "/admin/users/create?error=" . urlencode($e->getMessage()));
                exit;
            }
        }
    }

    /**
     * Bewerk Formulier
     */
    public function edit() {
        Auth::requireLogin();
        if (!Auth::can('admin.users.manage')) die("Geen toegang.");

        $id = $_GET['id'] ?? null;
        if (!$id) { header("Location: " . APP_URL . "/admin/users"); exit; }

        $user = $this->userModel->getUserById($id);
        $roles = $this->roleModel->getAllRoles();
        
        // Bytes naar MB
        $user['storage_limit_mb'] = ($user['storage_limit'] == -1) ? -1 : round($user['storage_limit'] / 1024 / 1024);

        require_once __DIR__ . '/../../Views/layouts/header.php';
        require_once __DIR__ . '/../../Views/admin/users/form.php';
        require_once __DIR__ . '/../../Views/layouts/footer.php';
    }

    /**
     * Gebruiker Updaten
     */
    public function update() {
        Auth::requireLogin();
        if (!Auth::can('admin.users.manage')) die("Geen toegang.");

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Auth::validateCsrfToken($_POST['csrf_token'] ?? '');
            
            $id = $_POST['id'];
            $limitMB = (int)$_POST['storage_limit'];
            
            $data = [
                'username' => trim($_POST['username']),
                'email' => trim($_POST['email']),
                'first_name' => trim($_POST['first_name']),
                'last_name' => trim($_POST['last_name']),
                'role_id' => (int)$_POST['role_id'],
                'storage_limit' => ($limitMB === -1) ? -1 : ($limitMB * 1024 * 1024),
                'status' => $_POST['status'],
                'password' => $_POST['password'] ?? null // Alleen als ingevuld
            ];

            $this->userModel->updateUser($id, $data);
            Auth::logActivity(Auth::id(), 'USER_UPDATE', "Gebruiker gewijzigd ID: $id");
            
            header("Location: " . APP_URL . "/admin/users?msg=updated");
            exit;
        }
    }

    /**
     * Enkele Gebruiker Verwijderen
     */
    public function delete() {
        Auth::requireLogin();
        if (!Auth::can('admin.users.manage')) die("Geen toegang.");

        $id = $_GET['id'] ?? null;
        if ($id && $id != Auth::id()) { // Jezelf niet verwijderen
            $this->userModel->bulkDelete([$id]);
            Auth::logActivity(Auth::id(), 'USER_DELETE', "Gebruiker verwijderd ID: $id");
            header("Location: " . APP_URL . "/admin/users?msg=deleted");
        } else {
            header("Location: " . APP_URL . "/admin/users?error=self_delete");
        }
        exit;
    }

    /**
     * NIEUW: Bulk Acties (Verwijderen / Blokkeren)
     */
    public function bulkAction() {
        Auth::requireLogin();
        if (!Auth::can('admin.users.manage')) die("Geen toegang.");

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Auth::validateCsrfToken($_POST['csrf_token'] ?? '');
            
            $action = $_POST['action'] ?? '';
            $ids = $_POST['selected_ids'] ?? [];
            
            // Filter jezelf eruit
            $ids = array_diff($ids, [Auth::id()]);

            if (empty($ids)) {
                header("Location: " . APP_URL . "/admin/users?error=no_selection");
                exit;
            }

            $count = 0;
            if ($action === 'delete') {
                $count = $this->userModel->bulkDelete($ids);
                Auth::logActivity(Auth::id(), 'USER_BULK_DELETE', "$count gebruikers verwijderd.");
            } elseif ($action === 'ban') {
                $count = $this->userModel->bulkUpdateStatus($ids, 'banned');
                Auth::logActivity(Auth::id(), 'USER_BULK_BAN', "$count gebruikers geblokkeerd.");
            } elseif ($action === 'activate') {
                $count = $this->userModel->bulkUpdateStatus($ids, 'active');
                Auth::logActivity(Auth::id(), 'USER_BULK_ACTIVATE', "$count gebruikers geactiveerd.");
            }

            header("Location: " . APP_URL . "/admin/users?msg=bulk_success&count=$count");
            exit;
        }
    }

    /**
     * NIEUW: Impersonate (Inloggen als)
     */
    public function impersonate() {
        Auth::requireLogin();
        if (!Auth::can('admin.users.impersonate')) die("Geen toegang.");

        $id = $_GET['id'] ?? null;
        if (!$id) die("Geen ID.");

        $targetUser = $this->userModel->getUserById($id);
        if ($targetUser) {
            // Log de admin actie VOORDAT we switchen
            Auth::logActivity(Auth::id(), 'IMPERSONATE_START', "Ingelogd als " . $targetUser['username']);
            
            // Overschrijf sessie data met die van het doelwit
            // Let op: Auth::login refreshed permissies, dus dat gaat goed
            Auth::login($targetUser);
            
            // Optioneel: Zet een flag 'impersonating' om terug te kunnen, 
            // maar voor nu is het een one-way trip (uitloggen om terug te gaan).
            
            header("Location: " . APP_URL . "/");
            exit;
        } else {
            die("Gebruiker niet gevonden.");
        }
    }
}
?>