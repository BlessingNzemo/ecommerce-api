<?php

declare(strict_types=1);

/**
 * Configuration de la base de données pour l'API E-commerce
 * Optimisée pour phpMyAdmin sur port 8080 et base de données ecommerce_api
 */
return [
    'host' => $_ENV['DB_HOST'] ?? '127.0.0.1',
    'port' => (int) ($_ENV['DB_PORT'] ?? 3306),
    'dbname' => $_ENV['DB_NAME'] ?? 'ecommerce_api',
    'username' => $_ENV['DB_USERNAME'] ?? 'root',
    'password' => $_ENV['DB_PASSWORD'] ?? '',
    'charset' => $_ENV['DB_CHARSET'] ?? 'utf8mb4',
    'collation' => $_ENV['DB_COLLATION'] ?? 'utf8mb4_unicode_ci',
    
    // Options PDO optimisées pour la performance et la sécurité
    'options' => [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_STRINGIFY_FETCHES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci',
        PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,
        PDO::ATTR_PERSISTENT => false,
        PDO::ATTR_TIMEOUT => 30
    ],
    
    // Configuration de performance
    'pool_size' => (int) ($_ENV['DB_POOL_SIZE'] ?? 10),
    'max_connections' => (int) ($_ENV['DB_MAX_CONNECTIONS'] ?? 100),
    
    // Configuration de debug
    'log_queries' => (bool) ($_ENV['DB_LOG_QUERIES'] ?? false),
    'slow_query_log' => (bool) ($_ENV['DB_SLOW_QUERY_LOG'] ?? false)
];