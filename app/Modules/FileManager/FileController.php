<?php
// app/Modules/FileManager/FileController.php

require_once __DIR__ . '/../../Core/Auth.php';
require_once __DIR__ . '/FileModel.php';
require_once __DIR__ . '/FolderModel.php'; 
require_once __DIR__ . '/../../Core/Database.php';
require_once __DIR__ . '/../../Core/Helpers.php';

class FileController {
    private $fileModel;
    private $folderModel;
    private $db;

    public function __construct() {
        $this->fileModel = new FileModel();
        $this->folderModel = new FolderModel();
        $this->db = Database::getInstance();
    }

    /**
     * Upload verwerken (Drag & Drop en Klembord)
     */
    public function upload() {
        Auth::requireLogin();
        
        // CSRF Check (ook bij AJAX uploads belangrijk)
        $token = $_POST['csrf_token'] ?? '';
        Auth::validateCsrfToken($token);

        $folderId = !empty($_POST['folder_id']) ? $_POST['folder_id'] : null;
        $userId = Auth::id();

        // 1. RECHTEN CHECK (Samenwerken)
        if ($folderId) {
            $access = $this->folderModel->checkAccess($folderId, $userId);
            // Alleen Eigenaar en Editor mogen uploaden
            if ($access !== 'owner' && $access !== 'editor') {
                echo json_encode(['success' => false, 'error' => 'Geen schrijfrechten in deze map.']);
                return;
            }
        }

        // 2. Upload Verwerken
        if (!empty($_FILES['files'])) {
            $uploadedCount = 0;
            $errors = [];

            // Loop door bestanden (normalizeer array structuur indien nodig)
            $files = $_FILES['files'];
            $fileCount = is_array($files['name']) ? count($files['name']) : 1;

            for ($i = 0; $i < $fileCount; $i++) {
                $fileData = [
                    'name' => is_array($files['name']) ? $files['name'][$i] : $files['name'],
                    'type' => is_array($files['type']) ? $files['type'][$i] : $files['type'],
                    'tmp_name' => is_array($files['tmp_name']) ? $files['tmp_name'][$i] : $files['tmp_name'],
                    'error' => is_array($files['error']) ? $files['error'][$i] : $files['error'],
                    'size' => is_array($files['size']) ? $files['size'][$i] : $files['size']
                ];

                if ($fileData['error'] === UPLOAD_ERR_OK) {
                    if ($this->fileModel->upload($userId, $fileData, $folderId)) {
                        $uploadedCount++;
                        // Log activiteit
                        Auth::logActivity($userId, 'UPLOAD', "Bestand geüpload: " . $fileData['name']);
                    } else {
                        $errors[] = "Fout bij opslaan: " . $fileData['name'];
                    }
                } else {
                    $errors[] = "Upload fout bij: " . $fileData['name'];
                }
            }

            if ($uploadedCount > 0) {
                echo json_encode(['success' => true, 'count' => $uploadedCount]);
            } else {
                echo json_encode(['success' => false, 'error' => implode(', ', $errors)]);
            }
        } else {
            echo json_encode(['success' => false, 'error' => 'Geen bestanden ontvangen.']);
        }
    }

    /**
     * Bestand(en) verwijderen (naar prullenbak)
     */
    public function delete() {
        Auth::requireLogin();
        $input = json_decode(file_get_contents('php://input'), true);
        Auth::validateCsrfToken($input['csrf_token'] ?? '');

        $ids = $input['ids'] ?? [];
        if (!empty($input['id'])) $ids[] = $input['id'];

        if (empty($ids)) {
            echo json_encode(['success' => false, 'error' => 'Geen bestanden geselecteerd']);
            return;
        }

        $count = 0;
        foreach ($ids as $fileId) {
            // Rechten check per bestand
            if ($this->canEditFile($fileId)) {
                $this->fileModel->softDelete($fileId);
                $count++;
            }
        }

        if ($count > 0) echo json_encode(['success' => true, 'count' => $count]);
        else echo json_encode(['success' => false, 'error' => 'Geen rechten of bestand niet gevonden']);
    }

    /**
     * Hernoemen
     */
    public function rename() {
        Auth::requireLogin();
        $input = json_decode(file_get_contents('php://input'), true);
        Auth::validateCsrfToken($input['csrf_token'] ?? '');

        $id = $input['id'] ?? null;
        $name = trim($input['name'] ?? '');

        if ($id && $name) {
            if ($this->canEditFile($id)) {
                $this->fileModel->rename($id, $name);
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Geen rechten']);
            }
        } else {
            echo json_encode(['success' => false]);
        }
    }

    /**
     * Verplaatsen (Move)
     */
    public function move() {
        Auth::requireLogin();
        $input = json_decode(file_get_contents('php://input'), true);
        Auth::validateCsrfToken($input['csrf_token'] ?? '');

        $fileIds = $input['files'] ?? [];
        $targetFolderId = !empty($input['target']) ? $input['target'] : null;

        // Check rechten op DOEL map
        if ($targetFolderId) {
            $access = $this->folderModel->checkAccess($targetFolderId, Auth::id());
            if ($access !== 'owner' && $access !== 'editor') {
                echo json_encode(['success' => false, 'error' => 'Geen schrijfrechten op doelmap']);
                return;
            }
        }

        $count = 0;
        foreach($fileIds as $fid) {
            // Check rechten op BESTAND (bron)
            if ($this->canEditFile($fid)) {
                $this->fileModel->move($fid, $targetFolderId);
                $count++;
            }
        }

        echo json_encode(['success' => true, 'moved' => $count]);
    }

