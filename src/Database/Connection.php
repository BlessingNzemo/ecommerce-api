<?php

declare(strict_types=1);

namespace App\Database;

use PDO;
use PDOException;
use RuntimeException;
use Exception;

/**
 * Gestionnaire de connexion à la base de données
 * Implémente le pattern Singleton pour garantir une seule instance
 */
class Connection
{
    private static ?PDO $instance = null;
    private static array $config = [];

    /**
     * Empêche l'instanciation directe
     */
    private function __construct()
    {
    }

    /**
     * Empêche le clonage
     */
    private function __clone()
    {
    }

    /**
     * Initialise la configuration
     */
    public static function setConfig(array $config): void
    {
        self::$config = $config;
    }

    /**
     * Récupère l'instance PDO (Singleton)
     */
    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            self::connect();
        }

        return self::$instance;
    }

    /**
     * Établit la connexion à la base de données
     */
    private static function connect(): void
    {
        if (empty(self::$config)) {
            // Fallback vers l'ancienne configuration
            self::$config = require __DIR__ . '/../../config/database.php';
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            self::$config['host'],
            self::$config['port'] ?? 3306,
            self::$config['dbname'],
            self::$config['charset']
        );

        try {
            self::$instance = new PDO(
                $dsn,
                self::$config['username'],
                self::$config['password'],
                self::$config['options'] ?? [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        } catch (PDOException $e) {
            // Log l'erreur sans exposer les détails sensibles
            error_log('Erreur de connexion à la base de données: ' . $e->getMessage());
            throw new RuntimeException('Impossible de se connecter à la base de données');
        }
    }

    /**
     * Ferme la connexion
     */
    public static function close(): void
    {
        self::$instance = null;
    }

    /**
     * Teste la connexion
     */
    public static function testConnection(): bool
    {
        try {
            $pdo = self::getInstance();
            $pdo->query('SELECT 1');
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
}