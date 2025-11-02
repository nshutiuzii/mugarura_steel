# Product Badge Feature

This feature allows you to mark products with special badges in the admin dashboard:
- 🔥 **Trending Steel Products** (`trending`)
- ⭐ **Recommended Engineering Materials** (`recommended`)
- 🏆 **Best Selling Materials** (`bestselling`)

## Database Migration

Before using this feature, you need to add the `product_badge` column to your database.

### Option 1: Using SQL File (Recommended)

Run the migration SQL file in phpMyAdmin or your MySQL client:

```sql
-- File: database/add_product_badge.sql
```

Or run it directly via command line:

```bash
mysql -u root -p mugarura_steel_ecommerce < database/add_product_badge.sql
```

### Option 2: Manual SQL

Execute this SQL in phpMyAdmin:

```sql
USE `mugarura_steel_ecommerce`;

ALTER TABLE `products` 
ADD COLUMN `product_badge` VARCHAR(50) DEFAULT NULL 
AFTER `featured`;

CREATE INDEX `idx_product_badge` ON `products` (`product_badge`);
```

## Usage

1. **In Admin Dashboard:**
   - Navigate to "Add Product" or edit an existing product
   - In the "Publish" section, you'll see a "Product Badge" dropdown
   - Select one of the three badge options:
     - None (default - no badge)
     - 🔥 Trending Steel Products
     - ⭐ Recommended Engineering Materials
     - 🏆 Best Selling Materials
   - Save the product

2. **Badge Values Stored:**
   - `trending` - for Trending Steel Products
   - `recommended` - for Recommended Engineering Materials
   - `bestselling` - for Best Selling Materials
   - `NULL` or empty - no badge

## Displaying Badges on Frontend

The badge information is available in the product data returned by the API:
- `product_badge` field contains: `'trending'`, `'recommended'`, `'bestselling'`, or `NULL`

Example usage in your frontend:
```javascript
if (product.product_badge === 'trending') {
    // Display 🔥 Trending Steel Products badge
} else if (product.product_badge === 'recommended') {
    // Display ⭐ Recommended Engineering Materials badge
} else if (product.product_badge === 'bestselling') {
    // Display 🏆 Best Selling Materials badge
}
```

## API Endpoints

All product API endpoints now include the `product_badge` field:
- `GET /api/products/list.php` - includes badge in product list
- `GET /api/products/get.php?id={id}` - includes badge in single product
- `GET /api/products/list-admin.php` - includes badge in admin product list
- `POST /api/products/create.php` - accepts `productBadge` parameter
- `POST /api/products/update.php` - accepts `productBadge` parameter

## Notes

- Only one badge can be assigned per product
- Badges are optional - products can have no badge
- To remove a badge, select "None" in the dropdown
- The badge field is validated to only accept the three allowed values

