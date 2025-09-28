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

// Vérifier si c'est une requête pour l'interface client
$requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);

// Si c'est une requête API, traiter avec le router API
if (strpos($requestUri, '/api/') === 0) {
    // Log de démarrage pour l'API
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
        exit;
        
    } catch (Throwable $e) {
        // Log l'erreur critique avec tous les détails
        Logger::error('Erreur critique dans API', [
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
        exit;
    }
}

// Si c'est la racine, servir l'interface client HTML
if ($requestUri === '/' || $requestUri === '/index.php') {
    $clientPath = __DIR__ . '/../client/index.html';
    if (file_exists($clientPath)) {
        header('Content-Type: text/html; charset=utf-8');
        readfile($clientPath);
        exit;
    }
}

// Servir les assets statiques du client (CSS, JS, images)
if (preg_match('/\.(css|js|png|jpg|jpeg|gif|ico|woff|woff2|ttf|svg)$/', $requestUri)) {
    $filePath = __DIR__ . '/../client' . $requestUri;
    if (file_exists($filePath)) {
        $mimeTypes = [
            'css' => 'text/css',
            'js' => 'application/javascript',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'ico' => 'image/x-icon',
            'svg' => 'image/svg+xml',
            'woff' => 'font/woff',
            'woff2' => 'font/woff2',
            'ttf' => 'font/ttf'
        ];
        $ext = pathinfo($filePath, PATHINFO_EXTENSION);
        if (isset($mimeTypes[$ext])) {
            header('Content-Type: ' . $mimeTypes[$ext]);
        }
        readfile($filePath);
        exit;
    }
}

// Rediriger vers l'interface client pour toute autre requête
$clientPath = __DIR__ . '/../client/index.html';
if (file_exists($clientPath)) {
    header('Content-Type: text/html; charset=utf-8');
    readfile($clientPath);
    exit;
}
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