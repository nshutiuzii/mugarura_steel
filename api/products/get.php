<?php
/**
 * Get Single Product API Endpoint
 * Mugarura Steel E-Commerce
 */

require_once '../../config/config.php';
require_once '../../config/database.php';

$productId = (int)($_GET['id'] ?? 0);

if ($productId === 0) {
    sendJSONResponse([
        'success' => false,
        'message' => 'Product ID is required'
    ], 400);
}

$conn = getDBConnection();

$stmt = $conn->prepare("SELECT p.*, c.name as category_name, c.slug as category_slug, b.name as brand_name 
                        FROM products p
                        LEFT JOIN categories c ON p.category_id = c.id
                        LEFT JOIN brands b ON p.brand_id = b.id
                        WHERE p.id = ?");
$stmt->bind_param("i", $productId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    $conn->close();
    sendJSONResponse([
        'success' => false,
        'message' => 'Product not found'
    ], 404);
}

$product = $result->fetch_assoc();
$stmt->close();

// Get images
$imgStmt = $conn->prepare("SELECT image_url, alt_text, is_primary FROM product_images WHERE product_id = ? ORDER BY sort_order, is_primary DESC");
$imgStmt->bind_param("i", $productId);
$imgStmt->execute();
$imgResult = $imgStmt->get_result();
$images = [];
while ($img = $imgResult->fetch_assoc()) {
    $images[] = $img;
}
$imgStmt->close();

$product['images'] = $images;
$product['price'] = (float)$product['price'];
$product['compare_price'] = $product['compare_price'] ? (float)$product['compare_price'] : null;
$product['rating'] = (float)$product['rating'];

$conn->close();

sendJSONResponse([
    'success' => true,
    'data' => $product
]);

