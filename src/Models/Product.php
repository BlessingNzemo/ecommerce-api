<?php

declare(strict_types=1);

namespace App\Models;

use App\Database\Connection;
use PDO;
use PDOException;
use InvalidArgumentException;
use RuntimeException;

/**
 * Modèle Product - Gestion des produits e-commerce
 * Implémente les opérations CRUD avec validation et sécurité
 */
class Product
{
    private ?int $id = null;
    private string $sku = '';
    private string $name = '';
    private string $description = '';
    private int $priceCents = 0;
    private string $currency = 'EUR';
    private int $stock = 0;
    private ?string $imageUrl = null;
    private ?string $createdAt = null;
    private ?string $updatedAt = null;

    private PDO $pdo;

    public function __construct(array $data = [])
    {
        $this->pdo = Connection::getInstance();
        $this->hydrate($data);
    }

    /**
     * Hydrate l'objet avec les données
     */
    private function hydrate(array $data): void
    {
        $this->id = isset($data['id']) ? (int) $data['id'] : null;
        $this->sku = (string) ($data['sku'] ?? '');
        $this->name = (string) ($data['name'] ?? '');
        $this->description = (string) ($data['description'] ?? '');
        $this->priceCents = (int) ($data['price_cents'] ?? 0);
        $this->currency = (string) ($data['currency'] ?? 'EUR');
        $this->stock = (int) ($data['stock'] ?? 0);
        $this->imageUrl = isset($data['image_url']) ? (string) $data['image_url'] : null;
        $this->createdAt = $data['created_at'] ?? null;
        $this->updatedAt = $data['updated_at'] ?? null;
    }

    /**
     * Getters
     */
    public function getId(): ?int { return $this->id; }
    public function getSku(): string { return $this->sku; }
    public function getName(): string { return $this->name; }
    public function getDescription(): string { return $this->description; }
    public function getPriceCents(): int { return $this->priceCents; }
    public function getCurrency(): string { return $this->currency; }
    public function getStock(): int { return $this->stock; }
    public function getImageUrl(): ?string { return $this->imageUrl; }
    public function getCreatedAt(): ?string { return $this->createdAt; }
    public function getUpdatedAt(): ?string { return $this->updatedAt; }

    /**
     * Setters avec validation
     */
    public function setSku(string $sku): self
    {
        $sku = trim($sku);
        if (empty($sku) || strlen($sku) > 100) {
            throw new InvalidArgumentException('SKU invalide');
        }
        $this->sku = $sku;
        return $this;
    }

    public function setName(string $name): self
    {
        $name = trim($name);
        if (empty($name) || strlen($name) > 255) {
            throw new InvalidArgumentException('Nom invalide');
        }
        $this->name = $name;
        return $this;
    }

    public function setDescription(string $description): self
    {
        $this->description = trim($description);
        return $this;
    }

    public function setPriceCents(int $priceCents): self
    {
        if ($priceCents < 0) {
            throw new InvalidArgumentException('Le prix ne peut pas être négatif');
        }
        $this->priceCents = $priceCents;
        return $this;
    }

    public function setCurrency(string $currency): self
    {
        $currency = strtoupper(trim($currency));
        if (!in_array($currency, ['EUR', 'USD', 'GBP'], true)) {
            throw new InvalidArgumentException('Devise non supportée');
        }
        $this->currency = $currency;
        return $this;
    }

    public function setStock(int $stock): self
    {
        if ($stock < 0) {
            throw new InvalidArgumentException('Le stock ne peut pas être négatif');
        }
        $this->stock = $stock;
        return $this;
    }

    public function setImageUrl(?string $imageUrl): self
    {
        $this->imageUrl = $imageUrl ? trim($imageUrl) : null;
        return $this;
    }

    /**
     * Sauvegarde le produit (création ou mise à jour)
     */
    public function save(): bool
    {
        $this->validate();
        
        if ($this->id) {
            return $this->update();
        } else {
            return $this->create();
        }
    }

