<?php
// app/Modules/Collections/TagController.php

require_once __DIR__ . '/../../Core/Auth.php';
require_once __DIR__ . '/TagModel.php';

class TagController {
    private $tagModel;

    public function __construct() {
        $this->tagModel = new TagModel();
    }

    // JSON: Haal alle beschikbare tags op
    public function list() {
        Auth::requireLogin();
        $tags = $this->tagModel->getAll(Auth::id());
        echo json_encode($tags);
    }

    // JSON: Maak een nieuwe tag
    public function create() {
        Auth::requireLogin();
        $data = json_decode(file_get_contents('php://input'), true);
        
        $name = trim($data['name'] ?? '');
        $color = $data['color'] ?? '#5d55fa';

        if (!empty($name)) {
            $id = $this->tagModel->create(Auth::id(), $name, $color);
            echo json_encode(['success' => true, 'id' => $id]);
        } else {
            echo json_encode(['success' => false]);
        }
    }

    // JSON: Tag koppelen aan bestand
    public function attach() {
        Auth::requireLogin();
        $data = json_decode(file_get_contents('php://input'), true);
        
        $fileId = $data['file_id'] ?? null;
        $tagId = $data['tag_id'] ?? null;

        if ($fileId && $tagId) {
            $this->tagModel->addToFile($fileId, $tagId);
            echo json_encode(['success' => true]);
        }
    }

    // JSON: Tag verwijderen van bestand
    public function detach() {
        Auth::requireLogin();
        $data = json_decode(file_get_contents('php://input'), true);
        
        $fileId = $data['file_id'] ?? null;
        $tagId = $data['tag_id'] ?? null;

        if ($fileId && $tagId) {
            $this->tagModel->removeFromFile($fileId, $tagId);
            echo json_encode(['success' => true]);
        }
    }
    
    // JSON: Haal tags op van een bestand
    public function fileTags() {
        Auth::requireLogin();
        $fileId = $_GET['file_id'] ?? null;
        if($fileId) {
            $tags = $this->tagModel->getTagsForFile($fileId);
            echo json_encode($tags);
        }
    }
}