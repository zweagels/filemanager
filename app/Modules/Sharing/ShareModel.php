<?php
// app/Modules/Sharing/ShareModel.php

require_once __DIR__ . '/../../Core/Database.php';

class ShareModel {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Maak een nieuwe share aan.
     */
    public function create($userId, $type, $itemId, $expires = null, $targetUserId = null) {
        $token = bin2hex(random_bytes(16));
        $sql = "INSERT INTO shares (user_id, item_type, item_id, token, expires_at, shared_with_user_id) VALUES (?, ?, ?, ?, ?, ?)";
        $this->db->query($sql, [$userId, $type, $itemId, $token, $expires, $targetUserId], 'isissi');
        return $token;
    }

    /**
     * Haal share op via token (Publieke toegang).
     */
    public function getByToken($token) {
        $sql = "SELECT * FROM shares WHERE token = ? AND (expires_at IS NULL OR expires_at > NOW())";
        $result = $this->db->query($sql, [$token], 's');
        return $result->fetch_assoc();
    }

    /**
     * Update de verloopdatum van een share.
     */
    public function updateExpiration($shareId, $userId, $newDate) {
        $sql = "UPDATE shares SET expires_at = ? WHERE id = ? AND user_id = ?";
        return $this->db->query($sql, [$newDate, $shareId, $userId], 'sii');
    }

    /**
     * NIEUW: Haal items op die met MIJ gedeeld zijn (Shared With Me).
     */
    public function getSharedWithMe($userId) {
        // We halen info op over de share én de eigenaar
        $sql = "SELECT s.*, u.username as owner_name, u.avatar_path as owner_avatar,
                       CASE 
                           WHEN s.item_type = 'file' THEN f.original_name 
                           WHEN s.item_type = 'folder' THEN fo.name 
                           WHEN s.item_type = 'album' THEN a.name 
                       END as item_name,
                       CASE 
                           WHEN s.item_type = 'file' THEN f.size 
                           ELSE 0 
                       END as item_size,
                       CASE 
                           WHEN s.item_type = 'file' THEN f.extension 
                           ELSE '' 
                       END as item_extension
                FROM shares s
                JOIN users u ON s.user_id = u.id
                LEFT JOIN files f ON s.item_type = 'file' AND s.item_id = f.id
                LEFT JOIN folders fo ON s.item_type = 'folder' AND s.item_id = fo.id
                LEFT JOIN albums a ON s.item_type = 'album' AND s.item_id = a.id
                WHERE s.shared_with_user_id = ?
                AND (s.expires_at IS NULL OR s.expires_at > NOW())
                ORDER BY s.created_at DESC";
        
        return $this->db->query($sql, [$userId], 'i')->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * NIEUW: Haal items op die IK gedeeld heb (Shared By Me).
     */
    public function getSharedByMe($userId) {
        $sql = "SELECT s.*, 
                       CASE 
                           WHEN s.item_type = 'file' THEN f.original_name 
                           WHEN s.item_type = 'folder' THEN fo.name 
                           WHEN s.item_type = 'album' THEN a.name 
                       END as item_name,
                       CASE 
                           WHEN s.item_type = 'file' THEN f.extension 
                           ELSE 'folder' 
                       END as icon_type,
                       s.created_at as shared_at,
                       s.expires_at
                FROM shares s
                LEFT JOIN files f ON s.item_type = 'file' AND s.item_id = f.id
                LEFT JOIN folders fo ON s.item_type = 'folder' AND s.item_id = fo.id
                LEFT JOIN albums a ON s.item_type = 'album' AND s.item_id = a.id
                WHERE s.user_id = ?
                ORDER BY s.created_at DESC";
        
        return $this->db->query($sql, [$userId], 'i')->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Unieke verzenders (voor filter)
     */
    public function getShareSenders($userId) {
        $sql = "SELECT DISTINCT u.id, u.username 
                FROM shares s 
                JOIN users u ON s.user_id = u.id 
                WHERE s.shared_with_user_id = ?
                ORDER BY u.username ASC";
        return $this->db->query($sql, [$userId], 'i')->fetch_all(MYSQLI_ASSOC);
    }

    public function revokeShare($shareId, $userId) {
        $sql = "DELETE FROM shares WHERE id = ? AND user_id = ?";
        return $this->db->query($sql, [$shareId, $userId], 'ii');
    }

    public function leaveShare($shareId, $userId) {
        // Alleen de ontvanger kan 'leaven'
        $sql = "DELETE FROM shares WHERE id = ? AND shared_with_user_id = ?";
        return $this->db->query($sql, [$shareId, $userId], 'ii');
    }
}