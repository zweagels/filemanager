<?php
// app/Modules/Collections/TagModel.php

require_once __DIR__ . '/../../Core/Database.php';

class TagModel {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    // Alle tags van de gebruiker ophalen
    public function getAll($userId) {
        $sql = "SELECT * FROM tags WHERE user_id = ? ORDER BY name ASC";
        $result = $this->db->query($sql, [$userId], 'i');
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // Nieuwe tag maken
    public function create($userId, $name, $color) {
        // Check of tag al bestaat
        $check = $this->db->query("SELECT id FROM tags WHERE user_id = ? AND name = ?", [$userId, $name], 'is');
        if ($check->num_rows > 0) {
            return $check->fetch_assoc()['id']; // Return bestaande ID
        }

        $sql = "INSERT INTO tags (user_id, name, color) VALUES (?, ?, ?)";
        $this->db->query($sql, [$userId, $name, $color], 'iss');
        return $this->db->lastInsertId();
    }

    // Tag verwijderen
    public function delete($tagId, $userId) {
        $sql = "DELETE FROM tags WHERE id = ? AND user_id = ?";
        return $this->db->query($sql, [$tagId, $userId], 'ii');
    }

    // Tag aan een bestand koppelen
    public function addToFile($fileId, $tagId) {
        // IGNORE zorgt dat we geen error krijgen als de koppeling al bestaat
        $sql = "INSERT IGNORE INTO file_tags (file_id, tag_id) VALUES (?, ?)";
        return $this->db->query($sql, [$fileId, $tagId], 'ii');
    }

    // Tag van een bestand loskoppelen
    public function removeFromFile($fileId, $tagId) {
        $sql = "DELETE FROM file_tags WHERE file_id = ? AND tag_id = ?";
        return $this->db->query($sql, [$fileId, $tagId], 'ii');
    }

    // Haal alle tags op voor een specifiek bestand
    public function getTagsForFile($fileId) {
        $sql = "SELECT t.* FROM tags t 
                JOIN file_tags ft ON t.id = ft.tag_id 
                WHERE ft.file_id = ?";
        $result = $this->db->query($sql, [$fileId], 'i');
        return $result->fetch_all(MYSQLI_ASSOC);
    }
}