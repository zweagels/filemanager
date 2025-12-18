<?php
// app/Modules/Converter/ConverterController.php

require_once __DIR__ . '/../../Core/Auth.php';
require_once __DIR__ . '/ConverterModel.php';
require_once __DIR__ . '/../../Core/Helpers.php';

class ConverterController {
    private $converterModel;

    public function __construct() {
        $this->converterModel = new ConverterModel();
    }

    /**
     * Start een conversie taak (Afbeeldingen)
     * Ontvangt opties zoals formaat, kwaliteit, rotatie en vervanging.
     */
    public function init() {
        Auth::requireLogin();
        
        // Check permissies (via RBAC systeem)
        if (!Auth::can('file.convert')) {
            echo json_encode(['success' => false, 'error' => 'Geen rechten om te converteren.']);
            return;
        }

        // Lees JSON input
        $input = json_decode(file_get_contents('php://input'), true);
        Auth::validateCsrfToken($input['csrf_token'] ?? '');

        $fileIds = $input['ids'] ?? [];
        $targetFormat = $input['format'] ?? 'jpg';
        
        // Verwerk de opties uit de pop-up
        $inputOptions = $input['options'] ?? [];
        
        $options = [
            'quality' => isset($inputOptions['quality']) ? (int)$inputOptions['quality'] : 90,
            'resize_width' => !empty($inputOptions['resize_width']) ? (int)$inputOptions['resize_width'] : null,
            'greyscale' => !empty($inputOptions['greyscale']), // true/false
            'rotate' => isset($inputOptions['rotate']) ? (int)$inputOptions['rotate'] : 0, // 90, -90, 180
            'replace_original' => !empty($inputOptions['replace_original']) // true/false
        ];

        if (empty($fileIds)) {
            echo json_encode(['success' => false, 'error' => 'Geen bestanden geselecteerd.']);
            return;
        }

        // Voeg voor elk bestand een taak toe aan de wachtrij
        $jobCount = 0;
        foreach ($fileIds as $fileId) {
            $this->converterModel->addToQueue(Auth::id(), $fileId, 'convert', $targetFormat, $options);
            $jobCount++;
        }

        echo json_encode(['success' => true, 'message' => "$jobCount taken toegevoegd aan wachtrij."]);
    }

    /**
     * Start een compressie taak (Zip)
     */
    public function zip() {
        Auth::requireLogin();

        if (!Auth::can('file.compress')) {
            echo json_encode(['success' => false, 'error' => 'Geen rechten om te zippen.']);
            return;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        Auth::validateCsrfToken($input['csrf_token'] ?? '');

        $fileIds = $input['ids'] ?? [];
        $zipName = $input['name'] ?? 'archief';

        if (empty($fileIds)) {
            echo json_encode(['success' => false, 'error' => 'Geen bestanden geselecteerd.']);
            return;
        }

        // Zip is één taak die meerdere bestanden bevat
        $options = ['files' => $fileIds, 'name' => $zipName];
        
        // We zetten file_id op NULL omdat het meerdere files betreft
        $this->converterModel->addToQueue(Auth::id(), null, 'compress', 'zip', $options);

        echo json_encode(['success' => true, 'message' => "Zip opdracht gestart."]);
    }

    /**
     * WORKER: Verwerk de volgende taak in de wachtrij
     * Deze functie wordt door de browser in een loop aangeroepen.
     */
    public function process() {
        // We verwerken 1 taak per request om time-outs te voorkomen
        $job = $this->converterModel->getNextJob();

        if (!$job) {
            echo json_encode(['success' => true, 'status' => 'idle', 'message' => 'Geen taken meer.']);
            return;
        }

        // Verwerk de taak via het Model
        $success = $this->converterModel->processJob($job);

        if ($success) {
            echo json_encode(['success' => true, 'status' => 'processed', 'job_id' => $job['id']]);
        } else {
            echo json_encode(['success' => false, 'status' => 'failed', 'job_id' => $job['id'], 'error' => $job['error_message']]);
        }
    }

    /**
     * STATUS: Geeft de voortgang terug aan de progress bar
     */
    public function status() {
        Auth::requireLogin();
        $stats = $this->converterModel->getQueueStatus(Auth::id());
        echo json_encode($stats);
    }
}
?>