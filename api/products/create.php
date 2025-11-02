<?php
/**
 * Create Product API Endpoint
 * Mugarura Steel E-Commerce
 */

// Set error reporting for debugging (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors, return JSON instead

// Set JSON header first and prevent any output
ob_start(); // Start output buffering
header('Content-Type: application/json; charset=utf-8');

require_once '../../config/config.php';
require_once '../../config/database.php';

// requireAdmin(); // Temporarily disabled for testing - enable in production

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSONResponse([
        'success' => false,
        'message' => 'Only POST method allowed'
    ], 405);
}

// Error handler to return JSON on errors
function handleError($errno, $errstr, $errfile, $errline) {
    sendJSONResponse([
        'success' => false,
        'message' => 'Server error: ' . $errstr,
        'file' => basename($errfile),
        'line' => $errline
    ], 500);
}

set_error_handler('handleError');

try {
    $conn = getDBConnection();
} catch (Exception $e) {
    sendJSONResponse([
        'success' => false,
        'message' => 'Database connection failed: ' . $e->getMessage()
    ], 500);
}

// Log received data for debugging (remove in production)
error_log("Product creation request received. POST keys: " . implode(', ', array_keys($_POST)));
error_log("FILES keys: " . implode(', ', array_keys($_FILES)));

// Get form data
$title = sanitizeInput($_POST['productTitle'] ?? '');
$description = $_POST['productDescription'] ?? '';
$shortDescription = sanitizeInput($_POST['shortDescription'] ?? $_POST['productDescription'] ?? '');
$sku = sanitizeInput($_POST['productSKU'] ?? '');
$barcode = sanitizeInput($_POST['productBarcode'] ?? '');
$categoryId = (int)($_POST['productCategory'] ?? 0);
// Handle brand - can be ID or name
$brandId = null;
if (!empty($_POST['productBrand'])) {
    $brandValue = trim($_POST['productBrand']);
    // Check if it's numeric (ID) or text (name)
    if (is_numeric($brandValue)) {
        $brandId = (int)$brandValue;
    } else {
        // Brand name provided - find or create brand
        $brandName = sanitizeInput($brandValue);
        $brandSlug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $brandName)));
        $brandSlug = preg_replace('/-+/', '-', $brandSlug);
        
        // Check if brand exists
        $brandCheck = $conn->prepare("SELECT id FROM brands WHERE slug = ? OR name = ?");
        $brandCheck->bind_param("ss", $brandSlug, $brandName);
        $brandCheck->execute();
        $brandResult = $brandCheck->get_result();
        
        if ($brandResult->num_rows > 0) {
            $brandId = $brandResult->fetch_assoc()['id'];
        } else {
            // Create new brand
            $brandInsert = $conn->prepare("INSERT INTO brands (name, slug, status) VALUES (?, ?, 'active')");
            $brandInsert->bind_param("ss", $brandName, $brandSlug);
            if ($brandInsert->execute()) {
                $brandId = $conn->insert_id;
            }
            $brandInsert->close();
        }
        $brandCheck->close();
    }
}
$price = (float)($_POST['productPrice'] ?? 0);
$comparePrice = !empty($_POST['productComparePrice']) ? (float)$_POST['productComparePrice'] : null;
$stockQuantity = (int)($_POST['productStock'] ?? 0);
$weight = !empty($_POST['productWeight']) ? (float)$_POST['productWeight'] : null;
$status = sanitizeInput($_POST['productStatus'] ?? 'draft');
$featured = isset($_POST['featuredProduct']) && $_POST['featuredProduct'] ? 1 : 0;
$trackInventory = isset($_POST['trackInventory']) && $_POST['trackInventory'] ? 1 : 0;
$allowBackorder = isset($_POST['allowBackorder']) && $_POST['allowBackorder'] ? 1 : 0;
$productBadge = sanitizeInput($_POST['productBadge'] ?? '');
// Validate badge value
if (!empty($productBadge) && !in_array($productBadge, ['trending', 'recommended', 'bestselling'])) {
    $productBadge = '';
}
$seoTitle = sanitizeInput($_POST['productSEO'] ?? '');
$seoDescription = sanitizeInput($_POST['productMetaDesc'] ?? '');

