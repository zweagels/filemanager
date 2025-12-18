<?php
// app/Modules/Sharing/ShareController.php

require_once __DIR__ . '/../../Core/Auth.php';
require_once __DIR__ . '/ShareModel.php';
require_once __DIR__ . '/../FileRequest/RequestModel.php'; 
require_once __DIR__ . '/../../Core/Database.php';
require_once __DIR__ . '/../../Core/Helpers.php'; 

class ShareController {
    private $shareModel;
    private $requestModel;
    private $db;

    public function __construct() {
        $this->shareModel = new ShareModel();
        $this->requestModel = new RequestModel();
        $this->db = Database::getInstance();
    }

    /**
     * PAGINA: Gedeeld met mij (Ontvangen)
     */
    public function index() {
        Auth::requireLogin();
        $userId = Auth::id();
        $pageTitle = "Gedeeld met mij";

        // Haal data op
        $sharedItems = $this->shareModel->getSharedWithMe($userId);
        $senders = $this->shareModel->getShareSenders($userId);

        require_once __DIR__ . '/../../Views/layouts/header.php';
        require_once __DIR__ . '/../../Views/sharing/shared_with_me.php';
        require_once __DIR__ . '/../../Views/layouts/footer.php';
    }

    /**
     * PAGINA: Door mij gedeeld (Verzonden)
     */
    public function sent() {
        Auth::requireLogin();
        $userId = Auth::id();
        $pageTitle = "Door mij gedeeld";

        // Haal shares op
        $sentItems = $this->shareModel->getSharedByMe($userId);
        
        // Haal ook actieve requests op (die heb jij ook aangemaakt)
        // Dit doen we via een simpele query hier of in RequestModel
        $requests = $this->db->query("SELECT * FROM file_requests WHERE user_id = ?", [$userId], 'i')->fetch_all(MYSQLI_ASSOC);

        require_once __DIR__ . '/../../Views/layouts/header.php';
        require_once __DIR__ . '/../../Views/sharing/shared_by_me.php';
        require_once __DIR__ . '/../../Views/layouts/footer.php';
    }

    /**
     * AJAX: Maak link aan
     */
    public function create() {
        Auth::requireLogin();
        $data = json_decode(file_get_contents('php://input'), true);
        
        Auth::validateCsrfToken($data['csrf_token'] ?? '');
        
        $type = $data['type'] ?? null; 
        $id = $data['id'] ?? null;
        $expires = !empty($data['expires']) ? $data['expires'] : null;

        if ($type && $id) {
            $token = $this->shareModel->create(Auth::id(), $type, $id, $expires);
            
            // Log
            Auth::logActivity(Auth::id(), 'SHARE_CREATE', "Publieke link gemaakt voor $type ID: $id");
            
            // Genereer volledige URL
            // Let op: In Router.php moet een route zijn voor /s/{token}
            // Voor nu gebruiken we /share/download/{token} voor bestanden
            $link = APP_URL . '/share/download?token=' . $token;
            
            echo json_encode(['success' => true, 'link' => $link]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Ongeldige data']);
        }
    }

    /**
     * AJAX: Link Intrekken
     */
    public function revoke() {
        Auth::requireLogin();
        $input = json_decode(file_get_contents('php://input'), true);
        Auth::validateCsrfToken($input['csrf_token'] ?? '');

        $id = $input['id'] ?? null;
        $type = $input['type'] ?? 'share'; // 'share' of 'request'

        if ($id) {
            if ($type === 'request') {
                $this->db->query("DELETE FROM file_requests WHERE id = ? AND user_id = ?", [$id, Auth::id()], 'ii');
                Auth::logActivity(Auth::id(), 'REQUEST_REVOKE', "Bestandsaanvraag ingetrokken ID: $id");
            } else {
                $this->shareModel->revokeShare($id, Auth::id());
                Auth::logActivity(Auth::id(), 'SHARE_REVOKE', "Share ingetrokken ID: $id");
            }
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false]);
        }
    }

    /**
     * AJAX: Share verlaten (uit lijst verwijderen)
     */
    public function leave() {
        Auth::requireLogin();
        $input = json_decode(file_get_contents('php://input'), true);
        Auth::validateCsrfToken($input['csrf_token'] ?? '');

        $shareId = $input['id'] ?? null;

        if ($shareId) {
            $this->shareModel->leaveShare($shareId, Auth::id());
            Auth::logActivity(Auth::id(), 'SHARE_LEAVE', "Share verlaten ID: $shareId");
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false]);
        }
    }

    /**
     * PUBLIEKE DOWNLOAD PAGINA
     */
    public function publicDownload() {
        $token = $_GET['token'] ?? '';
        
        $share = $this->shareModel->getByToken($token);
        
        if (!$share) {
            die("Link is verlopen of bestaat niet.");
        }

        // Haal item info op
        $item = null;
        if ($share['item_type'] === 'file') {
            $item = $this->db->query("SELECT * FROM files WHERE id = ?", [$share['item_id']], 'i')->fetch_assoc();
        } elseif ($share['item_type'] === 'folder') {
            $item = $this->db->query("SELECT * FROM folders WHERE id = ?", [$share['item_id']], 'i')->fetch_assoc();
        } elseif ($share['item_type'] === 'album') {
            $item = $this->db->query("SELECT * FROM albums WHERE id = ?", [$share['item_id']], 'i')->fetch_assoc();
        }

        if (!$item) {
            die("Het gedeelde item bestaat niet meer.");
        }

        require_once __DIR__ . '/../../Views/sharing/download_page.php';
    }
}
?>