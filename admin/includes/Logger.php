<?php
// File: /opt/lampp/htdocs/payslip/admin/includes/Logger.php

class Logger {
    private $logFile;
    private $logLevel;
    
    const LEVEL_DEBUG = 1;
    const LEVEL_INFO = 2;
    const LEVEL_WARNING = 3;
    const LEVEL_ERROR = 4;
    const LEVEL_CRITICAL = 5;
    
    public function __construct($logFile = null, $logLevel = self::LEVEL_INFO) {
        if ($logFile === null) {
            $logFile = __DIR__ . '/../../logs/payslip_processing.log';
        }
        
        $this->logFile = $logFile;
        $this->logLevel = $logLevel;
        
        // Create log directory if it doesn't exist
        $logDir = dirname($logFile);
        if (!file_exists($logDir)) {
            mkdir($logDir, 0755, true);
        }
    }
    
    public function debug($message, $context = []) {
        $this->log(self::LEVEL_DEBUG, 'DEBUG', $message, $context);
    }
    
    public function info($message, $context = []) {
        $this->log(self::LEVEL_INFO, 'INFO', $message, $context);
    }
    
    public function warning($message, $context = []) {
        $this->log(self::LEVEL_WARNING, 'WARNING', $message, $context);
    }
    
    public function error($message, $context = []) {
        $this->log(self::LEVEL_ERROR, 'ERROR', $message, $context);
    }
    
    public function critical($message, $context = []) {
        $this->log(self::LEVEL_CRITICAL, 'CRITICAL', $message, $context);
    }
    
    private function log($level, $levelName, $message, $context = []) {
        if ($level < $this->logLevel) {
            return;
        }
        
        $timestamp = date('Y-m-d H:i:s');
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'CLI';
        $requestUri = $_SERVER['REQUEST_URI'] ?? 'CLI';
        
        $logEntry = sprintf(
            "[%s] [%s] [%s] [%s] %s",
            $timestamp,
            $levelName,
            $ip,
            $requestUri,
            $message
        );
        
        if (!empty($context)) {
            $logEntry .= " | Context: " . json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }
        
        $logEntry .= PHP_EOL;
        
        file_put_contents($this->logFile, $logEntry, FILE_APPEND | LOCK_EX);
        
        // Also echo if running from CLI for immediate feedback
        if (php_sapi_name() === 'cli') {
            echo $logEntry;
        }
    }
    
    public function logStep($stepName, $data = []) {
        $this->info("STEP: $stepName", $data);
    }
    
    public function logException(\Exception $e, $additionalInfo = '') {
        $this->error("EXCEPTION: " . $e->getMessage(), [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'code' => $e->getCode(),
            'trace' => $e->getTraceAsString(),
            'additional_info' => $additionalInfo
        ]);
    }
}
?>