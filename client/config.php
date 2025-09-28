<?php
/**
 * Configuration dynamique pour le client JavaScript
 * Ce fichier génère la configuration basée sur les variables d'environnement
 */

// Charger la configuration depuis le fichier .env
function loadEnv($path) {
    $env = [];
    if (file_exists($path)) {
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (strpos(trim($line), '#') === 0) {
                continue; // Ignorer les commentaires
            }
            
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value, " \t\n\r\0\x0B\"'");
            $env[$key] = $value;
        }
    }
    return $env;
}

// Charger le fichier .env ou .env.example comme fallback
$envPath = dirname(__DIR__) . '/.env';
$envExamplePath = dirname(__DIR__) . '/.env.example';

$env = [];
if (file_exists($envPath)) {
    $env = loadEnv($envPath);
} else {
    $env = loadEnv($envExamplePath);
}

// Configuration par défaut si les variables ne sont pas trouvées
$config = [
    'API_BASE_URL' => $env['API_BASE_URL'] ?? 'http://localhost:8080/ecommerce-api/public/api',
    'UPLOADS_URL' => $env['UPLOADS_URL'] ?? 'http://localhost:8080/ecommerce-api/public/uploads',
    'BASE_URL' => $env['BASE_URL'] ?? 'http://localhost:8080/ecommerce-api/public',
    'APP_NAME' => $env['APP_NAME'] ?? 'E-commerce API',
    'API_VERSION' => $env['API_VERSION'] ?? '1.0.0',
    'DEFAULT_PAGINATION_LIMIT' => (int)($env['DEFAULT_PAGINATION_LIMIT'] ?? 12),
    'MAX_PAGINATION_LIMIT' => (int)($env['MAX_PAGINATION_LIMIT'] ?? 100)
];

// Headers pour JavaScript
header('Content-Type: application/javascript');
header('Cache-Control: no-cache, must-revalidate');
header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');

// Générer le fichier de configuration JavaScript
?>
/**
 * Configuration générée dynamiquement depuis PHP
 * Ce fichier est généré automatiquement - NE PAS MODIFIER
 */

window.APP_CONFIG = {
    API_BASE_URL: '<?= addslashes($config['API_BASE_URL']) ?>',
    UPLOADS_URL: '<?= addslashes($config['UPLOADS_URL']) ?>',
    BASE_URL: '<?= addslashes($config['BASE_URL']) ?>',
    APP_NAME: '<?= addslashes($config['APP_NAME']) ?>',
    API_VERSION: '<?= addslashes($config['API_VERSION']) ?>',
    DEFAULT_PAGINATION_LIMIT: <?= $config['DEFAULT_PAGINATION_LIMIT'] ?>,
    MAX_PAGINATION_LIMIT: <?= $config['MAX_PAGINATION_LIMIT'] ?>,
    
    // Méthodes utilitaires
    getApiUrl: function(endpoint = '') {
        return this.API_BASE_URL + (endpoint.startsWith('/') ? endpoint : '/' + endpoint);
    },
    
    getUploadUrl: function(path = '') {
        return this.UPLOADS_URL + (path.startsWith('/') ? path : '/' + path);
    },
    
    getBaseUrl: function(path = '') {
        return this.BASE_URL + (path.startsWith('/') ? path : '/' + path);
    }
};

// Debug info (seulement en développement)
<?php if (($env['APP_DEBUG'] ?? 'false') === 'true'): ?>
console.log('🔧 Configuration API chargée:', window.APP_CONFIG);
<?php endif; ?>
