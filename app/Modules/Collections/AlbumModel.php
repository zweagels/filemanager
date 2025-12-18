<?php
// app/Modules/Collections/AlbumModel.php

require_once __DIR__ . '/../../Core/Database.php';

class AlbumModel {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Haal alle albums op (voor overzicht)
     */
    public function getAll($userId) {
        $sql = "SELECT a.*, 
                       f.filename as cover_filename,
                       (SELECT COUNT(*) FROM album_items ai WHERE ai.album_id = a.id) as file_count 
                FROM albums a 
                LEFT JOIN files f ON a.cover_file_id = f.id 
                WHERE a.user_id = ? AND a.deleted_at IS NULL 
                ORDER BY a.created_at DESC";
        
        return $this->db->query($sql, [$userId], 'i')->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * NIEUW: Haal 1 album op voor de detailpagina
     */
    public function getAlbumById($id, $userId) {
        $sql = "SELECT * FROM albums WHERE id = ? AND user_id = ? AND deleted_at IS NULL";
        return $this->db->query($sql, [$id, $userId], 'ii')->fetch_assoc();
    }

    /**
     * NIEUW: Haal alle bestanden in een album op
     */
    public function getAlbumFiles($albumId, $userId) {
        $sql = "SELECT f.*, ai.id as item_id 
                FROM files f 
                JOIN album_items ai ON f.id = ai.file_id 
                WHERE ai.album_id = ? AND f.user_id = ? AND f.deleted_at IS NULL
                ORDER BY ai.added_at DESC";
        
        return $this->db->query($sql, [$albumId, $userId], 'ii')->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Maak nieuw album
     */
    public function create($userId, $name, $icon = 'fa-images') {
        $sql = "INSERT INTO albums (user_id, name, icon) VALUES (?, ?, ?)";
        $this->db->query($sql, [$userId, $name, $icon], 'iss');
        return $this->db->lastInsertId();
    }

    /**
     * Verwijder album (Soft delete)
     */
    public function delete($id, $userId) {
        $sql = "UPDATE albums SET deleted_at = NOW() WHERE id = ? AND user_id = ?";
        return $this->db->query($sql, [$id, $userId], 'ii');
    }
    
    /**
     * Update album (Naam/Kleur/Icoon)
     */
    public function update($id, $userId, $name, $icon) {
        $sql = "UPDATE albums SET name = ?, icon = ? WHERE id = ? AND user_id = ?";
        return $this->db->query($sql, [$name, $icon, $id, $userId], 'ssii');
    }

    /**
     * Bulk bestanden toevoegen
     */
    public function addFilesToAlbum($albumId, $fileIds) {
        if (empty($fileIds)) return 0;
        
        $sql = "INSERT IGNORE INTO album_items (album_id, file_id) VALUES (?, ?)";
        $stmt = $this->db->getConnection()->prepare($sql);
        
        $count = 0;
        foreach($fileIds as $fid) {
            $stmt->bind_param('ii', $albumId, $fid);
            $stmt->execute();
            if ($stmt->affected_rows > 0) $count++;
        }
        return $count;
    }

    /**
     * Bestand verwijderen uit album
     */
    public function removeFileFromAlbum($fileId, $albumId) {
        $sql = "DELETE FROM album_items WHERE file_id = ? AND album_id = ?";
        return $this->db->query($sql, [$fileId, $albumId], 'ii');
    }

    /**
     * Cover instellen
     */
    public function setAlbumCover($albumId, $fileId) {
        $sql = "UPDATE albums SET cover_file_id = ? WHERE id = ?";
        return $this->db->query($sql, [$fileId, $albumId], 'ii');
    }
}
?>