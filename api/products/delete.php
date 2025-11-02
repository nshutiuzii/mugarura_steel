<?php
/**
 * Delete Product API Endpoint
 * Mugarura Steel E-Commerce
 */

require_once '../../config/config.php';
require_once '../../config/database.php';

// requireAdmin(); // Enable in production

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    sendJSONResponse([
        'success' => false,
        'message' => 'Only POST or DELETE method allowed'
    ], 405);
}

// Get product ID from request
$productId = (int)($_POST['productId'] ?? $_GET['id'] ?? 0);

if ($productId === 0) {
    sendJSONResponse([
        'success' => false,
        'message' => 'Product ID is required'
    ], 400);
}

try {
    $conn = getDBConnection();
    
    // Check if product exists
    $checkStmt = $conn->prepare("SELECT id, title FROM products WHERE id = ?");
    $checkStmt->bind_param("i", $productId);
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    
    if ($result->num_rows === 0) {
        $checkStmt->close();
        $conn->close();
        sendJSONResponse([
            'success' => false,
            'message' => 'Product not found'
        ], 404);
    }
    
    $product = $result->fetch_assoc();
    $checkStmt->close();
    
    // Get product images to delete files
    $imgStmt = $conn->prepare("SELECT image_url FROM product_images WHERE product_id = ?");
    $imgStmt->bind_param("i", $productId);
    $imgStmt->execute();
    $imgResult = $imgStmt->get_result();
    $imagesToDelete = [];
    while ($img = $imgResult->fetch_assoc()) {
        $imagesToDelete[] = $img['image_url'];
    }
    $imgStmt->close();
    
    // Delete product (CASCADE will handle related records in product_images, order_items, cart, wishlist)
    // But we'll delete images manually to remove files
    $deleteImagesStmt = $conn->prepare("DELETE FROM product_images WHERE product_id = ?");
    $deleteImagesStmt->bind_param("i", $productId);
    $deleteImagesStmt->execute();
    $deleteImagesStmt->close();
    
    // Delete product reviews
    $deleteReviewsStmt = $conn->prepare("DELETE FROM product_reviews WHERE product_id = ?");
    $deleteReviewsStmt->bind_param("i", $productId);
    $deleteReviewsStmt->execute();
    $deleteReviewsStmt->close();
    
    // Delete from cart and wishlist
    $deleteCartStmt = $conn->prepare("DELETE FROM cart WHERE product_id = ?");
    $deleteCartStmt->bind_param("i", $productId);
    $deleteCartStmt->execute();
    $deleteCartStmt->close();
    
    $deleteWishlistStmt = $conn->prepare("DELETE FROM wishlist WHERE product_id = ?");
    $deleteWishlistStmt->bind_param("i", $productId);
    $deleteWishlistStmt->execute();
    $deleteWishlistStmt->close();
    
    // Delete the product
    $deleteStmt = $conn->prepare("DELETE FROM products WHERE id = ?");
    $deleteStmt->bind_param("i", $productId);
    
    if ($deleteStmt->execute()) {
        $deleteStmt->close();
        
        // Delete image files from server
        foreach ($imagesToDelete as $imageUrl) {
            $filePath = '../../' . $imageUrl;
            if (file_exists($filePath) && is_file($filePath)) {
                @unlink($filePath);
            }
        }
        
        $conn->close();
        
        sendJSONResponse([
            'success' => true,
            'message' => 'Product "' . $product['title'] . '" deleted successfully'
        ]);
    } else {
        $error = $deleteStmt->error;
        $deleteStmt->close();
        $conn->close();
        sendJSONResponse([
            'success' => false,
            'message' => 'Failed to delete product: ' . $error
        ], 500);
    }
} catch (Exception $e) {
    sendJSONResponse([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ], 500);
}


