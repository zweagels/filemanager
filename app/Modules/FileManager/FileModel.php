<?php
// app/Modules/FileManager/FileModel.php

require_once __DIR__ . '/../../Core/Database.php';

class FileModel {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Creëert een nieuw bestand in de database.
     */
    public function create($userId, $folderId, $filename, $originalName, $extension, $mimeType, $size) {
        if ($folderId === null) {
            $sql = "INSERT INTO files (user_id, folder_id, filename, original_name, extension, mime_type, size) 
                    VALUES (?, NULL, ?, ?, ?, ?, ?)";
            $types = 'issssi';
            $params = [$userId, $filename, $originalName, $extension, $mimeType, $size];
        } else {
            $sql = "INSERT INTO files (user_id, folder_id, filename, original_name, extension, mime_type, size) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)";
            $types = 'iissssi';
            $params = [$userId, $folderId, $filename, $originalName, $extension, $mimeType, $size];
        }

        $this->db->query($sql, $params, $types);
        return $this->db->lastInsertId();
    }

    /**
     * Zoek een bestand op ID en gebruiker ID.
     */
    public function findById($id, $userId) {
        $sql = "SELECT * FROM files WHERE id = ? AND user_id = ?";
        return $this->db->query($sql, [$id, $userId], 'ii')->fetch_assoc();
    }

