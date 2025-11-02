<?php
/**
 * Delete Category API Endpoint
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

// Get category ID from request
$categoryId = (int)($_POST['categoryId'] ?? $_GET['id'] ?? 0);

if ($categoryId === 0) {
    sendJSONResponse([
        'success' => false,
        'message' => 'Category ID is required'
    ], 400);
}

try {
    $conn = getDBConnection();
    
    // Check if category exists
    $checkStmt = $conn->prepare("SELECT id, name, image_url FROM categories WHERE id = ?");
    $checkStmt->bind_param("i", $categoryId);
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    
    if ($result->num_rows === 0) {
        $checkStmt->close();
        $conn->close();
        sendJSONResponse([
            'success' => false,
            'message' => 'Category not found'
        ], 404);
    }
    
    $category = $result->fetch_assoc();
    $checkStmt->close();
    
    // Check if category has products
    $productCheck = $conn->prepare("SELECT COUNT(*) as count FROM products WHERE category_id = ?");
    $productCheck->bind_param("i", $categoryId);
    $productCheck->execute();
    $productCount = $productCheck->get_result()->fetch_assoc()['count'];
    $productCheck->close();
    
    if ($productCount > 0) {
        $conn->close();
        sendJSONResponse([
            'success' => false,
            'message' => 'Cannot delete category with ' . $productCount . ' product(s). Please remove or reassign products first.'
        ], 409);
    }
    
    // Check if category has subcategories
    $subCheck = $conn->prepare("SELECT COUNT(*) as count FROM categories WHERE parent_id = ?");
    $subCheck->bind_param("i", $categoryId);
    $subCheck->execute();
    $subCount = $subCheck->get_result()->fetch_assoc()['count'];
    $subCheck->close();
    
    if ($subCount > 0) {
        $conn->close();
        sendJSONResponse([
            'success' => false,
            'message' => 'Cannot delete category with ' . $subCount . ' subcategory(ies). Please delete or reassign subcategories first.'
        ], 409);
    }
    
    // Delete image file if exists
    if ($category['image_url'] && file_exists('../../' . $category['image_url'])) {
        @unlink('../../' . $category['image_url']);
    }
    
    // Delete the category
    $deleteStmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
    $deleteStmt->bind_param("i", $categoryId);
    
    if ($deleteStmt->execute()) {
        $deleteStmt->close();
        $conn->close();
        
        sendJSONResponse([
            'success' => true,
            'message' => 'Category "' . $category['name'] . '" deleted successfully'
        ]);
    } else {
        $error = $deleteStmt->error;
        $deleteStmt->close();
        $conn->close();
        sendJSONResponse([
            'success' => false,
            'message' => 'Failed to delete category: ' . $error
        ], 500);
    }
} catch (Exception $e) {
    sendJSONResponse([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ], 500);
}


