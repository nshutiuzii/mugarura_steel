/**
 * Mugarura Steel E-Commerce - Main JavaScript
 * 
 * Lightweight JavaScript for interactive features.
 * Uses Bootstrap 5 components for modals, dropdowns, carousel.
 * 
 * Replace placeholder functionality with your backend API calls.
 */

(function() {
  'use strict';

  // ============================================
  // Initialize on DOM ready
  // ============================================
  document.addEventListener('DOMContentLoaded', function() {
    initCarousel();
    initLazyLoading();
    
    // Wait a bit for cart.js and wishlist.js to load
    setTimeout(function() {
      initCartFunctionality();
      initWishlistFunctionality();
      
      // Render cart page if on cart page
      if (document.getElementById('cartItems')) {
        renderCartPage();
      }
      
      // Render wishlist page if on account page
      if (document.getElementById('wishlistItems')) {
        renderWishlistPage();
      }
    }, 100);
    
    initProductGallery();
    initQuantitySelectors();
    initFormValidation();
    initPriceRangeSlider();
  });

  // ============================================
  // Hero Carousel Initialization
  // ============================================
  function initCarousel() {
    const carouselElement = document.querySelector('#heroCarousel');
    if (carouselElement) {
      // Bootstrap carousel auto-initializes, but we can add custom behavior
      const carousel = new bootstrap.Carousel(carouselElement, {
        interval: 5000, // 5 seconds
        wrap: true,
        keyboard: true
      });

      // Pause carousel on hover
      carouselElement.addEventListener('mouseenter', function() {
        carousel.pause();
      });

      carouselElement.addEventListener('mouseleave', function() {
        carousel.cycle();
      });
    }
  }

  // ============================================
  // Lazy Loading Images (Native loading="lazy" fallback)
  // ============================================
  function initLazyLoading() {
    // Native lazy loading is handled by HTML loading="lazy" attribute
    // This is a fallback for older browsers
    if ('IntersectionObserver' in window) {
      const imageObserver = new IntersectionObserver(function(entries, observer) {
        entries.forEach(function(entry) {
          if (entry.isIntersecting) {
            const img = entry.target;
            if (img.dataset.src) {
              img.src = img.dataset.src;
              img.removeAttribute('data-src');
              observer.unobserve(img);
            }
          }
        });
      });

      document.querySelectorAll('img[data-src]').forEach(function(img) {
        imageObserver.observe(img);
      });
    }
  }

  // ============================================
  // Cart Functionality (Using CartManager)
  // ============================================
  function initCartFunctionality() {
    // Wait for CartManager to be available
    if (typeof CartManager === 'undefined') {
      console.error('CartManager not loaded');
      return;
    }

    // Add to cart buttons
    document.querySelectorAll('.add-to-cart-btn').forEach(function(btn) {
      btn.addEventListener('click', async function(e) {
        e.preventDefault();
        const productId = btn.getAttribute('data-product-id');
        if (productId) {
          // Get quantity if available (from product page)
          const quantityInput = document.getElementById('quantity');
          const quantity = quantityInput ? parseInt(quantityInput.value) || 1 : 1;
          
          // Disable button during operation
          const originalText = btn.innerHTML;
          btn.disabled = true;
          btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Adding...';
          
          const result = await CartManager.addToCart(productId, quantity);
          
          if (result.success) {
            showCartNotification('Item added to cart!');
          } else {
            showCartNotification('Failed to add item: ' + (result.error || 'Unknown error'), 'error');
          }
          
          // Re-enable button
          btn.disabled = false;
          btn.innerHTML = originalText;
        }
      });
    });

    // Remove from cart buttons
    document.querySelectorAll('.remove-from-cart').forEach(function(btn) {
      btn.addEventListener('click', function(e) {
        e.preventDefault();
        const productId = btn.getAttribute('data-product-id');
        if (productId && typeof CartManager !== 'undefined') {
          CartManager.removeFromCart(productId);
          // If on cart page, reload cart display
          if (document.getElementById('cartItems')) {
            renderCartPage();
          } else {
            // Update cart count
            CartManager.updateCartCount();
          }
        }
      });
    });

    // Update quantity in cart
    document.querySelectorAll('.cart-quantity').forEach(function(input) {
      input.addEventListener('change', function() {
        const productId = input.getAttribute('data-product-id');
        const quantity = parseInt(input.value);
        if (productId && quantity > 0 && typeof CartManager !== 'undefined') {
          CartManager.updateQuantity(productId, quantity);
          // If on cart page, update totals
          if (document.getElementById('cartItems')) {
            updateCartPageTotals();
          }
        }
      });
    });

    // Quantity plus/minus buttons for cart
    document.querySelectorAll('.quantity-btn-plus').forEach(function(btn) {
      btn.addEventListener('click', function() {
        const productId = btn.getAttribute('data-product-id');
        const input = btn.previousElementSibling;
        if (input && productId) {
          let value = parseInt(input.value) || 1;
          value++;
          input.value = value;
          input.dispatchEvent(new Event('change'));
        }
      });
    });

    document.querySelectorAll('.quantity-btn-minus').forEach(function(btn) {
      btn.addEventListener('click', function() {
        const productId = btn.getAttribute('data-product-id');
        const input = btn.nextElementSibling;
        if (input && productId) {
          let value = parseInt(input.value) || 1;
          if (value > 1) {
            value--;
            input.value = value;
            input.dispatchEvent(new Event('change'));
          }
        }
      });
    });

    // Update cart count on load
    CartManager.updateCartCount();
  }

  // ============================================
  // Wishlist Functionality
  // ============================================
  function initWishlistFunctionality() {
    if (typeof WishlistManager === 'undefined') {
      console.error('WishlistManager not loaded');
      return;
    }

    // Wishlist buttons (all types)
    document.querySelectorAll('.wishlist-btn, [data-wishlist-btn]').forEach(function(btn) {
      btn.addEventListener('click', async function(e) {
        e.preventDefault();
        const productId = btn.getAttribute('data-product-id');
        if (productId) {
          const result = await WishlistManager.toggleWishlist(productId);
          if (result.added) {
            showCartNotification('Added to wishlist!', 'success');
          } else {
            showCartNotification('Removed from wishlist', 'info');
          }
          WishlistManager.updateWishlistCount();
        }
      });
    });

    // Remove from wishlist buttons
    document.querySelectorAll('.remove-from-wishlist').forEach(function(btn) {
      btn.addEventListener('click', function(e) {
        e.preventDefault();
        const productId = btn.getAttribute('data-product-id');
        if (productId) {
          WishlistManager.removeFromWishlist(productId);
          // If on wishlist page, reload display
          if (document.getElementById('wishlistItems')) {
            renderWishlistPage();
          }
          WishlistManager.updateWishlistCount();
        }
      });
    });

    // Update wishlist count on load
    WishlistManager.updateWishlistCount();

    // Update wishlist button states
    document.querySelectorAll('.wishlist-btn, [data-wishlist-btn]').forEach(function(btn) {
      const productId = btn.getAttribute('data-product-id');
      if (productId && WishlistManager.isInWishlist(productId)) {
        const icon = btn.querySelector('i, span');
        if (icon) {
          if (icon.tagName === 'I') {
            icon.classList.remove('far', 'fa-heart');
            icon.classList.add('fas', 'fa-heart');
          } else {
            icon.textContent = '♥';
            icon.style.color = 'red';
          }
        }
        btn.classList.add('active');
      }
    });
  }

  function showCartNotification(message, type = 'success') {
    const alertClass = type === 'error' ? 'alert-danger' : type === 'info' ? 'alert-info' : 'alert-success';
    const notification = document.createElement('div');
    notification.className = `alert ${alertClass} position-fixed top-0 start-50 translate-middle-x mt-3`;
    notification.style.zIndex = '9999';
    notification.textContent = message;
    notification.setAttribute('role', 'alert');
    document.body.appendChild(notification);
    
    setTimeout(function() {
      notification.classList.add('fade');
      setTimeout(function() {
        notification.remove();
      }, 300);
    }, 2000);
  }

  // Render cart page (called from cart.html)
  function renderCartPage() {
    if (typeof CartManager === 'undefined') return;
    
    const cart = CartManager.getCart();
    const cartItemsContainer = document.getElementById('cartItems');
    const emptyCartMessage = document.getElementById('emptyCart');
    const continueShopping = document.getElementById('continueShopping');
    
    if (!cartItemsContainer) return;
    
    if (cart.length === 0) {
      cartItemsContainer.style.display = 'none';
      if (emptyCartMessage) emptyCartMessage.style.display = 'block';
      if (continueShopping) continueShopping.style.display = 'none';
      updateCartPageTotals();
      return;
    }
    
    if (emptyCartMessage) emptyCartMessage.style.display = 'none';
    cartItemsContainer.style.display = 'block';
    if (continueShopping) continueShopping.style.display = 'block';
    
    // Render cart items
    cartItemsContainer.innerHTML = cart.map(item => CartManager.renderCartItem(item)).join('');
    
    // Re-attach event listeners
    initCartFunctionality();
    
    // Update totals
    updateCartPageTotals();
  }

  function updateCartPageTotals() {
    if (typeof CartManager === 'undefined') return;
    
    const totals = CartManager.calculateTotals();
    
    const subtotalEl = document.querySelector('.cart-subtotal');
    const taxEl = document.querySelector('.cart-tax');
    const shippingEl = document.querySelector('.cart-shipping');
    const totalEl = document.querySelector('.cart-total');
    
    if (subtotalEl) subtotalEl.textContent = 'RWF ' + Math.round(totals.subtotal).toLocaleString('en-US');
    if (taxEl) taxEl.textContent = 'RWF ' + Math.round(totals.tax).toLocaleString('en-US');
    if (shippingEl) shippingEl.textContent = totals.shipping === 0 ? 'Free' : 'RWF ' + totals.shipping.toLocaleString('en-US');
    if (totalEl) totalEl.textContent = 'RWF ' + Math.round(totals.total).toLocaleString('en-US');
  }

  // Render wishlist page (called from account.html)
  function renderWishlistPage() {
    if (typeof WishlistManager === 'undefined') return;
    
    const wishlist = WishlistManager.getWishlist();
    const wishlistContainer = document.getElementById('wishlistItems');
    
    if (!wishlistContainer) return;
    
    if (wishlist.length === 0) {
      wishlistContainer.innerHTML = '<div class="col-12 text-center py-5"><p class="text-muted">Your wishlist is empty</p></div>';
      return;
    }
    
    // Render wishlist items
    wishlistContainer.innerHTML = wishlist.map(item => WishlistManager.renderWishlistItem(item)).join('');
    
    // Re-attach event listeners
    initWishlistFunctionality();
    initCartFunctionality(); // For add to cart buttons from wishlist
  }

  // ============================================
  // Product Gallery Thumbnail Switching
  // ============================================
  function initProductGallery() {
    const thumbnails = document.querySelectorAll('.product-gallery-thumbnails img');
    const mainImage = document.querySelector('.product-gallery-main img');
    
    if (thumbnails.length && mainImage) {
      thumbnails.forEach(function(thumb) {
        thumb.addEventListener('click', function() {
          // Remove active class from all thumbnails
          thumbnails.forEach(function(t) {
            t.classList.remove('active');
          });
          
          // Add active class to clicked thumbnail
          thumb.classList.add('active');
          
          // Update main image
          mainImage.src = thumb.src.replace('thumb', 'main'); // Adjust based on your image naming
          mainImage.alt = thumb.alt;
        });
      });
    }
  }

  // ============================================
  // Quantity Selectors
  // ============================================
  function initQuantitySelectors() {
    document.querySelectorAll('.quantity-btn-minus').forEach(function(btn) {
      btn.addEventListener('click', function() {
        const input = btn.nextElementSibling;
        let value = parseInt(input.value) || 1;
        if (value > 1) {
          value--;
          input.value = value;
          // Trigger change event for cart updates
          input.dispatchEvent(new Event('change'));
        }
      });
    });

    document.querySelectorAll('.quantity-btn-plus').forEach(function(btn) {
      btn.addEventListener('click', function() {
        const input = btn.previousElementSibling;
        let value = parseInt(input.value) || 1;
        value++;
        input.value = value;
        // Trigger change event for cart updates
        input.dispatchEvent(new Event('change'));
      });
    });
  }

  // ============================================
  // Form Validation
  // ============================================
  function initFormValidation() {
    const forms = document.querySelectorAll('.needs-validation');
    
    forms.forEach(function(form) {
      form.addEventListener('submit', function(event) {
        if (!form.checkValidity()) {
          event.preventDefault();
          event.stopPropagation();
        }
        
        form.classList.add('was-validated');
      }, false);
    });
  }

  // ============================================
  // Price Range Slider
  // ============================================
  function initPriceRangeSlider() {
    const priceSlider = document.getElementById('priceRange');
    const priceDisplay = document.getElementById('priceDisplay');
    
    if (priceSlider && priceDisplay) {
      priceSlider.addEventListener('input', function() {
        const maxPrice = this.value;
        priceDisplay.textContent = 'RWF 0 - RWF ' + parseInt(maxPrice).toLocaleString('en-US');
        // TODO: Filter products based on price range
        // This should trigger a product list update via your backend/API
      });
    }
  }

  // ============================================
  // Search Enhancement
  // ============================================
  const searchInput = document.getElementById('search-input');
  if (searchInput) {
    // Debounce search suggestions (if implementing autocomplete)
    let searchTimeout;
    searchInput.addEventListener('input', function() {
      clearTimeout(searchTimeout);
      // TODO: Implement search suggestions/autocomplete
      // searchTimeout = setTimeout(function() {
      //   fetchSearchSuggestions(searchInput.value);
      // }, 300);
    });
  }

  // ============================================
  // Smooth Scroll (for anchor links)
  // ============================================
  document.querySelectorAll('a[href^="#"]').forEach(function(anchor) {
    anchor.addEventListener('click', function(e) {
      const href = this.getAttribute('href');
      if (href !== '#' && document.querySelector(href)) {
        e.preventDefault();
        document.querySelector(href).scrollIntoView({
          behavior: 'smooth',
          block: 'start'
        });
      }
    });
  });

  // ============================================
  // Mobile Menu Enhancement
  // ============================================
  // Close mobile menu when clicking outside
  document.addEventListener('click', function(event) {
    const navbar = document.querySelector('.navbar-collapse');
    const toggler = document.querySelector('.navbar-toggler');
    
    if (navbar && navbar.classList.contains('show')) {
      if (!navbar.contains(event.target) && !toggler.contains(event.target)) {
        const bsCollapse = bootstrap.Collapse.getInstance(navbar);
        if (bsCollapse) {
          bsCollapse.hide();
        }
      }
    }
  });

})();

/**
 * Example product data structure for templating:
 * 
 * const products = [
 *   {
 *     id: 1,
 *     title: "Wireless Bluetooth Headphones",
 *     description: "High-quality wireless headphones with noise cancellation",
 *     price: 79.99,
 *     originalPrice: 99.99,
 *     image: "/assets/img/products/headphones-1.jpg",
 *     images: [
 *       "/assets/img/products/headphones-1.jpg",
 *       "/assets/img/products/headphones-2.jpg"
 *     ],
 *     rating: 4.5,
 *     reviews: 234,
 *     badge: "Sale",
 *     inStock: true,
 *     category: "electronics-audio",
 *     brand: "AudioTech"
 *   }
 * ];
 * 
 * Replace placeholder data with API calls to your backend.
 */

