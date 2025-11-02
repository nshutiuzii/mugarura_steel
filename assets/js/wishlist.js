/**
 * Wishlist Management Module
 * Mugarura Steel E-Commerce
 * Handles wishlist operations with localStorage
 */

const WishlistManager = {
  // Get wishlist from localStorage
  getWishlist() {
    const wishlistData = localStorage.getItem('wishlist');
    return wishlistData ? JSON.parse(wishlistData) : [];
  },

  // Save wishlist to localStorage
  saveWishlist(wishlist) {
    localStorage.setItem('wishlist', JSON.stringify(wishlist));
    this.updateWishlistCount();
    this.dispatchWishlistUpdate();
  },

  // Get product details from API
  async getProductDetails(productId) {
    try {
      const response = await fetch(`api/products/get.php?id=${productId}`);
      const data = await response.json();
      if (data.success && data.data) {
        return data.data;
      }
      return null;
    } catch (error) {
      console.error('Error fetching product details:', error);
      return null;
    }
  },

  // Check if product is in wishlist
  isInWishlist(productId) {
    const wishlist = this.getWishlist();
    return wishlist.some(item => item.id == productId);
  },

  // Add product to wishlist
  async addToWishlist(productId) {
    try {
      // Check if already in wishlist
      if (this.isInWishlist(productId)) {
        return { success: false, message: 'Product already in wishlist' };
      }

      // Get product details
      const product = await this.getProductDetails(productId);
      
      if (!product) {
        throw new Error('Product not found');
      }

      // Get current wishlist
      let wishlist = this.getWishlist();
      
      const primaryImage = product.images && product.images.length > 0 
        ? product.images[0].image_url 
        : (product.primary_image || 'https://via.placeholder.com/300');
      
      wishlist.push({
        id: product.id,
        title: product.title,
        price: product.price,
        compare_price: product.compare_price || null,
        image: primaryImage,
        sku: product.sku || '',
        brand: product.brand_name || '',
        category: product.category_name || '',
        addedAt: new Date().toISOString()
      });

      this.saveWishlist(wishlist);
      return { success: true, wishlist: wishlist };
    } catch (error) {
      console.error('Error adding to wishlist:', error);
      return { success: false, error: error.message };
    }
  },

  // Remove product from wishlist
  removeFromWishlist(productId) {
    let wishlist = this.getWishlist();
    wishlist = wishlist.filter(item => item.id != productId);
    this.saveWishlist(wishlist);
    return wishlist;
  },

  // Toggle product in wishlist
  async toggleWishlist(productId) {
    if (this.isInWishlist(productId)) {
      this.removeFromWishlist(productId);
      return { added: false };
    } else {
      const result = await this.addToWishlist(productId);
      return { added: result.success };
    }
  },

  // Get wishlist item count
  getWishlistItemCount() {
    const wishlist = this.getWishlist();
    return wishlist.length;
  },

  // Update wishlist count badge in header
  updateWishlistCount() {
    const count = this.getWishlistItemCount();
    document.querySelectorAll('.wishlist-count').forEach(function(badge) {
      badge.textContent = count;
      badge.style.display = count > 0 ? 'inline-block' : 'none';
    });

    // Update wishlist button icons
    document.querySelectorAll('.wishlist-btn').forEach(function(btn) {
      const productId = btn.getAttribute('data-product-id');
      if (productId) {
        const isInWishlist = WishlistManager.isInWishlist(productId);
        const icon = btn.querySelector('i, span');
        if (icon) {
          if (isInWishlist) {
            if (icon.tagName === 'I') {
              icon.classList.remove('far', 'fa-heart');
              icon.classList.add('fas', 'fa-heart');
            } else {
              icon.textContent = '♥';
              icon.style.color = 'red';
            }
            btn.classList.add('active');
          } else {
            if (icon.tagName === 'I') {
              icon.classList.remove('fas', 'fa-heart');
              icon.classList.add('far', 'fa-heart');
            } else {
              icon.textContent = '♡';
              icon.style.color = '';
            }
            btn.classList.remove('active');
          }
        }
      }
    });
  },

  // Dispatch wishlist update event
  dispatchWishlistUpdate() {
    window.dispatchEvent(new CustomEvent('wishlistUpdated', {
      detail: { wishlist: this.getWishlist() }
    }));
  },

  // Render wishlist item HTML
  renderWishlistItem(item) {
    const price = item.price || 0;
    const comparePrice = item.compare_price || null;
    
    return `
      <div class="col-6 col-md-4 col-lg-3">
        <div class="product-card card h-100 shadow-sm border-0">
          <div class="product-image-container position-relative overflow-hidden">
            <a href="product.html?id=${item.id}" class="text-decoration-none">
              <img src="${item.image}" alt="${item.title}" class="card-img-top product-image" loading="lazy">
            </a>
            <button class="btn btn-sm btn-danger position-absolute top-0 end-0 m-2 remove-from-wishlist" type="button" aria-label="Remove from wishlist" data-product-id="${item.id}">
              <i class="fas fa-times"></i>
            </button>
          </div>
          <div class="card-body d-flex flex-column">
            <h6 class="card-title product-title">
              <a href="product.html?id=${item.id}" class="text-dark text-decoration-none">${item.title}</a>
            </h6>
            <div class="product-meta mb-2 small text-muted">
              ${item.brand ? item.brand + ' • ' : ''}
              ${item.category || ''}
            </div>
            <div class="product-price mt-auto">
              ${comparePrice && comparePrice > price
                ? `<span class="h6 text-primary fw-bold">RWF ${price.toLocaleString()}</span>
                   <span class="text-muted text-decoration-line-through ms-2 small">RWF ${comparePrice.toLocaleString()}</span>`
                : `<span class="h6 text-primary fw-bold">RWF ${price.toLocaleString()}</span>`
              }
            </div>
            <button class="btn btn-primary btn-sm mt-2 add-to-cart-btn" type="button" data-product-id="${item.id}">
              Add to Cart
            </button>
          </div>
        </div>
      </div>
    `;
  }
};

// Export for use in other scripts
if (typeof window !== 'undefined') {
  window.WishlistManager = WishlistManager;
}


