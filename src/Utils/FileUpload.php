<?php

declare(strict_types=1);

namespace App\Utils;

use Exception;
use RuntimeException;

/**
 * Gestionnaire d'upload de fichiers sécurisé
 * Implémente les validations de sécurité pour les images produits
 */
class FileUpload
{
    private array $config;
    
    public function __construct(array $config = [])
    {
        $this->config = array_merge([
            'path' => dirname(__DIR__, 2) . '/public/uploads/products',
            'url_base' => '/ecommerce-api/public/uploads/products',
            'max_file_size' => 5 * 1024 * 1024, // 5MB
            'allowed_extensions' => ['jpg', 'jpeg', 'png', 'webp'],
            'allowed_mime_types' => ['image/jpeg', 'image/png', 'image/webp'],
            'generate_thumbnails' => false
        ], $config);
    }

    /**
     * Upload un fichier avec validation complète
     */
    public function upload(array $file, ?string $existingFile = null): string
    {
        $this->validateUploadDirectory();
        $this->validateFile($file);
        
        $fileName = $this->generateSecureFilename($file['name']);
        $targetPath = $this->config['path'] . '/' . $fileName;
        
        // Supprime l'ancien fichier s'il existe
        if ($existingFile) {
            $this->deleteFile($existingFile);
        }
        
        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            throw new RuntimeException('Impossible de déplacer le fichier uploadé');
        }
        
        // Vérifie que c'est bien une image
        if (!$this->isValidImage($targetPath)) {
            unlink($targetPath);
            throw new RuntimeException('Le fichier uploadé n\'est pas une image valide');
        }
        
        return $fileName;
    }

    /**
     * Supprime un fichier uploadé
     */
    public function deleteFile(string $filename): bool
    {
        if (empty($filename)) {
            return true;
        }
        
        $filePath = $this->config['path'] . '/' . basename($filename);
        
        if (file_exists($filePath) && is_file($filePath)) {
            return unlink($filePath);
        }
        
        return true;
    }

    /**
     * Récupère l'URL publique d'un fichier
     */
    public function getFileUrl(string $filename): string
    {
        if (empty($filename)) {
            return '';
        }
        
        return $this->config['url_base'] . '/' . basename($filename);
    }

    /**
     * Valide le répertoire d'upload
     */
    private function validateUploadDirectory(): void
    {
        $uploadDir = $this->config['path'];
        
        // Normaliser le chemin pour Windows
        $uploadDir = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $uploadDir);
        $uploadDir = realpath(dirname($uploadDir)) . DIRECTORY_SEPARATOR . basename($uploadDir);
        
        // Log pour debug
        error_log("FileUpload: Répertoire normalisé: $uploadDir");
        
        if (!is_dir($uploadDir)) {
            error_log("FileUpload: Création forcée du répertoire");
            // Utiliser la commande système pour Windows
            if (PHP_OS_FAMILY === 'Windows') {
                $cmd = 'mkdir "' . $uploadDir . '" 2>nul';
                exec($cmd);
            } else {
                mkdir($uploadDir, 0755, true);
            }
        }
        
        if (!is_dir($uploadDir)) {
            throw new RuntimeException('Le répertoire d\'upload n\'existe pas: ' . $uploadDir);
        }
        
        // Test d'écriture simple
        $testFile = $uploadDir . DIRECTORY_SEPARATOR . 'test_' . time() . '.tmp';
        if (file_put_contents($testFile, 'test') === false) {
            throw new RuntimeException('Le répertoire d\'upload n\'est pas accessible en écriture: ' . $uploadDir);
        }
        unlink($testFile);
        
        error_log("FileUpload: Validation réussie pour: $uploadDir");
    }

    /**
     * Valide un fichier uploadé
     */
    private function validateFile(array $file): void
    {
        // Vérifications de base
        if (!isset($file['error']) || is_array($file['error'])) {
            throw new RuntimeException('Paramètres de fichier invalides');
        }
        
        // Gestion des erreurs d'upload
        switch ($file['error']) {
            case UPLOAD_ERR_OK:
                break;
            case UPLOAD_ERR_NO_FILE:
                throw new RuntimeException('Aucun fichier n\'a été uploadé');
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                throw new RuntimeException('Le fichier dépasse la taille maximale autorisée');
            default:
                throw new RuntimeException('Erreur d\'upload inconnue');
        }
        
        // Vérification de la taille
        if ($file['size'] > $this->config['max_file_size']) {
            throw new RuntimeException(
                sprintf('Le fichier dépasse la taille maximale de %d octets', $this->config['max_file_size'])
            );
        }
        
        // Vérification du type MIME
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($mimeType, $this->config['allowed_mime_types'], true)) {
            throw new RuntimeException('Type de fichier non autorisé');
        }
        
        // Vérification de l'extension
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, $this->config['allowed_extensions'], true)) {
            throw new RuntimeException('Extension de fichier non autorisée');
        }
    }

    /**
     * Génère un nom de fichier sécurisé et unique
     */
    private function generateSecureFilename(string $originalName): string
    {
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $timestamp = time();
        $random = bin2hex(random_bytes(8));
        
        return "product_{$timestamp}_{$random}.{$extension}";
    }

    /**
     * Vérifie qu'un fichier est bien une image valide
     */
    private function isValidImage(string $filePath): bool
    {
        $imageInfo = getimagesize($filePath);
        
        if ($imageInfo === false) {
            return false;
        }
        
        // Vérifie les dimensions minimales
        if ($imageInfo[0] < 50 || $imageInfo[1] < 50) {
            return false;
        }
        
        // Vérifie les dimensions maximales (évite les images trop grandes)
        if ($imageInfo[0] > 4000 || $imageInfo[1] > 4000) {
            return false;
        }
        
        return true;
    }
}