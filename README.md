# 🛒 API E-commerce - PHP Pur

![PHP Version](https://img.shields.io/badge/PHP-8.1%2B-blue)
![License](https://img.shields.io/badge/License-MIT-green)
![Status](https://img.shields.io/badge/Status-Production%20Ready-brightgreen)

Une API REST complète et sécurisée pour la gestion de produits e-commerce, développée en **PHP pur** sans framework, respectant les meilleures pratiques de sécurité et de performance.

## 📋 Table des matières

- [Fonctionnalités](#-fonctionnalités)
- [Prérequis](#-prérequis)  
- [Installation](#-installation)
- [Configuration](#️-configuration)
- [Utilisation](#-utilisation)
- [API Documentation](#-api-documentation)
- [Client PHP](#-client-php)
- [Architecture](#️-architecture)
- [Sécurité](#-sécurité)
- [Tests](#-tests)
- [Déploiement](#-déploiement)
- [Contribution](#-contribution)
- [License](#-license)

## 🚀 Fonctionnalités

### API REST Complète
- ✅ **CRUD complet** des produits (Create, Read, Update, Delete)
- ✅ **Upload d'images** sécurisé avec validation
- ✅ **Pagination** avancée avec métadonnées
- ✅ **Recherche et filtres** (nom, prix, stock)
- ✅ **Gestion des erreurs** robuste avec codes HTTP appropriés
- ✅ **Validation** stricte des données d'entrée

### Sécurité & Performance
- 🔒 **Protection XSS, CSRF, injection SQL**
- 🔒 **Headers de sécurité** automatiques
- 🔒 **Validation et sanitation** complète des données
- ⚡ **Optimisations** de performance (cache headers, compression)
- ⚡ **Connexions PDO** optimisées avec pool de connexions

### Client PHP Natif
- 🖥️ **Scripts CLI** complets pour toutes les opérations
- 🖥️ **Client HTTP** en PHP pur (cURL, pas de dépendances)
- 🖥️ **Interface utilisateur** console colorée et intuitive
- 🖥️ **Gestion d'erreurs** avancée côté client

## 📋 Prérequis

- **PHP 8.1+** avec extensions :
  - PDO + MySQL/MariaDB
  - cURL
  - JSON
  - GD ou Imagick (pour la validation d'images)
  - Fileinfo
- **MySQL 5.7+** ou **MariaDB 10.3+**
- **Apache/Nginx** avec mod_rewrite
- **Composer** (optionnel, pour l'autoloading)

## 🔧 Installation

### 1. Clonage du projet

```bash
git clone https://github.com/votre-username/ecommerce-api.git
cd ecommerce-api
```

### 2. Installation des dépendances

```bash
composer install
```

### 3. Configuration de la base de données

```bash
# Créez la base de données
mysql -u root -p
CREATE DATABASE ecommerce CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
exit

# Importez le schéma
mysql -u root -p ecommerce < database/schema.sql
```

### 4. Configuration des permissions

```bash
# Droits sur le dossier uploads
chmod 755 public/uploads
chmod 755 public/uploads/products

# Droits sur les logs (si le dossier existe)
mkdir -p logs
chmod 755 logs
```

### 5. Configuration du serveur web

#### Apache (recommandé)
Le fichier `.htaccess` est déjà configuré dans `public/`.

#### Nginx
```nginx
server {
    listen 80;
    server_name localhost;
    root /path/to/ecommerce-api/public;
    index index.php;
    
    location / {
        try_files $uri $uri/ /index.php$is_args$args;
    }
    
    location ~ \.php$ {
        fastcgi_pass 127.0.0.1:9000;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

## ⚙️ Configuration

### Fichier de configuration

Copiez et personnalisez le fichier d'environnement :

```bash
cp .env.example .env
```

Éditez `.env` selon votre environnement :

```env
# Base de données
DB_HOST=localhost
DB_NAME=ecommerce
DB_USERNAME=root
DB_PASSWORD=votre_mot_de_passe

# Application
APP_ENV=production
APP_DEBUG=false
BASE_URL=https://votre-domaine.com

# Sécurité
CORS_ORIGINS=https://votre-frontend.com
APP_SECRET=your-unique-secret-key-here
```

### Configuration base de données

Éditez `config/database.php` si nécessaire :

```php
return [
    'host' => $_ENV['DB_HOST'] ?? 'localhost',
    'dbname' => $_ENV['DB_NAME'] ?? 'ecommerce',
    'username' => $_ENV['DB_USERNAME'] ?? 'root',
    'password' => $_ENV['DB_PASSWORD'] ?? '',
    // ...
];
```

## 📚 Utilisation

### Démarrage rapide

1. **Vérifiez l'installation** :
```bash
curl http://localhost/ecommerce-api/public/api/products
```

2. **Testez avec la démo complète** :
```bash
cd client
php demo.php
```

3. **Créez votre premier produit** :
```bash
php client/create_product.php \
  --sku="TEST-001" \
  --name="Produit Test" \
  --price=29.99 \
  --description="Mon premier produit" \
  --stock=10
```

### URLs d'accès

- **API** : `http://localhost/ecommerce-api/public/api/`
- **Images** : `http://localhost/ecommerce-api/public/uploads/products/`
- **Docs** : Voir section [API Documentation](#-api-documentation)

## 📖 API Documentation

### Base URL
```
http://localhost/ecommerce-api/public/api
```

### Endpoints

#### 📦 Produits

| Méthode | Endpoint | Description |
|---------|----------|-------------|
| `GET` | `/products` | Liste des produits avec pagination |
| `GET` | `/products/{id}` | Détails d'un produit |
| `POST` | `/products` | Création d'un produit |
| `PUT` | `/products/{id}` | Mise à jour d'un produit |
| `DELETE` | `/products/{id}` | Suppression d'un produit |
| `POST` | `/products/{id}/image` | Upload d'image |

### Paramètres de requête (GET /products)

| Paramètre | Type | Description | Exemple |
|-----------|------|-------------|---------|
| `page` | int | Numéro de page | `?page=2` |
| `limit` | int | Éléments par page (max 100) | `?limit=50` |
| `search` | string | Recherche dans nom/description | `?search=smartphone` |
| `price_min` | float | Prix minimum en euros | `?price_min=10.00` |
| `price_max` | float | Prix maximum en euros | `?price_max=100.00` |
| `in_stock` | boolean | Produits en stock uniquement | `?in_stock=true` |

### Format des données

#### Produit (JSON)
```json
{
  "id": 1,
  "sku": "PHONE-001",
  "name": "iPhone 15 Pro",
  "description": "Smartphone Apple avec...",
  "price_cents": 129900,
  "price_formatted": "1 299,00 EUR", 
  "currency": "EUR",
  "stock": 15,
  "image_url": "product_1634567890_abc123.jpg",
  "created_at": "2024-01-15 10:30:00",
  "updated_at": "2024-01-15 10:30:00"
}
```

#### Réponse avec pagination
```json
{
  "success": true,
  "data": [...],
  "meta": {
    "pagination": {
      "current_page": 1,
      "per_page": 20,
      "total": 150,
      "total_pages": 8,
      "has_next": true,
      "has_prev": false
    }
  }
}
```

#### Réponse d'erreur
```json
{
  "success": false,
  "error": {
    "message": "Produit non trouvé",
    "code": 404,
    "details": {
      "field": "Description de l'erreur"
    }
  }
}
```

### Exemples cURL

#### Créer un produit
```bash
curl -X POST http://localhost/ecommerce-api/public/api/products \
  -H "Content-Type: application/json" \
  -d '{
    "sku": "LAPTOP-001",
    "name": "MacBook Pro 14",
    "description": "Ordinateur portable Apple",
    "price_cents": 249900,
    "currency": "EUR", 
    "stock": 5
  }'
```

#### Mettre à jour un produit
```bash
curl -X PUT http://localhost/ecommerce-api/public/api/products/1 \
  -H "Content-Type: application/json" \
  -d '{
    "name": "MacBook Pro 14\" M3",
    "stock": 10
  }'
```

#### Upload d'image
```bash
curl -X POST http://localhost/ecommerce-api/public/api/products/1/image \
  -F "image=@/path/to/image.jpg"
```

### Codes de statut HTTP

| Code | Description |
|------|-------------|
| `200` | Succès |
| `201` | Créé avec succès |
| `204` | Suppression réussie |
| `400` | Requête invalide |
| `404` | Ressource non trouvée |
| `409` | Conflit (ex: SKU dupliqué) |
| `422` | Erreur de validation |
| `500` | Erreur serveur |

## 🖥️ Client PHP

### Scripts disponibles

| Script | Description | Usage |
|--------|-------------|-------|
| `list_products.php` | Liste les produits | `php list_products.php [options]` |
| `get_product.php` | Affiche un produit | `php get_product.php ID` |
| `create_product.php` | Crée un produit | `php create_product.php --sku=... --name=...` |
| `update_product.php` | Met à jour un produit | `php update_product.php ID [options]` |
| `delete_product.php` | Supprime un produit | `php delete_product.php ID [--force]` |
| `upload_image.php` | Upload une image | `php upload_image.php ID chemin/image.jpg` |
| `demo.php` | Démonstration complète | `php demo.php` |

### Exemples d'utilisation

```bash
# Liste avec filtres
php client/list_products.php --search="iPhone" --in-stock --limit=10

# Création avec toutes les options
php client/create_product.php \
  --sku="WATCH-001" \
  --name="Apple Watch Series 9" \
  --price=429.00 \
  --description="Montre connectée" \
  --currency=EUR \
  --stock=20

# Mise à jour du stock
php client/update_product.php 1 --stock=50

# Upload d'image
php client/upload_image.php 1 ./images/watch.jpg

# Suppression avec confirmation
php client/delete_product.php 1
```

## 🏗️ Architecture

### Structure du projet

```
ecommerce-api/
├── 📁 client/                 # Client PHP natif
│   ├── ApiClient.php         # Classe client HTTP
│   ├── list_products.php     # Script de listage
│   ├── create_product.php    # Script de création
│   ├── update_product.php    # Script de mise à jour
│   ├── delete_product.php    # Script de suppression
│   ├── get_product.php       # Script de consultation
│   ├── upload_image.php      # Script d'upload
│   └── demo.php              # Démonstration complète
├── 📁 config/                # Configuration
│   ├── app.php               # Config application
│   └── database.php          # Config base de données
├── 📁 database/              # Base de données
│   └── schema.sql            # Schéma complet avec exemples
├── 📁 public/                # Point d'entrée web
│   ├── index.php             # Bootstrap application
│   ├── .htaccess             # Configuration Apache
│   └── 📁 uploads/           # Fichiers uploadés
│       └── 📁 products/      # Images produits
├── 📁 src/                   # Code source
│   ├── 📁 Controllers/       # Contrôleurs
│   │   └── ProductController.php
│   ├── 📁 Database/          # Accès données
│   │   └── Connection.php
│   ├── 📁 Models/            # Modèles métier
│   │   └── Product.php
│   ├── 📁 Routes/            # Routage
│   │   └── ApiRouter.php
│   └── 📁 Utils/             # Utilitaires
│       ├── Response.php      # Gestion réponses JSON
│       └── FileUpload.php    # Gestion uploads
├── .env.example              # Template configuration
├── composer.json             # Dépendances
└── README.md                 # Documentation
```

### Principes de conception

#### 🎯 **Single Responsibility Principle (SRP)**
- Chaque classe a une responsabilité unique et bien définie
- Séparation claire entre modèles, contrôleurs, et utilitaires

#### 🔒 **Sécurité par conception**
- Validation et sanitation systématique des entrées
- Protection contre les failles OWASP Top 10
- Headers de sécurité automatiques

#### ⚡ **Performance optimisée**
- Requêtes SQL optimisées avec index appropriés
- Cache HTTP pour les ressources statiques
- Compression gzip automatique

#### 🧪 **Testabilité**
- Code modulaire facilement testable
- Injection de dépendances
- Interfaces claires entre composants

## 🔒 Sécurité

### Mesures implémentées

#### 🛡️ **Protection contre les injections**
```php
// Exemple de requête préparée sécurisée
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = :id");
$stmt->execute([':id' => $id]);
```

#### 🛡️ **Validation stricte des uploads**
```php
// Validation multi-niveaux des fichiers
- Vérification du type MIME
- Validation de l'extension
- Contrôle de la taille
- Vérification que c'est bien une image
- Génération de noms sécurisés
```

#### 🛡️ **Headers de sécurité automatiques**
```php
// Headers automatiquement ajoutés
X-Content-Type-Options: nosniff
X-Frame-Options: DENY  
X-XSS-Protection: 1; mode=block
Content-Security-Policy: default-src 'self'
```

#### 🛡️ **Sanitation des données**
```php
// Exemple de sanitation
$sku = trim($data['sku']);
$name = htmlspecialchars($data['name'], ENT_QUOTES, 'UTF-8');
```

### Configuration de production

```env
# .env pour la production
APP_ENV=production
APP_DEBUG=false
DISPLAY_ERRORS=false

# CORS restrictif
CORS_ORIGINS=https://votre-domaine.com,https://admin.votre-domaine.com

# Base de données sécurisée
DB_HOST=db-server.private.com
DB_USERNAME=api_user
DB_PASSWORD=ultra-secure-password-here
```

## 🧪 Tests

### Tests manuels

#### Démonstration complète
```bash
cd client
php demo.php
```

#### Tests individuels
```bash
# Test de création
php client/create_product.php --sku="TEST" --name="Test" --price=10

# Test de récupération  
php client/get_product.php 1

# Test de mise à jour
php client/update_product.php 1 --name="Nouveau nom"

# Test de suppression
php client/delete_product.php 1 --force
```

### Tests de charge

#### Avec Apache Bench
```bash
# Test de charge sur la liste des produits
ab -n 1000 -c 10 http://localhost/ecommerce-api/public/api/products

# Test de création concurrent
ab -n 100 -c 5 -p product.json -T application/json \
   http://localhost/ecommerce-api/public/api/products
```

### Tests de sécurité

#### Tests d'injection SQL
```bash
# Ces requêtes doivent être bloquées
curl "http://localhost/ecommerce-api/public/api/products/1' OR '1'='1"
curl -X POST http://localhost/ecommerce-api/public/api/products \
  -d '{"sku":"<script>alert(1)</script>","name":"test"}'
```

## 🚀 Déploiement

### Serveur partagé (hébergement web)

1. **Upload des fichiers**
```bash
# Via FTP/SFTP, uploadez tout sauf :
- .env (créez le sur le serveur)
- /vendor/ (lancez composer install sur le serveur)
```

2. **Configuration**
```bash
# Créez le .env avec vos paramètres de production
cp .env.example .env
nano .env
```

3. **Permissions**
```bash
chmod 755 public/uploads/products/
chmod 644 config/*.php
```

### VPS/Serveur dédié

#### Avec Docker (recommandé)

```dockerfile
# Dockerfile
FROM php:8.1-apache

# Extensions PHP
RUN docker-php-ext-install pdo pdo_mysql

# Configuration Apache
COPY public/.htaccess /var/www/html/.htaccess
RUN a2enmod rewrite

# Code application
COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html/
```

```yaml
# docker-compose.yml
version: '3.8'
services:
  api:
    build: .
    ports:
      - "80:80"
    environment:
      - DB_HOST=db
      - DB_NAME=ecommerce
      - DB_USERNAME=root
      - DB_PASSWORD=password
    volumes:
      - ./public/uploads:/var/www/html/public/uploads
  
  db:
    image: mysql:8.0
    environment:
      - MYSQL_ROOT_PASSWORD=password
      - MYSQL_DATABASE=ecommerce
    volumes:
      - mysql_data:/var/lib/mysql

volumes:
  mysql_data:
```

#### Installation manuelle

```bash
# 1. Prérequis système
sudo apt update
sudo apt install php8.1 php8.1-mysql php8.1-curl php8.1-json php8.1-gd

# 2. Configuration Apache
sudo a2enmod rewrite
sudo systemctl restart apache2

# 3. Base de données
mysql -u root -p < database/schema.sql

# 4. Permissions
sudo chown -R www-data:www-data /var/www/html/ecommerce-api/
sudo chmod 755 /var/www/html/ecommerce-api/public/uploads/
```

### SSL/HTTPS

#### Avec Let's Encrypt
```bash
sudo apt install certbot python3-certbot-apache
sudo certbot --apache -d votre-domaine.com
```

#### Configuration SSL
```apache
<VirtualHost *:443>
    ServerName votre-domaine.com
    DocumentRoot /var/www/html/ecommerce-api/public
    
    SSLEngine on
    SSLCertificateFile /etc/letsencrypt/live/votre-domaine.com/fullchain.pem
    SSLCertificateKeyFile /etc/letsencrypt/live/votre-domaine.com/privkey.pem
    
    # Force HTTPS
    Header always set Strict-Transport-Security "max-age=31536000"
</VirtualHost>
```

### Monitoring et maintenance

#### Logs à surveiller
```bash
# Logs Apache
tail -f /var/log/apache2/error.log

# Logs PHP
tail -f /var/log/php8.1-fpm.log

# Logs application (si configurés)
tail -f logs/app.log
```

#### Sauvegarde automatisée
```bash
#!/bin/bash
# backup.sh
DATE=$(date +%Y%m%d_%H%M%S)

# Sauvegarde base de données
mysqldump -u root -p ecommerce > backup_db_$DATE.sql

# Sauvegarde images
tar -czf backup_uploads_$DATE.tar.gz public/uploads/

# Nettoyage (garde 30 jours)
find /backup/ -name "backup_*" -mtime +30 -delete
```

## 🤝 Contribution

### Règles de contribution

1. **Fork** le projet
2. **Créez** une branche pour votre fonctionnalité (`git checkout -b feature/nouvelle-fonctionnalite`)  
3. **Commitez** vos changements (`git commit -am 'Ajout d'une nouvelle fonctionnalité'`)
4. **Poussez** vers la branche (`git push origin feature/nouvelle-fonctionnalite`)
5. **Ouvrez** une Pull Request

### Standards de code

#### PHP
- **PSR-12** pour le style de code
- **Type declarations** strictes (`declare(strict_types=1)`)
- **Docblocks** complets pour toutes les méthodes publiques
- **Gestion d'erreurs** robuste avec try-catch

#### Base de données
- **Nommage** en anglais (colonnes, tables)
- **Index** sur toutes les colonnes de recherche
- **Contraintes** d'intégrité référentielle

#### Sécurité
- **Validation** de toutes les entrées utilisateur
- **Sanitation** avant stockage
- **Échappement** lors de l'affichage
- **Tests** des failles communes

### Structure des commits

```
type(scope): description courte

Description plus longue si nécessaire.

- Point 1
- Point 2

Fixes #123
```

Types : `feat`, `fix`, `docs`, `style`, `refactor`, `test`, `chore`

## 📋 Roadmap

### Version 1.1 (À venir)
- [ ] **Authentification JWT** 
- [ ] **Gestion des catégories** de produits
- [ ] **Images multiples** par produit
- [ ] **Logs** d'audit détaillés
- [ ] **Cache Redis** optionnel

### Version 1.2 (Futur)
- [ ] **API de commandes**
- [ ] **Gestion des stocks** avancée
- [ ] **Notifications** webhook
- [ ] **Import/Export** CSV
- [ ] **Interface d'administration** web

### Version 2.0 (Long terme)
- [ ] **Microservices** architecture
- [ ] **GraphQL** endpoint
- [ ] **Elasticsearch** pour la recherche
- [ ] **Système de reviews** produits
- [ ] **Analytics** intégrés

## ❓ FAQ

### Questions techniques

**Q: Pourquoi pas de framework ?**  
R: Pour respecter les contraintes de l'exercice, démontrer la maîtrise du PHP natif, et obtenir des performances optimales sans dépendances.

**Q: Comment ajouter une nouvelle devise ?**  
R: Modifiez la validation dans `Product::setCurrency()` et ajoutez la devise dans le tableau des devises supportées.

**Q: Peut-on changer la structure de base de données ?**  
R: Oui, mais pensez à mettre à jour le modèle `Product.php` et les requêtes associées.

### Questions de déploiement

**Q: Comment migrer vers une nouvelle version ?**  
R: 1) Sauvegardez la base et les uploads, 2) Mettez à jour le code, 3) Lancez les migrations SQL si nécessaire.

**Q: L'API est-elle compatible avec les CDN ?**  
R: Oui, les headers de cache sont configurés. Pour les images, vous pouvez configurer un CDN qui pointe vers `/uploads/`.

## 📄 License

Ce projet est sous licence **MIT**. Voir le fichier [LICENSE](LICENSE) pour plus de détails.

```
MIT License

Copyright (c) 2024 E-commerce API

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
```

---

## 👥 Auteurs et remerciements

- **Développeur principal** : [Votre nom]
- **Architecture** : Design pattern MVC adapté pour API REST
- **Inspiration** : Meilleures pratiques de sécurité OWASP

### Remerciements particuliers

- Communauté PHP pour les standards PSR
- Équipes de sécurité pour les recommandations OWASP
- Contributeurs open source pour les bonnes pratiques

---

## 📞 Support et contact

- **Issues** : [GitHub Issues](https://github.com/votre-username/ecommerce-api/issues)
- **Documentation** : Ce README et commentaires dans le code
- **Email** : votre-email@exemple.com

---

<div align="center">

**⭐ Si ce projet vous aide, pensez à lui donner une étoile !**

[![GitHub stars](https://img.shields.io/github/stars/votre-username/ecommerce-api?style=social)](https://github.com/votre-username/ecommerce-api/stargazers)

</div>