    /**
     * Crée un nouveau produit
     */
    private function create(): bool
    {
        $sql = "INSERT INTO products (sku, name, description, price_cents, currency, stock, image_url) 
                VALUES (:sku, :name, :description, :price_cents, :currency, :stock, :image_url)";
        
        try {
            $stmt = $this->pdo->prepare($sql);
            $success = $stmt->execute([
                ':sku' => $this->sku,
                ':name' => $this->name,
                ':description' => $this->description,
                ':price_cents' => $this->priceCents,
                ':currency' => $this->currency,
                ':stock' => $this->stock,
                ':image_url' => $this->imageUrl
            ]);
            
            if ($success) {
                $this->id = (int) $this->pdo->lastInsertId();
                return true;
            }
            
            return false;
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) { // Duplicate entry
                throw new RuntimeException('SKU déjà existant');
            }
            throw new RuntimeException('Erreur lors de la création du produit');
        }
    }

    /**
     * Met à jour le produit existant
     */
    private function update(): bool
    {
        $sql = "UPDATE products 
                SET sku = :sku, name = :name, description = :description, 
                    price_cents = :price_cents, currency = :currency, stock = :stock, 
                    image_url = :image_url, updated_at = CURRENT_TIMESTAMP
                WHERE id = :id";
        
        try {
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([
                ':id' => $this->id,
                ':sku' => $this->sku,
                ':name' => $this->name,
                ':description' => $this->description,
                ':price_cents' => $this->priceCents,
                ':currency' => $this->currency,
                ':stock' => $this->stock,
                ':image_url' => $this->imageUrl
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                throw new RuntimeException('SKU déjà existant');
            }
            throw new RuntimeException('Erreur lors de la mise à jour du produit');
        }
    }

    /**
     * Supprime le produit
     */
    public function delete(): bool
    {
        if (!$this->id) {
            throw new RuntimeException('Impossible de supprimer un produit sans ID');
        }
        
        $sql = "DELETE FROM products WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':id' => $this->id]);
    }

    /**
     * Trouve un produit par son ID
     */
    public static function find(int $id): ?self
    {
        $pdo = Connection::getInstance();
        $sql = "SELECT * FROM products WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        
        $data = $stmt->fetch();
        return $data ? new self($data) : null;
    }

    /**
     * Trouve un produit par son SKU
     */
    public static function findBySku(string $sku): ?self
    {
        $pdo = Connection::getInstance();
        $sql = "SELECT * FROM products WHERE sku = :sku";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':sku' => $sku]);
        
        $data = $stmt->fetch();
        return $data ? new self($data) : null;
    }

    /**
     * Récupère tous les produits avec pagination et filtres
     */
    public static function findAll(int $limit = 20, int $offset = 0, array $filters = []): array
    {
        $pdo = Connection::getInstance();
        
        $conditions = [];
        $params = [];
        
        // Filtre par nom ou description
        if (!empty($filters['search'])) {
            $conditions[] = "(name LIKE :search_name OR description LIKE :search_desc)";
            $params[':search_name'] = '%' . $filters['search'] . '%';
            $params[':search_desc'] = '%' . $filters['search'] . '%';
        }
        
        // Filtre par prix min/max
        if (isset($filters['price_min'])) {
            $conditions[] = "price_cents >= :price_min";
            $params[':price_min'] = (int) $filters['price_min'];
        }
        
        if (isset($filters['price_max'])) {
            $conditions[] = "price_cents <= :price_max";
            $params[':price_max'] = (int) $filters['price_max'];
        }
        
        // Filtre par stock disponible
        if (!empty($filters['in_stock'])) {
            $conditions[] = "stock > 0";
        }
        
        $whereClause = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';
        
        $sql = "SELECT * FROM products {$whereClause} ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
        
        $stmt = $pdo->prepare($sql);
        $params[':limit'] = $limit;
        $params[':offset'] = $offset;
        
        $stmt->execute($params);
        
        $products = [];
        while ($row = $stmt->fetch()) {
            $products[] = new self($row);
        }
        
        return $products;
    }

    /**
     * Compte le nombre total de produits avec filtres
     */
    public static function count(array $filters = []): int
    {
        $pdo = Connection::getInstance();
        
        $conditions = [];
        $params = [];
        
        if (!empty($filters['search'])) {
            $conditions[] = "(name LIKE :search_name OR description LIKE :search_desc)";
            $params[':search_name'] = '%' . $filters['search'] . '%';
            $params[':search_desc'] = '%' . $filters['search'] . '%';
        }
        
        if (isset($filters['price_min'])) {
            $conditions[] = "price_cents >= :price_min";
            $params[':price_min'] = (int) $filters['price_min'];
        }
        
        if (isset($filters['price_max'])) {
            $conditions[] = "price_cents <= :price_max";
            $params[':price_max'] = (int) $filters['price_max'];
        }
        
        if (!empty($filters['in_stock'])) {
            $conditions[] = "stock > 0";
        }
        
        $whereClause = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';
        
        $sql = "SELECT COUNT(*) FROM products {$whereClause}";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        return (int) $stmt->fetchColumn();
    }

    /**
     * Valide les données du produit
     */
    private function validate(): void
    {
        if (empty($this->sku)) {
            throw new InvalidArgumentException('SKU obligatoire');
        }
        
        if (empty($this->name)) {
            throw new InvalidArgumentException('Nom obligatoire');
        }
        
        if ($this->priceCents < 0) {
            throw new InvalidArgumentException('Prix invalide');
        }
        
        if ($this->stock < 0) {
            throw new InvalidArgumentException('Stock invalide');
        }
    }

    /**
     * Convertit en tableau pour la sérialisation JSON
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'sku' => $this->sku,
            'name' => $this->name,
            'description' => $this->description,
            'price_cents' => $this->priceCents,
            'price_formatted' => $this->getFormattedPrice(),
            'currency' => $this->currency,
            'stock' => $this->stock,
            'image_url' => $this->imageUrl,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt
        ];
    }

    /**
     * Formate le prix pour l'affichage
     */
    public function getFormattedPrice(): string
    {
        $price = $this->priceCents / 100;
        return number_format($price, 2, ',', ' ') . ' ' . $this->currency;
    }
}