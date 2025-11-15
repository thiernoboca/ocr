<?php
/**
 * Data Protection Class
 * Handles GDPR compliance, data encryption, and secure deletion
 */

namespace OCRSystem;

class DataProtection
{
    private $encryptionKey;
    private $sensitiveFields = [
        'passport_number',
        'personal_number',
        'date_of_birth',
        'surname',
        'given_names',
        'address',
        'phone',
        'email'
    ];

    public function __construct()
    {
        // Load encryption key from environment or generate
        $this->encryptionKey = getenv('ENCRYPTION_KEY') ?: $this->generateEncryptionKey();
    }

    /**
     * Generate a secure random filename
     *
     * @param string $originalName Original filename
     * @return string Secure filename with timestamp
     */
    public function generateSecureFilename($originalName)
    {
        $extension = pathinfo($originalName, PATHINFO_EXTENSION);
        $timestamp = microtime(true);
        $random = bin2hex(random_bytes(16));

        // Sanitize extension
        $extension = preg_replace('/[^a-zA-Z0-9]/', '', $extension);

        return sprintf(
            '%s_%s.%s',
            date('YmdHis', (int)$timestamp),
            $random,
            $extension
        );
    }

    /**
     * Securely delete a file
     * Overwrites file content before deletion (GDPR compliance)
     *
     * @param string $filePath Path to file
     * @return bool Success status
     */
    public function secureDelete($filePath)
    {
        if (!file_exists($filePath)) {
            return false;
        }

        try {
            $fileSize = filesize($filePath);

            if ($fileSize > 0) {
                // Overwrite file with random data 3 times
                for ($i = 0; $i < 3; $i++) {
                    $handle = fopen($filePath, 'wb');
                    if ($handle) {
                        fwrite($handle, random_bytes($fileSize));
                        fclose($handle);
                    }
                }
            }

            // Delete the file
            return unlink($filePath);

        } catch (\Exception $e) {
            error_log("Secure delete failed: " . $e->getMessage());
            return unlink($filePath); // Fallback to normal deletion
        }
    }

    /**
     * Anonymize sensitive data in results
     * Masks personal information while keeping structure
     *
     * @param array $data Data to anonymize
     * @return array Anonymized data
     */
    public function anonymizeSensitiveData($data)
    {
        $anonymized = $data;

        foreach ($this->sensitiveFields as $field) {
            if (isset($anonymized[$field]) && !empty($anonymized[$field])) {
                $anonymized[$field] = $this->maskValue($anonymized[$field]);
            }
        }

        // Add anonymization notice
        $anonymized['_anonymized'] = true;
        $anonymized['_anonymization_note'] = 'Données sensibles masquées pour conformité RGPD';

        return $anonymized;
    }

    /**
     * Mask sensitive value
     *
     * @param string $value Value to mask
     * @return string Masked value
     */
    private function maskValue($value)
    {
        $length = strlen($value);

        if ($length <= 4) {
            return str_repeat('*', $length);
        }

        // Show first and last character, mask middle
        return $value[0] . str_repeat('*', $length - 2) . substr($value, -1);
    }

    /**
     * Encrypt sensitive data
     *
     * @param string $data Data to encrypt
     * @return string Encrypted data (base64 encoded)
     */
    public function encrypt($data)
    {
        $cipher = "AES-256-CBC";
        $ivLength = openssl_cipher_iv_length($cipher);
        $iv = openssl_random_pseudo_bytes($ivLength);

        $encrypted = openssl_encrypt(
            $data,
            $cipher,
            $this->encryptionKey,
            OPENSSL_RAW_DATA,
            $iv
        );

        // Combine IV and encrypted data
        return base64_encode($iv . $encrypted);
    }

    /**
     * Decrypt sensitive data
     *
     * @param string $encryptedData Encrypted data (base64 encoded)
     * @return string Decrypted data
     */
    public function decrypt($encryptedData)
    {
        $cipher = "AES-256-CBC";
        $data = base64_decode($encryptedData);

        $ivLength = openssl_cipher_iv_length($cipher);
        $iv = substr($data, 0, $ivLength);
        $encrypted = substr($data, $ivLength);

        return openssl_decrypt(
            $encrypted,
            $cipher,
            $this->encryptionKey,
            OPENSSL_RAW_DATA,
            $iv
        );
    }

