<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Éditer un produit</title>
    <link rel="stylesheet" href="../../css/style.css">
</head>
<body>
    <?php include '../partials/header.php'; ?>

    <div class="container">
        <h1>Éditer un produit</h1>
        <form id="edit-product-form" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?php echo htmlspecialchars($product->id); ?>">
            <div class="form-group">
                <label for="sku">SKU</label>
                <input type="text" name="sku" id="sku" value="<?php echo htmlspecialchars($product->sku); ?>" required>
            </div>
            <div class="form-group">
                <label for="name">Nom</label>
                <input type="text" name="name" id="name" value="<?php echo htmlspecialchars($product->name); ?>" required>
            </div>
            <div class="form-group">
                <label for="description">Description</label>
                <textarea name="description" id="description" required><?php echo htmlspecialchars($product->description); ?></textarea>
            </div>
            <div class="form-group">
                <label for="price_cents">Prix (en cents)</label>
                <input type="number" name="price_cents" id="price_cents" value="<?php echo htmlspecialchars($product->price_cents); ?>" required>
            </div>
            <div class="form-group">
                <label for="currency">Devise</label>
                <input type="text" name="currency" id="currency" value="<?php echo htmlspecialchars($product->currency); ?>" required>
            </div>
            <div class="form-group">
                <label for="stock">Stock</label>
                <input type="number" name="stock" id="stock" value="<?php echo htmlspecialchars($product->stock); ?>" required>
            </div>
            <div class="form-group">
                <label for="image">Image</label>
                <input type="file" name="image" id="image">
                <?php if ($product->image_url): ?>
                    <img src="<?php echo htmlspecialchars($product->image_url); ?>" alt="Image du produit" width="100">
                <?php endif; ?>
            </div>
            <button type="submit">Mettre à jour le produit</button>
        </form>
    </div>

    <?php include '../partials/footer.php'; ?>
</body>
</html>