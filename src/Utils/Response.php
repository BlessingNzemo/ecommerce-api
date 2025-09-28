<?php

declare(strict_types=1);

namespace App\Utils;

/**
 * Gestionnaire de réponses HTTP JSON
 * Centralise la création des réponses API avec gestion des codes de statut et headers sécurisés
 */
class Response
{
    private const HTTP_STATUS_MESSAGES = [
        200 => 'OK',
        201 => 'Created',
        204 => 'No Content',
        400 => 'Bad Request',
        401 => 'Unauthorized',
        403 => 'Forbidden',
        404 => 'Not Found',
        405 => 'Method Not Allowed',
        409 => 'Conflict',
        413 => 'Payload Too Large',
        415 => 'Unsupported Media Type',
        422 => 'Unprocessable Entity',
        500 => 'Internal Server Error'
    ];

    /**
     * Envoi une réponse JSON avec succès
     */
    public static function success(mixed $data = null, int $statusCode = 200, array $meta = []): void
    {
        $response = [
            'success' => true,
            'data' => $data
        ];

        if (!empty($meta)) {
            $response['meta'] = $meta;
        }

        self::sendJson($response, $statusCode);
    }

    /**
     * Envoi une réponse d'erreur JSON
     */
    public static function error(string $message, int $statusCode = 400, array $errors = []): void
    {
        $response = [
            'success' => false,
            'error' => [
                'message' => $message,
                'code' => $statusCode
            ]
        ];

        if (!empty($errors)) {
            $response['error']['details'] = $errors;
        }

        self::sendJson($response, $statusCode);
    }

    /**
     * Envoi une réponse d'erreur de validation
     */
    public static function validationError(array $errors, string $message = 'Données invalides'): void
    {
        self::error($message, 422, $errors);
    }

    /**
     * Envoi une réponse "non trouvé"
     */
    public static function notFound(string $message = 'Ressource non trouvée'): void
    {
        self::error($message, 404);
    }

    /**
     * Envoi une réponse "méthode non autorisée"
     */
    public static function methodNotAllowed(array $allowedMethods = []): void
    {
        $headers = [];
        if (!empty($allowedMethods)) {
            $headers['Allow'] = implode(', ', $allowedMethods);
        }
        
        self::sendJson([
            'success' => false,
            'error' => [
                'message' => 'Méthode HTTP non autorisée',
                'code' => 405
            ]
        ], 405, $headers);
    }

    /**
     * Envoi une réponse d'erreur serveur
     */
    public static function serverError(string $message = 'Erreur interne du serveur'): void
    {
        self::error($message, 500);
    }

    /**
     * Envoi du JSON avec headers sécurisés
     */
    private static function sendJson(array $data, int $statusCode = 200, array $additionalHeaders = []): void
    {
        // Nettoie les buffers de sortie existants
        if (ob_get_level()) {
            ob_clean();
        }

        // Headers de sécurité
        $headers = array_merge([
            'Content-Type' => 'application/json; charset=utf-8',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'X-XSS-Protection' => '1; mode=block',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0'
        ], $additionalHeaders);

        // Définit le code de statut HTTP
        http_response_code($statusCode);

        // Envoi les headers
        foreach ($headers as $name => $value) {
            header("{$name}: {$value}");
        }

        // Encodage JSON sécurisé
        $json = json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
        
        echo $json;
        exit;
    }

    /**
     * Configure les headers CORS
     */
    public static function setCorsHeaders(array $corsConfig = []): void
    {
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        $allowedOrigins = $corsConfig['allowed_origins'] ?? ['*'];
        
        if ($allowedOrigins[0] === '*' || in_array($origin, $allowedOrigins, true)) {
            header('Access-Control-Allow-Origin: ' . ($allowedOrigins[0] === '*' ? '*' : $origin));
        }
        
        header('Access-Control-Allow-Methods: ' . implode(', ', $corsConfig['allowed_methods'] ?? ['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS']));
        header('Access-Control-Allow-Headers: ' . implode(', ', $corsConfig['allowed_headers'] ?? ['Content-Type', 'Authorization']));
        header('Access-Control-Max-Age: 86400'); // 24h
    }

    /**
     * Gère les requêtes OPTIONS pour CORS
     */
    public static function handleOptions(): void
    {
        http_response_code(204);
        exit;
    }
}