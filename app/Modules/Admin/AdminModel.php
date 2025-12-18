<?php
// app/Modules/Admin/AdminModel.php

require_once __DIR__ . '/../../Core/Database.php';

class AdminModel {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function getCounts() {
        return [
            'users' => $this->db->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'],
            'files' => $this->db->query("SELECT COUNT(*) as c FROM files WHERE deleted_at IS NULL")->fetch_assoc()['c'],
            'shares' => $this->db->query("SELECT COUNT(*) as c FROM shares")->fetch_assoc()['c'],
            'storage' => $this->db->query("SELECT SUM(size) as s FROM files WHERE deleted_at IS NULL")->fetch_assoc()['s'] ?? 0
        ];
    }

    public function getUploadsLastWeek() {
        $sql = "SELECT DATE(uploaded_at) as date, COUNT(*) as count FROM files WHERE uploaded_at >= DATE(NOW()) - INTERVAL 7 DAY GROUP BY DATE(uploaded_at) ORDER BY date ASC";
        return $this->db->query($sql)->fetch_all(MYSQLI_ASSOC);
    }

    public function getFileTypes() {
        $sql = "SELECT SUBSTRING_INDEX(mime_type, '/', 1) as type, COUNT(*) as count FROM files WHERE deleted_at IS NULL GROUP BY type";
        return $this->db->query($sql)->fetch_all(MYSQLI_ASSOC);
    }

    public function getRecentUsers($limit = 5) {
        return $this->db->query("SELECT * FROM users ORDER BY created_at DESC LIMIT ?", [$limit], 'i')->fetch_all(MYSQLI_ASSOC);
    }
    
    public function getAllUsers() {
        return $this->db->query("SELECT * FROM users ORDER BY id DESC")->fetch_all(MYSQLI_ASSOC);
    }

    // --- NIEUW: SETTINGS ---
    public function getAllSettings() {
        $res = $this->db->query("SELECT * FROM system_settings");
        $settings = [];
        while($row = $res->fetch_assoc()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        return $settings;
    }

    public function updateSetting($key, $value) {
        // Upsert (Insert or Update)
        $sql = "INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?";
        $this->db->query($sql, [$key, $value, $value], 'sss');
    }
}