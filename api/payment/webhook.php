<?php
/**
 * Mugarura Steel E-Commerce
 * Payment Webhook Handler
 * Handles payment confirmations from payment gateways
 */

header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../config/database.php';

// Log webhook for debugging
file_put_contents('payment_webhook.log', date('Y-m-d H:i:s') . " - " . file_get_contents('php://input') . "\n", FILE_APPEND);

// Get JSON input
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON data']);
    exit;
}

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        throw new Exception('Database connection failed');
    }

    $orderNumber = $data['orderNumber'] ?? null;
    $transactionId = $data['transactionId'] ?? null;
    $paymentStatus = $data['paymentStatus'] ?? 'pending';
    
    if (!$orderNumber) {
        throw new Exception('Order number is required');
    }
    
    // Update order payment status
    $stmt = $conn->prepare("UPDATE orders SET payment_status = ?, updated_at = NOW() WHERE order_number = ?");
    $stmt->bind_param("ss", $paymentStatus, $orderNumber);
    
    if ($stmt->execute()) {
        // If payment is successful, update order status
        if ($paymentStatus === 'paid') {
            $updateStmt = $conn->prepare("UPDATE orders SET status = 'processing' WHERE order_number = ?");
            $updateStmt->bind_param("s", $orderNumber);
            $updateStmt->execute();
            $updateStmt->close();
        }
        
        echo json_encode(['success' => true, 'message' => 'Payment status updated']);
    } else {
        throw new Exception('Failed to update payment status');
    }
    
    $stmt->close();
    $conn->close();
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>

