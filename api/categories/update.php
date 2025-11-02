<?php
/**
 * Update Category API Endpoint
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

ob_start();
header('Content-Type: application/json; charset=utf-8');

try {
    $conn = getDBConnection();
} catch (Exception $e) {
    sendJSONResponse([
        'success' => false,
        'message' => 'Database connection failed: ' . $e->getMessage()
    ], 500);
}

// Get category ID
$categoryId = (int)($_POST['categoryId'] ?? 0);

if ($categoryId === 0) {
    $conn->close();
    sendJSONResponse([
        'success' => false,
        'message' => 'Category ID is required'
    ], 400);
}

// Check if category exists
$checkStmt = $conn->prepare("SELECT id, slug, image_url FROM categories WHERE id = ?");
$checkStmt->bind_param("i", $categoryId);
$checkStmt->execute();
$checkResult = $checkStmt->get_result();
if ($checkResult->num_rows === 0) {
    $checkStmt->close();
    $conn->close();
    sendJSONResponse([
        'success' => false,
        'message' => 'Category not found'
    ], 404);
}
$existingCategory = $checkResult->fetch_assoc();
$checkStmt->close();

// Get form data
$name = sanitizeInput($_POST['categoryName'] ?? '');
$description = sanitizeInput($_POST['categoryDescription'] ?? '');
$parentId = !empty($_POST['parentCategory']) ? (int)$_POST['parentCategory'] : null;
$status = sanitizeInput($_POST['categoryStatus'] ?? 'active');
$sortOrder = !empty($_POST['sortOrder']) ? (int)$_POST['sortOrder'] : 0;

// Validation
if (empty($name)) {
    $conn->close();
    sendJSONResponse([
        'success' => false,
        'message' => 'Category name is required'
    ], 400);
}

// Generate slug
$slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
$slug = preg_replace('/-+/', '-', $slug);

// Check if slug already exists (excluding current category)
$checkSlugStmt = $conn->prepare("SELECT id FROM categories WHERE slug = ? AND id != ?");
$checkSlugStmt->bind_param("si", $slug, $categoryId);
$checkSlugStmt->execute();
if ($checkSlugStmt->get_result()->num_rows > 0) {
    $checkSlugStmt->close();
    $conn->close();
    sendJSONResponse([
        'success' => false,
        'message' => 'A category with this name already exists'
    ], 409);
}
$checkSlugStmt->close();

// Handle image upload (optional)
$imageUrl = $existingCategory['image_url']; // Keep existing image
if (isset($_FILES['categoryImage']) && $_FILES['categoryImage']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = '../../assets/img/categories/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    // Delete old image if exists
    if ($imageUrl && file_exists('../../' . $imageUrl)) {
        @unlink('../../' . $imageUrl);
    }
    
    $tmpName = $_FILES['categoryImage']['tmp_name'];
    $originalName = $_FILES['categoryImage']['name'];
    
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    $fileType = mime_content_type($tmpName);
    
    if (in_array($fileType, $allowedTypes)) {
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $fileName = $slug . '_' . time() . '.' . $extension;
        $filePath = $uploadDir . $fileName;
        
        if (move_uploaded_file($tmpName, $filePath)) {
            $imageUrl = 'assets/img/categories/' . $fileName;
        }
    }
}

// Check for remove image flag
if (isset($_POST['removeImage']) && $_POST['removeImage'] === '1') {
    if ($imageUrl && file_exists('../../' . $imageUrl)) {
        @unlink('../../' . $imageUrl);
    }
    $imageUrl = null;
}

// Update category
$stmt = $conn->prepare("UPDATE categories SET name = ?, slug = ?, description = ?, parent_id = ?, image_url = ?, status = ?, sort_order = ? WHERE id = ?");
$stmt->bind_param("sssisssi", $name, $slug, $description, $parentId, $imageUrl, $status, $sortOrder, $categoryId);

if (!$stmt->execute()) {
    $error = $stmt->error;
    $stmt->close();
    $conn->close();
    sendJSONResponse([
        'success' => false,
        'message' => 'Failed to update category: ' . $error
    ], 500);
}

$stmt->close();

// Get updated category
$categoryStmt = $conn->prepare("SELECT c.*, COUNT(p.id) as product_count FROM categories c LEFT JOIN products p ON c.id = p.category_id WHERE c.id = ? GROUP BY c.id");
$categoryStmt->bind_param("i", $categoryId);
$categoryStmt->execute();
$categoryData = $categoryStmt->get_result()->fetch_assoc();
$categoryStmt->close();

$conn->close();
restore_error_handler();
ob_end_clean();

sendJSONResponse([
    'success' => true,
    'message' => 'Category updated successfully',
    'data' => $categoryData
]);


