<?php
// app/Modules/Collections/CategoryModel.php

require_once __DIR__ . '/../../Core/Database.php';

class CategoryModel {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Haal alle categorieën op
     */
    public function getAll($userId) {
        $sql = "SELECT c.*, (SELECT COUNT(*) FROM files f WHERE f.category_id = c.id AND f.deleted_at IS NULL) as file_count 
                FROM categories c 
                WHERE c.user_id = ? 
                ORDER BY c.name ASC";
        return $this->db->query($sql, [$userId], 'i')->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Haal 1 categorie op
     */
    public function getCategoryById($id, $userId) {
        $sql = "SELECT * FROM categories WHERE id = ? AND user_id = ?";
        return $this->db->query($sql, [$id, $userId], 'ii')->fetch_assoc();
    }

    /**
     * Haal bestanden in deze categorie
     */
    public function getCategoryFiles($categoryId, $userId) {
        $sql = "SELECT * FROM files WHERE category_id = ? AND user_id = ? AND deleted_at IS NULL ORDER BY uploaded_at DESC";
        return $this->db->query($sql, [$categoryId, $userId], 'ii')->fetch_all(MYSQLI_ASSOC);
    }

    public function create($userId, $name, $color) {
        $sql = "INSERT INTO categories (user_id, name, color) VALUES (?, ?, ?)";
        $this->db->query($sql, [$userId, $name, $color], 'iss');
        return $this->db->lastInsertId();
    }

    public function update($id, $userId, $name, $color) {
        $sql = "UPDATE categories SET name = ?, color = ? WHERE id = ? AND user_id = ?";
        return $this->db->query($sql, [$name, $color, $id, $userId], 'ssii');
    }

    public function delete($id, $userId) {
        // Bestanden in deze categorie worden ontkoppeld (category_id -> NULL)
        $this->db->query("UPDATE files SET category_id = NULL WHERE category_id = ? AND user_id = ?", [$id, $userId], 'ii');
        
        $sql = "DELETE FROM categories WHERE id = ? AND user_id = ?";
        return $this->db->query($sql, [$id, $userId], 'ii');
    }
    
    /**
     * Koppel bestand aan categorie
     */
    public function attachFile($fileId, $categoryId, $userId) {
        $sql = "UPDATE files SET category_id = ? WHERE id = ? AND user_id = ?";
        return $this->db->query($sql, [$categoryId, $fileId, $userId], 'iii');
    }

    /**
     * Ontkoppel bestand van categorie
     */
    public function detachFile($fileId, $userId) {
        $sql = "UPDATE files SET category_id = NULL WHERE id = ? AND user_id = ?";
        return $this->db->query($sql, [$fileId, $userId], 'ii');
    }
}
?>