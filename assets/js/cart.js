/**
 * Cart Management Module
 * Mugarura Steel E-Commerce
 * Handles cart operations with localStorage and API integration
 */

const CartManager = {
  // Get cart from localStorage
  getCart() {
    const cartData = localStorage.getItem('cart');
    return cartData ? JSON.parse(cartData) : [];
  },

  // Save cart to localStorage
  saveCart(cart) {
    localStorage.setItem('cart', JSON.stringify(cart));
    this.updateCartCount();
    this.dispatchCartUpdate();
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

  // Add product to cart
  async addToCart(productId, quantity = 1) {
    try {
      // Get product details
      const product = await this.getProductDetails(productId);
      
      if (!product) {
        throw new Error('Product not found');
      }

      // Get current cart
      let cart = this.getCart();
      
      // Check if product already exists in cart
      const existingItemIndex = cart.findIndex(item => item.id == productId);
      
      if (existingItemIndex > -1) {
        // Update quantity
        cart[existingItemIndex].quantity += quantity;
      } else {
        // Add new item
        const primaryImage = product.images && product.images.length > 0 
          ? product.images[0].image_url 
          : (product.primary_image || 'https://via.placeholder.com/300');
        
        cart.push({
          id: product.id,
          title: product.title,
          price: product.price,
          compare_price: product.compare_price || null,
          image: primaryImage,
          quantity: quantity,
          sku: product.sku || '',
          brand: product.brand_name || '',
          category: product.category_name || ''
        });
      }

      this.saveCart(cart);
      return { success: true, cart: cart };
    } catch (error) {
      console.error('Error adding to cart:', error);
      return { success: false, error: error.message };
    }
  },

  // Remove product from cart
  removeFromCart(productId) {
    let cart = this.getCart();
    cart = cart.filter(item => item.id != productId);
    this.saveCart(cart);
    return cart;
  },

  // Update product quantity in cart
  updateQuantity(productId, quantity) {
    if (quantity <= 0) {
      return this.removeFromCart(productId);
    }

    let cart = this.getCart();
    const item = cart.find(item => item.id == productId);
    
    if (item) {
      item.quantity = quantity;
      this.saveCart(cart);
    }
    
    return cart;
  },

  // Clear cart
  clearCart() {
    localStorage.removeItem('cart');
    this.updateCartCount();
    this.dispatchCartUpdate();
  },

  // Get cart total
  getCartTotal() {
    const cart = this.getCart();
    return cart.reduce((total, item) => {
      return total + (item.price * item.quantity);
    }, 0);
  },

  // Get cart item count
  getCartItemCount() {
    const cart = this.getCart();
    return cart.reduce((count, item) => count + item.quantity, 0);
  },

  // Update cart count badge in header
  updateCartCount() {
    const count = this.getCartItemCount();
    document.querySelectorAll('.cart-count').forEach(function(badge) {
      badge.textContent = count;
      badge.style.display = count > 0 ? 'inline-block' : 'none';
    });
  },

  // Dispatch cart update event
  dispatchCartUpdate() {
    window.dispatchEvent(new CustomEvent('cartUpdated', {
      detail: { cart: this.getCart() }
    }));
  },

  // Render cart item HTML
  renderCartItem(item) {
    const price = parseFloat(item.price) || 0;
    const comparePrice = item.compare_price ? parseFloat(item.compare_price) : null;
    const quantity = parseInt(item.quantity) || 1;
    const subtotal = Math.round(price * quantity);
    
    return `
      <div class="cart-item card mb-3" data-product-id="${item.id}">
        <div class="card-body">
          <div class="row align-items-center">
            <div class="col-12 col-md-2 mb-3 mb-md-0">
              <img src="${item.image || 'https://via.placeholder.com/300'}" alt="${item.title || 'Product'}" class="cart-item-image img-fluid rounded" style="max-height: 100px; object-fit: cover; width: 100%;">
            </div>
            <div class="col-12 col-md-5 mb-3 mb-md-0">
              <h5 class="mb-1">
                <a href="product.html?id=${item.id}" class="text-decoration-none">${item.title || 'Product'}</a>
              </h5>
              <p class="text-muted small mb-1">
                ${item.brand ? item.brand + ' • ' : ''}
                ${item.category || ''}
              </p>
              <small class="text-success">In Stock</small>
            </div>
            <div class="col-12 col-md-2 mb-3 mb-md-0 text-center">
              <label for="qty-${item.id}" class="form-label small mb-1">Quantity</label>
              <div class="quantity-selector d-inline-flex align-items-center">
                <button class="quantity-btn-minus btn btn-sm btn-outline-secondary" type="button" aria-label="Decrease quantity" data-product-id="${item.id}">−</button>
                <input 
                  type="number" 
                  id="qty-${item.id}" 
                  class="form-control text-center cart-quantity" 
                  value="${quantity}" 
                  min="1" 
                  max="100"
                  data-product-id="${item.id}"
                  style="width: 60px;"
                >
                <button class="quantity-btn-plus btn btn-sm btn-outline-secondary" type="button" aria-label="Increase quantity" data-product-id="${item.id}">+</button>
              </div>
            </div>
            <div class="col-12 col-md-2 mb-3 mb-md-0 text-center">
              <div class="fw-bold">RWF ${subtotal.toLocaleString('en-US')}</div>
              ${comparePrice && comparePrice > price ? `<small class="text-muted text-decoration-line-through d-block">RWF ${comparePrice.toLocaleString('en-US')}</small>` : ''}
              ${comparePrice && comparePrice > price ? `<small class="text-success d-block">RWF ${Math.round(price).toLocaleString('en-US')} each</small>` : ''}
            </div>
            <div class="col-12 col-md-1 text-center text-md-end">
              <button class="btn btn-link text-danger remove-from-cart" type="button" data-product-id="${item.id}" aria-label="Remove item" style="font-size: 1.2rem;">
                <span>✕</span>
              </button>
            </div>
          </div>
        </div>
      </div>
    `;
  },

  // Calculate cart totals
  calculateTotals() {
    const cart = this.getCart();
    const subtotal = this.getCartTotal();
    const tax = subtotal * 0.07; // 7% tax
    const shipping = subtotal > 50000 ? 0 : 7790; // Free shipping over RWF 50,000
    const total = subtotal + tax + shipping;

    return {
      subtotal: Math.round(subtotal * 100) / 100,
      tax: Math.round(tax * 100) / 100,
      shipping,
      total: Math.round(total * 100) / 100,
      itemCount: this.getCartItemCount()
    };
  }
};

// Export for use in other scripts
if (typeof window !== 'undefined') {
  window.CartManager = CartManager;
}

