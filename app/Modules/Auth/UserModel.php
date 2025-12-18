<?php
// app/Modules/Auth/UserModel.php

require_once __DIR__ . '/../../Core/Database.php';

class UserModel {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Zoek een gebruiker op basis van e-mail.
     */
    public function findByEmail($email) {
        $sql = "SELECT * FROM users WHERE email = ?";
        return $this->db->query($sql, [$email], 's')->fetch_assoc();
    }
    
    /**
     * Zoek een gebruiker op basis van ID.
     */
    public function findById($id) {
        $sql = "SELECT * FROM users WHERE id = ?";
        return $this->db->query($sql, [$id], 'i')->fetch_assoc();
    }
    
    /**
     * Haalt de opslagdetails van een gebruiker op (verbruik en limiet).
     */
    public function getStorageInfo($userId) {
        $sql = "SELECT used_storage, storage_limit FROM users WHERE id = ?";
        return $this->db->query($sql, [$userId], 'i')->fetch_assoc();
    }

    /**
     * Registreert een nieuwe gebruiker met standaardwaarden.
     */
    public function registerUser($email, $passwordHash, $firstName, $lastName) {
        // Standaard storage_limit: 500 MB (500 * 1024 * 1024 bytes)
        $defaultStorageLimit = 524288000; 
        
        // Standaard Rol ID ophalen (User)
        $roleRes = $this->db->query("SELECT id FROM roles WHERE name = 'user'");
        $roleRow = $roleRes->fetch_assoc();
        $roleId = $roleRow ? $roleRow['id'] : null;

        $sql = "INSERT INTO users (email, password_hash, first_name, last_name, storage_limit, role_id) 
                VALUES (?, ?, ?, ?, ?, ?)";
        
        $types = 'ssssii';
        $params = [$email, $passwordHash, $firstName, $lastName, $defaultStorageLimit, $roleId];
        
        $this->db->query($sql, $params, $types);
        return $this->db->lastInsertId();
    }
    
    /**
     * Werk het wachtwoord van een gebruiker bij.
     */
    public function updatePassword($userId, $passwordHash) {
        $sql = "UPDATE users SET password_hash = ? WHERE id = ?";
        $this->db->query($sql, [$passwordHash, $userId], 'si');
    }

    /**
     * Verifieer wachtwoord.
     */
    public function verifyPassword($inputPassword, $storedHash) {
        return password_verify($inputPassword, $storedHash);
    }

    // =========================================================
    // NIEUWE FUNCTIES VOOR FASE 4 (INSTELLINGEN)
    // =========================================================

    /**
     * Haal voorkeuren op (JSON decoded)
     */
    public function getPreferences($userId) {
        $sql = "SELECT preferences FROM users WHERE id = ?";
        $result = $this->db->query($sql, [$userId], 'i')->fetch_assoc();
        
        if ($result && !empty($result['preferences'])) {
            return json_decode($result['preferences'], true) ?? [];
        }
        return []; // Standaard leeg array als er niets is
    }

    /**
     * Sla voorkeuren op (JSON encoded)
     */
    public function updatePreferences($userId, $prefsArray) {
        // Haal bestaande prefs op om te mergen (zodat we niets overschrijven dat niet in de array zit)
        $current = $this->getPreferences($userId);
        $newPrefs = array_merge($current, $prefsArray);
        
        $json = json_encode($newPrefs);
        
        $sql = "UPDATE users SET preferences = ? WHERE id = ?";
        $this->db->query($sql, [$json, $userId], 'si');
    }

    /**
     * Login Geschiedenis ophalen (Laatste 10)
     */
    public function getLoginHistory($userId) {
        $sql = "SELECT created_at, ip_address 
                FROM activity_logs 
                WHERE user_id = ? AND action = 'LOGIN_SUCCESS' 
                ORDER BY created_at DESC LIMIT 10";
        
        return $this->db->query($sql, [$userId], 'i')->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Verwijder account definitief
     */
    public function deleteAccount($userId) {
        // Door de ON DELETE CASCADE in de database (Fase 2) worden files, folders, shares, etc.
        // automatisch meeverwijderd. We hoeven alleen de user te wissen.
        $sql = "DELETE FROM users WHERE id = ?";
        return $this->db->query($sql, [$userId], 'i');
    }

    /**
     * Gedetailleerde opslaginfo voor visualisatie
     */
    public function getDetailedStorageUsage($userId) {
        // Groepeer op MIME-type categorie
        $sql = "SELECT 
                    CASE 
                        WHEN mime_type LIKE 'image/%' THEN 'Afbeeldingen'
                        WHEN mime_type LIKE 'video/%' THEN 'Video'
                        WHEN mime_type LIKE 'audio/%' THEN 'Audio'
                        WHEN mime_type LIKE 'application/pdf' OR mime_type LIKE '%word%' OR mime_type LIKE '%document%' THEN 'Documenten'
                        ELSE 'Overig'
                    END as category,
                    SUM(size) as total_size
                FROM files 
                WHERE user_id = ? AND deleted_at IS NULL
                GROUP BY category";
        
        return $this->db->query($sql, [$userId], 'i')->fetch_all(MYSQLI_ASSOC);
    }
}
?>