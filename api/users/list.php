<?php
/**
 * Users List API Endpoint (Admin)
 * Mugarura Steel E-Commerce
 */

require_once '../../config/config.php';
require_once '../../config/database.php';

// requireAdmin(); // Enable in production

$conn = getDBConnection();

// Get query parameters
$user_type = $_GET['user_type'] ?? null;
$status = $_GET['status'] ?? null;
$search = $_GET['search'] ?? null;
$limit = (int)($_GET['limit'] ?? 50);
$offset = (int)($_GET['offset'] ?? 0);

// Build query
$query = "SELECT u.*, 
          COUNT(DISTINCT o.id) as total_orders,
          COALESCE(SUM(o.total_amount), 0) as total_spent
          FROM users u
          LEFT JOIN orders o ON u.id = o.user_id
          WHERE 1=1";

$params = [];
$types = "";

if ($user_type) {
    $query .= " AND u.user_type = ?";
    $params[] = $user_type;
    $types .= "s";
}

if ($status) {
    $query .= " AND u.status = ?";
    $params[] = $status;
    $types .= "s";
}

if ($search) {
    $query .= " AND (u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= "sss";
}

$query .= " GROUP BY u.id ORDER BY u.created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($query);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

$users = [];
while ($row = $result->fetch_assoc()) {
    $row['total_orders'] = (int)$row['total_orders'];
    $row['total_spent'] = (float)$row['total_spent'];
    $users[] = $row;
}

$stmt->close();

// Get total count
$countQuery = "SELECT COUNT(*) as total FROM users WHERE 1=1";
if ($user_type) {
    $userTypeEscaped = $conn->real_escape_string($user_type);
    $countQuery .= " AND user_type = '$userTypeEscaped'";
}
if ($status) {
    $statusEscaped = $conn->real_escape_string($status);
    $countQuery .= " AND status = '$statusEscaped'";
}
if ($search) {
    $searchEscaped = $conn->real_escape_string($search);
    $countQuery .= " AND (full_name LIKE '%$searchEscaped%' OR email LIKE '%$searchEscaped%' OR phone LIKE '%$searchEscaped%')";
}

$countResult = $conn->query($countQuery);
$total = $countResult->fetch_assoc()['total'];

$conn->close();

sendJSONResponse([
    'success' => true,
    'data' => $users,
    'total' => $total,
    'limit' => $limit,
    'offset' => $offset
]);

