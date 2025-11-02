# Database Integration Guide
## Mugarura Steel E-Commerce

This guide explains how to set up and use the database integration for the e-commerce system.

## Setup Instructions

### 1. Import the Database

1. Open phpMyAdmin (http://localhost/phpmyadmin)
2. Click "New" to create a new database
3. Name it: `mugarura_steel_ecommerce`
4. Select the database
5. Go to "Import" tab
6. Choose the file: `database/mugarura_steel_ecommerce.sql`
7. Click "Go"

### 2. Configure Database Connection

Edit `config/database.php` and update these values if needed:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');  // Your MySQL password if set
define('DB_NAME', 'mugarura_steel_ecommerce');
```

### 3. Test the Connection

Visit: `http://localhost/ecommerce/api/auth/check.php`

You should see a JSON response with authentication status.

## Default Admin Credentials

After importing the database, you can login with:
- **Email**: `admin@mugarurasteel.com`
- **Password**: `password`

**⚠️ IMPORTANT**: Change this password in production!

## API Endpoints

### Authentication
- **POST** `/api/auth/login.php` - Login
- **POST** `/api/auth/signup.php` - Register new user
- **POST** `/api/auth/logout.php` - Logout
- **GET** `/api/auth/check.php` - Check auth status

### Products
- **GET** `/api/products/list.php` - List products
  - Query params: `category`, `search`, `limit`, `offset`, `featured`
- **GET** `/api/products/get.php?id={id}` - Get single product
- **POST** `/api/products/create.php` - Create product (Admin only)

### Categories
- **GET** `/api/categories/list.php` - List all categories

## Using the Admin Dashboard

1. Login as admin at `/login.html`
2. Navigate to admin dashboard
3. Go to "Add Product" section
4. Fill in product details
5. Upload product images (supports multiple)
6. Click "Save Product"
7. Product will be saved to database and visible on the homepage

## Frontend Integration

The frontend automatically loads products from the database:
- Homepage (`index.html`) displays products from the database
- Product cards are dynamically generated
- Products update in real-time as you add them via admin

## Troubleshooting

### Database Connection Error
- Verify MySQL is running in XAMPP
- Check database credentials in `config/database.php`
- Ensure database name matches exactly: `mugarura_steel_ecommerce`

### Products Not Loading
- Check browser console for JavaScript errors
- Verify API endpoints are accessible
- Check database has products with `status = 'active'`

### Image Upload Issues
- Ensure `assets/img/products/` directory exists and is writable
- Check PHP upload limits in `php.ini`
- Verify file permissions on upload directory

### Authentication Not Working
- Check PHP sessions are enabled
- Verify cookies are allowed in browser
- Clear browser cache and try again

## File Structure

```
ecommerce/
├── api/
│   ├── auth/
│   │   ├── login.php
│   │   ├── signup.php
│   │   ├── logout.php
│   │   └── check.php
│   ├── products/
│   │   ├── list.php
│   │   ├── get.php
│   │   └── create.php
│   └── categories/
│       └── list.php
├── config/
│   ├── database.php
│   └── config.php
├── assets/
│   ├── js/
│   │   ├── api.js
│   │   └── products.js
│   └── img/
│       └── products/ (auto-created on first upload)
└── database/
    └── mugarura_steel_ecommerce.sql
```

## Security Notes

For production:
1. Enable `requireAdmin()` in `api/products/create.php`
2. Change default admin password
3. Use prepared statements (already implemented)
4. Enable HTTPS
5. Set proper file permissions
6. Validate and sanitize all inputs (already implemented)
7. Implement CSRF protection
8. Rate limiting for API endpoints

