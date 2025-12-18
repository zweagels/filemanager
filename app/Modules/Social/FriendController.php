<?php
// app/Modules/Social/FriendController.php

require_once __DIR__ . '/../../Core/Auth.php';
require_once __DIR__ . '/FriendModel.php';

class FriendController {
    private $friendModel;

    public function __construct() {
        $this->friendModel = new FriendModel();
    }

    // AJAX: Zoeken
    public function search() {
        Auth::requireLogin();
        $query = $_GET['q'] ?? '';
        
        if (strlen($query) < 2) {
            echo json_encode([]);
            return;
        }

        $results = $this->friendModel->searchUsers($query, Auth::id());
        echo json_encode($results);
    }

    // AJAX: Verzoek versturen
    public function add() {
        Auth::requireLogin();
        $data = json_decode(file_get_contents('php://input'), true);
        
        // NIEUW: CSRF validatie voor AJAX POST
        Auth::validateCsrfToken($data['csrf_token'] ?? '');
        
        $targetId = $data['user_id'] ?? null;

        if ($targetId) {
            $this->friendModel->sendRequest(Auth::id(), $targetId);
            Auth::logActivity(Auth::id(), 'FRIEND_REQUEST', 'Vriendschapsverzoek verzonden naar gebruiker ID: ' . $targetId);
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false]);
        }
    }

    // AJAX: Lijsten ophalen (Pending & Friends)
    public function list() {
        Auth::requireLogin();
        $userId = Auth::id();

        $pending = $this->friendModel->getPendingRequests($userId);
        $friends = $this->friendModel->getFriends($userId);

        echo json_encode([
            'pending' => $pending,
            'friends' => $friends
        ]);
    }

    // AJAX: Accepteren
    public function accept() {
        Auth::requireLogin();
        $data = json_decode(file_get_contents('php://input'), true);
        
        // NIEUW: CSRF validatie voor AJAX POST
        Auth::validateCsrfToken($data['csrf_token'] ?? '');
        
        $id = $data['request_id'] ?? null;
        if ($id) {
            $this->friendModel->acceptRequest($id);
            Auth::logActivity(Auth::id(), 'FRIEND_ACCEPT', 'Vriendschapsverzoek geaccepteerd. Vriendschap ID: ' . $id);
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false]);
        }
    }
    
    // NIEUW: Verzoek Intrekken / Weigeren (Verwijderen)
    public function delete() {
        Auth::requireLogin();
        $data = json_decode(file_get_contents('php://input'), true);
        
        // NIEUW: CSRF validatie voor AJAX POST
        Auth::validateCsrfToken($data['csrf_token'] ?? '');
        
        $id = $data['request_id'] ?? null;
        if ($id) {
            $this->friendModel->deleteFriendship($id);
            Auth::logActivity(Auth::id(), 'FRIEND_DELETE', 'Vriendschapsverzoek ingetrokken of geweigerd. Vriendschap ID: ' . $id);
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false]);
        }
    }
}