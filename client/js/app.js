// filepath: ecommerce-api/client/js/app.js

/**
 * Client JavaScript pour l'API E-commerce
 * Gestion complète des produits avec interface moderne
 */

class ECommerceAPI {
    constructor() {
        this.apiUrl = 'http://localhost:8081/api';
        this.currentPage = 1;
        this.currentLimit = 12;
        this.currentFilters = {};
        this.currentProduct = null;
        this.viewMode = 'grid';
        
        this.init();
    }

    init() {
        this.loadProducts();
        this.setupEventListeners();
        this.setupModal();
        this.setupImageUpload();
    }

    setupEventListeners() {
        // Formulaire de produit
        document.getElementById('productForm').addEventListener('submit', (e) => {
            e.preventDefault();
            this.saveProduct();
        });

        // Recherche en temps réel
        const searchInput = document.getElementById('searchInput');
        let searchTimeout;
        searchInput.addEventListener('input', (e) => {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                this.searchProducts();
            }, 500);
        });

        // Filtres prix
        const priceInputs = document.querySelectorAll('#priceMin, #priceMax');
        priceInputs.forEach(input => {
            input.addEventListener('change', () => {
                this.filterProducts();
            });
        });

        // Fermeture des modals en cliquant à l'extérieur
        window.addEventListener('click', (e) => {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(modal => {
                if (e.target === modal) {
                    this.closeModal();
                    this.closeImageModal();
                }
            });
        });
    }

    setupModal() {
        // Gestion des modals avec ESC
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                this.closeModal();
                this.closeImageModal();
            }
        });
    }

    setupImageUpload() {
        const uploadArea = document.getElementById('uploadArea');
        const fileInput = document.getElementById('imageFile');

        // Drag & Drop
        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.classList.add('dragover');
        });

        uploadArea.addEventListener('dragleave', (e) => {
            e.preventDefault();
            uploadArea.classList.remove('dragover');
        });

        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.classList.remove('dragover');
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                this.handleImagePreview(files[0]);
                fileInput.files = files;
            }
        });

        // Clic sur la zone d'upload
        uploadArea.addEventListener('click', () => {
            fileInput.click();
        });

        // Changement de fichier
        fileInput.addEventListener('change', (e) => {
            if (e.target.files.length > 0) {
                this.handleImagePreview(e.target.files[0]);
            }
        });
    }

    handleImagePreview(file) {
        // Validation du fichier
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
        if (!allowedTypes.includes(file.type)) {
            this.showToast('Format de fichier non supporté', 'error');
            return;
        }

        if (file.size > 5 * 1024 * 1024) { // 5MB
            this.showToast('Le fichier est trop volumineux (max 5MB)', 'error');
            return;
        }

        // Prévisualisation
        const reader = new FileReader();
        reader.onload = (e) => {
            const preview = document.getElementById('imagePreview');
            const img = document.getElementById('previewImg');
            img.src = e.target.result;
            preview.style.display = 'block';
            document.getElementById('uploadArea').style.display = 'none';
        };
        reader.readAsDataURL(file);
    }

    // ===== API CALLS =====

    async loadProducts() {
        this.showLoading(true);
        
        try {
            const params = new URLSearchParams({
                page: this.currentPage,
                limit: this.currentLimit,
                ...this.currentFilters
            });

            const response = await fetch(`${this.apiUrl}/products?${params}`);
            const data = await response.json();

            if (data.success) {
                this.renderProducts(data.data);
                this.renderPagination(data.meta?.pagination);
                this.updateProductCount(data.meta?.pagination?.total || data.data.length);
            } else {
                this.showToast(data.error?.message || 'Erreur lors du chargement', 'error');
            }
        } catch (error) {
            console.error('Erreur API:', error);
            this.showToast('Erreur de connexion à l\'API', 'error');
        } finally {
            this.showLoading(false);
        }
    }

    async saveProduct() {
        const form = document.getElementById('productForm');
        const formData = new FormData(form);
        
        // Conversion du prix en centimes
        const price = parseFloat(formData.get('price')) * 100;
        
        const productData = {
            sku: formData.get('sku'),
            name: formData.get('name'),
            description: formData.get('description'),
            price_cents: Math.round(price),
            currency: formData.get('currency'),
            stock: parseInt(formData.get('stock'))
        };

        const submitBtn = document.getElementById('submitBtn');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enregistrement...';
        submitBtn.disabled = true;

        try {
            const url = this.currentProduct 
                ? `${this.apiUrl}/products/${this.currentProduct.id}`
                : `${this.apiUrl}/products`;
            
            const method = this.currentProduct ? 'PUT' : 'POST';

            const response = await fetch(url, {
                method: method,
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(productData)
            });

            const data = await response.json();

            if (data.success) {
                this.showToast(
                    this.currentProduct ? 'Produit modifié avec succès' : 'Produit créé avec succès', 
                    'success'
                );
                this.closeModal();
                this.loadProducts();
            } else {
                this.showToast(data.error?.message || 'Erreur lors de l\'enregistrement', 'error');
            }
        } catch (error) {
            console.error('Erreur API:', error);
            this.showToast('Erreur de connexion à l\'API', 'error');
        } finally {
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }
    }

    async deleteProduct(id, name) {
        if (!confirm(`Êtes-vous sûr de vouloir supprimer "${name}" ?`)) {
            return;
        }

        try {
            const response = await fetch(`${this.apiUrl}/products/${id}`, {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json'
                }
            });

            const data = await response.json();

            if (data.success) {
                this.showToast('Produit supprimé avec succès', 'success');
                this.loadProducts();
            } else {
                this.showToast(data.error?.message || 'Erreur lors de la suppression', 'error');
            }
        } catch (error) {
            console.error('Erreur API:', error);
            this.showToast('Erreur de connexion à l\'API', 'error');
        }
    }

    async uploadImage() {
        if (!this.currentProduct) return;

        const fileInput = document.getElementById('imageFile');
        if (!fileInput.files.length) {
            this.showToast('Veuillez sélectionner une image', 'warning');
            return;
        }

        const formData = new FormData();
        formData.append('image', fileInput.files[0]);

        const uploadBtn = document.getElementById('uploadBtn');
        const originalText = uploadBtn.innerHTML;
        uploadBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Upload...';
        uploadBtn.disabled = true;

        try {
            const response = await fetch(`${this.apiUrl}/products/${this.currentProduct.id}/image`, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json'
                },
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                this.showToast('Image uploadée avec succès', 'success');
                this.closeImageModal();
                this.loadProducts();
            } else {
                this.showToast(data.error?.message || 'Erreur lors de l\'upload', 'error');
            }
        } catch (error) {
            console.error('Erreur API:', error);
            this.showToast('Erreur de connexion à l\'API', 'error');
        } finally {
            uploadBtn.innerHTML = originalText;
            uploadBtn.disabled = false;
        }
    }

    // ===== UI RENDERING =====

    renderProducts(products) {
        const container = document.getElementById('productsList');
        const noProducts = document.getElementById('noProducts');

        if (!products || products.length === 0) {
            container.innerHTML = '';
            noProducts.style.display = 'block';
            return;
        }

        noProducts.style.display = 'none';
        container.className = this.viewMode === 'grid' ? 'products-grid' : 'products-list';

        container.innerHTML = products.map(product => this.renderProductCard(product)).join('');
    }

    renderProductCard(product) {
        const stockClass = product.stock > 10 ? 'stock-available' : 
                          product.stock > 0 ? 'stock-low' : 'stock-out';
        
        const stockText = product.stock > 0 ? `${product.stock} en stock` : 'Rupture de stock';
        
        return `
            <div class="product-card" data-id="${product.id}">
                <div class="product-image ${product.image_url ? '' : 'no-image'}">
                    ${product.image_url ? 
                        `<img src="http://localhost:8081${product.image_url}" alt="${product.name}">` :
                        `<i class="fas fa-image"></i>`
                    }
                    <button class="image-upload-btn" onclick="api.showImageModal(${product.id})" title="Changer l'image">
                        <i class="fas fa-camera"></i>
                    </button>
                </div>
                <div class="product-info">
                    <div class="product-sku">${product.sku}</div>
                    <h3 class="product-title">${product.name}</h3>
                    <p class="product-description">${product.description || ''}</p>
                    <div class="product-price">${product.price_formatted || this.formatPrice(product.price_cents, product.currency)}</div>
                    <div class="product-stock ${stockClass}">
                        <i class="fas ${product.stock > 0 ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i>
                        ${stockText}
                    </div>
                    <div class="product-actions">
                        <button class="btn btn-primary btn-sm" onclick="api.editProduct(${product.id})">
                            <i class="fas fa-edit"></i> Modifier
                        </button>
                        <button class="btn btn-danger btn-sm" onclick="api.deleteProduct(${product.id}, '${product.name}')">
                            <i class="fas fa-trash"></i> Supprimer
                        </button>
                    </div>
                </div>
            </div>
        `;
    }

    renderPagination(pagination) {
        const container = document.getElementById('pagination');
        
        if (!pagination || pagination.total_pages <= 1) {
            container.style.display = 'none';
            return;
        }

        container.style.display = 'flex';
        
        let paginationHTML = '';
        
        // Bouton précédent
        paginationHTML += `
            <button onclick="api.changePage(${pagination.current_page - 1})" 
                    ${pagination.has_prev ? '' : 'disabled'}>
                <i class="fas fa-chevron-left"></i>
            </button>
        `;
        
        // Numéros de page
        const startPage = Math.max(1, pagination.current_page - 2);
        const endPage = Math.min(pagination.total_pages, pagination.current_page + 2);
        
        if (startPage > 1) {
            paginationHTML += `<button onclick="api.changePage(1)">1</button>`;
            if (startPage > 2) {
                paginationHTML += `<span>...</span>`;
            }
        }
        
        for (let i = startPage; i <= endPage; i++) {
            paginationHTML += `
                <button onclick="api.changePage(${i})" 
                        ${i === pagination.current_page ? 'class="active"' : ''}>
                    ${i}
                </button>
            `;
        }
        
        if (endPage < pagination.total_pages) {
            if (endPage < pagination.total_pages - 1) {
                paginationHTML += `<span>...</span>`;
            }
            paginationHTML += `<button onclick="api.changePage(${pagination.total_pages})">${pagination.total_pages}</button>`;
        }
        
        // Bouton suivant
        paginationHTML += `
            <button onclick="api.changePage(${pagination.current_page + 1})" 
                    ${pagination.has_next ? '' : 'disabled'}>
                <i class="fas fa-chevron-right"></i>
            </button>
        `;
        
        container.innerHTML = paginationHTML;
    }

    // ===== MODAL MANAGEMENT =====

    showCreateModal() {
        this.currentProduct = null;
        document.getElementById('modalTitle').innerHTML = '<i class="fas fa-plus"></i> Nouveau Produit';
        document.getElementById('submitBtn').innerHTML = '<i class="fas fa-save"></i> Créer';
        
        // Reset form
        const form = document.getElementById('productForm');
        form.reset();
        
        this.showModal();
    }

    async editProduct(id) {
        try {
            const response = await fetch(`${this.apiUrl}/products/${id}`);
            const data = await response.json();

            if (data.success) {
                this.currentProduct = data.data;
                this.populateForm(data.data);
                document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit"></i> Modifier le produit';
                document.getElementById('submitBtn').innerHTML = '<i class="fas fa-save"></i> Modifier';
                this.showModal();
            } else {
                this.showToast(data.error?.message || 'Erreur lors du chargement', 'error');
            }
        } catch (error) {
            console.error('Erreur API:', error);
            this.showToast('Erreur de connexion à l\'API', 'error');
        }
    }

    populateForm(product) {
        document.getElementById('sku').value = product.sku;
        document.getElementById('name').value = product.name;
        document.getElementById('description').value = product.description || '';
        document.getElementById('price').value = (product.price_cents / 100).toFixed(2);
        document.getElementById('currency').value = product.currency;
        document.getElementById('stock').value = product.stock;
    }

    showModal() {
        const modal = document.getElementById('productModal');
        modal.classList.add('show');
        document.body.style.overflow = 'hidden';
    }

    closeModal() {
        const modal = document.getElementById('productModal');
        modal.classList.remove('show');
        document.body.style.overflow = '';
        this.currentProduct = null;
    }

    showImageModal(productId) {
        this.currentProduct = { id: productId };
        
        // Reset image modal
        document.getElementById('imagePreview').style.display = 'none';
        document.getElementById('uploadArea').style.display = 'block';
        document.getElementById('imageFile').value = '';
        document.getElementById('previewImg').src = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';
        
        const modal = document.getElementById('imageModal');
        modal.classList.add('show');
        document.body.style.overflow = 'hidden';
    }

    closeImageModal() {
        const modal = document.getElementById('imageModal');
        modal.classList.remove('show');
        document.body.style.overflow = '';
        this.currentProduct = null;
    }

    // ===== SEARCH & FILTERS =====

    searchProducts() {
        const searchValue = document.getElementById('searchInput').value.trim();
        this.currentFilters.search = searchValue || undefined;
        this.currentPage = 1;
        this.loadProducts();
    }

    filterProducts() {
        const priceMin = document.getElementById('priceMin').value;
        const priceMax = document.getElementById('priceMax').value;
        
        this.currentFilters.price_min = priceMin ? parseInt(priceMin) * 100 : undefined;
        this.currentFilters.price_max = priceMax ? parseInt(priceMax) * 100 : undefined;
        
        this.currentPage = 1;
        this.loadProducts();
    }

    clearFilters() {
        document.getElementById('searchInput').value = '';
        document.getElementById('priceMin').value = '';
        document.getElementById('priceMax').value = '';
        
        this.currentFilters = {};
        this.currentPage = 1;
        this.loadProducts();
    }

    changePage(page) {
        this.currentPage = page;
        this.loadProducts();
    }

    setViewMode(mode) {
        this.viewMode = mode;
        
        // Update buttons
        document.querySelectorAll('.view-btn').forEach(btn => {
            btn.classList.remove('active');
        });
        document.querySelector(`[data-view="${mode}"]`).classList.add('active');
        
        // Re-render products
        this.renderProducts(this.lastProducts || []);
    }

    refreshProducts() {
        this.loadProducts();
        this.showToast('Liste actualisée', 'success');
    }

    // ===== UTILITIES =====

    formatPrice(priceCents, currency = 'EUR') {
        return new Intl.NumberFormat('fr-FR', {
            style: 'currency',
            currency: currency
        }).format(priceCents / 100);
    }

    updateProductCount(count) {
        document.getElementById('productCount').textContent = count;
    }

    showLoading(show) {
        const spinner = document.getElementById('loadingSpinner');
        const productsList = document.getElementById('productsList');
        
        spinner.style.display = show ? 'block' : 'none';
        productsList.style.display = show ? 'none' : '';
    }

    showToast(message, type = 'success') {
        const container = document.getElementById('toastContainer');
        const toast = document.createElement('div');
        
        const icons = {
            success: 'fa-check-circle',
            error: 'fa-exclamation-circle',
            warning: 'fa-exclamation-triangle'
        };
        
        toast.className = `toast ${type}`;
        toast.innerHTML = `
            <i class="fas ${icons[type]}"></i>
            <span>${message}</span>
        `;
        
        container.appendChild(toast);
        
        // Auto-remove after 4 seconds
        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateX(100%)';
            setTimeout(() => {
                if (toast.parentNode) {
                    toast.parentNode.removeChild(toast);
                }
            }, 300);
        }, 4000);
    }
}

// Initialize API client when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.api = new ECommerceAPI();
});

// Global functions for onclick handlers
window.showCreateModal = () => window.api.showCreateModal();
window.refreshProducts = () => window.api.refreshProducts();
window.searchProducts = () => window.api.searchProducts();
window.filterProducts = () => window.api.filterProducts();
window.clearFilters = () => window.api.clearFilters();
window.setViewMode = (mode) => window.api.setViewMode(mode);
window.closeModal = () => window.api.closeModal();
window.closeImageModal = () => window.api.closeImageModal();
window.uploadImage = () => window.api.uploadImage();