<?php
/**
 * Orders List API Endpoint (Admin)
 * Mugarura Steel E-Commerce
 */

require_once '../../config/config.php';
require_once '../../config/database.php';

// requireAdmin(); // Enable in production

$conn = getDBConnection();

// Get query parameters
$status = $_GET['status'] ?? null;
$payment_status = $_GET['payment_status'] ?? null;
$search = $_GET['search'] ?? null;
$limit = (int)($_GET['limit'] ?? 50);
$offset = (int)($_GET['offset'] ?? 0);
$from_date = $_GET['from_date'] ?? null;
$to_date = $_GET['to_date'] ?? null;

// Build query
$query = "SELECT o.*, u.full_name as customer_name, u.email as customer_email,
          COUNT(oi.id) as item_count,
          SUM(oi.quantity) as total_items
          FROM orders o
          LEFT JOIN users u ON o.user_id = u.id
          LEFT JOIN order_items oi ON o.id = oi.order_id
          WHERE 1=1";

$params = [];
$types = "";

if ($status) {
    $query .= " AND o.status = ?";
    $params[] = $status;
    $types .= "s";
}

if ($payment_status) {
    $query .= " AND o.payment_status = ?";
    $params[] = $payment_status;
    $types .= "s";
}

if ($search) {
    $query .= " AND (o.order_number LIKE ? OR u.full_name LIKE ? OR u.email LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= "sss";
}

if ($from_date) {
    $query .= " AND DATE(o.created_at) >= ?";
    $params[] = $from_date;
    $types .= "s";
}

if ($to_date) {
    $query .= " AND DATE(o.created_at) <= ?";
    $params[] = $to_date;
    $types .= "s";
}

$query .= " GROUP BY o.id ORDER BY o.created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($query);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

$orders = [];
while ($row = $result->fetch_assoc()) {
    // Get order items
    $itemsStmt = $conn->prepare("SELECT oi.*, p.title as product_title FROM order_items oi LEFT JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
    $itemsStmt->bind_param("i", $row['id']);
    $itemsStmt->execute();
    $itemsResult = $itemsStmt->get_result();
    $items = [];
    while ($item = $itemsResult->fetch_assoc()) {
        $items[] = $item;
    }
    $itemsStmt->close();
    
    $row['items'] = $items;
    $row['total_amount'] = (float)$row['total_amount'];
    $row['subtotal'] = (float)$row['subtotal'];
    $row['tax_amount'] = (float)$row['tax_amount'];
    $row['shipping_amount'] = (float)$row['shipping_amount'];
    $orders[] = $row;
}

$stmt->close();

// Get total count
$countQuery = "SELECT COUNT(DISTINCT o.id) as total FROM orders o LEFT JOIN users u ON o.user_id = u.id WHERE 1=1";

if ($status) {
    $statusEscaped = $conn->real_escape_string($status);
    $countQuery .= " AND o.status = '$statusEscaped'";
}
if ($payment_status) {
    $paymentEscaped = $conn->real_escape_string($payment_status);
    $countQuery .= " AND o.payment_status = '$paymentEscaped'";
}
if ($search) {
    $searchEscaped = $conn->real_escape_string($search);
    $countQuery .= " AND (o.order_number LIKE '%$searchEscaped%' OR u.full_name LIKE '%$searchEscaped%' OR u.email LIKE '%$searchEscaped%')";
}
if ($from_date) {
    $fromEscaped = $conn->real_escape_string($from_date);
    $countQuery .= " AND DATE(o.created_at) >= '$fromEscaped'";
}
if ($to_date) {
    $toEscaped = $conn->real_escape_string($to_date);
    $countQuery .= " AND DATE(o.created_at) <= '$toEscaped'";
}

$countResult = $conn->query($countQuery);
$total = $countResult->fetch_assoc()['total'];

$conn->close();

sendJSONResponse([
    'success' => true,
    'data' => $orders,
    'total' => $total,
    'limit' => $limit,
    'offset' => $offset
]);

