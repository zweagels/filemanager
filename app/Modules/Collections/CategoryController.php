<?php
// app/Modules/Collections/CategoryController.php

require_once __DIR__ . '/../../Core/Auth.php';
require_once __DIR__ . '/CategoryModel.php';
require_once __DIR__ . '/../../Core/Database.php';
require_once __DIR__ . '/../../Core/Helpers.php';

class CategoryController {
    private $categoryModel;
    private $db;

    public function __construct() {
        $this->categoryModel = new CategoryModel();
        $this->db = Database::getInstance();
    }

    public function index() {
        Auth::requireLogin();
        $userId = Auth::id();
        $pageTitle = "Categorieën";

        $categories = $this->categoryModel->getAll($userId);

        require_once __DIR__ . '/../../Views/layouts/header.php';
        require_once __DIR__ . '/../../Views/collections/categories.php';
        require_once __DIR__ . '/../../Views/layouts/footer.php';
    }

    public function list() {
        Auth::requireLogin();
        $categories = $this->categoryModel->getAll(Auth::id());
        header('Content-Type: application/json');
        echo json_encode($categories);
    }

    /**
     * DETAIL PAGINA (Gerepareerd)
     */
    public function detail($id) {
        Auth::requireLogin();
        $userId = Auth::id();

        // 1. Haal categorie op
        $category = $this->categoryModel->getCategoryById($id, $userId);
        
        if (!$category) {
            header("Location: " . APP_URL . "/categories");
            exit;
        }

        // 2. Haal bestanden op
        $files = $this->categoryModel->getCategoryFiles($id, $userId);
        
        // Format voor view
        foreach($files as &$f) {
            $f['icon_class'] = getFileIcon($f['extension']);
            $f['size_label'] = formatBytes($f['size']);
            $f['date_label'] = date('d-m-Y', strtotime($f['uploaded_at']));
        }

        $pageTitle = $category['name'];

        require_once __DIR__ . '/../../Views/layouts/header.php';
        require_once __DIR__ . '/../../Views/collections/category_detail.php';
        require_once __DIR__ . '/../../Views/layouts/footer.php';
    }

    // --- AJAX ACTIES ---

    public function create() {
        Auth::requireLogin();
        $input = json_decode(file_get_contents('php://input'), true);
        Auth::validateCsrfToken($input['csrf_token'] ?? '');

        $name = trim($input['name'] ?? '');
        $color = $input['color'] ?? '#5d55fa';

        if ($name) {
            $this->categoryModel->create(Auth::id(), $name, $color);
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
            $this->categoryModel->delete($id, Auth::id());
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
        $color = $input['color'] ?? '#5d55fa';

        if ($id && $name) {
            $this->categoryModel->update($id, Auth::id(), $name, $color);
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false]);
        }
    }

    public function addFiles() {
        Auth::requireLogin();
        $input = json_decode(file_get_contents('php://input'), true);
        Auth::validateCsrfToken($input['csrf_token'] ?? '');

        $catId = $input['category_id'] ?? null;
        $fileIds = $input['files'] ?? [];
        
        if($catId && !empty($fileIds)) {
            $count = 0;
            foreach($fileIds as $fid) {
                $this->categoryModel->attachFile($fid, $catId, Auth::id());
                $count++;
            }
            echo json_encode(['success' => true, 'added' => $count]);
        } else {
            echo json_encode(['success' => false]);
        }
    }

    public function removeFile() {
        Auth::requireLogin();
        $input = json_decode(file_get_contents('php://input'), true);
        Auth::validateCsrfToken($input['csrf_token'] ?? '');
        
        $fileId = $input['file_id'] ?? null;
        
        if ($fileId) {
            $this->categoryModel->detachFile($fileId, Auth::id());
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false]);
        }
    }
}
?>