// Validation
if (empty($title)) {
    $conn->close();
    sendJSONResponse([
        'success' => false,
        'message' => 'Product title is required'
    ], 400);
}

if (empty($description)) {
    $conn->close();
    sendJSONResponse([
        'success' => false,
        'message' => 'Product description is required'
    ], 400);
}

if ($categoryId === 0) {
    $conn->close();
    sendJSONResponse([
        'success' => false,
        'message' => 'Category is required. Please select a category.'
    ], 400);
}

if ($price <= 0) {
    $conn->close();
    sendJSONResponse([
        'success' => false,
        'message' => 'Price must be greater than 0'
    ], 400);
}

// Validate category exists
$categoryCheck = $conn->prepare("SELECT id FROM categories WHERE id = ?");
$categoryCheck->bind_param("i", $categoryId);
$categoryCheck->execute();
if ($categoryCheck->get_result()->num_rows === 0) {
    $categoryCheck->close();
    $conn->close();
    sendJSONResponse([
        'success' => false,
        'message' => 'Invalid category selected'
    ], 400);
}
$categoryCheck->close();

// Generate slug
$slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
$slug = preg_replace('/-+/', '-', $slug);

// Check if SKU already exists
if (!empty($sku)) {
    $checkStmt = $conn->prepare("SELECT id FROM products WHERE sku = ?");
    $checkStmt->bind_param("s", $sku);
    $checkStmt->execute();
    if ($checkStmt->get_result()->num_rows > 0) {
        $checkStmt->close();
        $conn->close();
        sendJSONResponse([
            'success' => false,
            'message' => 'SKU already exists'
        ], 409);
    }
    $checkStmt->close();
}

// Check if product_badge column exists
$columnExists = false;
$checkColumn = $conn->query("SHOW COLUMNS FROM products LIKE 'product_badge'");
if ($checkColumn && $checkColumn->num_rows > 0) {
    $columnExists = true;
}

// Insert product - conditionally include product_badge if column exists
if ($columnExists) {
    $stmt = $conn->prepare("INSERT INTO products (title, slug, description, short_description, sku, barcode, category_id, brand_id, price, compare_price, stock_quantity, weight, status, featured, track_inventory, allow_backorder, product_badge, seo_title, seo_description) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssiidddissiisss", $title, $slug, $description, $shortDescription, $sku, $barcode, $categoryId, $brandId, $price, $comparePrice, $stockQuantity, $weight, $status, $featured, $trackInventory, $allowBackorder, $productBadge, $seoTitle, $seoDescription);
} else {
    // Fallback without product_badge column
    $stmt = $conn->prepare("INSERT INTO products (title, slug, description, short_description, sku, barcode, category_id, brand_id, price, compare_price, stock_quantity, weight, status, featured, track_inventory, allow_backorder, seo_title, seo_description) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssiidddissiiss", $title, $slug, $description, $shortDescription, $sku, $barcode, $categoryId, $brandId, $price, $comparePrice, $stockQuantity, $weight, $status, $featured, $trackInventory, $allowBackorder, $seoTitle, $seoDescription);
}

if (!$stmt->execute()) {
    $error = $stmt->error;
    $errno = $stmt->errno;
    $stmt->close();
    $conn->close();
    
    // Provide more helpful error messages
    $errorMessage = 'Failed to create product: ' . $error;
    if ($errno == 1054) { // Unknown column error
        $errorMessage = 'Database column error. Please make sure all required database columns exist. Error: ' . $error;
    } elseif ($errno == 1062) { // Duplicate entry
        $errorMessage = 'Duplicate entry error. This product may already exist. Error: ' . $error;
    }
    
    sendJSONResponse([
        'success' => false,
        'message' => $errorMessage,
        'error_code' => $errno
    ], 500);
}

$productId = $conn->insert_id;
$stmt->close();

// Log success
error_log("Product created successfully with ID: " . $productId);

// Validate product was created
if (!$productId || $productId === 0) {
    $conn->close();
    sendJSONResponse([
        'success' => false,
        'message' => 'Failed to create product: No product ID returned. This usually means the INSERT failed silently. Please check database connection, table structure, and ensure all required fields exist in the products table.'
    ], 500);
}

