<?php
/**
 * Update Product API Endpoint
 * Mugarura Steel E-Commerce
 */

require_once '../../config/config.php';
require_once '../../config/database.php';

// requireAdmin(); // Enable in production

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSONResponse([
        'success' => false,
        'message' => 'Only POST method allowed'
    ], 405);
}

// Set JSON header first and prevent any output
ob_start();
header('Content-Type: application/json; charset=utf-8');

// Error handler
function handleError($errno, $errstr, $errfile, $errline) {
    sendJSONResponse([
        'success' => false,
        'message' => 'Server error: ' . $errstr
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

// Get product ID
$productId = (int)($_POST['productId'] ?? 0);

if ($productId === 0) {
    $conn->close();
    sendJSONResponse([
        'success' => false,
        'message' => 'Product ID is required'
    ], 400);
}

// Check if product exists
$checkStmt = $conn->prepare("SELECT id FROM products WHERE id = ?");
$checkStmt->bind_param("i", $productId);
$checkStmt->execute();
if ($checkStmt->get_result()->num_rows === 0) {
    $checkStmt->close();
    $conn->close();
    sendJSONResponse([
        'success' => false,
        'message' => 'Product not found'
    ], 404);
}
$checkStmt->close();

// Get form data
$title = sanitizeInput($_POST['productTitle'] ?? '');
$description = $_POST['productDescription'] ?? '';
$shortDescription = sanitizeInput($_POST['shortDescription'] ?? $_POST['productDescription'] ?? '');
$sku = sanitizeInput($_POST['productSKU'] ?? '');
$barcode = sanitizeInput($_POST['productBarcode'] ?? '');
$categoryId = (int)($_POST['productCategory'] ?? 0);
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

// Handle brand - can be ID or name
$brandId = null;
if (!empty($_POST['productBrand'])) {
    $brandValue = trim($_POST['productBrand']);
    if (is_numeric($brandValue)) {
        $brandId = (int)$brandValue;
    } else {
        $brandName = sanitizeInput($brandValue);
        $brandSlug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $brandName)));
        $brandSlug = preg_replace('/-+/', '-', $brandSlug);
        
        $brandCheck = $conn->prepare("SELECT id FROM brands WHERE slug = ? OR name = ?");
        $brandCheck->bind_param("ss", $brandSlug, $brandName);
        $brandCheck->execute();
        $brandResult = $brandCheck->get_result();
        
        if ($brandResult->num_rows > 0) {
            $brandId = $brandResult->fetch_assoc()['id'];
        } else {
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

// Validation
if (empty($title) || empty($description) || $categoryId === 0 || $price <= 0) {
    $conn->close();
    sendJSONResponse([
        'success' => false,
        'message' => 'Title, description, category, and price are required'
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

// Check if SKU already exists (excluding current product)
if (!empty($sku)) {
    $checkStmt = $conn->prepare("SELECT id FROM products WHERE sku = ? AND id != ?");
    $checkStmt->bind_param("si", $sku, $productId);
    $checkStmt->execute();
    if ($checkStmt->get_result()->num_rows > 0) {
        $checkStmt->close();
        $conn->close();
        sendJSONResponse([
            'success' => false,
            'message' => 'SKU already exists for another product'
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

// Update product - conditionally include product_badge if column exists
if ($columnExists) {
    $stmt = $conn->prepare("UPDATE products SET title = ?, slug = ?, description = ?, short_description = ?, sku = ?, barcode = ?, category_id = ?, brand_id = ?, price = ?, compare_price = ?, stock_quantity = ?, weight = ?, status = ?, featured = ?, track_inventory = ?, allow_backorder = ?, product_badge = ?, seo_title = ?, seo_description = ? WHERE id = ?");
    $stmt->bind_param("ssssssiidddissiisssi", $title, $slug, $description, $shortDescription, $sku, $barcode, $categoryId, $brandId, $price, $comparePrice, $stockQuantity, $weight, $status, $featured, $trackInventory, $allowBackorder, $productBadge, $seoTitle, $seoDescription, $productId);
} else {
    // Fallback without product_badge column
    $stmt = $conn->prepare("UPDATE products SET title = ?, slug = ?, description = ?, short_description = ?, sku = ?, barcode = ?, category_id = ?, brand_id = ?, price = ?, compare_price = ?, stock_quantity = ?, weight = ?, status = ?, featured = ?, track_inventory = ?, allow_backorder = ?, seo_title = ?, seo_description = ? WHERE id = ?");
    $stmt->bind_param("ssssssiidddissiissi", $title, $slug, $description, $shortDescription, $sku, $barcode, $categoryId, $brandId, $price, $comparePrice, $stockQuantity, $weight, $status, $featured, $trackInventory, $allowBackorder, $seoTitle, $seoDescription, $productId);
}

if (!$stmt->execute()) {
    $error = $stmt->error;
    $stmt->close();
    $conn->close();
    sendJSONResponse([
        'success' => false,
        'message' => 'Failed to update product: ' . $error
    ], 500);
}

$stmt->close();

// Handle image deletions first
if (isset($_POST['deleteImages']) && is_array($_POST['deleteImages'])) {
    foreach ($_POST['deleteImages'] as $imageId) {
        $imageId = (int)$imageId;
        if ($imageId > 0) {
            // Get image URL before deletion
            $imgSelectStmt = $conn->prepare("SELECT image_url FROM product_images WHERE id = ? AND product_id = ?");
            $imgSelectStmt->bind_param("ii", $imageId, $productId);
            $imgSelectStmt->execute();
            $imgResult = $imgSelectStmt->get_result();
            
            if ($imgResult->num_rows > 0) {
                $imageData = $imgResult->fetch_assoc();
                $imageUrl = $imageData['image_url'];
                
                // Delete from database
                $imgDeleteStmt = $conn->prepare("DELETE FROM product_images WHERE id = ? AND product_id = ?");
                $imgDeleteStmt->bind_param("ii", $imageId, $productId);
                $imgDeleteStmt->execute();
                $imgDeleteStmt->close();
                
                // Delete physical file
                $filePath = '../../' . $imageUrl;
                if (file_exists($filePath) && is_file($filePath)) {
                    @unlink($filePath);
                }
                
                // If deleted image was primary, set the first remaining image as primary
                $checkPrimaryStmt = $conn->prepare("SELECT id FROM product_images WHERE product_id = ? AND is_primary = 1 LIMIT 1");
                $checkPrimaryStmt->bind_param("i", $productId);
                $checkPrimaryStmt->execute();
                $primaryResult = $checkPrimaryStmt->get_result();
                
                if ($primaryResult->num_rows === 0) {
                    // No primary image exists, set the first one as primary
                    $setPrimaryStmt = $conn->prepare("UPDATE product_images SET is_primary = 1 WHERE product_id = ? ORDER BY sort_order LIMIT 1");
                    $setPrimaryStmt->bind_param("i", $productId);
                    $setPrimaryStmt->execute();
                    $setPrimaryStmt->close();
                }
                $checkPrimaryStmt->close();
            }
            $imgSelectStmt->close();
        }
    }
}

// Handle new image uploads (OPTIONAL - can upload 1 to 6 images)
$uploadDir = '../../assets/img/products/';
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

$maxImages = 6;
$imageUrls = [];

if (isset($_FILES['productImages']) && is_array($_FILES['productImages']['name'])) {
    $files = $_FILES['productImages'];
    $fileCount = min(count($files['name']), $maxImages);
    
    for ($i = 0; $i < $fileCount; $i++) {
        if (isset($files['error'][$i]) && $files['error'][$i] === UPLOAD_ERR_OK) {
            $tmpName = $files['tmp_name'][$i];
            $originalName = $files['name'][$i];
            
            $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
            $fileType = mime_content_type($tmpName);
            
            if (!in_array($fileType, $allowedTypes)) {
                continue;
            }
            
            $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
            $fileName = $productId . '_' . time() . '_' . $i . '.' . $extension;
            $filePath = $uploadDir . $fileName;
            
            if (move_uploaded_file($tmpName, $filePath)) {
                $imageUrl = 'assets/img/products/' . $fileName;
                
                // Get current image count
                $imgCountStmt = $conn->prepare("SELECT COUNT(*) as count FROM product_images WHERE product_id = ?");
                $imgCountStmt->bind_param("i", $productId);
                $imgCountStmt->execute();
                $imgCountResult = $imgCountStmt->get_result();
                $currentImageCount = $imgCountResult->fetch_assoc()['count'];
                $imgCountStmt->close();
                
                // Check if we need to set as primary (if no primary exists)
                $primaryCheck = $conn->prepare("SELECT COUNT(*) as count FROM product_images WHERE product_id = ? AND is_primary = 1");
                $primaryCheck->bind_param("i", $productId);
                $primaryCheck->execute();
                $hasPrimary = $primaryCheck->get_result()->fetch_assoc()['count'] > 0;
                $primaryCheck->close();
                
                $isPrimary = ($currentImageCount === 0 || !$hasPrimary) ? 1 : 0;
                $sortOrder = $currentImageCount;
                
                $imgStmt = $conn->prepare("INSERT INTO product_images (product_id, image_url, alt_text, is_primary, sort_order) VALUES (?, ?, ?, ?, ?)");
                $altText = $title . ' - Image ' . ($currentImageCount + 1);
                $imgStmt->bind_param("issii", $productId, $imageUrl, $altText, $isPrimary, $sortOrder);
                $imgStmt->execute();
                $imgStmt->close();
                
                $imageUrls[] = $imageUrl;
                
                if (count($imageUrls) >= $maxImages) {
                    break;
                }
            }
        }
    }
} elseif (isset($_FILES['productImages']) && !empty($_FILES['productImages']['name'])) {
    // Single file
    if ($_FILES['productImages']['error'] === UPLOAD_ERR_OK) {
        $tmpName = $_FILES['productImages']['tmp_name'];
        $originalName = $_FILES['productImages']['name'];
        
        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        $fileType = mime_content_type($tmpName);
        
        if (in_array($fileType, $allowedTypes)) {
            $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
            $fileName = $productId . '_' . time() . '.' . $extension;
            $filePath = $uploadDir . $fileName;
            
            if (move_uploaded_file($tmpName, $filePath)) {
                $imageUrl = 'assets/img/products/' . $fileName;
                
                $imgCountStmt = $conn->prepare("SELECT COUNT(*) as count FROM product_images WHERE product_id = ?");
                $imgCountStmt->bind_param("i", $productId);
                $imgCountStmt->execute();
                $currentImageCount = $imgCountStmt->get_result()->fetch_assoc()['count'];
                $imgCountStmt->close();
                
                $primaryCheck = $conn->prepare("SELECT COUNT(*) as count FROM product_images WHERE product_id = ? AND is_primary = 1");
                $primaryCheck->bind_param("i", $productId);
                $primaryCheck->execute();
                $hasPrimary = $primaryCheck->get_result()->fetch_assoc()['count'] > 0;
                $primaryCheck->close();
                
                $isPrimary = ($currentImageCount === 0 || !$hasPrimary) ? 1 : 0;
                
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

// Get updated product details
$productStmt = $conn->prepare("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ?");
$productStmt->bind_param("i", $productId);
$productStmt->execute();
$productResult = $productStmt->get_result();
$productData = $productResult->fetch_assoc();
$productStmt->close();

$conn->close();
restore_error_handler();
ob_end_clean();

sendJSONResponse([
    'success' => true,
    'message' => 'Product updated successfully',
    'data' => [
        'id' => $productId,
        'title' => $title,
        'slug' => $slug,
        'new_images' => $imageUrls,
        'product' => $productData
    ]
]);


