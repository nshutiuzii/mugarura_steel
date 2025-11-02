/**
 * Product Display Functions
 * Mugarura Steel E-Commerce
 */

// Render product card HTML
function renderProductCard(product) {
  // Get actual product image from database
  let primaryImage = '';
  if (product.primary_image) {
    primaryImage = product.primary_image.startsWith('http') ? product.primary_image : product.primary_image;
  } else if (product.images && product.images.length > 0 && product.images[0].image_url) {
    primaryImage = product.images[0].image_url.startsWith('http') ? product.images[0].image_url : product.images[0].image_url;
  } else {
    // Fallback placeholder
    primaryImage = 'https://via.placeholder.com/300/cccccc/999999?text=No+Image';
  }
  const discount = product.compare_price && product.compare_price > product.price 
    ? Math.round((1 - product.price / product.compare_price) * 100) 
    : null;
  
  // Stock status
  const stockStatus = product.stock_quantity > 0 
    ? '<span class="stock-status in-stock position-absolute top-0 start-0 m-2"><i class="fas fa-check-circle"></i> In Stock</span>'
    : '<span class="stock-status out-of-stock position-absolute top-0 start-0 m-2"><i class="fas fa-times-circle"></i> Out of Stock</span>';
  
  // Badge - check product badge first, then discount, then featured
  let badge = '';
  if (product.product_badge) {
    const badgeConfig = {
      'trending': { text: '🔥 Trending', class: 'bg-danger' },
      'recommended': { text: '⭐ Recommended', class: 'bg-success' },
      'bestselling': { text: '🏆 Best Selling', class: 'bg-warning' }
    };
    const badgeInfo = badgeConfig[product.product_badge];
    if (badgeInfo) {
      badge = `<span class="badge ${badgeInfo.class} position-absolute top-0 end-0 m-2">${badgeInfo.text}</span>`;
    }
  } else if (discount && discount >= 15) {
    badge = `<span class="badge bg-danger position-absolute top-0 end-0 m-2">${discount}% OFF</span>`;
  } else if (product.featured) {
    badge = '<span class="badge bg-success position-absolute top-0 end-0 m-2">NEW</span>';
  }
  
  // Rating stars
  const rating = Math.round(product.rating || 0);
  const fullStars = '★'.repeat(rating);
  const emptyStars = '★'.repeat(5 - rating);
  
  // Price display
  const priceRWF = Math.round(product.price);
  const comparePriceRWF = product.compare_price ? Math.round(product.compare_price) : null;
  
  const priceHTML = comparePriceRWF && comparePriceRWF > priceRWF
    ? `<span class="h5 text-primary fw-bold" data-original-rwf="${priceRWF}">RWF ${priceRWF.toLocaleString()}</span>
       <span class="text-muted text-decoration-line-through ms-2" data-original-rwf="${comparePriceRWF}">RWF ${comparePriceRWF.toLocaleString()}</span>
       <span class="badge bg-success ms-2">Save ${discount}%</span>`
    : `<span class="h5 text-primary fw-bold" data-original-rwf="${priceRWF}">RWF ${priceRWF.toLocaleString()}</span>`;
  
  return `
    <div class="col-6 col-md-4 col-lg-3">
      <div class="product-card card h-100 shadow-sm border-0">
        <div class="product-image-container position-relative overflow-hidden">
          <a href="product.html?id=${product.id}" class="text-decoration-none">
            <img src="${primaryImage}" alt="${product.title}" class="card-img-top product-image" loading="lazy">
          </a>
          ${badge}
          ${stockStatus}
          <button class="btn btn-sm btn-outline-danger position-absolute top-0 end-0 m-2 wishlist-btn" type="button" aria-label="Add to wishlist" data-product-id="${product.id}" style="z-index: 10;">
            <i class="far fa-heart"></i>
          </button>
          <div class="product-overlay position-absolute top-0 start-0 w-100 h-100 bg-dark bg-opacity-0 d-flex align-items-center justify-content-center">
            <div class="overlay-buttons">
              <button class="btn btn-light btn-sm quick-view-btn" type="button" aria-label="Quick view" data-product-id="${product.id}">
                <i class="fas fa-eye me-1"></i> Quick View
              </button>
              <button class="btn btn-primary btn-sm add-to-cart-btn" type="button" data-product-id="${product.id}">
                <i class="fas fa-shopping-cart me-1"></i> Add to Cart
              </button>
            </div>
          </div>
        </div>
        <div class="card-body d-flex flex-column">
          <div class="product-rating mb-2">
            <span class="star-fill">${fullStars}</span><span class="star-empty">${emptyStars}</span>
            <small class="text-muted ms-2">(${product.review_count || 0})</small>
          </div>
          <h5 class="card-title product-title">
            <a href="product.html?id=${product.id}" class="text-dark text-decoration-none">${product.title}</a>
          </h5>
          <div class="product-meta mb-2">
            ${product.brand_name ? `<span>${product.brand_name}</span>` : ''}
            ${product.brand_name && product.category_name ? '<span class="separator">•</span>' : ''}
            ${product.category_name ? `<span>${product.category_name}</span>` : ''}
          </div>
          <div class="product-price mt-auto">
            ${priceHTML}
          </div>
          <div class="free-shipping-badge">
            <i class="fas fa-truck"></i> Free Shipping
          </div>
        </div>
      </div>
    </div>
  `;
}

// Load products and render them
async function loadProducts(containerId, params = {}) {
  try {
    const container = document.getElementById(containerId);
    if (!container) {
      console.error(`Container ${containerId} not found`);
      return;
    }
    
    // Show loading state
    container.innerHTML = '<div class="col-12 text-center py-5"><i class="fas fa-spinner fa-spin fa-3x text-muted"></i></div>';
    
    const response = await apiClient.getProducts(params);
    
    if (response.success && response.data.length > 0) {
      // Render products
      container.innerHTML = response.data.map(product => renderProductCard(product)).join('');
      
      // Re-initialize quick view buttons
      if (typeof window.initializeQuickView === 'function') {
        setTimeout(() => window.initializeQuickView(), 100);
      }
      
      // Re-initialize cart and wishlist buttons
      if (typeof initCartFunctionality === 'function') {
        initCartFunctionality();
      }
      if (typeof initWishlistFunctionality === 'function') {
        initWishlistFunctionality();
      }
      
      // Apply currency conversion if needed
      const savedCountry = localStorage.getItem('selectedCountry');
      if (savedCountry) {
        try {
          const countryData = JSON.parse(savedCountry);
          window.dispatchEvent(new CustomEvent('currencyChanged', { detail: { code: countryData.code } }));
        } catch (e) {}
      }
    } else {
      container.innerHTML = '<div class="col-12 text-center py-5"><p class="text-muted">No products found</p></div>';
    }
  } catch (error) {
    console.error('Error loading products:', error);
    const container = document.getElementById(containerId);
    if (container) {
      container.innerHTML = '<div class="col-12 text-center py-5"><p class="text-danger">Error loading products. Please try again later.</p></div>';
    }
  }
}

// Initialize quick view (call after products are loaded)
// This is now handled by the main initializeQuickView function in index.html
// Just ensure buttons are available for that function to attach to

