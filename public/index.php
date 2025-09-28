<?php

declare(strict_types=1);

/**
 * Point d'entrée de l'API E-commerce
 * Initialise l'autoloader et lance le routeur
 */

// Gestion des erreurs en mode développement
error_reporting(E_ALL);
ini_set('display_errors', '1'); // Activé temporairement pour debug
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/../logs/php_errors.log');

// Autoloader personnalisé PSR-4
require_once __DIR__ . '/../autoload.php';

// Initialisation du logger
use App\Utils\Logger;
Logger::init();

// Chargement de la configuration
$appConfig = require __DIR__ . '/../config/app.php';
$dbConfig = require __DIR__ . '/../config/database.php';

use App\Database\Connection;
use App\Utils\Response;
use App\Routes\ApiRouter;

// Log de démarrage
Logger::info('API Start', [
    'php_version' => PHP_VERSION,
    'memory_limit' => ini_get('memory_limit'),
    'request_uri' => $_SERVER['REQUEST_URI'] ?? '',
    'request_method' => $_SERVER['REQUEST_METHOD'] ?? ''
]);

try {
    // Configuration de la timezone
    date_default_timezone_set($appConfig['timezone']);
    Logger::debug('Timezone configurée', ['timezone' => $appConfig['timezone']]);
    
    // Initialisation de la connexion base de données
    Logger::debug('Initialisation de la base de données');
    Connection::setConfig($dbConfig);
    
    // Test de la connexion base de données
    if (!Connection::testConnection()) {
        throw new RuntimeException('Impossible de se connecter à la base de données');
    }
    Logger::info('Connexion base de données établie');
    
    // Création et lancement du routeur
    Logger::debug('Création du routeur API');
    $router = new ApiRouter($appConfig);
    $router->handleRequest();
    
} catch (Throwable $e) {
    // Log l'erreur critique avec tous les détails
    Logger::error('Erreur critique dans index.php', [
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'trace' => $e->getTraceAsString(),
        'request_uri' => $_SERVER['REQUEST_URI'] ?? '',
        'request_method' => $_SERVER['REQUEST_METHOD'] ?? ''
    ]);
    
    // Réponse d'erreur générique
    if ($appConfig['debug'] ?? false) {
        Response::serverError('Erreur: ' . $e->getMessage());
    } else {
        Response::serverError('Une erreur inattendue s\'est produite');
    }
}