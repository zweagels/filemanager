<?php
// app/Core/Auth.php

require_once __DIR__ . '/Database.php';

class Auth {
    
    /**
     * Inloggen: Sla gebruiker en permissies op in sessie.
     * UPDATE: Ondersteunt nu RBAC (Roles & Permissions) en uitgebreide profieldata.
     */
    public static function login($user) {
        // Basis Identificatie
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['username'];
        $_SESSION['logged_in'] = true;
        
        // UI Data (Avatar, Email, Naam) - FIX: Direct opslaan voor header weergave
        $_SESSION['user_email'] = $user['email'] ?? '';
        $_SESSION['user_firstname'] = $user['first_name'] ?? '';
        $_SESSION['user_lastname'] = $user['last_name'] ?? '';
        $_SESSION['user_avatar'] = $user['avatar_path'] ?? 'default_avatar.png';
        
        // CSRF Token vernieuwen bij login voor veiligheid
        self::generateCsrfToken();

        // Rol en Permissies ophalen en cachen in sessie
        self::refreshSessionData($user['role_id']);
    }

    /**
     * Helper: Werk sessie data bij zonder uit te loggen.
     * (Wordt gebruikt na profiel update)
     */
    public static function updateUserSession($data) {
        if (isset($data['first_name'])) $_SESSION['user_firstname'] = $data['first_name'];
        if (isset($data['last_name'])) $_SESSION['user_lastname'] = $data['last_name'];
        if (isset($data['email'])) $_SESSION['user_email'] = $data['email'];
        if (isset($data['avatar_path'])) $_SESSION['user_avatar'] = $data['avatar_path'];
        if (isset($data['username'])) $_SESSION['user_name'] = $data['username'];
    }

    /**
     * Uitloggen: Vernietig sessie.
     */
    public static function logout() {
        session_unset();
        session_destroy();
    }

    /**
     * Check of bezoeker is ingelogd.
     * UPDATE: Checkt ook of sessie data compleet is (ivm migratie).
     */
    public static function check() {
        $loggedIn = isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
        
        // Veiligheidscheck: Als we ingelogd zijn maar geen permissies hebben (bv. na database update)
        // Dan proberen we de data opnieuw op te halen.
        if ($loggedIn && !isset($_SESSION['permissions'])) {
            // Als sessie corrupt is, log uit om fouten te voorkomen
            self::logout();
            return false;
        }

        return $loggedIn;
    }

    /**
     * Haal huidige user ID op.
     */
    public static function id() {
        return $_SESSION['user_id'] ?? null;
    }

    /**
     * Haal huidige user rol naam op (bv. 'admin', 'editor').
     */
    public static function role() {
        return $_SESSION['user_role'] ?? 'guest';
    }

    /**
     * NIEUW: De Kern van RBAC.
     * Check of de ingelogde gebruiker een specifieke permissie heeft.
     */
    public static function can($permissionKey) {
        if (!self::check()) return false;

        // Admin mag ALLES (Master Key)
        if (self::role() === 'admin') {
            return true;
        }

        // Check in de sessie array
        $perms = $_SESSION['permissions'] ?? [];
        return in_array($permissionKey, $perms);
    }

    /**
     * Beveiliging: Stuur terug naar login als niet ingelogd.
     */
    public static function requireLogin() {
        if (!self::check()) {
            header("Location: " . APP_URL . "/login");
            exit;
        }
    }
    
    /**
     * Beveiliging: Alleen voor admins (Backward Compatibility).
     * Wordt nu intern afgehandeld via de rol-check.
     */
    public static function requireAdmin() {
        self::requireLogin();
        if (self::role() !== 'admin') {
            http_response_code(403);
            die("⛔ Geen toegang: Admin rechten vereist.");
        }
    }

    /**
     * HELPER: Haal rol en permissies op uit DB en sla op in sessie.
     */
    public static function refreshSessionData($roleId) {
        $db = Database::getInstance();

        // 1. Rol Naam Ophalen
        $roleRes = $db->query("SELECT name FROM roles WHERE id = ?", [$roleId], 'i');
        $role = $roleRes->fetch_assoc();
        $_SESSION['user_role'] = $role ? $role['name'] : 'guest';

        // 2. Permissies Ophalen
        $sql = "SELECT p.permission_key 
                FROM permissions p
                JOIN role_permissions rp ON p.id = rp.permission_id
                WHERE rp.role_id = ?";
        
        $permRes = $db->query($sql, [$roleId], 'i');
        
        $permissions = [];
        while ($row = $permRes->fetch_assoc()) {
            $permissions[] = $row['permission_key'];
        }
        
        $_SESSION['permissions'] = $permissions;
    }
    
    // =========================================================
    // CSRF BEVEILIGING
    // =========================================================

    public static function generateCsrfToken() {
        if (defined('CSRF_ENABLED') && CSRF_ENABLED) {
            if (empty($_SESSION['csrf_token'])) {
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            }
        }
    }

    public static function getCsrfToken() {
        self::generateCsrfToken(); 
        return $_SESSION['csrf_token'] ?? '';
    }

    public static function validateCsrfToken($token) {
        if (!defined('CSRF_ENABLED') || !CSRF_ENABLED) {
            return true; 
        }
        
        $valid = (
            isset($_SESSION['csrf_token']) && 
            isset($token) && 
            hash_equals($_SESSION['csrf_token'], $token)
        );

        if (!$valid) {
            self::logActivity(self::id(), 'CSRF_ATTEMPT', 'Mogelijke CSRF-aanval gedetecteerd, token mismatch.', $_SERVER['REMOTE_ADDR']);
            die("⛔ CSRF Validatie Fout. Verzoek geblokkeerd.");
        }
        return true;
    }
    
    // =========================================================
    // ACTIVITEITEN LOGGEN
    // =========================================================
    public static function logActivity($userId, $action, $description, $ip = null) {
        $db = Database::getInstance();
        $ipAddress = $ip ?? ($_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN');
        
        $sql = "INSERT INTO activity_logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)";
        $db->query($sql, [$userId, $action, $description, $ipAddress], 'isss');
    }
}