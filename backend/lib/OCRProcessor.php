<?php
/**
 * OCR Processor
 * Handles OCR processing with PassportEye and Tesseract
 */

namespace OCRSystem;

class OCRProcessor
{
    private $tesseractPath;
    private $passportEyePath;

    public function __construct()
    {
        // Configuration paths - adjust based on your system
        $this->tesseractPath = getenv('TESSERACT_PATH') ?: '/usr/bin/tesseract';
        $this->passportEyePath = getenv('PASSPORTEYE_PATH') ?: '/usr/local/bin/mrz';
    }

    /**
     * Process document with PassportEye (for passports and ID cards)
     *
     * @param string $imagePath Path to the image file
     * @return array Extracted data
     * @throws \Exception If processing fails
     */
    public function processWithPassportEye($imagePath)
    {
        if (!file_exists($imagePath)) {
            throw new \Exception("Fichier image introuvable: $imagePath");
        }

        try {
            // Use PassportEye Python library via command line
            // PassportEye reads MRZ (Machine Readable Zone) from passports and IDs
            $command = sprintf(
                'python3 -c "from passporteye import read_mrz; import json; mrz = read_mrz(\'%s\'); print(json.dumps(mrz.to_dict() if mrz else {\'error\': \'No MRZ found\'}))" 2>&1',
                escapeshellarg($imagePath)
            );

            exec($command, $output, $returnCode);
            $outputStr = implode("\n", $output);

            if ($returnCode !== 0) {
                // If Python/PassportEye not available, use fallback OCR approach
                return $this->fallbackPassportOCR($imagePath);
            }

            $result = json_decode($outputStr, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \Exception("Erreur de décodage JSON: " . json_last_error_msg());
            }

            if (isset($result['error'])) {
                // No MRZ found, try alternative extraction
                return $this->fallbackPassportOCR($imagePath);
            }

            // Format the extracted data
            return $this->formatPassportData($result);

        } catch (\Exception $e) {
            throw new \Exception("Erreur PassportEye: " . $e->getMessage());
        }
    }

    /**
     * Fallback OCR for passport when PassportEye fails
     * Uses Tesseract with specialized settings for ID documents
     */
    private function fallbackPassportOCR($imagePath)
    {
        // Use Tesseract with OCRB font (commonly used in MRZ)
        $command = sprintf(
            '%s %s stdout -l ocrb --psm 6 2>&1',
            escapeshellarg($this->tesseractPath),
            escapeshellarg($imagePath)
        );

        exec($command, $output, $returnCode);

        if ($returnCode !== 0) {
            // Try with standard OCR
            return $this->processWithTesseract($imagePath);
        }

        $text = implode("\n", $output);

        // Try to extract MRZ-like patterns
        $mrzData = $this->extractMRZPattern($text);

        return [
            'method' => 'fallback_ocr',
            'raw_text' => $text,
            'mrz_data' => $mrzData,
            'note' => 'Données extraites avec OCR de secours. Vérification manuelle recommandée.'
        ];
    }

    /**
     * Extract MRZ pattern from text
     */
    private function extractMRZPattern($text)
    {
        $mrzData = [];

        // Pattern for passport MRZ (2 or 3 lines of 30-44 characters)
        $lines = explode("\n", $text);
        $mrzLines = [];

        foreach ($lines as $line) {
            $cleaned = preg_replace('/[^A-Z0-9<]/', '', strtoupper($line));
            if (strlen($cleaned) >= 30 && strlen($cleaned) <= 44) {
                $mrzLines[] = $cleaned;
            }
        }

        if (count($mrzLines) >= 2) {
            $mrzData['mrz_lines'] = $mrzLines;
            $mrzData['mrz_detected'] = true;

            // Try to extract basic fields from first line
            if (isset($mrzLines[0])) {
                $mrzData['document_type'] = substr($mrzLines[0], 0, 1);
                $mrzData['country_code'] = substr($mrzLines[0], 2, 3);
            }
        } else {
            $mrzData['mrz_detected'] = false;
        }

        return $mrzData;
    }

    /**
     * Format passport data from PassportEye result
     */
    private function formatPassportData($rawData)
    {
        $formatted = [
            'document_type' => $rawData['type'] ?? 'Unknown',
            'country' => $rawData['country'] ?? null,
            'surname' => $rawData['surname'] ?? null,
            'given_names' => $rawData['names'] ?? null,
            'passport_number' => $rawData['number'] ?? null,
            'nationality' => $rawData['nationality'] ?? null,
            'date_of_birth' => $rawData['date_of_birth'] ?? null,
            'sex' => $rawData['sex'] ?? null,
            'expiration_date' => $rawData['expiration_date'] ?? null,
            'personal_number' => $rawData['personal_number'] ?? null,
            'raw_mrz' => $rawData['raw_text'] ?? null,
            'valid' => $rawData['valid'] ?? false,
            'valid_score' => $rawData['valid_score'] ?? 0
        ];

        // Add confidence score
        $formatted['confidence'] = $rawData['valid_score'] ?? 0;
        $formatted['method'] = 'passporteye';

        return $formatted;
    }

