<?php
// app/Modules/FileRequest/RequestController.php

require_once __DIR__ . '/../../Core/Auth.php';
require_once __DIR__ . '/RequestModel.php';
require_once __DIR__ . '/../FileManager/FileModel.php';
require_once __DIR__ . '/../../Core/Database.php';

class RequestController {
    private $reqModel;
    private $fileModel;
    private $db;

    public function __construct() {
        $this->reqModel = new RequestModel();
        $this->fileModel = new FileModel();
        $this->db = Database::getInstance();
    }

    // 1. JSON: Maak een nieuwe link (voor ingelogde user)
    public function create() {
        Auth::requireLogin();
        $data = json_decode(file_get_contents('php://input'), true);
        
        Auth::validateCsrfToken($data['csrf_token'] ?? '');
        
        $title = $data['title'] ?? 'Bestandsaanvraag';
        $folderId = $data['folder_id'] ?? null;
        $expires = !empty($data['expires']) ? $data['expires'] : null;

        if ($folderId) {
            $token = $this->reqModel->create(Auth::id(), $folderId, $title, $expires);
            $link = APP_URL . '/request/' . $token;
            
            Auth::logActivity(Auth::id(), 'REQUEST_CREATE', 'Bestandsaanvraag gemaakt: ' . $title);
            
            echo json_encode(['success' => true, 'link' => $link]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Geen map geselecteerd']);
        }
    }

    // 2. VIEW: Toon de publieke upload pagina
    public function showPublicPage($token) {
        $request = $this->reqModel->getByToken($token);

        if (!$request) {
            http_response_code(404);
            die("Deze link is ongeldig of verlopen.");
        }

        // Haal de gebruikersnaam van de aanvrager op voor de weergave
        $user = $this->db->query("SELECT username FROM users WHERE id = ?", [$request['user_id']], 'i')->fetch_assoc();
        $requestUser = $user['username'] ?? 'Een gebruiker';

        require_once __DIR__ . '/../../Views/sharing/request_public.php';
    }

    // 3. POST: Verwerk de publieke upload
    public function handlePublicUpload($token) {
        $request = $this->reqModel->getByToken($token);

        if (!$request) {
            die(json_encode(['success' => false, 'error' => 'Link verlopen']));
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $userId = $request['user_id']; // De eigenaar van de map
            $folderId = $request['target_folder_id'];
            
            // Fysieke paden (bij de EIGENAAR van de map)
            $uploadDir = __DIR__ . '/../../../public/assets/uploads/users/' . $userId . '/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

            $uploadedCount = 0;
            $errors = [];

            // Loop door bestanden
            if (!empty($_FILES['files']['name'][0])) {
                foreach ($_FILES['files']['name'] as $key => $originalName) {
                    $tmpName = $_FILES['files']['tmp_name'][$key];
                    $size = $_FILES['files']['size'][$key];
                    $mimeType = $_FILES['files']['type'][$key];
                    $error = $_FILES['files']['error'][$key];

                    if ($error !== UPLOAD_ERR_OK) {
                        $errors[] = "Fout bij $originalName";
                        continue;
                    }

                    // Bestandsnaam genereren
                    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
                    $filename = uniqid() . '.' . $extension;

                    // Verplaatsen
                    if (move_uploaded_file($tmpName, $uploadDir . $filename)) {
                        // Thumbnail genereren indien afbeelding
                        if (strpos($mimeType, 'image/') === 0) {
                            $thumbDir = $uploadDir . 'thumbs/';
                            if (!is_dir($thumbDir)) mkdir($thumbDir, 0777, true);
                            
                            // Eenvoudige thumbnail copy (je zou hier je createThumbnail helper kunnen gebruiken)
                            // We gebruiken de helper functie als die beschikbaar is
                            if (function_exists('createThumbnail')) {
                                createThumbnail($uploadDir . $filename, $thumbDir . $filename, 300);
                            }
                        }

                        // Database Insert (via FileModel)
                        $this->fileModel->create($userId, $folderId, $filename, $originalName, $extension, $mimeType, $size);
                        
                        // Opslag update bij eigenaar
                        $this->db->query("UPDATE users SET used_storage = used_storage + ? WHERE id = ?", [$size, $userId], 'ii');
                        
                        $uploadedCount++;
                    } else {
                        $errors[] = "Kon $originalName niet opslaan.";
                    }
                }
            }

            if ($uploadedCount > 0) {
                // Loggen (zonder sessie ID want bezoeker is anoniem)
                // We kunnen wel de eigenaar loggen dat hij iets ontvangen heeft
                // Auth::logActivity($userId, 'REQUEST_RECEIVED', ...); // Dit werkt alleen als Auth::id() werkt, wat hier niet zo is.
                // Dus we doen een directe insert of slaan het over.
                
                header("Location: " . APP_URL . "/request/" . $token . "?success=1");
                exit;
            } else {
                die("Upload mislukt: " . implode(', ', $errors));
            }
        }
    }
}
?>