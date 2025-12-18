<?php
// app/Modules/Admin/RoleModel.php

require_once __DIR__ . '/../../Core/Database.php';

class RoleModel {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Haal alle rollen op met gebruikers-teller
     */
    public function getAllRoles() {
        $sql = "SELECT r.*, COUNT(u.id) as user_count 
                FROM roles r 
                LEFT JOIN users u ON u.role_id = r.id 
                GROUP BY r.id 
                ORDER BY r.is_system_role DESC, r.name ASC";
        return $this->db->query($sql)->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Haal 1 rol op (inclusief permissies)
     */
    public function getRoleById($id) {
        // Rol data
        $role = $this->db->query("SELECT * FROM roles WHERE id = ?", [$id], 'i')->fetch_assoc();
        if (!$role) return null;

        // Permissies ophalen
        $sql = "SELECT p.permission_key 
                FROM permissions p
                JOIN role_permissions rp ON p.id = rp.permission_id
                WHERE rp.role_id = ?";
        $result = $this->db->query($sql, [$id], 'i');
        
        $perms = [];
        while ($row = $result->fetch_assoc()) {
            $perms[] = $row['permission_key'];
        }
        $role['permissions'] = $perms;

        return $role;
    }

    /**
     * Haal alle beschikbare permissies op (gegroepeerd)
     */
    public function getAllPermissionsGrouped() {
        $all = $this->db->query("SELECT * FROM permissions ORDER BY permission_key ASC")->fetch_all(MYSQLI_ASSOC);
        
        $grouped = [];
        foreach ($all as $p) {
            // Groepeer op het eerste deel van de sleutel (bv. 'file' van 'file.upload')
            $parts = explode('.', $p['permission_key']);
            $group = ucfirst($parts[0]); // 'File', 'Folder', 'Admin', etc.
            $grouped[$group][] = $p;
        }
        return $grouped;
    }

    /**
     * Rol Aanmaken
     */
    public function createRole($name, $description, $storageLimit, $permissions = []) {
        // 1. Rol invoegen
        $sql = "INSERT INTO roles (name, description, storage_limit, is_system_role) VALUES (?, ?, ?, 0)";
        $this->db->query($sql, [$name, $description, $storageLimit], 'ssi');
        $roleId = $this->db->lastInsertId();

        // 2. Permissies koppelen
        $this->syncPermissions($roleId, $permissions);

        return $roleId;
    }

    /**
     * Rol Updaten
     */
    public function updateRole($id, $name, $description, $storageLimit, $permissions = []) {
        // Check systeem rol (mag naam niet wijzigen)
        $role = $this->getRoleById($id);
        if ($role['is_system_role']) {
            // Alleen description en limit updaten
            $sql = "UPDATE roles SET description = ?, storage_limit = ? WHERE id = ?";
            $this->db->query($sql, [$description, $storageLimit, $id], 'sii');
        } else {
            // Alles updaten
            $sql = "UPDATE roles SET name = ?, description = ?, storage_limit = ? WHERE id = ?";
            $this->db->query($sql, [$name, $description, $storageLimit, $id], 'ssii');
        }

        // Permissies syncen
        $this->syncPermissions($id, $permissions);
    }

    /**
     * Rol Verwijderen
     */
    public function deleteRole($id) {
        $role = $this->getRoleById($id);
        if ($role && $role['is_system_role']) {
            return false; // Mag niet
        }
        
        // Users met deze rol vallen terug op NULL (door ON DELETE SET NULL in DB)
        // Of we kunnen ze hier handmatig naar 'user' zetten.
        // Door de DB constraint is delete veilig.
        
        $sql = "DELETE FROM roles WHERE id = ?";
        return $this->db->query($sql, [$id], 'i');
    }

    /**
     * Hulpfunctie: Permissies syncen (Wissen + Nieuwe toevoegen)
     */
    private function syncPermissions($roleId, $permissionKeys) {
        // 1. Alles wissen
        $this->db->query("DELETE FROM role_permissions WHERE role_id = ?", [$roleId], 'i');

        if (empty($permissionKeys)) return;

        // 2. ID's ophalen van de keys
        // We moeten weten welke ID's horen bij ['file.upload', 'admin.access', ...]
        // Dit kan efficiënter met 1 query, maar voor leesbaarheid en veiligheid:
        
        $placeholders = implode(',', array_fill(0, count($permissionKeys), '?'));
        $types = str_repeat('s', count($permissionKeys));
        
        // Haal permission ID's op
        $sql = "SELECT id FROM permissions WHERE permission_key IN ($placeholders)";
        $result = $this->db->query($sql, $permissionKeys, $types);
        
        // 3. Invoegen
        $insertSql = "INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)";
        $stmt = $this->db->getConnection()->prepare($insertSql);
        
        while ($row = $result->fetch_assoc()) {
            $permId = $row['id'];
            $stmt->bind_param('ii', $roleId, $permId);
            $stmt->execute();
        }
    }
}