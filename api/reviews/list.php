<?php
/**
 * Reviews List API Endpoint (Admin)
 * Mugarura Steel E-Commerce
 */

require_once '../../config/config.php';
require_once '../../config/database.php';

// requireAdmin(); // Enable in production

$conn = getDBConnection();

// Get query parameters
$status = $_GET['status'] ?? null;
$product_id = $_GET['product_id'] ?? null;
$search = $_GET['search'] ?? null;
$limit = (int)($_GET['limit'] ?? 50);
$offset = (int)($_GET['offset'] ?? 0);

// Build query
$query = "SELECT r.*, u.full_name as customer_name, u.email as customer_email, p.title as product_title
          FROM product_reviews r
          LEFT JOIN users u ON r.user_id = u.id
          LEFT JOIN products p ON r.product_id = p.id
          WHERE 1=1";

$params = [];
$types = "";

if ($status) {
    $query .= " AND r.status = ?";
    $params[] = $status;
    $types .= "s";
}

if ($product_id) {
    $query .= " AND r.product_id = ?";
    $params[] = (int)$product_id;
    $types .= "i";
}

if ($search) {
    $query .= " AND (r.review_text LIKE ? OR p.title LIKE ? OR u.full_name LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= "sss";
}

$query .= " ORDER BY r.created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($query);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

$reviews = [];
while ($row = $result->fetch_assoc()) {
    $row['rating'] = (int)$row['rating'];
    $reviews[] = $row;
}

$stmt->close();

// Get total count
$countQuery = "SELECT COUNT(*) as total FROM product_reviews r WHERE 1=1";
if ($status) {
    $statusEscaped = $conn->real_escape_string($status);
    $countQuery .= " AND r.status = '$statusEscaped'";
}
if ($product_id) {
    $productIdEscaped = (int)$product_id;
    $countQuery .= " AND r.product_id = $productIdEscaped";
}
if ($search) {
    $searchEscaped = $conn->real_escape_string($search);
    $countQuery .= " AND (r.review_text LIKE '%$searchEscaped%')";
}

$countResult = $conn->query($countQuery);
$total = $countResult->fetch_assoc()['total'];

$conn->close();

sendJSONResponse([
    'success' => true,
    'data' => $reviews,
    'total' => $total,
    'limit' => $limit,
    'offset' => $offset
]);

