<?php

declare(strict_types=1);

namespace App\Utils;

/**
 * Système de logging pour l'API E-commerce
 * Gère les logs d'erreurs, de debug et d'accès
 */
class Logger
{
    private static string $logDir = '';
    
    /**
     * Initialise le répertoire de logs
     */
    public static function init(): void
    {
        self::$logDir = dirname(__DIR__, 2) . '/logs';
        
        // Créer le répertoire de logs s'il n'existe pas
        if (!is_dir(self::$logDir)) {
            mkdir(self::$logDir, 0755, true);
        }
    }
    
    /**
     * Log une erreur critique
     */
    public static function error(string $message, array $context = []): void
    {
        self::writeLog('error', $message, $context);
        error_log("API ERROR: $message");
    }
    
    /**
     * Log d'informations de debug
     */
    public static function debug(string $message, array $context = []): void
    {
        self::writeLog('debug', $message, $context);
    }
    
    /**
     * Log d'informations générales
     */
    public static function info(string $message, array $context = []): void
    {
        self::writeLog('info', $message, $context);
    }
    
    /**
     * Log des requêtes API
     */
    public static function request(string $method, string $uri, array $headers = [], array $body = []): void
    {
        $logData = [
            'method' => $method,
            'uri' => $uri,
            'headers' => $headers,
            'body' => $body,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ];
        
        self::writeLog('access', "API Request: $method $uri", $logData);
    }
    
    /**
     * Log des réponses API
     */
    public static function response(int $statusCode, array $response = []): void
    {
        $logData = [
            'status_code' => $statusCode,
            'response_size' => strlen(json_encode($response) ?: ''),
            'response' => $response
        ];
        
        self::writeLog('access', "API Response: HTTP $statusCode", $logData);
    }
    
    /**
     * Log des erreurs de base de données
     */
    public static function database(string $query, array $params = [], ?\Throwable $exception = null): void
    {
        $logData = [
            'query' => $query,
            'params' => $params,
            'error' => $exception ? $exception->getMessage() : null,
            'trace' => $exception ? $exception->getTraceAsString() : null
        ];
        
        self::writeLog('database', 'Database Query', $logData);
    }
    
    /**
     * Écrit dans le fichier de log
     */
    private static function writeLog(string $level, string $message, array $context = []): void
    {
        if (empty(self::$logDir)) {
            self::init();
        }
        
        $timestamp = date('Y-m-d H:i:s');
        $logFile = self::$logDir . '/' . $level . '_' . date('Y-m-d') . '.log';
        
        $logEntry = [
            'timestamp' => $timestamp,
            'level' => strtoupper($level),
            'message' => $message,
            'context' => $context,
            'memory_usage' => memory_get_usage(true),
            'peak_memory' => memory_get_peak_usage(true)
        ];
        
        $logLine = json_encode($logEntry, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;
        
        file_put_contents($logFile, $logLine, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * Obtient les logs récents
     */
    public static function getRecentLogs(string $level = 'error', int $lines = 50): array
    {
        if (empty(self::$logDir)) {
            self::init();
        }
        
        $logFile = self::$logDir . '/' . $level . '_' . date('Y-m-d') . '.log';
        
        if (!file_exists($logFile)) {
            return [];
        }
        
        $content = file_get_contents($logFile);
        $lines = array_slice(explode(PHP_EOL, $content), -$lines);
        
        $logs = [];
        foreach ($lines as $line) {
            if (trim($line)) {
                $decoded = json_decode($line, true);
                if ($decoded) {
                    $logs[] = $decoded;
                }
            }
        }
        
        return $logs;
    }
    
    /**
     * Nettoie les anciens logs (garde 7 jours)
     */
    public static function cleanup(): void
    {
        if (empty(self::$logDir)) {
            self::init();
        }
        
        $files = glob(self::$logDir . '/*.log');
        $cutoff = time() - (7 * 24 * 60 * 60); // 7 jours
        
        foreach ($files as $file) {
            if (filemtime($file) < $cutoff) {
                unlink($file);
            }
        }
    }
}
