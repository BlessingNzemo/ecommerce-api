<?php
/**
 * Autoloader simple pour l'API e-commerce
 * Compatible PSR-4 pour le namespace App\
 */

spl_autoload_register(function ($class) {
    // Préfixe du namespace
    $prefix = 'App\\';
    
    // Répertoire de base pour le namespace
    $base_dir = __DIR__ . '/src/';
    
    // Vérifier si la classe utilise notre namespace
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    
    // Obtenir le nom de classe relatif
    $relative_class = substr($class, $len);
    
    // Remplacer les backslashes par des slashes et ajouter .php
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';
    
    // Si le fichier existe, le charger
    if (file_exists($file)) {
        require $file;
    }
});
