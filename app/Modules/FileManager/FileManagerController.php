<?php
// app/Modules/FileManager/FileManagerController.php

require_once __DIR__ . '/../../Core/Auth.php';
require_once __DIR__ . '/FolderModel.php';
require_once __DIR__ . '/FileModel.php';
require_once __DIR__ . '/../../Core/Database.php';
require_once __DIR__ . '/../../Core/Helpers.php';
require_once __DIR__ . '/../../Config/config.php'; 

require_once __DIR__ . '/../Auth/UserModel.php';
require_once __DIR__ . '/../Dashboard/DashboardController.php';

class FileManagerController {
    private $folderModel;
    private $fileModel;
    private $db;
    private $userModel;

    public function __construct() {
        $this->folderModel = new FolderModel();
        $this->fileModel = new FileModel();
        $this->db = Database::getInstance();
        $this->userModel = new UserModel();
    }

    /**
     * 1. DASHBOARD (Index) - Mijn Bestanden
     */
    public function index() {
        Auth::requireLogin();
        $userId = Auth::id();
        
        $currentFolderId = isset($_GET['folder']) && is_numeric($_GET['folder']) ? (int)$_GET['folder'] : null;
        
        $currentFolder = null;
        $pageTitle = "Mijn Bestanden";
        $status = 'default';

        $prefs = $this->userModel->getPreferences($userId); 
        $sort = $_GET['sort'] ?? ($prefs['default_sort'] ?? 'date_desc'); 
        $limit = $_GET['limit'] ?? 50; 
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $offset = ($page - 1) * $limit;

        $breadcrumbs = $this->getBreadcrumbs($currentFolderId, $userId);

        if ($currentFolderId) {
            $currentFolder = $this->folderModel->getFolderById($currentFolderId, $userId);
            if (!$currentFolder) {
                header("Location: " . APP_URL);
                exit;
            }
            $pageTitle = $currentFolder['name'];
        }

        $limitSQL = ($limit === 'all') ? 10000 : (int)$limit;
        
        $folders = $this->folderModel->getFoldersForDisplay($userId, $currentFolderId, $status);
        $files = $this->fileModel->getFilesForDisplay($userId, $currentFolderId, $status, $limitSQL, $offset, $sort);
        
        $totalFiles = $this->fileModel->countTotalFiles($userId, $currentFolderId, $status);
        $totalPages = ($limit === 'all') ? 1 : ceil($totalFiles / $limitSQL);

        $items = [];
        foreach ($folders as $f) {
            $items[] = [
                'id' => $f['id'],
                'name' => $f['name'] ?? 'Mapnaam Onbekend',
                'type' => 'folder',
                'size_label' => ($f['item_count'] ?? 0) . ' items',
                'date_label' => $f['created_at'],
                'created_at' => $f['created_at'],
                'color' => $f['color'] ?? null,
            ];
        }
        foreach ($files as $f) {
            $items[] = [
                'id' => $f['id'],
                'name' => $f['original_name'] ?? 'Bestandsnaam Onbekend',
                'type' => 'file',
                'size_label' => formatBytes($f['size']),
                'date_label' => $f['uploaded_at'],
                'filename' => $f['filename'],
                'extension' => $f['extension'],
                'mime_type' => $f['mime_type'],
                'is_favorite' => $f['is_favorite'] ?? 0,
                'icon_class' => getFileIcon($f['extension']),
            ];
        }

        require_once __DIR__ . '/../../Views/layouts/header.php';
        require_once __DIR__ . '/../../Views/filemanager/dashboard.php';
        require_once __DIR__ . '/../../Views/layouts/footer.php';
    }

