<?php
// app/Modules/Admin/AdminToolsModel.php

require_once __DIR__ . '/../../Core/Database.php';

class AdminToolsModel {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Zoek bestanden op schijf die niet in de database staan.
     */
    public function getOrphanFiles() {
        // 1. Haal alle bekende bestandsnamen op uit de DB
        $dbFiles = [];
        $result = $this->db->query("SELECT filename, user_id FROM files");
        while ($row = $result->fetch_assoc()) {
            // Key = "userid/filename" voor unieke identificatie
            $key = $row['user_id'] . '/' . $row['filename'];
            $dbFiles[$key] = true;
        }

        // 2. Scan de upload map (users directory)
        $baseDir = __DIR__ . '/../../../public/assets/uploads/users/';
        $orphans = [];

        if (is_dir($baseDir)) {
            $users = array_diff(scandir($baseDir), ['.', '..']);
            
            foreach ($users as $userId) {
                $userDir = $baseDir . $userId;
                if (is_dir($userDir)) {
                    $files = array_diff(scandir($userDir), ['.', '..']);
                    
                    foreach ($files as $file) {
                        $key = $userId . '/' . $file;
                        
                        // Als bestand niet in DB staat -> Orphan
                        if (!isset($dbFiles[$key])) {
                            $fullPath = $userDir . '/' . $file;
                            $orphans[] = [
                                'path' => $fullPath,
                                'display_path' => "users/$userId/$file",
                                'filename' => $file,
                                'size' => filesize($fullPath),
                                'modified' => filemtime($fullPath)
                            ];
                        }
                    }
                }
            }
        }
        
        return $orphans;
    }

    /**
     * Verwijder een specifiek weesbestand.
     */
    public function deleteOrphan($path) {
        // Beveiligingscheck: Pad moet binnen de uploads map liggen
        $realPath = realpath($path);
        $baseDir = realpath(__DIR__ . '/../../../public/assets/uploads/users/');
        
        if ($realPath && strpos($realPath, $baseDir) === 0 && file_exists($realPath)) {
            return unlink($realPath);
        }
        return false;
    }

    /**
     * Haal alle actieve publieke links op.
     */
    public function getAllShares() {
        $sql = "SELECT s.*, u.username, 
                       CASE 
                           WHEN s.item_type = 'file' THEN f.original_name 
                           WHEN s.item_type = 'folder' THEN fo.name 
                           WHEN s.item_type = 'album' THEN a.name 
                       END as item_name
                FROM shares s
                JOIN users u ON s.user_id = u.id
                LEFT JOIN files f ON s.item_type = 'file' AND s.item_id = f.id
                LEFT JOIN folders fo ON s.item_type = 'folder' AND s.item_id = fo.id
                LEFT JOIN albums a ON s.item_type = 'album' AND s.item_id = a.id
                ORDER BY s.created_at DESC";
        
        return $this->db->query($sql)->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Trek een deellink in (verwijder record).
     */
    public function deleteShare($id) {
        $sql = "DELETE FROM shares WHERE id = ?";
        return $this->db->query($sql, [$id], 'i');
    }
}
?>