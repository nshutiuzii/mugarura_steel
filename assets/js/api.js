/**
 * API Client for Mugarura Steel E-Commerce
 * Handles all API calls to backend
 */

// Determine API base URL based on current path
const getApiBaseUrl = () => {
  const path = window.location.pathname;
  if (path.includes('/admin/')) {
    return '../api';
  }
  return 'api';
};

const API_BASE_URL = getApiBaseUrl();

class ApiClient {
    constructor() {
        this.baseURL = API_BASE_URL;
    }

    async request(endpoint, options = {}) {
        const url = `${this.baseURL}/${endpoint}`;
        
        const config = {
            ...options,
            headers: {
                'Content-Type': 'application/json',
                ...options.headers
            }
        };

        // Handle FormData (for file uploads)
        if (options.body instanceof FormData) {
            delete config.headers['Content-Type'];
            config.body = options.body;
        } else if (options.body && typeof options.body === 'object') {
            config.body = JSON.stringify(options.body);
        }

        try {
            const response = await fetch(url, config);
            
            // Check if response is JSON
            const contentType = response.headers.get('content-type');
            
            let data;
            try {
                // Try to parse as JSON first
                const responseText = await response.text();
                
                // Check content type or try to parse
                if (contentType && contentType.includes('application/json')) {
                    data = JSON.parse(responseText);
                } else {
                    // Not JSON - might be HTML error page
                    console.error('Non-JSON response from:', url);
                    console.error('Response preview:', responseText.substring(0, 500));
                    throw new Error(`Server returned non-JSON response (${response.status}). This might be a PHP error. Check server logs.`);
                }
            } catch (parseError) {
                if (parseError instanceof SyntaxError) {
                    // JSON parse error
                    console.error('JSON parse error for:', url);
                    throw new Error(`Invalid JSON response from server. This might be a PHP error. Status: ${response.status}`);
                }
                throw parseError;
            }
            
            if (!response.ok) {
                throw new Error(data.message || `Request failed with status ${response.status}`);
            }
            
            return data;
        } catch (error) {
            console.error('API Error:', error);
            console.error('Failed URL:', url);
            console.error('Error details:', error.message);
            
            // Re-throw with more context
            if (error instanceof TypeError && error.message.includes('fetch')) {
                throw new Error(`Network error: Unable to reach the server. Please check if your server is running and the API endpoint exists at: ${url}`);
            }
            throw error;
        }
    }

    // Authentication
    async login(email, password, userType = 'user') {
        return this.request('auth/login.php', {
            method: 'POST',
            body: { email, password, userType }
        });
    }

    async signup(userData) {
        return this.request('auth/signup.php', {
            method: 'POST',
            body: userData
        });
    }

    async logout() {
        return this.request('auth/logout.php', {
            method: 'POST'
        });
    }

    async checkAuth() {
        return this.request('auth/check.php', {
            method: 'GET'
        });
    }

    // Products
    async getProducts(params = {}) {
        const queryString = new URLSearchParams(params).toString();
        return this.request(`products/list.php?${queryString}`);
    }

    async getProduct(id) {
        return this.request(`products/get.php?id=${id}`);
    }

