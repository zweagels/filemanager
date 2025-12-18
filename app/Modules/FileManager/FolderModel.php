<?php
// app/Modules/FileManager/FolderModel.php

require_once __DIR__ . '/../../Core/Database.php';

class FolderModel {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Haalt mappen op voor het dashboard (Alleen eigen mappen).
     */
    public function getFoldersForDisplay($userId, $parentId = null, $status = 'default') {
        $sql = "SELECT t1.id, t1.name, t1.created_at, t1.parent_id, t1.color,
                (COUNT(DISTINCT f.id) + COUNT(DISTINCT sub.id)) as item_count
                FROM folders t1 
                LEFT JOIN files f ON f.folder_id = t1.id AND f.deleted_at IS NULL
                LEFT JOIN folders sub ON sub.parent_id = t1.id AND sub.deleted_at IS NULL
                WHERE t1.user_id = ? AND t1.deleted_at IS NULL";
        
        $params = [$userId];
        $types = 'i';

        if ($parentId === null) {
            $sql .= " AND t1.parent_id IS NULL";
        } elseif (is_numeric($parentId)) {
            $sql .= " AND t1.parent_id = ?";
            $params[] = (int)$parentId;
            $types .= 'i';
        }
        
        $sql .= " GROUP BY t1.id, t1.name, t1.created_at, t1.parent_id, t1.color";
        $sql .= " ORDER BY t1.name ASC";

        return $this->db->query($sql, $params, $types)->fetch_all(MYSQLI_ASSOC);
    }
    
    /**
     * Haal een map op + check toegang (Eigenaar OF Samenwerker).
     */
    public function getFolderById($id, $userId) {
        $sql = "SELECT f.*, 
                       CASE 
                           WHEN f.user_id = ? THEN 'owner'
                           ELSE fc.permission 
                       END as current_user_role
                FROM folders f
                LEFT JOIN folder_collaborators fc ON f.id = fc.folder_id AND fc.user_id = ?
                WHERE f.id = ? 
                AND (f.user_id = ? OR fc.user_id IS NOT NULL)";
        
        $result = $this->db->query($sql, [$userId, $userId, $id, $userId], 'iiii');
        return $result->fetch_assoc();
    }

    /**
     * Controleer exact welk recht een gebruiker heeft op een map.
     * Returnt: 'owner', 'editor', 'viewer' of false (geen toegang).
     */
    public function checkAccess($folderId, $userId) {
        // 1. Check eigenaar
        $ownerCheck = $this->db->query("SELECT id FROM folders WHERE id = ? AND user_id = ?", [$folderId, $userId], 'ii');
        if ($ownerCheck->num_rows > 0) return 'owner';

        // 2. Check collaborator
        $collabCheck = $this->db->query("SELECT permission FROM folder_collaborators WHERE folder_id = ? AND user_id = ?", [$folderId, $userId], 'ii');
        if ($row = $collabCheck->fetch_assoc()) {
            return $row['permission']; // 'editor' of 'viewer'
        }

        return false;
    }

    // =========================================================
    // SAMENWERKING (COLLABORATION)
    // =========================================================

    public function addCollaborator($folderId, $userId, $permission = 'viewer') {
        $sql = "INSERT IGNORE INTO folder_collaborators (folder_id, user_id, permission) VALUES (?, ?, ?)";
        return $this->db->query($sql, [$folderId, $userId, $permission], 'iis');
    }

    public function removeCollaborator($folderId, $userId) {
        $sql = "DELETE FROM folder_collaborators WHERE folder_id = ? AND user_id = ?";
        return $this->db->query($sql, [$folderId, $userId], 'ii');
    }

    public function updateCollaboratorPermission($folderId, $userId, $permission) {
        $sql = "UPDATE folder_collaborators SET permission = ? WHERE folder_id = ? AND user_id = ?";
        return $this->db->query($sql, [$permission, $folderId, $userId], 'sii');
    }

    public function getCollaborators($folderId) {
        $sql = "SELECT fc.*, u.username, u.email, u.avatar_path 
                FROM folder_collaborators fc
                JOIN users u ON fc.user_id = u.id
                WHERE fc.folder_id = ?";
        return $this->db->query($sql, [$folderId], 'i')->fetch_all(MYSQLI_ASSOC);
    }
    
