<?php
/**
 * Dashboard Statistics API Endpoint
 * Mugarura Steel E-Commerce
 */

require_once '../../config/config.php';
require_once '../../config/database.php';

// requireAdmin(); // Enable in production

$conn = getDBConnection();

// Get total products count and total value
$productsQuery = "SELECT 
    COUNT(*) as total_products,
    SUM(price * stock_quantity) as total_listed_value,
    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_products
    FROM products";
$productsResult = $conn->query($productsQuery);
$productsStats = $productsResult->fetch_assoc();

// Get total orders count and value
$ordersQuery = "SELECT 
    COUNT(*) as total_orders,
    SUM(total_amount) as total_ordered_value,
    SUM(CASE WHEN status = 'delivered' THEN total_amount ELSE 0 END) as completed_orders_value,
    SUM(CASE WHEN status = 'pending' OR status = 'processing' THEN total_amount ELSE 0 END) as pending_orders_value
    FROM orders";
$ordersResult = $conn->query($ordersQuery);
$ordersStats = $ordersResult->fetch_assoc();

// Get total customers
$customersQuery = "SELECT COUNT(*) as total_customers FROM users WHERE user_type = 'user'";
$customersResult = $conn->query($customersQuery);
$customersCount = $customersResult->fetch_assoc()['total_customers'];

// Get total categories
$categoriesQuery = "SELECT COUNT(*) as total_categories FROM categories WHERE status = 'active'";
$categoriesResult = $conn->query($categoriesQuery);
$categoriesCount = $categoriesResult->fetch_assoc()['total_categories'];

// Get recent orders (last 10)
$recentOrdersQuery = "SELECT o.*, u.full_name as customer_name, u.email as customer_email
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    ORDER BY o.created_at DESC
    LIMIT 10";
$recentOrdersResult = $conn->query($recentOrdersQuery);
$recentOrders = [];
while ($order = $recentOrdersResult->fetch_assoc()) {
    // Get order items summary
    $itemsQuery = "SELECT 
        COUNT(*) as item_count,
        GROUP_CONCAT(oi.product_title SEPARATOR ', ') as products
        FROM order_items oi
        WHERE oi.order_id = ?
        LIMIT 3";
    $itemsStmt = $conn->prepare($itemsQuery);
    $itemsStmt->bind_param("i", $order['id']);
    $itemsStmt->execute();
    $itemsResult = $itemsStmt->get_result();
    $itemsData = $itemsResult->fetch_assoc();
    $itemsStmt->close();
    
    $order['item_count'] = $itemsData['item_count'] ?? 0;
    $order['products_summary'] = $itemsData['products'] ?? '';
    $order['total_amount'] = (float)$order['total_amount'];
    $recentOrders[] = $order;
}

// Calculate order percentage
$orderPercentage = 0;
if ($productsStats['total_listed_value'] > 0) {
    $orderPercentage = ($ordersStats['total_ordered_value'] / $productsStats['total_listed_value']) * 100;
}

$conn->close();

sendJSONResponse([
    'success' => true,
    'data' => [
        'products' => [
            'total' => (int)$productsStats['total_products'],
            'active' => (int)$productsStats['active_products'],
            'total_listed_value' => (float)$productsStats['total_listed_value'] ?? 0
        ],
        'orders' => [
            'total' => (int)$ordersStats['total_orders'] ?? 0,
            'total_value' => (float)$ordersStats['total_ordered_value'] ?? 0,
            'completed_value' => (float)$ordersStats['completed_orders_value'] ?? 0,
            'pending_value' => (float)$ordersStats['pending_orders_value'] ?? 0
        ],
        'customers' => [
            'total' => (int)$customersCount
        ],
        'categories' => [
            'total' => (int)$categoriesCount
        ],
        'order_percentage' => round($orderPercentage, 2),
        'recent_orders' => $recentOrders
    ]
]);

