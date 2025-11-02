<?php
/**
 * Mugarura Steel E-Commerce
 * Payment Processing API
 * Handles payment processing for different payment methods
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Enable error reporting for debugging (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors to users, but log them
ini_set('log_errors', 1);

require_once '../../config/config.php';
require_once '../../config/database.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Get JSON input
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON data']);
    exit;
}

try {
    // Try to connect to database
    $conn = null;
    $useDatabase = true;
    
    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            error_log('Database connection failed: ' . $conn->connect_error);
            $useDatabase = false;
        }
    } catch (Exception $dbError) {
        error_log('Database connection error: ' . $dbError->getMessage());
        $useDatabase = false;
    }

    // Get user ID from session or request
    $userId = isset($data['userId']) ? (int)$data['userId'] : 1; // Default to 1 for guest checkout
    
    // Get cart total (in production, calculate from cart items)
    $totalAmount = isset($data['totalAmount']) ? (float)$data['totalAmount'] : 645801.00; // Default example amount
    $paymentMethod = $data['paymentMethod'] ?? 'card';
    
    // Generate order number
    $orderNumber = 'MSR-' . date('Ymd') . '-' . strtoupper(uniqid());
    
    // Process payment based on method
    $paymentStatus = 'pending';
    $paymentTransactionId = null;
    
    switch ($paymentMethod) {
        case 'card':
            // Process card payment (integrate with Stripe, PayPal, etc.)
            $paymentStatus = processCardPayment($data['card'] ?? [], $totalAmount);
            $paymentTransactionId = 'CARD-' . uniqid();
            break;
            
        case 'momo':
            // Process MTN Mobile Money
            $phoneNumber = $data['momoNumber'] ?? '';
            $paymentStatus = processMobileMoney($phoneNumber, $totalAmount, 'momo');
            $paymentTransactionId = 'MOMO-' . uniqid();
            break;
            
        case 'airtel':
            // Process Airtel Money
            $phoneNumber = $data['airtelNumber'] ?? '';
            $paymentStatus = processMobileMoney($phoneNumber, $totalAmount, 'airtel');
            $paymentTransactionId = 'AIRTEL-' . uniqid();
            break;
            
        case 'bank':
            // Bank transfer - set to pending for manual verification
            $paymentStatus = 'pending';
            $paymentTransactionId = $data['bankReference'] ?? 'BANK-' . uniqid();
            break;
            
        default:
            throw new Exception('Invalid payment method');
    }
    
    $orderId = null;
    $shippingAddressId = null;
    $billingAddressId = null;
    
    // Save to database if available
    if ($useDatabase && $conn) {
        // Save shipping address
        $shippingAddress = $data['shipping'] ?? [];
        $shippingAddressId = saveAddress($conn, $userId, $shippingAddress, 'shipping');
        
        // Save billing address (same as shipping if not provided separately)
        $billingAddressId = $shippingAddressId;
        
        // Create order
        $subtotal = $totalAmount * 0.93; // Example calculation
        $taxAmount = $totalAmount * 0.07;
        $shippingAmount = 0; // Free shipping
        $notes = $data['orderNotes'] ?? null;
        
        // Build SQL - handle NULL addresses properly
        // MySQLi bind_param doesn't handle NULL integers well, so we use conditional SQL
        // For simplicity, we'll insert NULL using SQL NULL keyword when values are null
        $shipIdSQL = $shippingAddressId !== null ? '?' : 'NULL';
        $billIdSQL = $billingAddressId !== null ? '?' : 'NULL';
        
        $sql = "INSERT INTO orders (
            order_number, user_id, status, payment_status, payment_method,
            subtotal, tax_amount, shipping_amount, total_amount, currency,
            shipping_address_id, billing_address_id, notes
        ) VALUES (?, ?, 'pending', ?, ?, ?, ?, ?, ?, 'RWF', {$shipIdSQL}, {$billIdSQL}, ?)";
        
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new Exception('Failed to prepare order statement: ' . $conn->error);
        }
        
        // Build bind_param string and values array based on which IDs are null
        $bindTypes = "sisddddd";
        $bindValues = [
            $orderNumber, $userId, $paymentStatus, $paymentMethod,
            $subtotal, $taxAmount, $shippingAmount, $totalAmount
        ];
        
        if ($shippingAddressId !== null) {
            $bindTypes .= "i";
            $bindValues[] = $shippingAddressId;
        }
        
        if ($billingAddressId !== null) {
            $bindTypes .= "i";
            $bindValues[] = $billingAddressId;
        }
        
        $bindTypes .= "s"; // notes
        $bindValues[] = $notes;
        
        // Use call_user_func_array for dynamic binding
        $bindParams = array_merge([$bindTypes], $bindValues);
        $refs = array();
        foreach($bindParams as $key => $value) {
            $refs[$key] = &$bindParams[$key];
        }
        call_user_func_array(array($stmt, 'bind_param'), $refs);
        
        if ($stmt->execute()) {
            $orderId = $conn->insert_id;
            
            // Update payment status if payment was successful
            if ($paymentStatus === 'paid') {
                $updateStmt = $conn->prepare("UPDATE orders SET payment_status = 'paid' WHERE id = ?");
                $updateStmt->bind_param("i", $orderId);
                $updateStmt->execute();
                $updateStmt->close();
            }
        } else {
            error_log('Failed to create order in database: ' . $stmt->error);
            // Continue anyway - order is still processed
        }
        
        $stmt->close();
        $conn->close();
    } else {
        // Database not available - log order for manual processing
        error_log("Order placed (DB unavailable): Order #{$orderNumber}, Amount: {$totalAmount}, Method: {$paymentMethod}");
    }
    
    // Return success response
    echo json_encode([
        'success' => true,
        'message' => 'Order placed successfully',
        'orderNumber' => $orderNumber,
        'orderId' => $orderId,
        'paymentStatus' => $paymentStatus,
        'transactionId' => $paymentTransactionId
    ]);
    
} catch (Exception $e) {
    // Log error for debugging
    error_log('Payment processing error: ' . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'error' => $e->getFile() . ':' . $e->getLine()
    ]);
}

/**
 * Process card payment
 */