    // =========================================================
    // STANDAARD MAP ACTIES
    // =========================================================

    public function getItemCount($folderId, $userId) {
        $sqlFiles = "SELECT COUNT(*) as c FROM files WHERE folder_id = ? AND deleted_at IS NULL";
        $files = $this->db->query($sqlFiles, [$folderId], 'i')->fetch_assoc()['c'];

        $sqlFolders = "SELECT COUNT(*) as c FROM folders WHERE parent_id = ? AND deleted_at IS NULL";
        $folders = $this->db->query($sqlFolders, [$folderId], 'i')->fetch_assoc()['c'];

        return ($files + $folders);
    }

    public function getTrashFolders($userId) {
        $sql = "SELECT id, name, created_at, deleted_at, parent_id FROM folders 
                WHERE user_id = ? AND deleted_at IS NOT NULL
                ORDER BY deleted_at DESC";
        return $this->db->query($sql, [$userId], 'i')->fetch_all(MYSQLI_ASSOC);
    }
    
    public function create($userId, $name, $parentId) {
        if ($parentId === null) {
            $sql = "INSERT INTO folders (user_id, name, parent_id) VALUES (?, ?, NULL)";
            $types = 'is';
            $params = [$userId, $name];
        } else {
            $sql = "INSERT INTO folders (user_id, name, parent_id) VALUES (?, ?, ?)";
            $types = 'isi';
            $params = [$userId, $name, $parentId];
        }

        $this->db->query($sql, $params, $types);
        return $this->db->lastInsertId();
    }
    
    // Soft Delete
    public function softDelete($id) {
        $sql = "UPDATE folders SET deleted_at = NOW() WHERE id = ?";
        $this->db->query($sql, [$id], 'i');
        $this->softDeleteContents($id);
    }

    public function bulkSoftDelete($ids, $userId) {
        if (empty($ids)) return 0;
        $ids = array_map('intval', $ids);
        $idList = implode(',', $ids);
        
        $sql = "UPDATE folders SET deleted_at = NOW() WHERE user_id = ? AND id IN ($idList) AND deleted_at IS NULL";
        $this->db->query($sql, [$userId], 'i');

        $sqlFiles = "UPDATE files SET deleted_at = NOW() WHERE user_id = ? AND folder_id IN ($idList) AND deleted_at IS NULL";
        $this->db->query($sqlFiles, [$userId], 'i');

        $sqlSubs = "UPDATE folders SET deleted_at = NOW() WHERE user_id = ? AND parent_id IN ($idList) AND deleted_at IS NULL";
        $this->db->query($sqlSubs, [$userId], 'i');
        
        return count($ids);
    }
    
    private function softDeleteContents($parentId) {
        $sqlFiles = "UPDATE files SET deleted_at = NOW() WHERE folder_id = ?";
        $this->db->query($sqlFiles, [$parentId], 'i');
        
        $sqlFolders = "UPDATE folders SET deleted_at = NOW() WHERE parent_id = ?";
        $this->db->query($sqlFolders, [$parentId], 'i');
    }

    // Restore
    public function restoreFolder($id) {
        $sql = "UPDATE folders SET deleted_at = NULL WHERE id = ?";
        $this->db->query($sql, [$id], 'i');
        $this->restoreContents($id);
    }

    public function bulkRestore($ids, $userId) {
        if (empty($ids)) return 0;
        $ids = array_map('intval', $ids);
        $idList = implode(',', $ids);

        $sql = "UPDATE folders SET deleted_at = NULL WHERE user_id = ? AND id IN ($idList)";
        $this->db->query($sql, [$userId], 'i');

        $sqlFiles = "UPDATE files SET deleted_at = NULL WHERE user_id = ? AND folder_id IN ($idList)";
        $this->db->query($sqlFiles, [$userId], 'i');
        
        return count($ids);
    }

    private function restoreContents($parentId) {
        $sqlFiles = "UPDATE files SET deleted_at = NULL WHERE folder_id = ?";
        $this->db->query($sqlFiles, [$parentId], 'i');
        $sqlFolders = "UPDATE folders SET deleted_at = NULL WHERE parent_id = ?";
        $this->db->query($sqlFolders, [$parentId], 'i');
    }
    
