<?php
// app/Modules/Social/FriendModel.php

require_once __DIR__ . '/../../Core/Database.php';

class FriendModel {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    // Zoek gebruikers (die nog geen vriend zijn en niet jezelf zijn)
    public function searchUsers($query, $currentUserId) {
        $searchTerm = "%" . $query . "%";
        
        // Complexe query: Selecteer users DIE NIET in jouw vriendenlijst staan
        $sql = "SELECT id, username, first_name, last_name, avatar_path 
                FROM users 
                WHERE (username LIKE ? OR email LIKE ?) 
                AND id != ?
                AND visibility = 1
                AND id NOT IN (
                    SELECT recipient_id FROM friendships WHERE requester_id = ?
                    UNION
                    SELECT requester_id FROM friendships WHERE recipient_id = ?
                )
                LIMIT 5";

        $result = $this->db->query($sql, [$searchTerm, $searchTerm, $currentUserId, $currentUserId, $currentUserId], 'ssiii');
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // Verzoek sturen
    public function sendRequest($fromId, $toId) {
        $sql = "INSERT INTO friendships (requester_id, recipient_id, status) VALUES (?, ?, 'pending')";
        return $this->db->query($sql, [$fromId, $toId], 'ii');
    }

    // Haal openstaande verzoeken op (die aan JOU gericht zijn)
    public function getPendingRequests($userId) {
        $sql = "SELECT f.id, u.username, u.avatar_path 
                FROM friendships f
                JOIN users u ON f.requester_id = u.id
                WHERE f.recipient_id = ? AND f.status = 'pending'";
        $result = $this->db->query($sql, [$userId], 'i');
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // Haal je vriendenlijst op
    public function getFriends($userId) {
        $sql = "SELECT u.id, u.username, u.first_name, u.last_name, u.avatar_path
                FROM friendships f
                JOIN users u ON (f.requester_id = u.id OR f.recipient_id = u.id)
                WHERE (f.requester_id = ? OR f.recipient_id = ?)
                AND f.status = 'accepted'
                AND u.id != ?"; // Zorg dat we niet onszelf selecteren
        
        $result = $this->db->query($sql, [$userId, $userId, $userId], 'iii');
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // Accepteer verzoek
    public function acceptRequest($requestId) {
        $sql = "UPDATE friendships SET status = 'accepted' WHERE id = ?";
        return $this->db->query($sql, [$requestId], 'i');
    }

    // Weiger/Verwijder vriend
    public function deleteFriendship($requestId) {
        $sql = "DELETE FROM friendships WHERE id = ?";
        return $this->db->query($sql, [$requestId], 'i');
    }
}