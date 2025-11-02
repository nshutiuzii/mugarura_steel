<?php
/**
 * Signup API Endpoint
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
$fullName = sanitizeInput($input['fullName'] ?? '');
$email = sanitizeInput($input['email'] ?? '');
$phone = sanitizeInput($input['phone'] ?? '');
$password = $input['password'] ?? '';
$confirmPassword = $input['confirmPassword'] ?? '';

// Validation
if (empty($fullName) || empty($email) || empty($password)) {
    sendJSONResponse([
        'success' => false,
        'message' => 'Full name, email, and password are required'
    ], 400);
}

if (!validateEmail($email)) {
    sendJSONResponse([
        'success' => false,
        'message' => 'Invalid email format'
    ], 400);
}

if (strlen($password) < 6) {
    sendJSONResponse([
        'success' => false,
        'message' => 'Password must be at least 6 characters'
    ], 400);
}

if ($password !== $confirmPassword) {
    sendJSONResponse([
        'success' => false,
        'message' => 'Passwords do not match'
    ], 400);
}

// Database connection
$conn = getDBConnection();

// Check if email already exists
$stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $stmt->close();
    $conn->close();
    sendJSONResponse([
        'success' => false,
        'message' => 'Email already registered'
    ], 409);
}
$stmt->close();

// Hash password
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// Insert new user
$stmt = $conn->prepare("INSERT INTO users (full_name, email, phone, password, user_type, status) VALUES (?, ?, ?, ?, 'user', 'active')");
$stmt->bind_param("ssss", $fullName, $email, $phone, $hashedPassword);

if ($stmt->execute()) {
    $userId = $conn->insert_id;
    
    // Set session
    $_SESSION['user_id'] = $userId;
    $_SESSION['user_email'] = $email;
    $_SESSION['user_name'] = $fullName;
    $_SESSION['user_type'] = 'user';
    
    $stmt->close();
    $conn->close();
    
    sendJSONResponse([
        'success' => true,
        'message' => 'Account created successfully',
        'data' => [
            'id' => $userId,
            'email' => $email,
            'full_name' => $fullName,
            'user_type' => 'user'
        ]
    ], 201);
} else {
    $error = $stmt->error;
    $stmt->close();
    $conn->close();
    sendJSONResponse([
        'success' => false,
        'message' => 'Registration failed: ' . $error
    ], 500);
}

