<?php

declare(strict_types=1);

/**
 * Configuration générale de l'application
 */
return [
    'app_name' => 'E-commerce API',
    'version' => '1.0.0',
    'environment' => $_ENV['APP_ENV'] ?? 'development',
    'debug' => filter_var($_ENV['APP_DEBUG'] ?? true, FILTER_VALIDATE_BOOLEAN),
    'timezone' => $_ENV['TIMEZONE'] ?? 'Europe/Paris',
    'base_url' => $_ENV['BASE_URL'] ?? 'http://localhost/ecommerce-api/public',
    
    'uploads' => [
        'path' => dirname(__DIR__) . '/public/uploads/products',
        'url_base' => '/ecommerce-api/public/uploads/products',
        'max_file_size' => 5 * 1024 * 1024, // 5MB
        'allowed_extensions' => ['jpg', 'jpeg', 'png', 'webp'],
        'allowed_mime_types' => ['image/jpeg', 'image/png', 'image/webp']
    ],
    
    'api' => [
        'default_pagination_limit' => 20,
        'max_pagination_limit' => 100
    ],
    
    'cors' => [
        'allowed_origins' => ['*'],
        'allowed_methods' => ['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS'],
        'allowed_headers' => ['Content-Type', 'Authorization', 'X-Requested-With']
    ]
];