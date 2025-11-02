<?php
/**
 * Products List API Endpoint (Admin - includes all statuses)
 * Mugarura Steel E-Commerce
 */

require_once '../../config/config.php';
require_once '../../config/database.php';

$conn = getDBConnection();

// Get query parameters
$search = $_GET['search'] ?? null;
$status = $_GET['status'] ?? null;
$category = $_GET['category'] ?? null;
$limit = (int)($_GET['limit'] ?? 50);
$offset = (int)($_GET['offset'] ?? 0);

// Build query - admin can see all products regardless of status
$query = "SELECT p.*, c.name as category_name, b.name as brand_name,
          (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image,
          (SELECT COUNT(*) FROM product_images WHERE product_id = p.id) as image_count
          FROM products p
          LEFT JOIN categories c ON p.category_id = c.id
          LEFT JOIN brands b ON p.brand_id = b.id
          WHERE 1=1";

$params = [];
$types = "";

if ($search) {
    $query .= " AND (p.title LIKE ? OR p.description LIKE ? OR p.sku LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= "sss";
}

if ($status) {
    $query .= " AND p.status = ?";
    $params[] = $status;
    $types .= "s";
}

if ($category) {
    $query .= " AND c.slug = ?";
    $params[] = $category;
    $types .= "s";
}

$query .= " ORDER BY p.created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($query);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

$products = [];
while ($row = $result->fetch_assoc()) {
    // Get all images for this product
    $imgStmt = $conn->prepare("SELECT image_url, alt_text FROM product_images WHERE product_id = ? ORDER BY sort_order, is_primary DESC");
    $imgStmt->bind_param("i", $row['id']);
    $imgStmt->execute();
    $imgResult = $imgStmt->get_result();
    $images = [];
    while ($img = $imgResult->fetch_assoc()) {
        $images[] = $img;
    }
    $imgStmt->close();
    
    $row['images'] = $images;
    $row['price'] = (float)$row['price'];
    $row['compare_price'] = $row['compare_price'] ? (float)$row['compare_price'] : null;
    $row['rating'] = (float)$row['rating'];
    $row['stock_quantity'] = (int)$row['stock_quantity'];
    $row['sales_count'] = (int)$row['sales_count'];
    $products[] = $row;
}

$stmt->close();

// Get total count
$countQuery = "SELECT COUNT(*) as total FROM products p
               LEFT JOIN categories c ON p.category_id = c.id
               WHERE 1=1";
               
if ($search) {
    $searchEscaped = $conn->real_escape_string($search);
    $countQuery .= " AND (p.title LIKE '%$searchEscaped%' OR p.description LIKE '%$searchEscaped%' OR p.sku LIKE '%$searchEscaped%')";
}
if ($status) {
    $statusEscaped = $conn->real_escape_string($status);
    $countQuery .= " AND p.status = '$statusEscaped'";
}
if ($category) {
    $categoryEscaped = $conn->real_escape_string($category);
    $countQuery .= " AND c.slug = '$categoryEscaped'";
}

$countResult = $conn->query($countQuery);
$total = $countResult->fetch_assoc()['total'];

$conn->close();

sendJSONResponse([
    'success' => true,
    'data' => $products,
    'total' => $total,
    'limit' => $limit,
    'offset' => $offset
]);

