<?php

declare(strict_types=1);

namespace App\Routes;

use App\Controllers\ProductController;
use App\Utils\Response;
use Exception;

/**
 * Routeur API simple en PHP pur
 * Gère les routes REST pour l'API produits
 */
class ApiRouter
{
    private ProductController $productController;
    private array $config;

    public function __construct(array $config = [])
    {
        $this->config = $config;
        $this->productController = new ProductController($config);
    }

    /**
     * Point d'entrée principal du routeur
     */
    public function handleRequest(): void
    {
        try {
            // Configuration CORS
            $this->handleCors();
            
            $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
            $uri = $this->parseUri();
            
            // Gestion des requêtes OPTIONS (preflight CORS)
            if ($method === 'OPTIONS') {
                Response::handleOptions();
                return;
            }
            
            // Routing des endpoints
            $this->route($method, $uri);
        } catch (Exception $e) {
            error_log('Erreur routeur API: ' . $e->getMessage());
            Response::serverError('Erreur interne du serveur');
        }
    }

    /**
     * Gère le routage des requêtes
     */
    private function route(string $method, array $uriParts): void
    {
        // Vérification du préfixe API
        if (empty($uriParts[0]) || $uriParts[0] !== 'api') {
            Response::notFound('Endpoint non trouvé');
            return;
        }

        // Vérification de la ressource
        if (empty($uriParts[1]) || $uriParts[1] !== 'products') {
            Response::notFound('Ressource non trouvée');
            return;
        }

        // Routage vers les méthodes du contrôleur
        switch ($method) {
            case 'GET':
                $this->handleGet($uriParts);
                break;
            case 'POST':
                $this->handlePost($uriParts);
                break;
            case 'PUT':
                $this->handlePut($uriParts);
                break;
            case 'DELETE':
                $this->handleDelete($uriParts);
                break;
            default:
                Response::methodNotAllowed(['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS']);
        }
    }

    /**
     * Gère les requêtes GET
     */
    private function handleGet(array $uriParts): void
    {
        if (isset($uriParts[2]) && is_numeric($uriParts[2])) {
            // GET /api/products/{id}
            $this->productController->show((int) $uriParts[2]);
        } else {
            // GET /api/products
            $this->productController->index();
        }
    }

    /**
     * Gère les requêtes POST
     */
    private function handlePost(array $uriParts): void
    {
        if (isset($uriParts[2])) {
            if (is_numeric($uriParts[2]) && isset($uriParts[3]) && $uriParts[3] === 'image') {
                // POST /api/products/{id}/image
                $this->productController->uploadImage((int) $uriParts[2]);
            } else {
                Response::notFound('Endpoint non trouvé');
            }
        } else {
            // POST /api/products
            $this->productController->store();
        }
    }

    /**
     * Gère les requêtes PUT
     */
    private function handlePut(array $uriParts): void
    {
        if (isset($uriParts[2]) && is_numeric($uriParts[2])) {
            // PUT /api/products/{id}
            $this->productController->update((int) $uriParts[2]);
        } else {
            Response::notFound('ID produit manquant');
        }
    }

    /**
     * Gère les requêtes DELETE
     */
    private function handleDelete(array $uriParts): void
    {
        if (isset($uriParts[2]) && is_numeric($uriParts[2])) {
            // DELETE /api/products/{id}
            $this->productController->destroy((int) $uriParts[2]);
        } else {
            Response::notFound('ID produit manquant');
        }
    }

    /**
     * Parse l'URI en supprimant les parties inutiles
     */
    private function parseUri(): array
    {
        $requestUri = $_SERVER['REQUEST_URI'] ?? '/';
        
        // Supprime les paramètres GET
        $path = strtok($requestUri, '?');
        
        // Supprime le préfixe du projet si nécessaire
        $basePath = '/ecommerce-api/public';
        if (strpos($path, $basePath) === 0) {
            $path = substr($path, strlen($basePath));
        }
        
        // Supprime les slashes en début et fin
        $path = trim($path, '/');
        
        // Divise en parties
        return $path ? explode('/', $path) : [];
    }

    /**
     * Gère les headers CORS
     */
    private function handleCors(): void
    {
        $corsConfig = $this->config['cors'] ?? [];
        Response::setCorsHeaders($corsConfig);
    }

    /**
     * Méthode utilitaire pour valider les IDs numériques
     */
    private function validateId(string $id): int
    {
        if (!is_numeric($id) || (int) $id <= 0) {
            Response::error('ID invalide', 400);
        }
        
        return (int) $id;
    }
}