    /**
     * Klembord Plakken (Base64 Image)
     */
    public function paste() {
        Auth::requireLogin();
        $input = json_decode(file_get_contents('php://input'), true);
        Auth::validateCsrfToken($input['csrf_token'] ?? '');

        $imageData = $input['image'] ?? '';
        $folderId = !empty($input['folder_id']) ? $input['folder_id'] : null;

        if (!$imageData) {
            echo json_encode(['success' => false, 'error' => 'Geen data']);
            return;
        }

        // Rechten check
        if ($folderId) {
            $access = $this->folderModel->checkAccess($folderId, Auth::id());
            if ($access !== 'owner' && $access !== 'editor') {
                echo json_encode(['success' => false, 'error' => 'Geen schrijfrechten']);
                return;
            }
        }

        // Convert Base64 naar bestand
        $img = str_replace('data:image/png;base64,', '', $imageData);
        $img = str_replace(' ', '+', $img);
        $data = base64_decode($img);
        
        $filename = 'Pasted_Image_' . date('Y-m-d_H-i-s') . '.png';
        
        // Simuleer $_FILES structuur voor de model upload functie
        // Of we breiden model uit. Voor nu slaan we direct op en roepen db insert aan.
        // Beter: gebruik de Model logica als die base64 ondersteunt, anders hier handmatig.
        
        // Omdat FileModel::upload $_FILES verwacht, doen we hier een temp file trick
        $tmpPath = sys_get_temp_dir() . '/' . uniqid() . '.png';
        file_put_contents($tmpPath, $data);
        
        $fileArray = [
            'name' => $filename,
            'type' => 'image/png',
            'tmp_name' => $tmpPath,
            'error' => 0,
            'size' => filesize($tmpPath)
        ];

        if ($this->fileModel->upload(Auth::id(), $fileArray, $folderId)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Kon afbeelding niet opslaan']);
        }
    }

    /**
     * Download Bestand
     */
    public function download() {
        Auth::requireLogin();
        $id = $_GET['id'] ?? null;
        
        if (!$id) die("Geen ID.");

        $file = $this->fileModel->findById($id, Auth::id());
        
        // Als bestand niet van mij is, check of ik toegang heb via de map
        if (!$file) {
            // Haal bestand op zonder user check om folder_id te vinden
            $rawFile = $this->db->query("SELECT * FROM files WHERE id = ?", [$id], 'i')->fetch_assoc();
            if ($rawFile && $rawFile['folder_id']) {
                $access = $this->folderModel->checkAccess($rawFile['folder_id'], Auth::id());
                if ($access) {
                    $file = $rawFile; // Toegang verleend via map
                }
            }
        }

        if ($file) {
            $path = __DIR__ . '/../../../public/assets/uploads/users/' . $file['user_id'] . '/' . $file['filename'];
            
            if (file_exists($path)) {
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename="' . $file['original_name'] . '"');
                header('Content-Length: ' . filesize($path));
                readfile($path);
                exit;
            }
        }
        
        http_response_code(404);
        die("Bestand niet gevonden of geen toegang.");
    }

    /**
     * Zoeken
     */
    public function search() {
        Auth::requireLogin();
        $q = $_GET['q'] ?? '';
        if (strlen($q) < 2) {
            echo json_encode([]);
            return;
        }

        // Zoek eigen bestanden
        $files = $this->fileModel->search(Auth::id(), $q);
        
        // Zoek eigen mappen
        $folders = $this->folderModel->search(Auth::id(), $q);
        
        // Samenvoegen
        $results = array_merge($folders, $files);
        
        echo json_encode($results);
    }

    /**
     * Prullenbak acties (Restore / Permanent Delete)
     */
    public function restore() {
        Auth::requireLogin();
        $input = json_decode(file_get_contents('php://input'), true);
        Auth::validateCsrfToken($input['csrf_token'] ?? '');

        $ids = $input['ids'] ?? [];
        if (!empty($input['id'])) $ids[] = $input['id'];

        if (!empty($ids)) {
            $this->fileModel->bulkRestore($ids, Auth::id());
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false]);
        }
    }

    public function permanentDelete() {
        Auth::requireLogin();
        $input = json_decode(file_get_contents('php://input'), true);
        Auth::validateCsrfToken($input['csrf_token'] ?? '');

        $ids = $input['ids'] ?? [];
        if (!empty($input['id'])) $ids[] = $input['id'];

        if (!empty($ids)) {
            $this->fileModel->bulkPermanentDelete($ids, Auth::id());
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false]);
        }
    }

    public function toggleFavorite() {
        Auth::requireLogin();
        $input = json_decode(file_get_contents('php://input'), true);
        Auth::validateCsrfToken($input['csrf_token'] ?? '');
        
        $id = $input['id'] ?? null;
        if($id) {
            $this->fileModel->toggleFavorite($id, Auth::id());
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false]);
        }
    }
    
    // --- HELPER voor rechten ---
    private function canEditFile($fileId) {
        // 1. Is het mijn bestand?
        $file = $this->fileModel->findById($fileId, Auth::id());
        if ($file) return true;

        // 2. Zo nee, zit het in een map waar ik EDITOR van ben?
        $raw = $this->db->query("SELECT folder_id FROM files WHERE id = ?", [$fileId], 'i')->fetch_assoc();
        if ($raw && $raw['folder_id']) {
            $access = $this->folderModel->checkAccess($raw['folder_id'], Auth::id());
            if ($access === 'editor' || $access === 'owner') return true;
        }

        return false;
    }
}