    /**
     * Favorieten Pagina
     */
    public function favorites() {
        Auth::requireLogin();
        $userId = Auth::id();
        $pageTitle = "Favorieten";
        $status = 'favorite';
        
        // FIX: Definieer currentFolder als null om error te voorkomen in view
        $currentFolder = null; 
        $currentFolderId = null;

        $sort = $_GET['sort'] ?? 'date_desc';
        
        $breadcrumbs = [
            ['id' => 'root', 'name' => 'Home', 'url' => APP_URL . '/'],
            ['id' => 'fav', 'name' => 'Favorieten', 'url' => '#']
        ];

        $files = $this->fileModel->getFilesForDisplay($userId, null, 'favorite', 100, 0, $sort);
        
        $items = [];
        foreach ($files as $f) {
            $items[] = [
                'id' => $f['id'],
                'name' => $f['original_name'] ?? 'Bestandsnaam Onbekend',
                'type' => 'file',
                'size_label' => formatBytes($f['size']),
                'date_label' => $f['uploaded_at'],
                'filename' => $f['filename'],
                'extension' => $f['extension'],
                'mime_type' => $f['mime_type'],
                'is_favorite' => $f['is_favorite'] ?? 0,
                'icon_class' => getFileIcon($f['extension']),
            ];
        }
        
        $totalFiles = count($files);
        $totalPages = 1;
        $page = 1;
        $limit = 100;

        require_once __DIR__ . '/../../Views/layouts/header.php';
        require_once __DIR__ . '/../../Views/filemanager/dashboard.php';
        require_once __DIR__ . '/../../Views/layouts/footer.php';
    }

    /**
     * Prullenbak Pagina
     */
    public function trash() {
        Auth::requireLogin();
        $userId = Auth::id();
        $pageTitle = "Prullenbak";
        
        // FIX: Definieer currentFolder als null om error te voorkomen in view
        $currentFolder = null;
        $currentFolderId = null;
        
        $trashedFolders = $this->folderModel->getTrashFolders($userId);
        $trashedFiles = $this->fileModel->getFilesForDisplay($userId, null, 'trash', 'all', 0, 'deleted_at_desc');
        
        $items = [];
        foreach ($trashedFolders as $f) {
            $items[] = [
                'id' => $f['id'],
                'name' => $f['name'] ?? 'Mapnaam Onbekend',
                'type' => 'folder',
                'size_label' => '-',
                'date_label' => date('d-m H:i', strtotime($f['deleted_at'])),
                'deleted_at' => $f['deleted_at']
            ];
        }
        foreach ($trashedFiles as $f) {
            $items[] = [
                'id' => $f['id'],
                'name' => $f['original_name'] ?? 'Bestandsnaam Onbekend',
                'type' => 'file',
                'filename' => $f['filename'],
                'extension' => $f['extension'],
                'mime_type' => $f['mime_type'],
                'size_label' => formatBytes($f['size']),
                'date_label' => date('d-m H:i', strtotime($f['deleted_at'])),
                'deleted_at' => $f['deleted_at'],
                'icon_class' => getFileIcon($f['extension'])
            ];
        }
        
        usort($items, function($a, $b) {
            $timeA = strtotime($a['deleted_at'] ?? '1970-01-01');
            $timeB = strtotime($b['deleted_at'] ?? '1970-01-01');
            return $timeB - $timeA;
        });

        $totalItems = count($items); 
        $breadcrumbs = $this->getBreadcrumbs(null, $userId); 
        $breadcrumbs[] = ['id' => 'trash', 'name' => 'Prullenbak', 'url' => '#'];

        $limit = 'all';
        $page = 1;
        $totalPages = 1;
        $sort = 'date_desc';

        require_once __DIR__ . '/../../Views/layouts/header.php';
        require_once __DIR__ . '/../../Views/filemanager/trash_page.php'; 
        require_once __DIR__ . '/../../Views/layouts/footer.php';
    }

    private function getBreadcrumbs($folderId, $userId) {
        $breadcrumbs = [['id' => 'root', 'name' => 'Home', 'url' => APP_URL . '/']];

        if ($folderId === null) {
            return $breadcrumbs;
        }

        $currentId = $folderId;
        $path = [];

        $safety = 0;
        while ($currentId !== null && $safety < 20) {
            $sql = "SELECT id, name, parent_id FROM folders WHERE id = ? AND user_id = ?";
            $result = $this->db->query($sql, [$currentId, $userId], 'ii');
            $folder = $result->fetch_assoc();

            if ($folder) {
                $path[] = [
                    'id' => $folder['id'],
                    'name' => $folder['name'],
                    'url' => APP_URL . '/?folder=' . $folder['id']
                ];
                $currentId = $folder['parent_id'];
            } else {
                $currentId = null;
            }
            $safety++;
        }

        return array_merge($breadcrumbs, array_reverse($path));
    }
}
?>