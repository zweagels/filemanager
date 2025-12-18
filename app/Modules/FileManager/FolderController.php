<?php
// app/Modules/FileManager/FolderController.php

require_once __DIR__ . '/../../Core/Auth.php';
require_once __DIR__ . '/FolderModel.php';
require_once __DIR__ . '/../../Core/Database.php';
require_once __DIR__ . '/../../Core/Helpers.php';

class FolderController {
    private $folderModel;
    private $db;

    public function __construct() {
        $this->folderModel = new FolderModel();
        $this->db = Database::getInstance();
    }

    /**
     * Map aanmaken
     */
    public function create() {
        Auth::requireLogin();
        $input = json_decode(file_get_contents('php://input'), true);
        Auth::validateCsrfToken($input['csrf_token'] ?? '');

        $name = trim($input['name'] ?? '');
        $parentId = !empty($input['parent_id']) ? $input['parent_id'] : null;

        if ($name) {
            // Check permissie op parent folder als die bestaat
            if ($parentId) {
                $access = $this->folderModel->checkAccess($parentId, Auth::id());
                // Zowel Eigenaar als Editor mag submappen maken
                if ($access !== 'owner' && $access !== 'editor') {
                    echo json_encode(['success' => false, 'error' => 'Geen rechten om hier mappen te maken']);
                    return;
                }
            }

            $id = $this->folderModel->create(Auth::id(), $name, $parentId);
            
            // Log activiteit
            Auth::logActivity(Auth::id(), 'FOLDER_CREATE', "Map aangemaakt: $name");
            
            echo json_encode(['success' => true, 'id' => $id]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Geen naam opgegeven']);
        }
    }

    /**
     * Map verwijderen (Soft Delete)
     */
    public function delete() {
        Auth::requireLogin();
        $input = json_decode(file_get_contents('php://input'), true);
        Auth::validateCsrfToken($input['csrf_token'] ?? '');

        $id = $input['id'] ?? null;

        if ($id) {
            // Alleen Eigenaar mag de hoofdmap verwijderen
            // (Editors mogen eventueel wel bestanden erin verwijderen, maar niet de map zelf)
            $access = $this->folderModel->checkAccess($id, Auth::id());
            if ($access !== 'owner') {
                echo json_encode(['success' => false, 'error' => 'Alleen de eigenaar mag deze map verwijderen']);
                return;
            }

            $this->folderModel->softDelete($id);
            Auth::logActivity(Auth::id(), 'FOLDER_DELETE', "Map naar prullenbak: ID $id");
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false]);
        }
    }
    
    /**
     * Permanent verwijderen
     */
    public function permanentDelete() {
        Auth::requireLogin();
        $input = json_decode(file_get_contents('php://input'), true);
        Auth::validateCsrfToken($input['csrf_token'] ?? '');

        $ids = $input['ids'] ?? [];
        if (!empty($input['id'])) $ids[] = $input['id']; // Support voor enkel ID

        if (!empty($ids)) {
            // Check eigenaarschap voor elk item zou hier moeten, 
            // maar bulkPermanentDelete in Model filtert op User ID.
            $count = $this->folderModel->bulkPermanentDelete($ids, Auth::id());
            Auth::logActivity(Auth::id(), 'FOLDER_PERM_DELETE', "$count mappen definitief verwijderd");
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false]);
        }
    }

    /**
     * Map herstellen
     */
    public function restore() {
        Auth::requireLogin();
        $input = json_decode(file_get_contents('php://input'), true);
        Auth::validateCsrfToken($input['csrf_token'] ?? '');

        $ids = $input['ids'] ?? [];
        if (!empty($ids)) {
            $this->folderModel->bulkRestore($ids, Auth::id());
            Auth::logActivity(Auth::id(), 'FOLDER_RESTORE', "Mappen hersteld");
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false]);
        }
    }

    /**
     * Map Hernoemen
     */
    public function rename() {
        Auth::requireLogin();
        $input = json_decode(file_get_contents('php://input'), true);
        Auth::validateCsrfToken($input['csrf_token'] ?? '');

        $id = $input['id'] ?? null;
        $name = trim($input['name'] ?? '');

        if ($id && $name) {
            // Alleen Eigenaar mag hernoemen (voorlopig)
            $access = $this->folderModel->checkAccess($id, Auth::id());
            if ($access !== 'owner') {
                echo json_encode(['success' => false, 'error' => 'Geen rechten']);
                return;
            }

            $this->folderModel->rename($id, Auth::id(), $name);
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false]);
        }
    }
    
    /**
     * Map leegmaken
     */
    public function empty() {
        Auth::requireLogin();
        $input = json_decode(file_get_contents('php://input'), true);
        Auth::validateCsrfToken($input['csrf_token'] ?? '');
        
        $id = $input['folder_id'] ?? null;
        
        if ($id) {
            $access = $this->folderModel->checkAccess($id, Auth::id());
            // Editors mogen ook leegmaken? Laten we zeggen van wel.
            if ($access !== 'owner' && $access !== 'editor') {
                echo json_encode(['success' => false, 'error' => 'Geen rechten']);
                return;
            }
            
            $count = $this->folderModel->emptyFolder($id, Auth::id());
            echo json_encode(['success' => true, 'count' => $count]);
        } else {
            echo json_encode(['success' => false]);
        }
    }
    
    /**
     * Aantal items in map (voor confirm dialog)
     */
    public function count() {
        Auth::requireLogin();
        $id = $_GET['id'] ?? null;
        if($id) {
            $count = $this->folderModel->getItemCount($id, Auth::id());
            echo json_encode(['count' => $count]);
        }
    }

    // =========================================================
    // SAMENWERKING (COLLABORATION) - NIEUW
    // =========================================================

    public function collaborators() {
        Auth::requireLogin();
        $folderId = $_GET['id'] ?? null;
        
        if ($folderId) {
            // Check of gebruiker toegang heeft tot deze map
            $access = $this->folderModel->checkAccess($folderId, Auth::id());
            if (!$access) {
                echo json_encode([]);
                return;
            }

            $users = $this->folderModel->getCollaborators($folderId);
            echo json_encode($users);
        } else {
            echo json_encode([]);
        }
    }

    public function addCollaborator() {
        Auth::requireLogin();
        $input = json_decode(file_get_contents('php://input'), true);
        Auth::validateCsrfToken($input['csrf_token'] ?? '');

        $folderId = $input['folder_id'] ?? null;
        $userId = $input['user_id'] ?? null;
        $perm = $input['permission'] ?? 'viewer';

        if ($folderId && $userId) {
            // Alleen OWNER mag mensen toevoegen
            $access = $this->folderModel->checkAccess($folderId, Auth::id());
            if ($access !== 'owner') {
                echo json_encode(['success' => false, 'error' => 'Alleen de eigenaar mag gebruikers uitnodigen']);
                return;
            }

            $this->folderModel->addCollaborator($folderId, $userId, $perm);
            
            // Notificatie loggen (optioneel)
            Auth::logActivity(Auth::id(), 'COLLAB_ADD', "Gebruiker $userId toegevoegd aan map $folderId");
            
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false]);
        }
    }

    public function removeCollaborator() {
        Auth::requireLogin();
        $input = json_decode(file_get_contents('php://input'), true);
        Auth::validateCsrfToken($input['csrf_token'] ?? '');

        $folderId = $input['folder_id'] ?? null;
        $userId = $input['user_id'] ?? null;

        if ($folderId && $userId) {
            // Alleen OWNER mag mensen verwijderen (of gebruiker zichzelf, maar dat is een andere flow)
            $access = $this->folderModel->checkAccess($folderId, Auth::id());
            if ($access !== 'owner') {
                echo json_encode(['success' => false, 'error' => 'Geen rechten']);
                return;
            }

            $this->folderModel->removeCollaborator($folderId, $userId);
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false]);
        }
    }

    public function updateCollaborator() {
        Auth::requireLogin();
        $input = json_decode(file_get_contents('php://input'), true);
        Auth::validateCsrfToken($input['csrf_token'] ?? '');

        $folderId = $input['folder_id'] ?? null;
        $userId = $input['user_id'] ?? null;
        $perm = $input['permission'] ?? 'viewer';

        if ($folderId && $userId) {
            $access = $this->folderModel->checkAccess($folderId, Auth::id());
            if ($access !== 'owner') {
                echo json_encode(['success' => false, 'error' => 'Geen rechten']);
                return;
            }

            $this->folderModel->updateCollaboratorPermission($folderId, $userId, $perm);
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false]);
        }
    }
}
?>