    /**
     * Permanent Delete (Enkel)
     */
    public function permanentDelete($id, $userId) {
        $this->permanentDeleteContents($id);
        $sql = "DELETE FROM folders WHERE id = ? AND user_id = ?";
        $this->db->query($sql, [$id, $userId], 'ii');
    }

    /**
     * Bulk Permanent Delete
     */
    public function bulkPermanentDelete($ids, $userId) {
        if (empty($ids)) return 0;
        $ids = array_map('intval', $ids);
        
        $count = 0;
        foreach($ids as $id) {
            $this->permanentDelete($id, $userId);
            $count++;
        }
        return $count;
    }

    /**
     * Recursieve functie om inhoud fysiek en uit DB te verwijderen.
     */
    public function permanentDeleteContents($parentId) {
        $sqlFiles = "SELECT id, filename, user_id, size FROM files WHERE folder_id = ?";
        $files = $this->db->query($sqlFiles, [$parentId], 'i')->fetch_all(MYSQLI_ASSOC);

        foreach ($files as $file) {
            $ownerId = $file['user_id'];
            $size = $file['size'];
            
            $uploadDir = __DIR__ . '/../../../public/assets/uploads/users/' . $ownerId . '/';
            $filePath = $uploadDir . $file['filename'];
            $thumbPath = $uploadDir . 'thumbs/' . $file['filename'];
            
            if (file_exists($filePath)) @unlink($filePath);
            if (file_exists($thumbPath)) @unlink($thumbPath);

            $this->db->query("UPDATE users SET used_storage = GREATEST(used_storage - ?, 0) WHERE id = ?", [$size, $ownerId], 'ii');
        }

        $this->db->query("DELETE FROM files WHERE folder_id = ?", [$parentId], 'i');
        
        $sqlSubfolders = "SELECT id FROM folders WHERE parent_id = ?";
        $subfolders = $this->db->query($sqlSubfolders, [$parentId], 'i')->fetch_all(MYSQLI_ASSOC);

        foreach ($subfolders as $subfolder) {
            $this->permanentDeleteContents($subfolder['id']);
            $this->db->query("DELETE FROM folders WHERE id = ?", [$subfolder['id']], 'i');
        }
    }

    public function rename($id, $userId, $newName) {
        $sql = "UPDATE folders SET name = ? WHERE id = ? AND user_id = ?";
        return $this->db->query($sql, [$newName, $id, $userId], 'sii');
    }

    public function search($userId, $query) {
        $term = "%" . $query . "%";
        $sql = "SELECT id, name, 'folder' as type, NULL as extension, NULL as mime_type, 0 as size 
                FROM folders 
                WHERE user_id = ? 
                AND name LIKE ? 
                AND deleted_at IS NULL 
                ORDER BY name ASC 
                LIMIT 5";
        return $this->db->query($sql, [$userId, $term], 'is')->fetch_all(MYSQLI_ASSOC);
    }
    
    public function emptyFolder($folderId, $userId) {
        $count = $this->getItemCount($folderId, $userId);
        $this->softDeleteContents($folderId);
        return $count; 
    }

    public function getFolderContentForZip($folderId, $userId, $parentPath = '') {
        $folder = $this->getFolderById($folderId, $userId);
        if (!$folder) return [];
        
        $files = [];
        $currentPath = $parentPath . $folder['name'] . '/';

        $sqlFiles = "SELECT * FROM files WHERE folder_id = ? AND deleted_at IS NULL";
        $resFiles = $this->db->query($sqlFiles, [$folderId], 'i');
        
        while($f = $resFiles->fetch_assoc()) {
            $f['zip_path'] = $currentPath . $f['original_name'];
            $files[] = $f;
        }

        $sqlSubs = "SELECT id FROM folders WHERE parent_id = ? AND deleted_at IS NULL";
        $resSubs = $this->db->query($sqlSubs, [$folderId], 'i');

        while($sub = $resSubs->fetch_assoc()) {
            $subFiles = $this->getFolderContentForZip($sub['id'], $userId, $currentPath);
            $files = array_merge($files, $subFiles);
        }

        return $files;
    }
}
?>