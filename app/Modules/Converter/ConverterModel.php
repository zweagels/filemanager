<?php
// app/Modules/Converter/ConverterModel.php

require_once __DIR__ . '/../../Core/Database.php';
require_once __DIR__ . '/../FileManager/FileModel.php';

class ConverterModel {
    private $db;
    private $fileModel;

    public function __construct() {
        $this->db = Database::getInstance();
        $this->fileModel = new FileModel();
    }

    // =========================================================
    // 1. QUEUE MANAGEMENT (WACHTRIJ)
    // =========================================================

    /**
     * Voeg een nieuwe taak toe aan de database
     */
    public function addToQueue($userId, $fileId, $action, $targetFormat, $options = []) {
        $jsonOptions = json_encode($options);
        // Status begint altijd op 'pending'
        $sql = "INSERT INTO conversion_queue (user_id, file_id, action, target_format, options, status) 
                VALUES (?, ?, ?, ?, ?, 'pending')";
        
        $this->db->query($sql, [$userId, $fileId, $action, $targetFormat, $jsonOptions], 'iisss');
        
        return $this->db->lastInsertId();
    }

    /**
     * Haal de volgende taak op die nog niet verwerkt is
     */
    public function getNextJob() {
        // We pakken de oudste taak (ID ASC) die 'pending' is
        $sql = "SELECT * FROM conversion_queue WHERE status = 'pending' ORDER BY id ASC LIMIT 1";
        $result = $this->db->query($sql);
        
        return $result->fetch_assoc();
    }

    /**
     * Update de status van een taak (bv. naar 'completed' of 'failed')
     */
    public function updateJobStatus($id, $status, $resultFileId = null, $error = null) {
        $sql = "UPDATE conversion_queue SET status = ?, result_file_id = ?, error_message = ? WHERE id = ?";
        $this->db->query($sql, [$status, $resultFileId, $error, $id], 'sisi');
    }