    /**
     * Process document with Tesseract OCR (general purpose)
     *
     * @param string $imagePath Path to the image file
     * @return array Extracted data
     * @throws \Exception If processing fails
     */
    public function processWithTesseract($imagePath)
    {
        if (!file_exists($imagePath)) {
            throw new \Exception("Fichier image introuvable: $imagePath");
        }

        try {
            // Run Tesseract with French and English languages
            // PSM 3 = Fully automatic page segmentation (default)
            $command = sprintf(
                '%s %s stdout -l fra+eng --psm 3 2>&1',
                escapeshellarg($this->tesseractPath),
                escapeshellarg($imagePath)
            );

            exec($command, $output, $returnCode);

            if ($returnCode !== 0) {
                throw new \Exception("Échec de l'exécution de Tesseract. Code: $returnCode");
            }

            $text = implode("\n", $output);

            // Get additional data with TSV output for confidence scores
            $tsvCommand = sprintf(
                '%s %s stdout -l fra+eng --psm 3 tsv 2>&1',
                escapeshellarg($this->tesseractPath),
                escapeshellarg($imagePath)
            );

            exec($tsvCommand, $tsvOutput, $tsvReturnCode);

            $confidence = 0;
            if ($tsvReturnCode === 0) {
                $confidence = $this->calculateAverageConfidence($tsvOutput);
            }

            // Extract structured data from text
            $structuredData = $this->extractStructuredData($text);

            return [
                'method' => 'tesseract',
                'text' => trim($text),
                'confidence' => $confidence,
                'word_count' => str_word_count($text),
                'structured_data' => $structuredData,
                'language' => 'fra+eng'
            ];

        } catch (\Exception $e) {
            throw new \Exception("Erreur Tesseract: " . $e->getMessage());
        }
    }

    /**
     * Calculate average confidence from Tesseract TSV output
     */
    private function calculateAverageConfidence($tsvOutput)
    {
        $confidences = [];

        foreach ($tsvOutput as $line) {
            $fields = explode("\t", $line);
            // Field 10 is confidence in TSV output
            if (isset($fields[10]) && is_numeric($fields[10]) && $fields[10] >= 0) {
                $confidences[] = (float)$fields[10];
            }
        }

        if (empty($confidences)) {
            return 0;
        }

        return round(array_sum($confidences) / count($confidences), 2);
    }

    /**
     * Extract structured data from OCR text
     * Detects common patterns like dates, emails, phone numbers, etc.
     */
    private function extractStructuredData($text)
    {
        $structured = [];

        // Extract emails
        preg_match_all('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', $text, $emails);
        if (!empty($emails[0])) {
            $structured['emails'] = array_unique($emails[0]);
        }

        // Extract phone numbers (various formats)
        preg_match_all('/(\+?\d{1,3}[-.\s]?)?\(?\d{2,4}\)?[-.\s]?\d{2,4}[-.\s]?\d{2,4}/', $text, $phones);
        if (!empty($phones[0])) {
            $structured['phone_numbers'] = array_unique($phones[0]);
        }

        // Extract dates (DD/MM/YYYY, DD-MM-YYYY, etc.)
        preg_match_all('/\b\d{1,2}[\/\-\.]\d{1,2}[\/\-\.]\d{2,4}\b/', $text, $dates);
        if (!empty($dates[0])) {
            $structured['dates'] = array_unique($dates[0]);
        }

        // Extract URLs
        preg_match_all('/https?:\/\/[^\s]+/', $text, $urls);
        if (!empty($urls[0])) {
            $structured['urls'] = array_unique($urls[0]);
        }

        // Extract numbers
        preg_match_all('/\b\d+\b/', $text, $numbers);
        if (!empty($numbers[0])) {
            $structured['numbers'] = array_unique($numbers[0]);
        }

        return $structured;
    }

    /**
     * Verify if Tesseract is installed and available
     */
    public function checkTesseractAvailability()
    {
        exec($this->tesseractPath . ' --version 2>&1', $output, $returnCode);
        return $returnCode === 0;
    }

    /**
     * Verify if PassportEye is available
     */
    public function checkPassportEyeAvailability()
    {
        exec('python3 -c "import passporteye" 2>&1', $output, $returnCode);
        return $returnCode === 0;
    }
}