function processCardPayment($cardData, $amount) {
    // In production, integrate with Stripe, PayPal, or other payment gateway
    // This is a mock implementation
    
    if (empty($cardData) || !is_array($cardData)) {
        throw new Exception('Card details are required');
    }
    
    if (empty($cardData['number']) || empty($cardData['cvc'])) {
        throw new Exception('Card number and CVC are required');
    }
    
    // Basic card number validation
    $cardNumber = preg_replace('/\s+/', '', $cardData['number']);
    if (strlen($cardNumber) < 13 || strlen($cardNumber) > 19) {
        throw new Exception('Invalid card number');
    }
    
    // Validate CVC
    if (strlen($cardData['cvc']) < 3 || strlen($cardData['cvc']) > 4) {
        throw new Exception('Invalid CVC code');
    }
    
    // Simulate payment processing
    // In production, use Stripe API:
    // $stripe = new \Stripe\StripeClient('sk_test_your_secret_key');
    // $paymentIntent = $stripe->paymentIntents->create([
    //     'amount' => $amount * 100, // Convert to cents
    //     'currency' => 'rwf',
    //     'payment_method' => $paymentMethodId,
    // ]);
    
    // For demo purposes, simulate successful payment
    // In production, handle actual API responses
    return 'paid'; // or 'failed' based on actual gateway response
}

/**
 * Process Mobile Money payment
 */
function processMobileMoney($phoneNumber, $amount, $provider) {
    // In production, integrate with MTN Mobile Money or Airtel Money API
    // This is a mock implementation
    
    if (empty($phoneNumber)) {
        throw new Exception('Phone number is required');
    }
    
    // Remove any non-digit characters
    $phoneNumber = preg_replace('/\D/', '', $phoneNumber);
    
    // Validate phone number length (should be 10 digits for Rwanda)
    if (strlen($phoneNumber) !== 10) {
        throw new Exception('Phone number must be 10 digits');
    }
    
    // Validate provider prefix
    if ($provider === 'momo') {
        // MTN Mobile Money numbers typically start with 078, 079
        if (!preg_match('/^07[89]/', $phoneNumber)) {
            // Allow for demo purposes, but log warning
            error_log("Warning: Phone number doesn't match MTN prefix pattern");
        }
    } elseif ($provider === 'airtel') {
        // Airtel Money numbers typically start with 073, 072
        if (!preg_match('/^07[23]/', $phoneNumber)) {
            // Allow for demo purposes, but log warning
            error_log("Warning: Phone number doesn't match Airtel prefix pattern");
        }
    }
    
    // Simulate Mobile Money payment request
    // In production, use provider's API:
    // - MTN: Use MTN Mobile Money API
    // - Airtel: Use Airtel Money API
    
    // For demo purposes, simulate pending payment
    // Mobile Money requires user confirmation on their phone
    return 'pending'; // Will be updated when webhook confirms payment
}

/**
 * Save address to database
 */
function saveAddress($conn, $userId, $addressData, $type) {
    if (empty($addressData) || empty($addressData['address'])) {
        return null;
    }
    
    // Check if user_addresses table exists, if not, skip address saving
    $tableCheck = $conn->query("SHOW TABLES LIKE 'user_addresses'");
    if ($tableCheck && $tableCheck->num_rows === 0) {
        error_log('user_addresses table does not exist, skipping address save');
        return null;
    }
    
    $stmt = $conn->prepare("INSERT INTO user_addresses (
        user_id, type, first_name, last_name, email, phone,
        street_address, city, state, zip_code, country
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
    if (!$stmt) {
        error_log('Failed to prepare address statement: ' . $conn->error);
        return null;
    }
    
    $typeValue = $type;
    $firstName = $addressData['firstName'] ?? '';
    $lastName = $addressData['lastName'] ?? '';
    $email = $addressData['email'] ?? '';
    $phone = $addressData['phone'] ?? '';
    $street = $addressData['address'] ?? '';
    $city = $addressData['city'] ?? '';
    $state = $addressData['state'] ?? '';
    $zip = $addressData['zipCode'] ?? '';
    $country = $addressData['country'] ?? 'RW';
    
    $stmt->bind_param("issssssssss",
        $userId, $typeValue, $firstName, $lastName, $email, $phone,
        $street, $city, $state, $zip, $country
    );
    
    if ($stmt->execute()) {
        $addressId = $conn->insert_id;
        $stmt->close();
        return $addressId;
    } else {
        error_log('Failed to save address: ' . $stmt->error);
    }
    
    $stmt->close();
    return null;
}
?>