    async createProduct(formData) {
        // FormData needs special handling - don't stringify it
        // Determine the correct URL based on current path
        let url;
        const currentPath = window.location.pathname;
        const basePath = window.location.origin;
        
        // Check if we're in admin directory
        if (currentPath.includes('/admin/') || currentPath.endsWith('/admin/index.html')) {
            // From admin folder, go up one level
            url = basePath + '/ecommerce/api/products/create.php';
        } else {
            // From root
            url = basePath + '/ecommerce/api/products/create.php';
        }
        
        // Alternative: use relative path
        const relativePath = currentPath.includes('/admin/') 
            ? '../api/products/create.php' 
            : 'api/products/create.php';
        
        console.log('API URL (absolute):', url);
        console.log('API URL (relative):', relativePath);
        console.log('Current path:', currentPath);
        console.log('Base path:', basePath);
        
        // Use relative path (works from admin folder)
        url = relativePath;
        
        try {
            // Make sure we're using the correct path
            const fetchUrl = new URL(url, window.location.href).href;
            console.log('Fetching from URL:', fetchUrl);
            
            const response = await fetch(url, {
                method: 'POST',
                body: formData,
                // Don't set Content-Type header - browser will set it with boundary for FormData
                credentials: 'same-origin'
            });
            
            console.log('Response status:', response.status);
            console.log('Response URL:', response.url);
            
            // Get response as text first to check if it's JSON
            const responseText = await response.text();
            console.log('Response text (first 500 chars):', responseText.substring(0, 500));
            
            let data;
            try {
                data = JSON.parse(responseText);
            } catch (parseError) {
                // If response is not JSON, it's probably an HTML error page
                console.error('Response was not JSON:', responseText);
                
                // Check if it's a 404
                if (responseText.includes('404 Not Found') || response.status === 404) {
                    throw new Error('API endpoint not found (404). Please check:\n- File exists at: ' + url + '\n- Apache/PHP is running\n- File path is correct\n\nTry accessing: ' + window.location.origin + '/' + url);
                }
                
                throw new Error('Server returned an error page. Please check:\n- PHP errors in server logs\n- API endpoint exists\n- Database connection is working\n\nResponse: ' + responseText.substring(0, 300));
            }
            
            if (!response.ok) {
                throw new Error(data.message || 'Request failed');
            }
            
            return data;
        } catch (error) {
            console.error('API Error:', error);
            throw error;
        }
    }

    // Categories
    async getCategories() {
        return this.request('categories/list.php');
    }

    // Create category
    async createCategory(formData) {
        const url = window.location.pathname.includes('/admin/') 
            ? '../api/categories/create.php' 
            : 'api/categories/create.php';
        
        try {
            const response = await fetch(url, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            });
            
            const responseText = await response.text();
            let data;
            try {
                data = JSON.parse(responseText);
            } catch (parseError) {
                throw new Error('Server returned an error page');
            }
            
            if (!response.ok) {
                throw new Error(data.message || 'Request failed');
            }
            
            return data;
        } catch (error) {
            console.error('API Error:', error);
            throw error;
        }
    }

    // Update category
    async updateCategory(formData) {
        const url = window.location.pathname.includes('/admin/') 
            ? '../api/categories/update.php' 
            : 'api/categories/update.php';
        
        try {
            const response = await fetch(url, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            });
            
            const responseText = await response.text();
            let data;
            try {
                data = JSON.parse(responseText);
            } catch (parseError) {
                throw new Error('Server returned an error page');
            }
            
            if (!response.ok) {
                throw new Error(data.message || 'Request failed');
            }
            
            return data;
        } catch (error) {
            console.error('API Error:', error);
            throw error;
        }
    }

    // Delete category
    async deleteCategory(categoryId) {
        const url = window.location.pathname.includes('/admin/') 
            ? '../api/categories/delete.php' 
            : 'api/categories/delete.php';
        
        return this.request(url, {
            method: 'POST',
            body: { categoryId: categoryId }
        });
    }

    // Delete product
    async deleteProduct(productId) {
        const url = window.location.pathname.includes('/admin/') 
            ? '../api/products/delete.php' 
            : 'api/products/delete.php';
        
        return this.request(url, {
            method: 'POST',
            body: { productId: productId }
        });
    }

    // Update product
    async updateProduct(productId, formData) {
        // Add productId to formData
        formData.append('productId', productId);
        
        const url = window.location.pathname.includes('/admin/') 
            ? '../api/products/update.php' 
            : 'api/products/update.php';
        
        try {
            const response = await fetch(url, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            });
            
            const responseText = await response.text();
            let data;
            try {
                data = JSON.parse(responseText);
            } catch (parseError) {
                throw new Error('Server returned an error page');
            }
            
            if (!response.ok) {
                throw new Error(data.message || 'Request failed');
            }
            
            return data;
        } catch (error) {
            console.error('API Error:', error);
            throw error;
        }
    }
}

// Create global API client instance
const apiClient = new ApiClient();