    /**
     * Haal statistieken op voor de voortgangsbalk
     */
    public function getQueueStatus($userId) {
        // We kijken alleen naar taken van het laatste uur om de tabel performant te houden
        $sql = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                    SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) as processing,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                    SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed
                FROM conversion_queue 
                WHERE user_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)";
        
        $result = $this->db->query($sql, [$userId], 'i');
        return $result->fetch_assoc();
    }

    // =========================================================
    // 2. CONVERSIE LOGICA (DE MOTOR)
    // =========================================================

    /**
     * Hoofdfunctie die de taak uitvoert
     */
    public function processJob($job) {
        // Zet status direct op processing zodat geen andere worker hem pakt
        $this->updateJobStatus($job['id'], 'processing');

        try {
            $resultId = null;

            if ($job['action'] === 'convert') {
                $resultId = $this->convertImage($job);
            } 
            // Hier kunnen later andere acties bij (bv. compress)

            // Als we hier zijn, is het gelukt
            $this->updateJobStatus($job['id'], 'completed', $resultId);
            return true;

        } catch (Exception $e) {
            // Iets ging mis, sla de foutmelding op
            $this->updateJobStatus($job['id'], 'failed', null, $e->getMessage());
            return false;
        }
    }

    /**
     * Specifieke functie voor afbeeldingen (JPG/PNG/WEBP/GIF)
     */
    private function convertImage($job) {
        // 1. Bestand ophalen uit DB
        $file = $this->fileModel->findById($job['file_id'], $job['user_id']);
        if (!$file) {
            throw new Exception("Bronbestand niet gevonden in database.");
        }

        // 2. Fysiek pad controleren
        $sourcePath = __DIR__ . '/../../../public/assets/uploads/users/' . $job['user_id'] . '/' . $file['filename'];
        if (!file_exists($sourcePath)) {
            throw new Exception("Bronbestand fysiek niet gevonden op server.");
        }

        // 3. Opties uitlezen
        $opts = json_decode($job['options'], true) ?? [];
        $targetFormat = strtolower($job['target_format']); 
        $quality = isset($opts['quality']) ? (int)$opts['quality'] : 90;
        
        // 4. Afbeelding inladen in geheugen (GD Library)
        $info = getimagesize($sourcePath);
        if (!$info) {
            throw new Exception("Bestand is geen geldige afbeelding.");
        }
        
        $mime = $info['mime'];
        $image = null;

        switch ($mime) {
            case 'image/jpeg': 
                $image = imagecreatefromjpeg($sourcePath); 
                break;
            case 'image/png':  
                $image = imagecreatefrompng($sourcePath); 
                break;
            case 'image/gif':  
                $image = imagecreatefromgif($sourcePath); 
                break;
            case 'image/webp': 
                $image = imagecreatefromwebp($sourcePath); 
                break;
            case 'image/bmp':
                $image = imagecreatefrombmp($sourcePath);
                break;
            default: 
                throw new Exception("Niet-ondersteund bronformaat: $mime");
        }

        if (!$image) {
            throw new Exception("Kon afbeelding niet inladen (GD error).");
        }

        // 5. Bewerking: Roteren
        if (!empty($opts['rotate']) && $opts['rotate'] != 0) {
            // imagerotate draait tegen de klok in.
            // De kleur 0 is transparant voor de hoekjes die ontstaan.
            $transparent = imagecolorallocatealpha($image, 0, 0, 0, 127);
            $rotated = imagerotate($image, $opts['rotate'], $transparent);
            
            if ($rotated) {
                imagedestroy($image); // Oude uit geheugen
                $image = $rotated;    // Nieuwe is nu de actieve
                
                // Alpha blending herstellen na rotatie
                imagealphablending($image, true);
                imagesavealpha($image, true);
            }
        }

        // 6. Bewerking: Formaat wijzigen (Resize)
        if (!empty($opts['resize_width']) && $opts['resize_width'] > 0) {
            $width = imagesx($image);
            $height = imagesy($image);
            $newWidth = (int)$opts['resize_width'];
            
            // Bereken hoogte op basis van aspect ratio
            $newHeight = (int)(($height / $width) * $newWidth);

            $tempImg = imagecreatetruecolor($newWidth, $newHeight);
            
            // Transparantie behouden bij resize (voor PNG/WEBP)
            if ($targetFormat == 'png' || $targetFormat == 'webp') {
                imagealphablending($tempImg, false);
                imagesavealpha($tempImg, true);
                $transparent = imagecolorallocatealpha($tempImg, 255, 255, 255, 127);
                imagefilledrectangle($tempImg, 0, 0, $newWidth, $newHeight, $transparent);
            }

            // Resampelen (betere kwaliteit dan resize)
            imagecopyresampled($tempImg, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
            imagedestroy($image);
            $image = $tempImg;
        }

        // 7. Bewerking: Zwart-wit (Greyscale)
        if (!empty($opts['greyscale']) && $opts['greyscale'] === true) {
            imagefilter($image, IMG_FILTER_GRAYSCALE);
        }

        // 8. Bestand Opslaan
        $newFilename = uniqid() . '.' . $targetFormat;
        $targetPath = __DIR__ . '/../../../public/assets/uploads/users/' . $job['user_id'] . '/' . $newFilename;

        $saved = false;
        
        switch ($targetFormat) {
            case 'jpg': 
            case 'jpeg':
                // JPG kent geen transparantie -> maak achtergrond wit
                $bg = imagecreatetruecolor(imagesx($image), imagesy($image));
                $white = imagecolorallocate($bg, 255, 255, 255);
                imagefill($bg, 0, 0, $white);
                imagecopy($bg, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));
                
                $saved = imagejpeg($bg, $targetPath, $quality); 
                imagedestroy($bg);
                break;
                
            case 'png': 
                // PNG compressie is 0 (geen) tot 9 (max). Quality is 0-100.
                // We rekenen om: 100 -> 0, 0 -> 9.
                $pngCompression = 9 - round(($quality / 100) * 9);
                $saved = imagepng($image, $targetPath, $pngCompression); 
                break;
                
            case 'webp': 
                $saved = imagewebp($image, $targetPath, $quality); 
                break;
                
            case 'gif':
                $saved = imagegif($image, $targetPath);
                break;
        }

        // Ruim geheugen op
        imagedestroy($image);

        if (!$saved) {
            throw new Exception("Kon het nieuwe bestand niet wegschrijven naar schijf.");
        }

        // 9. Nieuw record in Database (files tabel)
        $baseName = pathinfo($file['original_name'], PATHINFO_FILENAME);
        // Naam behouden, extensie wijzigen
        $newOriginalName = $baseName . '.' . $targetFormat;
        
        $fileSize = filesize($targetPath);
        $mimeType = 'image/' . ($targetFormat === 'jpg' ? 'jpeg' : $targetFormat);
        $folderId = $file['folder_id'];

        $newFileId = $this->fileModel->create(
            $job['user_id'], 
            $folderId, 
            $newFilename, 
            $newOriginalName, 
            $targetFormat, 
            $mimeType, 
            $fileSize
        );

        // 10. Thumbnail genereren voor het nieuwe bestand
        $thumbPath = __DIR__ . '/../../../public/assets/uploads/users/' . $job['user_id'] . '/thumbs/' . $newFilename;
        if (!is_dir(dirname($thumbPath))) {
            mkdir(dirname($thumbPath), 0777, true);
        }
        
        if (function_exists('createThumbnail')) {
            createThumbnail($targetPath, $thumbPath, 300);
        }

        // 11. Opslaggebruik gebruiker bijwerken
        $this->db->query("UPDATE users SET used_storage = used_storage + ? WHERE id = ?", [$fileSize, $job['user_id']], 'ii');

        // 12. LOGICA VOOR VERVANGEN (Replace Original)
        // Als de gebruiker dit heeft aangevinkt, gooien we het oude bestand weg (Soft Delete)
        if (!empty($opts['replace_original']) && $opts['replace_original'] === true) {
            $this->fileModel->softDelete($job['file_id']);
        }

        return $newFileId;
    }
}
?>