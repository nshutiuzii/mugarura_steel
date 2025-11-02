<?php
/**
 * Create Category API Endpoint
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

// Set JSON header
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

// Check if slug already exists
$checkStmt = $conn->prepare("SELECT id FROM categories WHERE slug = ?");
$checkStmt->bind_param("s", $slug);
$checkStmt->execute();
if ($checkStmt->get_result()->num_rows > 0) {
    $checkStmt->close();
    $conn->close();
    sendJSONResponse([
        'success' => false,
        'message' => 'A category with this name already exists'
    ], 409);
}
$checkStmt->close();

// Handle image upload (optional)
$imageUrl = null;
if (isset($_FILES['categoryImage']) && $_FILES['categoryImage']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = '../../assets/img/categories/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    $tmpName = $_FILES['categoryImage']['tmp_name'];
    $originalName = $_FILES['categoryImage']['name'];
    
    // Validate file type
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

// Insert category
$stmt = $conn->prepare("INSERT INTO categories (name, slug, description, parent_id, image_url, status, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("sssisss", $name, $slug, $description, $parentId, $imageUrl, $status, $sortOrder);

if (!$stmt->execute()) {
    $error = $stmt->error;
    $stmt->close();
    $conn->close();
    sendJSONResponse([
        'success' => false,
        'message' => 'Failed to create category: ' . $error
    ], 500);
}

$categoryId = $conn->insert_id;
$stmt->close();

// Get created category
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
    'message' => 'Category created successfully',
    'data' => $categoryData
]);


