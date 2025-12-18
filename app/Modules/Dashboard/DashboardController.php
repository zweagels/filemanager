<?php
// app/Modules/Dashboard/DashboardController.php

require_once __DIR__ . '/../../Core/Auth.php';
require_once __DIR__ . '/../../Core/Database.php';
require_once __DIR__ . '/../../Core/Helpers.php';

class DashboardController {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function index() {
        Auth::requireLogin();
        $userId = Auth::id();
        $userName = $_SESSION['user_firstname'] ?? $_SESSION['user_name'];

        // 1. Begroeting bepalen
        $hour = date('H');
        if ($hour < 12) $greeting = "Goedemorgen";
        elseif ($hour < 18) $greeting = "Goedemiddag";
        else $greeting = "Goedenavond";

        // 2. Statistieken & Opslag
        $user = $this->db->query("SELECT used_storage, storage_limit FROM users WHERE id = ?", [$userId], 'i')->fetch_assoc();
        $storageUsed = $user['used_storage'];
        $storageLimit = $user['storage_limit'];
        $storagePercent = ($storageLimit > 0) ? round(($storageUsed / $storageLimit) * 100) : 0;
        if ($storageLimit == -1) $storagePercent = 0; // Onbeperkt

        $fileCount = $this->db->query("SELECT COUNT(*) as c FROM files WHERE user_id = ? AND deleted_at IS NULL", [$userId], 'i')->fetch_assoc()['c'];
        $folderCount = $this->db->query("SELECT COUNT(*) as c FROM folders WHERE user_id = ? AND deleted_at IS NULL", [$userId], 'i')->fetch_assoc()['c'];

        // 3. Recente Bestanden (Laatste 5)
        $recentFiles = $this->db->query("
            SELECT * FROM files 
            WHERE user_id = ? AND deleted_at IS NULL 
            ORDER BY id DESC LIMIT 5
        ", [$userId], 'i')->fetch_all(MYSQLI_ASSOC);

        // 4. Recente Mappen (Sneltoetsen - Laatste 4)
        $recentFolders = $this->db->query("
            SELECT * FROM folders 
            WHERE user_id = ? AND deleted_at IS NULL 
            ORDER BY id DESC LIMIT 4
        ", [$userId], 'i')->fetch_all(MYSQLI_ASSOC);

        // 5. Recent Gedeeld met mij (Laatste 3)
        $shared = $this->db->query("
            SELECT s.*, u.username as owner_name,
                   CASE 
                       WHEN s.item_type = 'file' THEN f.original_name 
                       WHEN s.item_type = 'folder' THEN fo.name 
                       WHEN s.item_type = 'album' THEN a.name 
                   END as item_name,
                   CASE 
                       WHEN s.item_type = 'file' THEN f.extension
                       ELSE NULL 
                   END as item_extension
            FROM shares s
            JOIN users u ON s.user_id = u.id
            LEFT JOIN files f ON s.item_type = 'file' AND s.item_id = f.id
            LEFT JOIN folders fo ON s.item_type = 'folder' AND s.item_id = fo.id
            LEFT JOIN albums a ON s.item_type = 'album' AND s.item_id = a.id
            WHERE s.shared_with_user_id = ? 
            AND (s.expires_at IS NULL OR s.expires_at > NOW())
            ORDER BY s.created_at DESC LIMIT 3
        ", [$userId], 'i')->fetch_all(MYSQLI_ASSOC);

        // 6. NIEUW: Mijn Bestanden Widget (Root Folder Content - Eerste 5)
        // Haalt mappen en bestanden uit de hoofdmap op
        $rootFolders = $this->db->query("SELECT * FROM folders WHERE user_id = ? AND parent_id IS NULL AND deleted_at IS NULL ORDER BY name ASC LIMIT 5", [$userId], 'i')->fetch_all(MYSQLI_ASSOC);
        $rootFiles = $this->db->query("SELECT * FROM files WHERE user_id = ? AND folder_id IS NULL AND deleted_at IS NULL ORDER BY original_name ASC LIMIT 5", [$userId], 'i')->fetch_all(MYSQLI_ASSOC);
        
        // Samenvoegen voor de widget
        $myFilesWidget = [];
        foreach($rootFolders as $f) {
            $myFilesWidget[] = [
                'id' => $f['id'],
                'name' => $f['name'],
                'type' => 'folder',
                'updated' => $f['created_at']
            ];
        }
        foreach($rootFiles as $f) {
            $myFilesWidget[] = [
                'id' => $f['id'],
                'name' => $f['original_name'],
                'type' => 'file',
                'mime' => $f['mime_type'],
                'ext' => $f['extension'],
                'filename' => $f['filename'], // Nodig voor pad
                'updated' => $f['uploaded_at']
            ];
        }
        // Beperk tot 6 items totaal voor de widget
        $myFilesWidget = array_slice($myFilesWidget, 0, 6);

        // Views laden
        require_once __DIR__ . '/../../Views/layouts/header.php';
        require_once __DIR__ . '/../../Views/dashboard/dashboard_home.php';
        require_once __DIR__ . '/../../Views/layouts/footer.php';
    }
}