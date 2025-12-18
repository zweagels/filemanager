<?php
// app/Modules/Dashboard/SettingsController.php

require_once __DIR__ . '/../../Core/Auth.php';
require_once __DIR__ . '/../../Core/Database.php';
require_once __DIR__ . '/../Auth/UserModel.php';

// Zorg dat de helper beschikbaar is voor formatBytes
if (!function_exists('formatBytes')) {
    require_once __DIR__ . '/../../Core/Helpers.php';
}

class SettingsController {
    private $db;
    private $userModel;

    public function __construct() {
        $this->db = Database::getInstance();
        $this->userModel = new UserModel();
    }

    /**
     * Update Profiel & Voorkeuren
     */
    public function update() {
        Auth::requireLogin();
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // 1. CSRF Validatie
            Auth::validateCsrfToken($_POST['csrf_token'] ?? '');
            
            $userId = Auth::id();

            // --- A. Basis Profiel Gegevens ---
            $firstName = trim($_POST['first_name'] ?? '');
            $lastName = trim($_POST['last_name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $visibility = isset($_POST['visibility']) ? 1 : 0; // Checkbox

            // Update user tabel (Basis info)
            $sql = "UPDATE users SET first_name = ?, last_name = ?, email = ?, visibility = ? WHERE id = ?";
            $this->db->query($sql, [$firstName, $lastName, $email, $visibility, $userId], 'sssii');

            // Update Sessie (zodat header direct update)
            $_SESSION['user_firstname'] = $firstName;
            $_SESSION['user_lastname'] = $lastName;
            $_SESSION['user_email'] = $email;

            // --- B. Nieuwe Voorkeuren (JSON) ---
            $preferences = [
                'default_home'          => $_POST['default_home'] ?? 'files',
                'default_sort'          => $_POST['default_sort'] ?? 'date_desc',
                'default_view'          => $_POST['default_view'] ?? 'grid',
                'autoplay_media'        => isset($_POST['autoplay_media']) ? true : false,
                'trash_auto_delete'     => $_POST['trash_auto_delete'] ?? 'never',
                'language'              => $_POST['language'] ?? 'nl',
                'theme_color'           => $_POST['theme_color'] ?? '#5d55fa'
            ];

            // Opslaan via UserModel
            $this->userModel->updatePreferences($userId, $preferences);
            
            // Log de actie
            Auth::logActivity($userId, 'PROFILE_UPDATE', 'Profiel en voorkeuren bijgewerkt.');
            
            // Terug naar dashboard met tab parameter zodat de modal weer opent
            header("Location: " . APP_URL . "/?msg=profile_updated&tab=settings");
            exit;
        }
    }

    /**
     * Wachtwoord Wijzigen
     */
    public function updatePassword() {
        Auth::requireLogin();
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Auth::validateCsrfToken($_POST['csrf_token'] ?? '');
            
            $currentPass = $_POST['current_password'] ?? '';
            $newPass = $_POST['new_password'] ?? '';
            $userId = Auth::id();
            
            // 1. Haal gebruiker op voor verificatie
            $user = $this->userModel->findById($userId);

            if ($user && password_verify($currentPass, $user['password_hash'])) {
                // 2. Hash nieuw wachtwoord
                $newHash = password_hash($newPass, PASSWORD_ARGON2ID);
                
                // 3. Update via Model
                $this->userModel->updatePassword($userId, $newHash);
                
                Auth::logActivity($userId, 'PASSWORD_UPDATE', 'Wachtwoord succesvol gewijzigd.');
                
                header("Location: " . APP_URL . "/?msg=password_updated");
            } else {
                Auth::logActivity($userId, 'PASSWORD_FAILED', 'Foutief oud wachtwoord bij wijziging.');
                header("Location: " . APP_URL . "/?error=wrong_password");
            }
            exit;
        }
    }

    /**
     * Account Verwijderen (Danger Zone)
     */
    public function deleteAccount() {
        Auth::requireLogin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Auth::validateCsrfToken($_POST['csrf_token'] ?? '');
            
            $password = $_POST['confirm_password'] ?? '';
            $userId = Auth::id();
            $user = $this->userModel->findById($userId);

            // Extra beveiliging: Wachtwoord check verplicht
            if ($user && password_verify($password, $user['password_hash'])) {
                
                // Definitief verwijderen
                $this->userModel->deleteAccount($userId);
                
                // Uitloggen en sessie vernietigen
                Auth::logout();
                
                header("Location: " . APP_URL . "/login?msg=account_deleted");
                exit;
            } else {
                header("Location: " . APP_URL . "/?error=wrong_password_delete");
                exit;
            }
        }
    }

    /**
     * NIEUW: Opslag Statistieken ophalen (AJAX)
     * Geeft JSON terug met percentages voor de balkjes.
     */
    public function storageStats() {
        Auth::requireLogin();
        $stats = $this->userModel->getDetailedStorageUsage(Auth::id());
        
        // Initialiseren
        $formatted = [
            'images' => 0, 
            'video' => 0, 
            'docs' => 0, 
            'other' => 0, 
            'total' => 0
        ];
        
        // Data verwerken
        foreach ($stats as $row) {
            $cat = strtolower($row['category']);
            $size = (int)$row['total_size'];
            
            if (strpos($cat, 'afbeelding') !== false) $formatted['images'] += $size;
            elseif (strpos($cat, 'video') !== false) $formatted['video'] += $size;
            elseif (strpos($cat, 'document') !== false) $formatted['docs'] += $size;
            else $formatted['other'] += $size;
            
            $formatted['total'] += $size;
        }
        
        // Percentages berekenen
        $response = [];
        if ($formatted['total'] > 0) {
            foreach(['images', 'video', 'docs', 'other'] as $k) {
                $response[$k] = round(($formatted[$k] / $formatted['total']) * 100, 1);
                $response[$k . '_size'] = formatBytes($formatted[$k]);
            }
            $response['total_formatted'] = formatBytes($formatted['total']);
        } else {
            // Lege staat
            $response = [
                'images' => 0, 'images_size' => '0 B',
                'video' => 0, 'video_size' => '0 B',
                'docs' => 0, 'docs_size' => '0 B',
                'other' => 0, 'other_size' => '0 B',
                'total_formatted' => '0 B'
            ];
        }
        
        header('Content-Type: application/json');
        echo json_encode($response);
        exit;
    }
}
?>