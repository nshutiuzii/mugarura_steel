<?php
/**
 * Products List API Endpoint
 * Mugarura Steel E-Commerce
 */

require_once '../../config/config.php';
require_once '../../config/database.php';

$conn = getDBConnection();

// Get query parameters
$category = $_GET['category'] ?? null;
$search = $_GET['search'] ?? null;
$limit = (int)($_GET['limit'] ?? 20);
$offset = (int)($_GET['offset'] ?? 0);
$featured = $_GET['featured'] ?? null;
$badge = $_GET['badge'] ?? null; // Filter by product badge: trending, recommended, bestselling

// Build query
$query = "SELECT p.*, c.name as category_name, b.name as brand_name,
          (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image,
          (SELECT COUNT(*) FROM product_images WHERE product_id = p.id) as image_count
          FROM products p
          LEFT JOIN categories c ON p.category_id = c.id
          LEFT JOIN brands b ON p.brand_id = b.id
          WHERE p.status = 'active'";

$params = [];
$types = "";

if ($category) {
    $query .= " AND c.slug = ?";
    $params[] = $category;
    $types .= "s";
}

if ($search) {
    $query .= " AND (p.title LIKE ? OR p.description LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= "ss";
}

if ($featured === 'true') {
    $query .= " AND p.featured = 1";
}

// Check if product_badge column exists before filtering by badge
$badgeColumnExists = false;
$checkColumn = $conn->query("SHOW COLUMNS FROM products LIKE 'product_badge'");
if ($checkColumn && $checkColumn->num_rows > 0) {
    $badgeColumnExists = true;
}

if ($badge && $badgeColumnExists) {
    $query .= " AND p.product_badge = ?";
    $params[] = $badge;
    $types .= "s";
} elseif ($badge && !$badgeColumnExists) {
    // If badge column doesn't exist, fall back to featured or recent products
    // For trending: use featured products
    // For recommended: use recent products
    // For bestselling: use products with highest sales_count
    if ($badge === 'trending') {
        $query .= " AND p.featured = 1";
    } elseif ($badge === 'bestselling') {
        $query .= " ORDER BY p.sales_count DESC, p.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        $types .= "ii";
    }
}

if ($badge !== 'bestselling' || !$badgeColumnExists) {
    $query .= " ORDER BY p.created_at DESC LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $types .= "ii";
}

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
    $products[] = $row;
}

$stmt->close();

// Get total count
$countQuery = "SELECT COUNT(*) as total FROM products p
               LEFT JOIN categories c ON p.category_id = c.id
               WHERE p.status = 'active'";
               
if ($category) {
    $countQuery .= " AND c.slug = '$category'";
}
if ($search) {
    $searchEscaped = $conn->real_escape_string($search);
    $countQuery .= " AND (p.title LIKE '%$searchEscaped%' OR p.description LIKE '%$searchEscaped%')";
}
if ($featured === 'true') {
    $countQuery .= " AND p.featured = 1";
}

if ($badge && $badgeColumnExists) {
    $badgeEscaped = $conn->real_escape_string($badge);
    $countQuery .= " AND p.product_badge = '$badgeEscaped'";
} elseif ($badge && !$badgeColumnExists) {
    if ($badge === 'trending') {
        $countQuery .= " AND p.featured = 1";
    }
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

