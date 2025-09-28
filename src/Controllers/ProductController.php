<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Product;
use App\Utils\Response;
use App\Utils\FileUpload;
use App\Utils\Logger;
use InvalidArgumentException;
use RuntimeException;
use Exception;

/**
 * Contrôleur pour la gestion des produits
 * Gère les opérations CRUD et l'upload d'images avec validation sécurisée
 */
class ProductController
{
    private FileUpload $fileUpload;

    public function __construct(array $config = [])
    {
        $this->fileUpload = new FileUpload($config['uploads'] ?? []);
    }

    /**
     * Liste les produits avec pagination et filtres
     * GET /products
     */
    public function index(): void
    {
        try {
            // Paramètres de pagination
            $page = max(1, (int) ($_GET['page'] ?? 1));
            $limit = min(100, max(1, (int) ($_GET['limit'] ?? 20)));
            $offset = ($page - 1) * $limit;
            
            // Filtres
            $filters = $this->getFilters();
            
            // Récupération des produits
            $products = Product::findAll($limit, $offset, $filters);
            $total = Product::count($filters);
            $totalPages = (int) ceil($total / $limit);
            
            // Conversion en tableau pour la sérialisation
            $productsData = array_map(fn($product) => $product->toArray(), $products);
            
            // Métadonnées de pagination
            $meta = [
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $limit,
                    'total' => $total,
                    'total_pages' => $totalPages,
                    'has_next' => $page < $totalPages,
                    'has_prev' => $page > 1
                ]
            ];
            
            Response::success($productsData, 200, $meta);
        } catch (Exception $e) {
            error_log('Erreur lors de la récupération des produits: ' . $e->getMessage());
            Response::serverError('Erreur lors de la récupération des produits');
        }
    }

    /**
     * Récupère un produit par son ID
     * GET /products/{id}
     */
    public function show(int $id): void
    {
        try {
            $product = Product::find($id);
            
            if (!$product) {
                Response::notFound('Produit non trouvé');
                return;
            }
            
            Response::success($product->toArray());
        } catch (Exception $e) {
            error_log("Erreur lors de la récupération du produit {$id}: " . $e->getMessage());
            Response::serverError('Erreur lors de la récupération du produit');
        }
    }

    /**
     * Crée un nouveau produit
     * POST /products
     */
    public function store(): void
    {
        try {
            $data = $this->getJsonInput();
            $this->validateProductData($data, false);
            
            $product = new Product();
            $product->setSku($data['sku'])
                   ->setName($data['name'])
                   ->setDescription($data['description'] ?? '')
                   ->setPriceCents((int) $data['price_cents'])
                   ->setCurrency($data['currency'] ?? 'EUR')
                   ->setStock((int) ($data['stock'] ?? 0));
            
            if ($product->save()) {
                Response::success($product->toArray(), 201);
            } else {
                Response::serverError('Impossible de créer le produit');
            }
        } catch (InvalidArgumentException $e) {
            Response::validationError([], $e->getMessage());
        } catch (RuntimeException $e) {
            Response::error($e->getMessage(), 409);
        } catch (Exception $e) {
            error_log('Erreur lors de la création du produit: ' . $e->getMessage());
            Response::serverError('Erreur lors de la création du produit');
        }
    }

    /**
     * Met à jour un produit existant
     * PUT /products/{id}
     */
    public function update(int $id): void
    {
        try {
            $product = Product::find($id);
            
            if (!$product) {
                Response::notFound('Produit non trouvé');
                return;
            }
            
            $data = $this->getJsonInput();
            $this->validateProductData($data, true);
            
            // Mise à jour des champs fournis
            if (isset($data['sku'])) {
                $product->setSku($data['sku']);
            }
            if (isset($data['name'])) {
                $product->setName($data['name']);
            }
            if (isset($data['description'])) {
                $product->setDescription($data['description']);
            }
            if (isset($data['price_cents'])) {
                $product->setPriceCents((int) $data['price_cents']);
            }
            if (isset($data['currency'])) {
                $product->setCurrency($data['currency']);
            }
            if (isset($data['stock'])) {
                $product->setStock((int) $data['stock']);
            }
            
            if ($product->save()) {
                Response::success($product->toArray());
            } else {
                Response::serverError('Impossible de mettre à jour le produit');
            }
        } catch (InvalidArgumentException $e) {
            Response::validationError([], $e->getMessage());
        } catch (RuntimeException $e) {
            Response::error($e->getMessage(), 409);
        } catch (Exception $e) {
            error_log("Erreur lors de la mise à jour du produit {$id}: " . $e->getMessage());
            Response::serverError('Erreur lors de la mise à jour du produit');
        }
    }

    /**
     * Supprime un produit
     * DELETE /products/{id}
     */
    public function destroy(int $id): void
    {
        try {
            $product = Product::find($id);
            
            if (!$product) {
                Response::notFound('Produit non trouvé');
                return;
            }
            
            // Supprime l'image associée
            if ($product->getImageUrl()) {
                $this->fileUpload->deleteFile($product->getImageUrl());
            }
            
            if ($product->delete()) {
                Response::success([
                    'id' => $id,
                    'message' => 'Produit supprimé avec succès'
                ]);
            } else {
                Response::serverError('Impossible de supprimer le produit');
            }
        } catch (Exception $e) {
            error_log("Erreur lors de la suppression du produit {$id}: " . $e->getMessage());
            Response::serverError('Erreur lors de la suppression du produit');
        }
    }

    /**
     * Upload une image pour un produit
     * POST /products/{id}/image
     */
    public function uploadImage(int $id): void
    {
        try {
            $product = Product::find($id);
            
            if (!$product) {
                Response::notFound('Produit non trouvé');
                return;
            }
            
            if (!isset($_FILES['image']) || $_FILES['image']['error'] === UPLOAD_ERR_NO_FILE) {
                Response::error('Aucun fichier fourni', 400);
                return;
            }
            
            $existingImage = $product->getImageUrl();
            $fileName = $this->fileUpload->upload($_FILES['image'], $existingImage);
            $imageUrl = $this->fileUpload->getFileUrl($fileName);
            
            $product->setImageUrl($fileName);
            
            if ($product->save()) {
                Response::success([
                    'message' => 'Image uploadée avec succès',
                    'image_url' => $imageUrl,
                    'product' => $product->toArray()
                ]);
            } else {
                // En cas d'échec, supprime le fichier uploadé
                $this->fileUpload->deleteFile($fileName);
                Response::serverError('Impossible de sauvegarder l\'image');
            }
        } catch (RuntimeException $e) {
            Response::error($e->getMessage(), 413);
        } catch (Exception $e) {
            error_log("Erreur lors de l'upload d'image pour le produit {$id}: " . $e->getMessage());
            Response::serverError('Erreur lors de l\'upload de l\'image');
        }
    }

    /**
     * Récupère les données JSON de la requête
     */
    private function getJsonInput(): array
    {
        $input = file_get_contents('php://input');
        
        // Log l'input reçu pour debug
        Logger::debug('JSON Input reçu', [
            'raw_input' => $input,
            'content_length' => strlen($input),
            'content_type' => $_SERVER['CONTENT_TYPE'] ?? 'non défini'
        ]);
        
        if (empty($input)) {
            throw new InvalidArgumentException('Aucune donnée JSON fournie');
        }
        
        $data = json_decode($input, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            Logger::error('Erreur JSON', [
                'error_code' => json_last_error(),
                'error_message' => json_last_error_msg(),
                'raw_input' => $input
            ]);
            throw new InvalidArgumentException('JSON invalide: ' . json_last_error_msg());
        }
        
        return $data ?? [];
    }

    /**
     * Valide les données d'un produit
     */
    private function validateProductData(array $data, bool $isUpdate = false): void
    {
        $errors = [];
        
        // Validation pour création (champs obligatoires)
        if (!$isUpdate) {
            if (empty($data['sku'])) {
                $errors['sku'] = 'SKU obligatoire';
            }
            if (empty($data['name'])) {
                $errors['name'] = 'Nom obligatoire';
            }
            if (!isset($data['price_cents'])) {
                $errors['price_cents'] = 'Prix obligatoire';
            }
        }
        
        // Validation des champs présents
        if (isset($data['sku'])) {
            if (!is_string($data['sku']) || strlen(trim($data['sku'])) === 0 || strlen($data['sku']) > 100) {
                $errors['sku'] = 'SKU invalide (max 100 caractères)';
            }
        }
        
        if (isset($data['name'])) {
            if (!is_string($data['name']) || strlen(trim($data['name'])) === 0 || strlen($data['name']) > 255) {
                $errors['name'] = 'Nom invalide (max 255 caractères)';
            }
        }
        
        if (isset($data['description'])) {
            if (!is_string($data['description']) || strlen($data['description']) > 65535) {
                $errors['description'] = 'Description invalide (trop longue)';
            }
        }
        
        if (isset($data['price_cents'])) {
            if (!is_numeric($data['price_cents']) || (int) $data['price_cents'] < 0) {
                $errors['price_cents'] = 'Prix invalide (doit être positif)';
            }
        }
        
        if (isset($data['currency'])) {
            $validCurrencies = ['EUR', 'USD', 'GBP'];
            if (!in_array(strtoupper($data['currency']), $validCurrencies, true)) {
                $errors['currency'] = 'Devise non supportée (EUR, USD, GBP)';
            }
        }
        
        if (isset($data['stock'])) {
            if (!is_numeric($data['stock']) || (int) $data['stock'] < 0) {
                $errors['stock'] = 'Stock invalide (doit être positif)';
            }
        }
        
        if (!empty($errors)) {
            Response::validationError($errors);
        }
    }

    /**
     * Récupère les filtres depuis les paramètres GET
     */
    private function getFilters(): array
    {
        $filters = [];
        
        // Recherche textuelle
        if (!empty($_GET['search'])) {
            $filters['search'] = trim($_GET['search']);
        }
        
        // Filtre de prix
        if (isset($_GET['price_min']) && is_numeric($_GET['price_min'])) {
            $filters['price_min'] = (int) ($_GET['price_min'] * 100); // Conversion en centimes
        }
        
        if (isset($_GET['price_max']) && is_numeric($_GET['price_max'])) {
            $filters['price_max'] = (int) ($_GET['price_max'] * 100); // Conversion en centimes
        }
        
        // Filtre stock disponible
        if (!empty($_GET['in_stock'])) {
            $filters['in_stock'] = filter_var($_GET['in_stock'], FILTER_VALIDATE_BOOLEAN);
        }
        
        return $filters;
    }
}