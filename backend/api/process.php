<?php
/**
 * API Endpoint for Document OCR Processing
 * Supports PassportEye (ID/Passport) and Tesseract (General OCR)
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../lib/OCRProcessor.php';
require_once __DIR__ . '/../lib/DataProtection.php';
require_once __DIR__ . '/../lib/Logger.php';

use OCRSystem\OCRProcessor;
use OCRSystem\DataProtection;
use OCRSystem\Logger;

try {
    // Initialize components
    $logger = new Logger();
    $dataProtection = new DataProtection();
    $processor = new OCRProcessor();

    // Validate request method
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Méthode non autorisée. Utilisez POST.');
    }

    // Validate uploaded file
    if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Aucun fichier reçu ou erreur d\'upload.');
    }

    // Get OCR type
    $ocrType = $_POST['type'] ?? 'general';
    if (!in_array($ocrType, ['passport', 'general'])) {
        throw new Exception('Type OCR invalide. Utilisez "passport" ou "general".');
    }

    $uploadedFile = $_FILES['image'];

    // Validate file type
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/bmp', 'image/tiff'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $uploadedFile['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mimeType, $allowedTypes)) {
        throw new Exception('Type de fichier non autorisé. Utilisez JPG, PNG, GIF, BMP ou TIFF.');
    }

    // Validate file size (10MB max)
    $maxSize = 10 * 1024 * 1024;
    if ($uploadedFile['size'] > $maxSize) {
        throw new Exception('Fichier trop volumineux. Maximum: 10MB.');
    }

    // Generate secure temporary filename
    $tempFilename = $dataProtection->generateSecureFilename($uploadedFile['name']);
    $uploadDir = __DIR__ . '/../uploads/';

    // Create upload directory if not exists
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $tempPath = $uploadDir . $tempFilename;

    // Move uploaded file
    if (!move_uploaded_file($uploadedFile['tmp_name'], $tempPath)) {
        throw new Exception('Erreur lors de la sauvegarde du fichier.');
    }

    // Log processing start
    $logger->log('INFO', "Début du traitement OCR - Type: $ocrType, Fichier: $tempFilename");

    // Process with appropriate OCR engine
    $result = null;
    if ($ocrType === 'passport') {
        $result = $processor->processWithPassportEye($tempPath);
    } else {
        $result = $processor->processWithTesseract($tempPath);
    }

    // Log processing success
    $logger->log('INFO', "Traitement OCR réussi - Type: $ocrType, Fichier: $tempFilename");

    // Delete temporary file (GDPR compliance)
    $dataProtection->secureDelete($tempPath);
    $logger->log('INFO', "Fichier supprimé de manière sécurisée: $tempFilename");

    // Anonymize sensitive data if needed
    if ($ocrType === 'passport') {
        $result = $dataProtection->anonymizeSensitiveData($result);
    }

    // Return success response
    echo json_encode([
        'success' => true,
        'data' => $result,
        'type' => $ocrType,
        'timestamp' => date('c'),
        'privacy_notice' => 'Image traitée et supprimée de manière sécurisée. Conformité RGPD.'
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    // Log error
    if (isset($logger)) {
        $logger->log('ERROR', $e->getMessage());
    }

    // Clean up temporary file if exists
    if (isset($tempPath) && file_exists($tempPath) && isset($dataProtection)) {
        $dataProtection->secureDelete($tempPath);
    }

    // Return error response
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'timestamp' => date('c')
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}
