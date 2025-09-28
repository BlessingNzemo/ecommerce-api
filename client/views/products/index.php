<?php
// client/views/products/index.php

require_once '../../../src/Controllers/ProductController.php';

$productController = new ProductController();
$products = $productController->getAllProducts();

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../../css/style.css">
    <title>Liste des Produits</title>
</head>
<body>
    <?php include '../partials/header.php'; ?>

    <h1>Liste des Produits</h1>
    <a href="create.php">Ajouter un Nouveau Produit</a>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Nom</th>
                <th>Description</th>
                <th>Prix</th>
                <th>Stock</th>
                <th>Image</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($products as $product): ?>
                <tr>
                    <td><?php echo htmlspecialchars($product['id']); ?></td>
                    <td><?php echo htmlspecialchars($product['name']); ?></td>
                    <td><?php echo htmlspecialchars($product['description']); ?></td>
                    <td><?php echo htmlspecialchars($product['price_cents'] / 100) . ' ' . htmlspecialchars($product['currency']); ?></td>
                    <td><?php echo htmlspecialchars($product['stock']); ?></td>
                    <td><img src="../../uploads/products/<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" width="100"></td>
                    <td>
                        <a href="edit.php?id=<?php echo htmlspecialchars($product['id']); ?>">Éditer</a>
                        <a href="#" onclick="deleteProduct(<?php echo htmlspecialchars($product['id']); ?>)">Supprimer</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <script src="../../js/app.js"></script>
    <?php include '../partials/footer.php'; ?>
</body>
</html>