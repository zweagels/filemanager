<?php
// app/Modules/Admin/AdminSettingsModel.php

require_once __DIR__ . '/../../Core/Database.php';

class AdminSettingsModel {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Haal alle systeeminstellingen op als key-value array.
     */
    public function getAllSettings() {
        $sql = "SELECT setting_key, setting_value FROM system_settings";
        $result = $this->db->query($sql);
        
        $settings = [];
        while ($row = $result->fetch_assoc()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        
        return $settings;
    }

    /**
     * Update of maak een instelling aan.
     */
    public function updateSetting($key, $value) {
        // INSERT INTO ... ON DUPLICATE KEY UPDATE
        // Dit zorgt ervoor dat we niet eerst hoeven te checken of hij bestaat.
        $sql = "INSERT INTO system_settings (setting_key, setting_value, updated_at) 
                VALUES (?, ?, NOW()) 
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()";
        
        $this->db->query($sql, [$key, $value], 'ss');
    }

    /**
     * Bulk update (handig voor formulieren).
     */
    public function updateBatch($data) {
        foreach ($data as $key => $value) {
            $this->updateSetting($key, $value);
        }
    }
}
?>