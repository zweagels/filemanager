<?php
// app/Core/Helpers.php

/**
 * Formatteert bestandsgrootte in leesbare bytes.
 */
if (!function_exists('formatBytes')) {
    function formatBytes($bytes, $precision = 2) {
        if ($bytes <= 0) {
            return '0 Bytes';
        }
        $units = array('Bytes', 'KB', 'MB', 'GB', 'TB');
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);

        $bytes /= (1 << (10 * $pow));

        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}

/**
 * Retourneert de Font Awesome klasse voor een bestandsextensie.
 */
if (!function_exists('getFileIcon')) {
    function getFileIcon($extension) {
        $extension = strtolower($extension);
        $icons = [
            // Documenten
            'pdf' => 'fa-file-pdf',
            'doc' => 'fa-file-word', 'docx' => 'fa-file-word',
            'xls' => 'fa-file-excel', 'xlsx' => 'fa-file-excel',
            'ppt' => 'fa-file-powerpoint', 'pptx' => 'fa-file-powerpoint',
            'txt' => 'fa-file-lines', 'csv' => 'fa-file-csv',
            
            // Code & Data
            'js' => 'fa-file-code', 'php' => 'fa-file-code', 'html' => 'fa-file-code', 
            'css' => 'fa-file-code', 'json' => 'fa-file-code', 'xml' => 'fa-file-code',
            'sql' => 'fa-file-code', 'py' => 'fa-file-code',
            
            // Media
            'mp4' => 'fa-file-video', 'mov' => 'fa-file-video', 'avi' => 'fa-file-video', 'mkv' => 'fa-file-video',
            'mp3' => 'fa-file-audio', 'wav' => 'fa-file-audio', 'flac' => 'fa-file-audio',
            'jpg' => 'fa-file-image', 'jpeg' => 'fa-file-image', 'png' => 'fa-file-image',
            'gif' => 'fa-file-image', 'svg' => 'fa-file-image', 'webp' => 'fa-file-image',
            
            // Archief
            'zip' => 'fa-file-archive', 'rar' => 'fa-file-archive', '7z' => 'fa-file-archive', 'tar' => 'fa-file-archive', 
            'gz' => 'fa-file-archive'
        ];
        return $icons[$extension] ?? 'fa-file'; // Default icon
    }
}

/**
 * Slimmere datumweergave (bv. "2 uur geleden" of "Zojuist").
 * FIX: Vervangt dynamische eigenschap toewijzing om de Deprecated fout in PHP 8.2+ op te lossen.
 */
if (!function_exists('time_elapsed_string')) {
    function time_elapsed_string($datetime, $full = false) {
        $now = new DateTime;
        $ago = new DateTime($datetime);
        $diff = $now->diff($ago);

        // NIEUW: Gebruik locale variabelen in plaats van $diff->w en $diff->d aan te passen
        $days = $diff->d;
        $weeks = floor($days / 7);
        $days = $days % 7; // Resteer de dagen na het berekenen van weken

        $parts = array(
            'y' => $diff->y,
            'm' => $diff->m,
            'w' => $weeks,
            'd' => $days,
            'h' => $diff->h,
            'i' => $diff->i,
            's' => $diff->s,
        );

        $string = array(
            'y' => 'jaar',
            'm' => 'maand',
            'w' => 'week',
            'd' => 'dag',
            'h' => 'uur',
            'i' => 'minuut',
            's' => 'seconde',
        );

        foreach ($string as $k => &$v) {
            if ($parts[$k]) {
                $plural = $parts[$k] > 1;
                switch($k) {
                    case 'y': $v = $plural ? 'jaar' : 'jaar'; break; 
                    case 'm': $v = $plural ? 'maanden' : 'maand'; break;
                    case 'w': $v = $plural ? 'weken' : 'week'; break;
                    case 'd': $v = $plural ? 'dagen' : 'dag'; break;
                    case 'h': $v = $plural ? 'uur' : 'uur'; break;
                    case 'i': $v = $plural ? 'minuten' : 'minuut'; break;
                    case 's': $v = $plural ? 'seconden' : 'seconde'; break;
                }
                $v = $parts[$k] . ' ' . $v;
            } else {
                unset($string[$k]);
            }
        }

        if (!$full) $string = array_slice($string, 0, 1);
        
        // Gebruik de originele diff object properties voor de check, behalve voor weken
        if ($diff->y > 0 || $diff->m > 0 || $weeks > 0) {
            return date('d-m-Y', strtotime($datetime));
        }

        return $string ? implode(', ', $string) . ' geleden' : 'zojuist';
    }
}

/**
 * NIEUW: Thumbnail Generator
 * Maakt een verkleinde versie van een afbeelding.
 */
if (!function_exists('createThumbnail')) {
    function createThumbnail($sourcePath, $destPath, $targetWidth = 300) {
        // Controleer of bestand bestaat en afbeelding is
        if (!file_exists($sourcePath)) return false;
        
        // Informatie ophalen
        $info = getimagesize($sourcePath);
        if (!$info) return false; // Geen geldige afbeelding

        $mime = $info['mime'];
        $width = $info[0];
        $height = $info[1];

        // Aspect ratio berekenen
        $ratio = $height / $width;
        $targetHeight = round($targetWidth * $ratio);

        // Bron inladen
        switch ($mime) {
            case 'image/jpeg': $src = imagecreatefromjpeg($sourcePath); break;
            case 'image/png': $src = imagecreatefrompng($sourcePath); break;
            case 'image/gif': $src = imagecreatefromgif($sourcePath); break;
            case 'image/webp': $src = imagecreatefromwebp($sourcePath); break;
            default: return false; // Niet ondersteund
        }

        if (!$src) return false;

        // Nieuw leeg canvas maken
        $dst = imagecreatetruecolor($targetWidth, $targetHeight);

        // Transparantie behouden (voor PNG/WEBP/GIF)
        if ($mime == 'image/png' || $mime == 'image/webp' || $mime == 'image/gif') {
            imagecolortransparent($dst, imagecolorallocatealpha($dst, 0, 0, 0, 127));
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
        }

        // Afbeelding verkleinen en kopiëren
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

        // Opslaan
        // Zorg dat de doelmap bestaat
        $dir = dirname($destPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $result = false;
        switch ($mime) {
            case 'image/jpeg': $result = imagejpeg($dst, $destPath, 80); break; // 80% kwaliteit
            case 'image/png': $result = imagepng($dst, $destPath, 8); break; // compressie niveau 8
            case 'image/gif': $result = imagegif($dst, $destPath); break;
            case 'image/webp': $result = imagewebp($dst, $destPath, 80); break;
        }

        // Geheugen vrijmaken
        imagedestroy($src);
        imagedestroy($dst);

        return $result;
    }
}