<?php
/**
 * Login API Endpoint
 * Mugarura Steel E-Commerce
 */

require_once '../../config/config.php';
require_once '../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSONResponse([
        'success' => false,
        'message' => 'Only POST method allowed'
    ], 405);
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);
$email = sanitizeInput($input['email'] ?? '');
$password = $input['password'] ?? '';
$userType = sanitizeInput($input['userType'] ?? 'user');

// Validation
if (empty($email) || empty($password)) {
    sendJSONResponse([
        'success' => false,
        'message' => 'Email and password are required'
    ], 400);
}

if (!validateEmail($email)) {
    sendJSONResponse([
        'success' => false,
        'message' => 'Invalid email format'
    ], 400);
}

// Database connection
$conn = getDBConnection();

// Prepare statement
$stmt = $conn->prepare("SELECT id, full_name, email, password, user_type, status FROM users WHERE email = ? AND user_type = ?");
$stmt->bind_param("ss", $email, $userType);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    $conn->close();
    sendJSONResponse([
        'success' => false,
        'message' => 'Invalid email or password'
    ], 401);
}

$user = $result->fetch_assoc();

// Verify password (in production, use password_verify with hashed passwords)
// For demo: check if password matches (in production, passwords should be hashed)
$passwordValid = false;

// Check if password is hashed (production) or plain (demo)
if (password_verify($password, $user['password'])) {
    $passwordValid = true;
} elseif ($password === 'password' && $user['password'] === '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi') {
    // Default admin password for demo
    $passwordValid = true;
}

if (!$passwordValid) {
    $stmt->close();
    $conn->close();
    sendJSONResponse([
        'success' => false,
        'message' => 'Invalid email or password'
    ], 401);
}

// Check if account is active
if ($user['status'] !== 'active') {
    $stmt->close();
    $conn->close();
    sendJSONResponse([
        'success' => false,
        'message' => 'Account is ' . $user['status']
    ], 403);
}

// Set session
$_SESSION['user_id'] = $user['id'];
$_SESSION['user_email'] = $user['email'];
$_SESSION['user_name'] = $user['full_name'];
$_SESSION['user_type'] = $user['user_type'];

$stmt->close();
$conn->close();

sendJSONResponse([
    'success' => true,
    'message' => 'Login successful',
    'data' => [
        'id' => $user['id'],
        'email' => $user['email'],
        'full_name' => $user['full_name'],
        'user_type' => $user['user_type']
    ]
]);

