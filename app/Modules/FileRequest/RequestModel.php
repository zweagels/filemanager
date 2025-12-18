<?php
// app/Modules/FileRequest/RequestModel.php

require_once __DIR__ . '/../../Core/Database.php';

class RequestModel {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    // Nieuwe aanvraag maken
    public function create($userId, $folderId, $title, $expiresAt = null) {
        $token = bin2hex(random_bytes(16)); // Unieke string van 32 tekens
        $sql = "INSERT INTO file_requests (user_id, target_folder_id, title, token, expires_at) VALUES (?, ?, ?, ?, ?)";
        $this->db->query($sql, [$userId, $folderId, $title, $token, $expiresAt], 'iisss');
        return $token;
    }

    // Aanvraag ophalen op basis van token
    public function getByToken($token) {
        $sql = "SELECT * FROM file_requests WHERE token = ? AND (expires_at IS NULL OR expires_at > NOW())";
        $result = $this->db->query($sql, [$token], 's');
        return $result->fetch_assoc();
    }
    
    // Check of token geldig is
    public function isValid($token) {
        return $this->getByToken($token) !== null;
    }
}