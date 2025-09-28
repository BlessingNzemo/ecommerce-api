<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer un Produit</title>
    <link rel="stylesheet" href="../../css/style.css">
</head>
<body>
    <?php include '../partials/header.php'; ?>

    <div class="container">
        <h1>Créer un Nouveau Produit</h1>
        <form action="/ecommerce-api/public/index.php/api/products" method="POST" enctype="multipart/form-data">
            <div>
                <label for="sku">SKU:</label>
                <input type="text" id="sku" name="sku" required>
            </div>
            <div>
                <label for="name">Nom:</label>
                <input type="text" id="name" name="name" required>
            </div>
            <div>
                <label for="description">Description:</label>
                <textarea id="description" name="description" required></textarea>
            </div>
            <div>
                <label for="price_cents">Prix (en cents):</label>
                <input type="number" id="price_cents" name="price_cents" required>
            </div>
            <div>
                <label for="currency">Devise:</label>
                <input type="text" id="currency" name="currency" required>
            </div>
            <div>
                <label for="stock">Stock:</label>
                <input type="number" id="stock" name="stock" required>
            </div>
            <div>
                <label for="image">Image:</label>
                <input type="file" id="image" name="image" accept="image/*" required>
            </div>
            <div>
                <button type="submit">Créer Produit</button>
            </div>
        </form>
    </div>

    <?php include '../partials/footer.php'; ?>
</body>
</html>