// Handle image uploads
$uploadDir = '../../assets/img/products/';
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

// Handle image uploads (OPTIONAL - can upload 1 to 6 images)
$imageUrls = [];
$maxImages = 6; // Maximum 6 images allowed

if (isset($_FILES['productImages'])) {
    // Check if files were actually uploaded
    $hasFiles = false;
    
    // Check if it's an array (multiple files)
    if (is_array($_FILES['productImages']['name'])) {
        $hasFiles = true;
        $files = $_FILES['productImages'];
        $fileCount = count($files['name']);
        
        // Limit to max 6 images
        if ($fileCount > $maxImages) {
            $fileCount = $maxImages;
        }
        
        for ($i = 0; $i < $fileCount; $i++) {
            if (isset($files['error'][$i]) && $files['error'][$i] === UPLOAD_ERR_OK) {
                $tmpName = $files['tmp_name'][$i];
                $originalName = $files['name'][$i];
                
                // Validate file type
                $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
                $fileType = mime_content_type($tmpName);
                
                if (!in_array($fileType, $allowedTypes)) {
                    continue; // Skip invalid file types
                }
                
                $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
                $fileName = $productId . '_' . time() . '_' . $i . '.' . $extension;
                $filePath = $uploadDir . $fileName;
                
                // Move uploaded file
                if (move_uploaded_file($tmpName, $filePath)) {
                    $imageUrl = 'assets/img/products/' . $fileName;
                    $isPrimary = ($i === 0) ? 1 : 0;
                    
                    // Insert image record (need to reconnect for image insert if connection was closed)
                    if ($conn->ping() === false) {
                        $conn = getDBConnection();
                    }
                    $imgStmt = $conn->prepare("INSERT INTO product_images (product_id, image_url, alt_text, is_primary, sort_order) VALUES (?, ?, ?, ?, ?)");
                    $altText = $title . ' - Image ' . ($i + 1);
                    $imgStmt->bind_param("issii", $productId, $imageUrl, $altText, $isPrimary, $i);
                    if (!$imgStmt->execute()) {
                        error_log("Failed to insert image: " . $imgStmt->error);
                    }
                    $imgStmt->close();
                    
                    $imageUrls[] = $imageUrl;
                    
                    // Stop if we've reached the maximum
                    if (count($imageUrls) >= $maxImages) {
                        break;
                    }
                }
            }
        }
    } 
    // Single file upload
    elseif (!empty($_FILES['productImages']['name'])) {
        $hasFiles = true;
        $tmpName = $_FILES['productImages']['tmp_name'];
        $originalName = $_FILES['productImages']['name'];
        
        // Validate file type
        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        $fileType = mime_content_type($tmpName);
        
        if (in_array($fileType, $allowedTypes)) {
            $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
            $fileName = $productId . '_' . time() . '.' . $extension;
            $filePath = $uploadDir . $fileName;
            
            if (move_uploaded_file($tmpName, $filePath)) {
                $imageUrl = 'assets/img/products/' . $fileName;
                
                $imgStmt = $conn->prepare("INSERT INTO product_images (product_id, image_url, alt_text, is_primary, sort_order) VALUES (?, ?, ?, 1, 0)");
                $altText = $title . ' - Main Image';
                $imgStmt->bind_param("iss", $productId, $imageUrl, $altText);
                $imgStmt->execute();
                $imgStmt->close();
                
                $imageUrls[] = $imageUrl;
            }
        }
    }
}

// Note: Images are optional, product will be created even without images
// If no images were uploaded, that's fine - product still saves successfully

// Get the created product details for response
$productStmt = $conn->prepare("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ?");
$productStmt->bind_param("i", $productId);
$productStmt->execute();
$productResult = $productStmt->get_result();
$productData = $productResult->fetch_assoc();
$productStmt->close();

$conn->close();

// Remove error handler
restore_error_handler();

// Clean any output buffer
ob_end_clean();

sendJSONResponse([
    'success' => true,
    'message' => 'Product created successfully',
    'data' => [
        'id' => $productId,
        'title' => $title,
        'slug' => $slug,
        'images' => $imageUrls,
        'product' => $productData
    ]
], 201);