    /**
     * Generate encryption key
     *
     * @return string Encryption key
     */
    private function generateEncryptionKey()
    {
        return base64_encode(random_bytes(32));
    }

    /**
     * Hash sensitive data (one-way)
     *
     * @param string $data Data to hash
     * @return string Hashed data
     */
    public function hash($data)
    {
        return hash('sha256', $data . $this->encryptionKey);
    }

    /**
     * Validate file upload security
     *
     * @param array $file Uploaded file ($_FILES array)
     * @return array Validation result with 'valid' and 'error' keys
     */
    public function validateUpload($file)
    {
        $result = ['valid' => true, 'error' => null];

        // Check if file was uploaded
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return ['valid' => false, 'error' => 'Fichier non uploadé correctement'];
        }

        // Check file size (10MB max)
        $maxSize = 10 * 1024 * 1024;
        if ($file['size'] > $maxSize) {
            return ['valid' => false, 'error' => 'Fichier trop volumineux (max 10MB)'];
        }

        // Validate MIME type
        $allowedTypes = [
            'image/jpeg',
            'image/jpg',
            'image/png',
            'image/gif',
            'image/bmp',
            'image/tiff'
        ];

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mimeType, $allowedTypes)) {
            return ['valid' => false, 'error' => 'Type de fichier non autorisé'];
        }

        // Check for malicious content (basic)
        $content = file_get_contents($file['tmp_name'], false, null, 0, 1024);
        if (strpos($content, '<?php') !== false || strpos($content, '<script') !== false) {
            return ['valid' => false, 'error' => 'Contenu potentiellement malveillant détecté'];
        }

        return $result;
    }

    /**
     * Clean up old temporary files (data retention policy)
     *
     * @param string $directory Directory to clean
     * @param int $maxAge Maximum age in seconds (default: 1 hour)
     * @return int Number of files deleted
     */
    public function cleanupOldFiles($directory, $maxAge = 3600)
    {
        $deleted = 0;

        if (!is_dir($directory)) {
            return $deleted;
        }

        $files = glob($directory . '/*');
        $now = time();

        foreach ($files as $file) {
            if (is_file($file)) {
                $fileAge = $now - filemtime($file);

                if ($fileAge > $maxAge) {
                    if ($this->secureDelete($file)) {
                        $deleted++;
                    }
                }
            }
        }

        return $deleted;
    }

    /**
     * Get GDPR compliance report
     *
     * @return array Compliance information
     */
    public function getComplianceReport()
    {
        return [
            'data_retention' => 'Les fichiers uploadés sont supprimés immédiatement après traitement',
            'data_encryption' => 'Chiffrement AES-256-CBC pour les données sensibles',
            'secure_deletion' => 'Suppression sécurisée avec écrasement multiple',
            'anonymization' => 'Masquage automatique des données personnelles',
            'access_logging' => 'Tous les accès sont enregistrés dans les logs',
            'user_rights' => [
                'right_to_access' => 'Aucune donnée stockée de façon permanente',
                'right_to_erasure' => 'Suppression automatique après traitement',
                'right_to_portability' => 'Export JSON disponible',
                'right_to_rectification' => 'Non applicable (pas de stockage)'
            ],
            'legal_basis' => 'Consentement utilisateur pour traitement temporaire',
            'data_minimization' => 'Seules les données nécessaires au traitement sont extraites',
            'purpose_limitation' => 'Traitement uniquement pour OCR, pas d\'autre usage'
        ];
    }

    /**
     * Log data access for audit trail
     *
     * @param string $action Action performed
     * @param array $metadata Additional metadata
     */
    public function logAccess($action, $metadata = [])
    {
        $logEntry = [
            'timestamp' => date('c'),
            'action' => $action,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            'metadata' => $metadata
        ];

        error_log('DATA_ACCESS: ' . json_encode($logEntry));
    }
}
