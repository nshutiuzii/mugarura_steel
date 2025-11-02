<?php
/**
 * Categories List API Endpoint
 * Mugarura Steel E-Commerce
 */

require_once '../../config/config.php';
require_once '../../config/database.php';

$conn = getDBConnection();

// Check if admin view (shows all categories including inactive)
$adminView = isset($_GET['admin']) && $_GET['admin'] === 'true';

$query = "SELECT c.*, COUNT(p.id) as product_count 
          FROM categories c
          LEFT JOIN products p ON c.id = p.category_id AND p.status = 'active'
          " . ($adminView ? "" : "WHERE c.status = 'active'") . "
          GROUP BY c.id
          ORDER BY c.sort_order, c.name";

$result = $conn->query($query);

$categories = [];
while ($row = $result->fetch_assoc()) {
    $categories[] = $row;
}

$conn->close();

sendJSONResponse([
    'success' => true,
    'data' => $categories
]);

