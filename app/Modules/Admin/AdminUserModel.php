<?php
// app/Modules/Admin/AdminUserModel.php

require_once __DIR__ . '/../../Core/Database.php';

class AdminUserModel {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Haal alle gebruikers op (met Rol naam)
     */
    public function getAllUsers() {
        // We joinen met de roles tabel om de naam van de rol te tonen
        // We sorteren op ID, zodat nieuwste onderaan staan (of andersom)
        $sql = "SELECT u.*, r.name as role_name, r.is_system_role 
                FROM users u 
                LEFT JOIN roles r ON u.role_id = r.id 
                ORDER BY u.id DESC";
        return $this->db->query($sql)->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Haal 1 gebruiker op
     */
    public function getUserById($id) {
        $sql = "SELECT * FROM users WHERE id = ?";
        return $this->db->query($sql, [$id], 'i')->fetch_assoc();
    }

    /**
     * Maak nieuwe gebruiker aan
     */
    public function createUser($username, $email, $password, $firstName, $lastName, $roleId, $storageLimit) {
        $hash = password_hash($password, PASSWORD_ARGON2ID);
        // Default status = active
        $sql = "INSERT INTO users (username, email, password_hash, first_name, last_name, role_id, storage_limit, status, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 'active', NOW())";
        
        $this->db->query($sql, [$username, $email, $hash, $firstName, $lastName, $roleId, $storageLimit], 'sssssis');
        return $this->db->lastInsertId();
    }

    /**
     * Update bestaande gebruiker
     */
    public function updateUser($id, $data) {
        // Dynamische query opbouw is netter, maar voor nu hardcoded velden
        // We checken of het wachtwoord leeg is (dan niet updaten)
        
        if (!empty($data['password'])) {
            $hash = password_hash($data['password'], PASSWORD_ARGON2ID);
            $sql = "UPDATE users SET username=?, email=?, password_hash=?, first_name=?, last_name=?, role_id=?, storage_limit=?, status=? WHERE id=?";
            $params = [$data['username'], $data['email'], $hash, $data['first_name'], $data['last_name'], $data['role_id'], $data['storage_limit'], $data['status'], $id];
            $types = 'sssssiisi';
        } else {
            $sql = "UPDATE users SET username=?, email=?, first_name=?, last_name=?, role_id=?, storage_limit=?, status=? WHERE id=?";
            $params = [$data['username'], $data['email'], $data['first_name'], $data['last_name'], $data['role_id'], $data['storage_limit'], $data['status'], $id];
            $types = 'ssssiisi';
        }

        return $this->db->query($sql, $params, $types);
    }

    /**
     * Bulk Actie: Status wijzigen (Blokkeren/Activeren)
     */
    public function bulkUpdateStatus($ids, $status) {
        if (empty($ids)) return 0;
        
        // Veiligheid: Maak integers van de ID's
        $ids = array_map('intval', $ids);
        $idList = implode(',', $ids);
        
        // Status enum check
        if (!in_array($status, ['active', 'banned'])) return 0;

        $sql = "UPDATE users SET status = ? WHERE id IN ($idList)";
        $this->db->query($sql, [$status], 's');
        
        return count($ids);
    }

    /**
     * Bulk Actie: Verwijderen
     */
    public function bulkDelete($ids) {
        if (empty($ids)) return 0;
        
        $ids = array_map('intval', $ids);
        $idList = implode(',', $ids);

        // Door ON DELETE CASCADE in de DB (Fase 2) worden bestanden, logs, etc. automatisch verwijderd.
        $sql = "DELETE FROM users WHERE id IN ($idList)";
        $this->db->query($sql);
        
        return count($ids);
    }

    /**
     * Haal alle rollen op (voor de dropdown in het formulier)
     */
    public function getRoles() {
        return $this->db->query("SELECT * FROM roles ORDER BY name ASC")->fetch_all(MYSQLI_ASSOC);
    }
}
?>