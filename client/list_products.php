<?php

declare(strict_types=1);

/**
 * Script client - Liste les produits
 * Usage: php list_products.php [--page=N] [--limit=N] [--search=terme] [--price-min=X] [--price-max=Y] [--in-stock]
 */

require_once __DIR__ . '/ApiClient.php';

// Fonction pour afficher l'aide
function showHelp(): void
{
    echo "Usage: php list_products.php [OPTIONS]\n";
    echo "Options:\n";
    echo "  --page=N         Numéro de page (défaut: 1)\n";
    echo "  --limit=N        Nombre d'éléments par page (défaut: 20, max: 100)\n";
    echo "  --search=terme   Recherche dans le nom ou la description\n";
    echo "  --price-min=X    Prix minimum en euros\n";
    echo "  --price-max=Y    Prix maximum en euros\n";
    echo "  --in-stock       Affiche seulement les produits en stock\n";
    echo "  --help           Affiche cette aide\n";
    echo "\nExemples:\n";
    echo "  php list_products.php\n";
    echo "  php list_products.php --page=2 --limit=10\n";
    echo "  php list_products.php --search=\"smartphone\" --in-stock\n";
    echo "  php list_products.php --price-min=10 --price-max=100\n";
}

// Parse des arguments de ligne de commande
$options = getopt('', [
    'page:',
    'limit:',
    'search:',
    'price-min:',
    'price-max:',
    'in-stock',
    'help'
]);

if (isset($options['help'])) {
    showHelp();
    exit(0);
}

try {
    echo "🔍 Liste des produits\n";
    echo str_repeat('=', 30) . "\n";
    
    $client = new ApiClient();
    
    // Construction des paramètres de requête
    $params = [];
    
    if (isset($options['page'])) {
        $params['page'] = max(1, (int) $options['page']);
    }
    
    if (isset($options['limit'])) {
        $params['limit'] = min(100, max(1, (int) $options['limit']));
    }
    
    if (isset($options['search'])) {
        $params['search'] = trim($options['search']);
        echo "🔍 Recherche: '{$params['search']}'\n";
    }
    
    if (isset($options['price-min'])) {
        $params['price_min'] = (float) $options['price-min'];
        echo "💰 Prix minimum: {$params['price_min']} €\n";
    }
    
    if (isset($options['price-max'])) {
        $params['price_max'] = (float) $options['price-max'];
        echo "💰 Prix maximum: {$params['price_max']} €\n";
    }
    
    if (isset($options['in-stock'])) {
        $params['in_stock'] = true;
        echo "📦 Produits en stock uniquement\n";
    }
    
    if (!empty($params)) {
        echo str_repeat('-', 30) . "\n";
    }
    
    // Appel API
    $response = $client->get('api/products', $params);
    
    if ($response['_http_code'] !== 200) {
        ApiClient::handleApiError($response);
        exit(1);
    }
    
    $products = $response['data'];
    $pagination = $response['meta']['pagination'] ?? [];
    
    if (empty($products)) {
        echo "❌ Aucun produit trouvé.\n";
        exit(0);
    }
    
    // Affichage des produits
    echo "📋 " . count($products) . " produit(s) trouvé(s)\n\n";
    
    foreach ($products as $product) {
        echo "🏷️  ID: {$product['id']}\n";
        echo "   SKU: {$product['sku']}\n";
        echo "   Nom: {$product['name']}\n";
        
        if (!empty($product['description'])) {
            $description = strlen($product['description']) > 100 
                ? substr($product['description'], 0, 100) . '...'
                : $product['description'];
            echo "   Description: {$description}\n";
        }
        
        echo "   Prix: {$product['price_formatted']}\n";
        echo "   Stock: {$product['stock']}\n";
        
        if (!empty($product['image_url'])) {
            echo "   Image: ✅\n";
        }
        
        echo "   Créé: {$product['created_at']}\n";
        echo str_repeat('-', 50) . "\n";
    }
    
    // Affichage des informations de pagination
    if (!empty($pagination)) {
        echo "\n📄 Pagination:\n";
        echo "   Page actuelle: {$pagination['current_page']}\n";
        echo "   Total pages: {$pagination['total_pages']}\n";
        echo "   Total éléments: {$pagination['total']}\n";
        echo "   Par page: {$pagination['per_page']}\n";
        
        if ($pagination['has_prev']) {
            $prevPage = $pagination['current_page'] - 1;
            echo "   Page précédente: --page={$prevPage}\n";
        }
        
        if ($pagination['has_next']) {
            $nextPage = $pagination['current_page'] + 1;
            echo "   Page suivante: --page={$nextPage}\n";
        }
    }
    
    echo "\n✅ Liste récupérée avec succès!\n";
    
} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
    exit(1);
}
