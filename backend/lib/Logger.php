<?php
/**
 * Logger Class
 * Handles application logging with rotation and security
 */

namespace OCRSystem;

class Logger
{
    private $logDir;
    private $logFile;
    private $maxFileSize = 10485760; // 10MB
    private $maxFiles = 5;

    public function __construct()
    {
        $this->logDir = __DIR__ . '/../logs/';

        // Create log directory if not exists
        if (!is_dir($this->logDir)) {
            mkdir($this->logDir, 0755, true);
        }

        $this->logFile = $this->logDir . 'ocr_' . date('Y-m-d') . '.log';

        // Check if rotation is needed
        $this->rotateIfNeeded();
    }

    /**
     * Log a message
     *
     * @param string $level Log level (INFO, ERROR, WARNING, DEBUG)
     * @param string $message Log message
     * @param array $context Additional context
     */
    public function log($level, $message, $context = [])
    {
        $timestamp = date('Y-m-d H:i:s');
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'CLI';

        $logEntry = sprintf(
            "[%s] [%s] [%s] %s",
            $timestamp,
            $level,
            $ip,
            $message
        );

        if (!empty($context)) {
            $logEntry .= ' | Context: ' . json_encode($context, JSON_UNESCAPED_UNICODE);
        }

        $logEntry .= PHP_EOL;

        // Write to file
        file_put_contents($this->logFile, $logEntry, FILE_APPEND | LOCK_EX);

        // Also log to error_log for critical errors
        if ($level === 'ERROR') {
            error_log($message);
        }
    }

    /**
     * Log info message
     */
    public function info($message, $context = [])
    {
        $this->log('INFO', $message, $context);
    }

    /**
     * Log error message
     */
    public function error($message, $context = [])
    {
        $this->log('ERROR', $message, $context);
    }

    /**
     * Log warning message
     */
    public function warning($message, $context = [])
    {
        $this->log('WARNING', $message, $context);
    }

    /**
     * Log debug message
     */
    public function debug($message, $context = [])
    {
        $this->log('DEBUG', $message, $context);
    }

    /**
     * Rotate log files if needed
     */
    private function rotateIfNeeded()
    {
        if (!file_exists($this->logFile)) {
            return;
        }

        $fileSize = filesize($this->logFile);

        if ($fileSize >= $this->maxFileSize) {
            $this->rotateLogs();
        }
    }

    /**
     * Rotate log files
     */
    private function rotateLogs()
    {
        $baseFile = $this->logDir . 'ocr_' . date('Y-m-d');

        // Shift existing rotated files
        for ($i = $this->maxFiles - 1; $i > 0; $i--) {
            $oldFile = $baseFile . '.' . $i . '.log';
            $newFile = $baseFile . '.' . ($i + 1) . '.log';

            if (file_exists($oldFile)) {
                if ($i === $this->maxFiles - 1) {
                    unlink($oldFile); // Delete oldest
                } else {
                    rename($oldFile, $newFile);
                }
            }
        }

        // Rotate current file
        if (file_exists($this->logFile)) {
            rename($this->logFile, $baseFile . '.1.log');
        }
    }

    /**
     * Get recent log entries
     *
     * @param int $lines Number of lines to retrieve
     * @return array Log entries
     */
    public function getRecentLogs($lines = 100)
    {
        if (!file_exists($this->logFile)) {
            return [];
        }

        $file = new \SplFileObject($this->logFile, 'r');
        $file->seek(PHP_INT_MAX);
        $lastLine = $file->key();

        $logEntries = [];
        $startLine = max(0, $lastLine - $lines);

        $file->seek($startLine);

        while (!$file->eof()) {
            $line = trim($file->current());
            if (!empty($line)) {
                $logEntries[] = $line;
            }
            $file->next();
        }

        return $logEntries;
    }

    /**
     * Clear old log files
     *
     * @param int $daysToKeep Number of days to keep logs
     * @return int Number of files deleted
     */
    public function clearOldLogs($daysToKeep = 30)
    {
        $deleted = 0;
        $files = glob($this->logDir . '*.log');
        $cutoffTime = time() - ($daysToKeep * 86400);

        foreach ($files as $file) {
            if (filemtime($file) < $cutoffTime) {
                if (unlink($file)) {
                    $deleted++;
                }
            }
        }

        return $deleted;
    }

    /**
     * Get log statistics
     *
     * @return array Statistics
     */
    public function getStatistics()
    {
        $stats = [
            'total_files' => 0,
            'total_size' => 0,
            'entries_by_level' => [
                'INFO' => 0,
                'ERROR' => 0,
                'WARNING' => 0,
                'DEBUG' => 0
            ]
        ];

        $files = glob($this->logDir . '*.log');
        $stats['total_files'] = count($files);

        foreach ($files as $file) {
            $stats['total_size'] += filesize($file);

            // Count entries by level
            $content = file_get_contents($file);
            $stats['entries_by_level']['INFO'] += substr_count($content, '[INFO]');
            $stats['entries_by_level']['ERROR'] += substr_count($content, '[ERROR]');
            $stats['entries_by_level']['WARNING'] += substr_count($content, '[WARNING]');
            $stats['entries_by_level']['DEBUG'] += substr_count($content, '[DEBUG]');
        }

        $stats['total_size_mb'] = round($stats['total_size'] / 1048576, 2);

        return $stats;
    }
}
