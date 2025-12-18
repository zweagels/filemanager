<?php
// app/Modules/Collections/AlbumController.php

require_once __DIR__ . '/../../Core/Auth.php';
require_once __DIR__ . '/AlbumModel.php';
require_once __DIR__ . '/../../Core/Database.php';
require_once __DIR__ . '/../../Core/Helpers.php';

class AlbumController {
    private $albumModel;
    private $db;

    public function __construct() {
        $this->albumModel = new AlbumModel();
        $this->db = Database::getInstance();
    }

    public function index() {
        Auth::requireLogin();
        $userId = Auth::id();
        $pageTitle = "Mijn Albums";

        $albums = $this->albumModel->getAll($userId);

        require_once __DIR__ . '/../../Views/layouts/header.php';
        require_once __DIR__ . '/../../Views/collections/albums.php';
        require_once __DIR__ . '/../../Views/layouts/footer.php';
    }

    public function list() {
        Auth::requireLogin();
        $albums = $this->albumModel->getAll(Auth::id());
        header('Content-Type: application/json');
        echo json_encode($albums);
    }

    /**
     * DETAIL PAGINA (Gerepareerd)
     */
    public function detail($id) {
        Auth::requireLogin();
        $userId = Auth::id();

        // 1. Haal album info op
        $album = $this->albumModel->getAlbumById($id, $userId);
        
        if (!$album) {
            // Als album niet bestaat, terug naar overzicht
            header("Location: " . APP_URL . "/albums");
            exit;
        }

        // 2. Haal bestanden in dit album op
        $files = $this->albumModel->getAlbumFiles($id, $userId);
        
        // Voor de view (statistieken)
        $totalSize = 0;
        foreach($files as &$f) {
            $totalSize += $f['size'];
            // Voeg icon/thumb paden toe voor weergave
            $f['icon_class'] = getFileIcon($f['extension']);
            $f['size_label'] = formatBytes($f['size']);
            $f['date_label'] = date('d-m-Y', strtotime($f['uploaded_at']));
        }
        $album['total_size_label'] = formatBytes($totalSize);

        $pageTitle = $album['name'];

        require_once __DIR__ . '/../../Views/layouts/header.php';
        require_once __DIR__ . '/../../Views/collections/album_detail.php';
        require_once __DIR__ . '/../../Views/layouts/footer.php';
    }

    // --- AJAX ACTIES ---

    public function create() {
        Auth::requireLogin();
        $input = json_decode(file_get_contents('php://input'), true);
        Auth::validateCsrfToken($input['csrf_token'] ?? '');

        $name = trim($input['name'] ?? '');
        
        if ($name) {
            $this->albumModel->create(Auth::id(), $name);
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false]);
        }
    }

    public function delete() {
        Auth::requireLogin();
        $input = json_decode(file_get_contents('php://input'), true);
        Auth::validateCsrfToken($input['csrf_token'] ?? '');

        $id = $input['id'] ?? null;
        if ($id) {
            $this->albumModel->delete($id, Auth::id());
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false]);
        }
    }

    public function update() {
        Auth::requireLogin();
        $input = json_decode(file_get_contents('php://input'), true);
        Auth::validateCsrfToken($input['csrf_token'] ?? '');

        $id = $input['id'] ?? null;
        $name = $input['name'] ?? '';
        $icon = $input['icon'] ?? 'fa-images';

        if ($id && $name) {
            $this->albumModel->update($id, Auth::id(), $name, $icon);
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false]);
        }
    }

    public function addFiles() {
        Auth::requireLogin();
        $input = json_decode(file_get_contents('php://input'), true);
        Auth::validateCsrfToken($input['csrf_token'] ?? '');

        $albumId = $input['album_id'] ?? null;
        $fileIds = $input['files'] ?? [];
        
        if($albumId && !empty($fileIds)) {
            $count = $this->albumModel->addFilesToAlbum($albumId, $fileIds);
            echo json_encode(['success' => true, 'added' => $count]);
        } else {
            echo json_encode(['success' => false]);
        }
    }

    public function removeFile() {
        Auth::requireLogin();
        $input = json_decode(file_get_contents('php://input'), true);
        Auth::validateCsrfToken($input['csrf_token'] ?? '');
        
        $albumId = $input['album_id'] ?? null;
        $fileId = $input['file_id'] ?? null;
        
        if ($albumId && $fileId) {
            $this->albumModel->removeFileFromAlbum($fileId, $albumId);
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false]);
        }
    }

    public function setCover() {
        Auth::requireLogin();
        $input = json_decode(file_get_contents('php://input'), true);
        Auth::validateCsrfToken($input['csrf_token'] ?? '');
        
        $albumId = $input['album_id'] ?? null;
        $fileId = $input['file_id'] ?? null;
        
        if ($albumId && $fileId) {
            $this->albumModel->setAlbumCover($albumId, $fileId);
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false]);
        }
    }
}
?>