    /**
     * Zoek meerdere bestanden tegelijk op ID (Voor Bulk Acties).
     */
    public function getFilesByIds($ids, $userId) {
        if (empty($ids)) return [];

        // Veilig IDs omzetten naar integers
        $ids = array_map('intval', $ids);
        $idList = implode(',', $ids);

        $sql = "SELECT * FROM files WHERE user_id = ? AND id IN ($idList)";
        return $this->db->query($sql, [$userId], 'i')->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Zoek een bestand op naam in een specifieke map (voor Duplicate Check).
     */
    public function findByNameInFolder($userId, $folderId, $originalName) {
        if ($folderId === null) {
            $sql = "SELECT id FROM files WHERE user_id = ? AND folder_id IS NULL AND original_name = ? AND deleted_at IS NULL";
            $result = $this->db->query($sql, [$userId, $originalName], 'is');
        } else {
            $sql = "SELECT id FROM files WHERE user_id = ? AND folder_id = ? AND original_name = ? AND deleted_at IS NULL";
            $result = $this->db->query($sql, [$userId, $folderId, $originalName], 'iis');
        }
        return $result->fetch_assoc();
    }
    
    /**
     * Zoek bestanden op basis van criteria (voor Dashboard weergave).
     */
    public function getFilesForDisplay($userId, $folderId = null, $status = 'default', $limit = 50, $offset = 0, $sort = 'date_desc') {
        $allowedSorts = [
            'date_desc' => 'uploaded_at DESC', 
            'date_asc'  => 'uploaded_at ASC',
            'name_asc'  => 'original_name ASC',
            'name_desc' => 'original_name DESC',
            'size_asc'  => 'size ASC',
            'size_desc' => 'size DESC',
            'type_asc'  => 'extension ASC',
            'type_desc' => 'extension DESC',
            'deleted_at_desc' => 'deleted_at DESC' 
        ];
        $orderBy = $allowedSorts[$sort] ?? 'uploaded_at DESC';
        
        $sql = "SELECT id, user_id, folder_id, filename, original_name, extension, mime_type, size, is_favorite, uploaded_at, deleted_at FROM files WHERE user_id = ? ";
        $params = [$userId];
        $types = 'i';

        // Filter op basis van status
        switch($status) {
            case 'favorite':
                $sql .= " AND is_favorite = 1 AND deleted_at IS NULL";
                break;
            case 'trash':
                $sql .= " AND deleted_at IS NOT NULL";
                $folderId = null; 
                break;
            case 'default':
            default:
                $sql .= " AND deleted_at IS NULL";
                if ($folderId === null) {
                    $sql .= " AND folder_id IS NULL";
                } elseif (is_numeric($folderId)) {
                    $sql .= " AND folder_id = ?";
                    $params[] = (int)$folderId;
                    $types .= 'i';
                }
                break;
        }
        
        $sql .= " ORDER BY " . $orderBy;

        if ($limit !== 'all') {
            $sql .= " LIMIT ? OFFSET ?";
            $params[] = (int)$limit;
            $params[] = (int)$offset;
            $types .= 'ii';
        }

        return $this->db->query($sql, $params, $types)->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Telt het totale aantal bestanden voor paginering.
     */
    public function countTotalFiles($userId, $folderId = null, $status = 'default') {
        $sql = "SELECT COUNT(id) AS total FROM files WHERE user_id = ?";
        $params = [$userId];
        $types = 'i';
        
        switch($status) {
            case 'favorite':
                $sql .= " AND is_favorite = 1 AND deleted_at IS NULL";
                break;
            case 'trash':
                $sql .= " AND deleted_at IS NOT NULL";
                $folderId = null; 
                break;
            case 'default':
            default:
                $sql .= " AND deleted_at IS NULL";
                if ($folderId === null) {
                    $sql .= " AND folder_id IS NULL";
                } elseif (is_numeric($folderId)) {
                    $sql .= " AND folder_id = ?";
                    $params[] = (int)$folderId;
                    $types .= 'i';
                }
                break;
        }

        $result = $this->db->query($sql, $params, $types)->fetch_assoc();
        return (int)($result['total'] ?? 0);
    }
    
    /**
     * Soft delete (enkel).
     */
    public function softDelete($id) {
        $sql = "UPDATE files SET deleted_at = NOW() WHERE id = ?";
        $this->db->query($sql, [$id], 'i');
    }

    /**
     * Bulk Soft Delete.
     */
    public function bulkSoftDelete($ids, $userId) {
        if (empty($ids)) return 0;
        $ids = array_map('intval', $ids);
        $idList = implode(',', $ids);
        
        $sql = "UPDATE files SET deleted_at = NOW() WHERE user_id = ? AND id IN ($idList) AND deleted_at IS NULL";
        $this->db->query($sql, [$userId], 'i');
        
        return count($ids);
    }

    /**
     * Herstel bestand (enkel).
     */
    public function restoreFile($id) {
        $sql = "UPDATE files SET deleted_at = NULL WHERE id = ?";
        $this->db->query($sql, [$id], 'i');
    }

    /**
     * Bulk Restore.
     */
    public function bulkRestore($ids, $userId) {
        if (empty($ids)) return 0;
        $ids = array_map('intval', $ids);
        $idList = implode(',', $ids);
        
        $sql = "UPDATE files SET deleted_at = NULL WHERE user_id = ? AND id IN ($idList)";
        $this->db->query($sql, [$userId], 'i');
        return count($ids);
    }

    /**
     * Permanent verwijderen (enkel) - MET UNLINK.
     */
    public function permanentDelete($id) {
        // 1. Haal bestandsinfo op
        $sqlInfo = "SELECT user_id, filename, size FROM files WHERE id = ?";
        $file = $this->db->query($sqlInfo, [$id], 'i')->fetch_assoc();

        if ($file) {
            $userId = $file['user_id'];
            $filename = $file['filename'];
            $size = $file['size'];

            // 2. Verwijder fysiek bestand
            $path = __DIR__ . '/../../../public/assets/uploads/users/' . $userId . '/' . $filename;
            if (file_exists($path)) {
                unlink($path);
            }
            
            // 3. Verwijder thumbnail
            $thumbPath = __DIR__ . '/../../../public/assets/uploads/users/' . $userId . '/thumbs/' . $filename;
            if (file_exists($thumbPath)) {
                unlink($thumbPath);
            }

            // 4. Update opslag quotum
            $this->db->query("UPDATE users SET used_storage = GREATEST(used_storage - ?, 0) WHERE id = ?", [$size, $userId], 'ii');
        }

        // 5. Verwijder uit database
        $sql = "DELETE FROM files WHERE id = ?";
        $this->db->query($sql, [$id], 'i');
    }

    /**
     * Bulk Permanent Delete - MET UNLINK.
     */
    public function bulkPermanentDelete($ids, $userId) {
        if (empty($ids)) return 0;
        $ids = array_map('intval', $ids);
        $idList = implode(',', $ids);
        
        // 1. Haal alle bestanden op die verwijderd gaan worden
        $sqlInfo = "SELECT id, filename, size FROM files WHERE user_id = ? AND id IN ($idList)";
        $files = $this->db->query($sqlInfo, [$userId], 'i')->fetch_all(MYSQLI_ASSOC);
        
        $totalSize = 0;
        $deletedCount = 0;

        foreach ($files as $file) {
            $filename = $file['filename'];
            $size = $file['size'];

            // Paden
            $path = __DIR__ . '/../../../public/assets/uploads/users/' . $userId . '/' . $filename;
            $thumbPath = __DIR__ . '/../../../public/assets/uploads/users/' . $userId . '/thumbs/' . $filename;

            // Fysiek verwijderen
            if (file_exists($path)) {
                unlink($path);
            }
            if (file_exists($thumbPath)) {
                unlink($thumbPath);
            }

            $totalSize += $size;
            $deletedCount++;
        }
        
        // 2. Verwijder de database records
        $sql = "DELETE FROM files WHERE user_id = ? AND id IN ($idList)";
        $this->db->query($sql, [$userId], 'i');
        
        // 3. Update de used_storage van de gebruiker
        if ($totalSize > 0) {
            $this->db->query("UPDATE users SET used_storage = GREATEST(used_storage - ?, 0) WHERE id = ?", [$totalSize, $userId], 'ii');
        }
        
        return $deletedCount;
    }
    
    /**
     * Opslag gebruik ophalen.
     */
    public function getUsedStorageSize($userId) {
        $sql = "SELECT SUM(size) AS total_size FROM files WHERE user_id = ? AND deleted_at IS NULL";
        $result = $this->db->query($sql, [$userId], 'i')->fetch_assoc();
        return (int)($result['total_size'] ?? 0);
    }

    /**
     * Hernoemen van een bestand.
     */
    public function rename($id, $userId, $newName) {
        $sql = "UPDATE files SET original_name = ? WHERE id = ? AND user_id = ?";
        return $this->db->query($sql, [$newName, $id, $userId], 'sii');
    }
    
    /**
     * Toggle favoriet status.
     */
    public function toggleFavorite($id, $userId) {
        // Eerst huidige status ophalen
        $sql = "SELECT is_favorite FROM files WHERE id = ? AND user_id = ?";
        $res = $this->db->query($sql, [$id, $userId], 'ii')->fetch_assoc();
        
        if($res) {
            $newStatus = $res['is_favorite'] ? 0 : 1;
            $sqlUpd = "UPDATE files SET is_favorite = ? WHERE id = ? AND user_id = ?";
            $this->db->query($sqlUpd, [$newStatus, $id, $userId], 'iii');
            
            // Log activiteit
            $action = $newStatus ? 'FILE_FAVORITE_ADD' : 'FILE_FAVORITE_REMOVE';
            // We kunnen de Auth::logActivity hier niet direct aanroepen zonder Auth te includen, 
            // maar vaak wordt dit in de controller gedaan. Voor nu laten we het database werk hier.
        }
    }

    /**
     * Zoeken naar bestanden.
     */
    public function search($userId, $query) {
        $term = "%" . $query . "%";
        $sql = "SELECT id, original_name as name, 'file' as type, extension, mime_type, size, filename 
                FROM files 
                WHERE user_id = ? 
                AND original_name LIKE ? 
                AND deleted_at IS NULL 
                ORDER BY original_name ASC 
                LIMIT 10";
        
        return $this->db->query($sql, [$userId, $term], 'is')->fetch_all(MYSQLI_ASSOC);
    }
    
    /**
     * NIEUW: Upload een bestand (Database insert).
     * Verplaatst van Controller naar Model voor consistentie.
     * Handelt zowel reguliere $_FILES array af als verwerkte data.
     */
    public function upload($userId, $fileData, $folderId = null) {
        $targetDir = __DIR__ . '/../../../public/assets/uploads/users/' . $userId . '/';
        $thumbDir = $targetDir . 'thumbs/';

        if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);
        if (!is_dir($thumbDir)) mkdir($thumbDir, 0777, true);

        // Bestandsnaam genereren
        $extension = strtolower(pathinfo($fileData['name'], PATHINFO_EXTENSION));
        $uniqueName = uniqid() . '.' . $extension;
        $targetFile = $targetDir . $uniqueName;

        // Verplaatsen
        // Check of het een uploaded file is (via form) of een temp file (via paste/base64)
        $moved = false;
        if (is_uploaded_file($fileData['tmp_name'])) {
            $moved = move_uploaded_file($fileData['tmp_name'], $targetFile);
        } else {
            $moved = rename($fileData['tmp_name'], $targetFile);
        }

        if ($moved) {
            // Thumbnail genereren voor afbeeldingen
            if (strpos($fileData['type'], 'image/') === 0) {
                createThumbnail($targetFile, $thumbDir . $uniqueName, 300);
            }

            // DB Record aanmaken
            $fileId = $this->create(
                $userId, 
                $folderId, 
                $uniqueName, 
                $fileData['name'], 
                $extension, 
                $fileData['type'], 
                $fileData['size']
            );
            
            // Opslag bijwerken
            $this->db->query("UPDATE users SET used_storage = used_storage + ? WHERE id = ?", [$fileData['size'], $userId], 'ii');

            return $fileId;
        }

        return false;
    }
}
?>