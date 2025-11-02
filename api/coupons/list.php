<?php
/**
 * Coupons List API Endpoint (Admin)
 * Mugarura Steel E-Commerce
 */

require_once '../../config/config.php';
require_once '../../config/database.php';

// requireAdmin(); // Enable in production

$conn = getDBConnection();

// Get query parameters
$status = $_GET['status'] ?? null;
$search = $_GET['search'] ?? null;
$limit = (int)($_GET['limit'] ?? 50);
$offset = (int)($_GET['offset'] ?? 0);

// Build query
$query = "SELECT c.*, COUNT(cu.id) as usage_count
          FROM coupons c
          LEFT JOIN coupon_usage cu ON c.id = cu.coupon_id
          WHERE 1=1";

$params = [];
$types = "";

if ($status) {
    $query .= " AND c.status = ?";
    $params[] = $status;
    $types .= "s";
}

if ($search) {
    $query .= " AND (c.code LIKE ? OR c.type LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= "ss";
}

$query .= " GROUP BY c.id ORDER BY c.created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($query);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

$coupons = [];
while ($row = $result->fetch_assoc()) {
    $row['value'] = (float)$row['value'];
    $row['usage_count'] = (int)$row['usage_count'];
    $coupons[] = $row;
}

$stmt->close();

// Get total count
$countQuery = "SELECT COUNT(*) as total FROM coupons WHERE 1=1";
if ($status) {
    $statusEscaped = $conn->real_escape_string($status);
    $countQuery .= " AND status = '$statusEscaped'";
}
if ($search) {
    $searchEscaped = $conn->real_escape_string($search);
    $countQuery .= " AND (code LIKE '%$searchEscaped%' OR type LIKE '%$searchEscaped%')";
}

$countResult = $conn->query($countQuery);
$total = $countResult->fetch_assoc()['total'];

$conn->close();

sendJSONResponse([
    'success' => true,
    'data' => $coupons,
    'total' => $total,
    'limit' => $limit,
    'offset' => $offset
]);

